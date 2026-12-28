<?php
declare(strict_types=1);

const PLAN_ANNUAL_CENTS = ['free'=>0, 'pro'=>5900, 'max'=>11900];

function billingSettings(): array {
    $settings = CFG['PADDLE'] ?? [];
    if (empty($settings['sandbox'])) {
        $settings['pro']['annual'] = 'pri_01massn87v3p85f8nc8kw67sqg';
        $settings['max']['annual'] = 'pri_01massmdbtt1hxmqew9n7snqda';
    }
    return $settings;
}

function billingReady(array $settings): bool {
    if (empty($settings['enabled']) || empty($settings['key']) || empty($settings['secret']) || empty($settings['token'])) return false;
    $ids = [];
    foreach (['pro','max'] as $plan) {
        foreach (['monthly','annual'] as $period) {
            $ids[] = $settings[$plan][$period] ?? '';
        }
    }
    return count(array_unique($ids)) === 4 && count(preg_grep('/^pri_[a-z0-9]{26}$/D', $ids)) === 4;
}

function paddleRequest(string $path, array $body): array {
    $settings = billingSettings();
    $host = !empty($settings['sandbox']) ? 'https://sandbox-api.paddle.com' : 'https://api.paddle.com';
    $handle = curl_init($host.$path);
    curl_setopt_array($handle, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$settings['key'], 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5
    ]);
    $response = curl_exec($handle);
    if (curl_getinfo($handle, CURLINFO_HTTP_CODE) < 200 || curl_getinfo($handle, CURLINFO_HTTP_CODE) >= 300) throw new RuntimeException('Paddle request failed');
    return json_decode($response,true,64,JSON_THROW_ON_ERROR)['data'];
}

