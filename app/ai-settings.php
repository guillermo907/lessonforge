<?php
declare(strict_types=1);

const AI_GROUPS = ['lesson', 'assessment', 'replace', 'differentiate'];
const AI_FIELDS = ['OPENAI_MODEL', 'REASONING_EFFORT', 'MAX_OUTPUT_TOKENS'];
const AI_EFFORTS = ['none', 'low', 'medium'];

function aiConfig(): array {
    static $config;
    if ($config === null) {
        $defaults = require dirname(__DIR__).'/config/ai-defaults.php';
        $config = array_intersect_key(CFG, $defaults) + $defaults;
        $config['REASONING_EFFORT'] = CFG['REASONING_EFFORT'] ?? CFG['OPENAI_REASONING_EFFORT'] ?? $defaults['REASONING_EFFORT'];
        $config['AI_PRICES'] += $defaults['AI_PRICES'];
    }
    return $config;
}

function aiDefaults(): array {
    $config = aiConfig();
    $values = [
        'OPENAI_MODEL' => $config['OPENAI_MODEL'],
        'REASONING_EFFORT' => $config['REASONING_EFFORT'],
        'MAX_OUTPUT_TOKENS' => (string)min($config['MAX_OUTPUT_TOKENS'], $config['HARD_MAX_OUTPUT_TOKENS']),
        'CACHE_TTL_HOURS' => (string)$config['CACHE_TTL_HOURS'],
        'GLOBAL_CACHE' => filter_var($config['GLOBAL_CACHE'], FILTER_VALIDATE_BOOL) ? '1' : '0',
    ];
    foreach (AI_GROUPS as $group) {
        foreach (AI_FIELDS as $field) $values[$group.'_'.$field] = '';
    }
    return $values;
}