function paddle_webhook_signature(string $raw, string $header, string $secret, int $now, int $tolerance = 300): bool {
    $time = null;
    $signatures = [];
    foreach (explode(';', $header) as $part) {
        [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($key === 'ts' && ctype_digit($value)) $time = $value;
        if ($key === 'h1' && $value !== '') $signatures[] = $value;
    }
    if ($time === null || $signatures === [] || abs($now - (int)$time) > $tolerance) return false;
    $expected = hash_hmac('sha256', $time.':'.$raw, $secret);
    foreach ($signatures as $signature) if (hash_equals($expected, $signature)) return true;
    return false;
}

function billingSchema(): void {
    sql("CREATE TABLE IF NOT EXISTS planea_subscriptions (
        user_id BIGINT UNSIGNED PRIMARY KEY REFERENCES users(id),
        reference CHAR(48) NOT NULL UNIQUE,
        subscription_id VARCHAR(64) UNIQUE,
        customer_id VARCHAR(64),
        last_event VARCHAR(40),
        pending_until DATETIME
    ) ENGINE=InnoDB");
}

function billingWebhook(array $settings): never {
    $raw = file_get_contents('php://input');
    if (empty($settings['secret']) || !paddle_webhook_signature($raw,$_SERVER['HTTP_PADDLE_SIGNATURE']??'', $settings['secret'],time())) {
        http_response_code(403);
        exit;
    }
    $event = json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    $data = $event['data'];
    $reference = $data['custom_data']['planea_reference'] ?? '';
    if (!str_starts_with($event['event_type'],'subscription.') || !preg_match('/^[a-f0-9]{48}$/D',$reference)) exit;
    $plan = 'free';
    if ($data['status']==='active') {
        $price = $data['items'][0]['price']['id'] ?? '';
        foreach (['pro','max'] as $code) {
            if ($price && in_array($price,$settings[$code]??[],true)) $plan = $code;
        }
        if ($plan==='free' || count($data['items'])!==1) {http_response_code(422);exit;}
    }
    billingSchema();
    db()->beginTransaction();
    $row = sql('SELECT * FROM planea_subscriptions WHERE reference=? FOR UPDATE',[$reference])->fetch();
    $stamp = (new DateTimeImmutable($event['occurred_at']))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    if ($row && (!$row['subscription_id'] || $row['subscription_id']===$data['id']) && $stamp > (string)$row['last_event']) {
        $user = account((int)$row['user_id'],true);
        if ($user && ($row['subscription_id'] || $user['plan']==='free')) {
            sql('UPDATE users SET plan=? WHERE id=?',[$plan,$user['id']]);
            sql('UPDATE planea_subscriptions SET subscription_id=?, customer_id=?, last_event=?, pending_until=NULL WHERE reference=?',
                [$data['id'],$data['customer_id'],$stamp,$reference]);
            if ($data['status']==='canceled') sql('DELETE FROM planea_subscriptions WHERE reference=?',[$reference]);
        }
    }
    db()->commit();
    exit;
}

function billingRoute(array|false $user): never {
    $settings = billingSettings();
    if (!billingReady($settings) || !$user || !csrfValid() || $_SERVER['REQUEST_METHOD']!=='POST') {
        http_response_code(403);
        exit;
    }
    billingSchema();
    $id = $user['id'];
    db()->beginTransaction();
    $current = account((int)$id,true);
    $row = sql('SELECT * FROM planea_subscriptions WHERE user_id=?',[$id])->fetch();
    if (!empty($row['subscription_id'])) {
        db()->commit();
        $portal = paddleRequest('/customers/'.$row['customer_id'].'/portal-sessions',['subscription_ids'=>[$row['subscription_id']]]);
        if (!preg_match('~^https://[a-z0-9.-]+\.paddle\.com/~D',$portal['urls']['general']['overview']??'')) {
            throw new RuntimeException('Invalid portal URL');
        }
        header('Location: '.$portal['urls']['general']['overview'],true,303);
        exit;
    }
    $code = $_POST['plan'] ?? '';
    $period = $_POST['period'] ?? '';
    if ($current['plan']!=='free' || !in_array($code,['pro','max'],true) || !in_array($period,['annual','monthly'],true)
        || ($row['pending_until']??'')>gmdate('Y-m-d H:i:s')) {
        db()->rollBack();
        go('upgrade');
    }
    $reference = bin2hex(random_bytes(24));
    sql('INSERT INTO planea_subscriptions(user_id,reference,pending_until) VALUES (?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE))
        ON DUPLICATE KEY UPDATE reference=VALUES(reference), pending_until=VALUES(pending_until)',[$id,$reference]);
    db()->commit();
    try {
        $transaction = paddleRequest('/transactions',[
            'items'=>[['price_id'=>$settings[$code][$period],'quantity'=>1]],
            'custom_data'=>['planea_reference'=>$reference],
            'checkout'=>['url'=>url('upgrade')]
        ]);
        $expected = $period==='annual' ? PLAN_ANNUAL_CENTS[$code] : (int)round(100*sql('SELECT price FROM plans WHERE code=?',[$code])->fetchColumn());
        $price = $transaction['items'][0]['price'] ?? [];
        if (($price['id']??'')!==$settings[$code][$period] || ($price['unit_price']['currency_code']??'')!=='USD'
            || (int)($price['unit_price']['amount']??0)!==$expected
            || ($price['billing_cycle']['interval']??'')!==($period==='annual'?'year':'month')
            || ($price['billing_cycle']['frequency']??0)!==1) {
            throw new RuntimeException('Unexpected Paddle price');
        }
    } catch (Throwable $error) {
        sql('DELETE FROM planea_subscriptions WHERE reference=? AND subscription_id IS NULL',[$reference]);
        throw $error;
    }
    header("Content-Security-Policy: default-src 'none'; script-src 'self' https://cdn.paddle.com; frame-src https://*.paddle.com; connect-src https://*.paddle.com; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'");
    ?>
    <!doctype html><meta charset="utf-8"><title>Planea tu Clase · Paddle</title>
    <a href="<?=e(url('upgrade'))?>"><?=t('Back to plans','Volver a planes')?></a>
    <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
    <script src="<?=e(url('assets/paddle.js'))?>" data-token="<?=e($settings['token'])?>" data-mode="<?=empty($settings['sandbox'])?'live':'sandbox'?>" data-transaction="<?=e($transaction['id'])?>" data-return="<?=e(url('upgrade'))?>"></script>
    <?php exit;
}