function aiSettings(): array {
    $values = aiDefaults();
    $rows = sql('SELECT s.* FROM ai_settings s JOIN
        (SELECT MAX(id) AS id FROM ai_settings GROUP BY setting_key) latest ON latest.id=s.id
        WHERE s.id>1 ORDER BY s.id DESC')->fetchAll();
    foreach ($rows as $row) {
        $key = $row['setting_key'];
        if (isset($values[$key])) $values[$key] = $row['setting_value'];
    }
    return ['values'=>$values, 'revision'=>$rows[0]['id'] ?? 1, 'last'=>$rows[0] ?? null];
}

function resolveAI(array $values, string $action, string $shape): array {
    $group = match ($action) {
        'create' => in_array($shape, ['lesson','series'], true) ? 'lesson' : 'assessment',
        'replace' => 'replace',
        'easier','harder','ell','special_needs','gifted' => 'differentiate',
        default => null,
    };
    foreach (AI_FIELDS as $key) {
        $override = $values[$group.'_'.$key] ?? '';
        if ($override !== '') $values[$key] = $override;
    }
    return [
        'model'=>$values['OPENAI_MODEL'],
        'reasoning_effort'=>$values['REASONING_EFFORT'],
        'max_completion_tokens'=>min((int)$values['MAX_OUTPUT_TOKENS'], (int)aiConfig()['HARD_MAX_OUTPUT_TOKENS'],in_array($shape,['email','comment'],true)?900:PHP_INT_MAX),
    ];
}

function validatedAISettings(array $input): array {
    $defaults = aiDefaults();
    if (array_diff_key($input, $defaults) || array_diff_key($defaults, $input)) {
        throw new InvalidArgumentException(t('Incomplete or unknown settings.', 'Faltan ajustes o hay campos desconocidos.'));
    }
    $cap = (int)aiConfig()['HARD_MAX_OUTPUT_TOKENS'];
    foreach (array_keys($defaults) as $key) {
        $value = $input[$key];
        $global = in_array($key, AI_FIELDS, true) || in_array($key, ['GLOBAL_CACHE','CACHE_TTL_HOURS'], true);
        if (is_string($value)) {
            $value = trim($value);
            $input[$key] = $value;
            if (!$global && $value === '') continue;
            $field = $global ? $key : explode('_', $key, 2)[1];
            $valid = match ($field) {
                'OPENAI_MODEL' => preg_match('~^(?!sk-)[a-zA-Z0-9][a-zA-Z0-9._:/-]{0,149}$~iD', $value),
                'REASONING_EFFORT' => in_array($value, AI_EFFORTS, true),
                'MAX_OUTPUT_TOKENS' => ctype_digit($value) && (int)$value>=128 && (int)$value<=$cap,
                'CACHE_TTL_HOURS' => ctype_digit($value) && (int)$value>=1 && (int)$value<=720,
                'GLOBAL_CACHE' => in_array($value, ['0','1'], true),
            };
            if ($valid) {
                if (in_array($field, ['MAX_OUTPUT_TOKENS','CACHE_TTL_HOURS'], true)) {
                    $input[$key] = (string)(int)$value;
                }
                continue;
            }
        }
        throw new InvalidArgumentException(t("Check the value for $key.", "Revisa el valor de $key."));
    }
    return $input;
}

function saveAISettings(array $actor, array $input, string $revision): void {
    $next = validatedAISettings($input);
    db()->beginTransaction();
    try {
        sql('SELECT id FROM ai_settings WHERE id=1 FOR UPDATE');
        $current = aiSettings();
        if ($revision !== (string)$current['revision']) {
            throw new InvalidArgumentException(t('Settings changed in another tab. Review the latest values below.',
                'Los ajustes cambiaron en otra pestaña. Revisa los valores actuales.'));
        }
        foreach ($current['values'] as $key=>$old) {
            if ($next[$key] === $old) continue;
            sql('INSERT INTO ai_settings (setting_key,setting_value,previous_value,changed_by,changed_email)
                VALUES (?,?,?,?,?)', [$key,$next[$key],$old,$actor['id'],$actor['email']]);
        }
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function estimatedUSD(string $model, int $input, int $output, int $cached, int $writes): ?float {
    if (!$input && !$output) return 0.0;
    $rates = aiConfig()['AI_PRICES'][$model] ?? null;
    if (!isset($rates['input'], $rates['output'])) return null;
    return (max(0,$input-$cached-$writes)*$rates['input'] + $cached*($rates['cached'] ?? $rates['input'])
        + $writes*($rates['write'] ?? $rates['input']) + $output*$rates['output']) / 1000000;
}

function addAIMetrics(array &$total, array $metrics): void {
    foreach ($metrics as $field=>$value) {
        // Missing rates make the entire dollar total unknown.
        $total[$field] = $value===null || $total[$field]===null ? null : $total[$field]+$value;
    }
}

// Aggregate once by UTC day. Rows without a cache lookup have a NULL cache_hit.
// Include paid retries and failed jobs in spend, even if no resource was saved.
function aiReport(): array {
    $empty = ['jobs'=>0, 'failed'=>0, 'input'=>0, 'output'=>0, 'hits'=>0, 'lookups'=>0, 'usd'=>0.0];
    $periods = [];
    foreach ([1,7,30] as $days) {
        $periods[$days] = ['total'=>$empty, 'groups'=>[]];
    }
    $rows = sql("SELECT DATEDIFF(UTC_DATE(),created_at) AS age, action_name, model, reasoning_effort, max_output_tokens,
        COUNT(*) AS jobs, SUM(status='failed') AS failed, SUM(input_tokens) AS tokens_in, SUM(output_tokens) AS tokens_out,
        SUM(cached_input_tokens) AS cached, SUM(cache_write_tokens) AS writes,
        SUM(cache_hit=1) AS hits, COUNT(cache_hit) AS lookups
        FROM generations WHERE created_at>=UTC_DATE()-INTERVAL 29 DAY AND status IN ('done','failed')
        GROUP BY age, action_name, model, reasoning_effort, max_output_tokens
        ORDER BY action_name, model, reasoning_effort, max_output_tokens");
    foreach ($rows as $row) {
        $input = (int)$row['tokens_in'];
        $output = (int)$row['tokens_out'];
        $metrics = [
            'jobs'=>(int)$row['jobs'], 'failed'=>(int)$row['failed'], 'input'=>$input, 'output'=>$output,
            'hits'=>(int)$row['hits'], 'lookups'=>(int)$row['lookups'],
            'usd'=>estimatedUSD($row['model'],$input,$output,(int)$row['cached'],(int)$row['writes']),
        ];
        $local = in_array($row['action_name'], ['easier','harder','ell','special_needs','gifted'], true) && !$input && !$output;
        $key = encode([$row['action_name'],$row['model'],$row['reasoning_effort'],$row['max_output_tokens'],$local]);
        foreach ([1,7,30] as $days) {
            if ($row['age'] >= $days) continue;
            $periods[$days]['groups'][$key] ??= $empty;
            addAIMetrics($periods[$days]['total'], $metrics);
            addAIMetrics($periods[$days]['groups'][$key], $metrics);
        }
    }
    return $periods;
}
