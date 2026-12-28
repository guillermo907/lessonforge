<?php
declare(strict_types=1);

// Check once per request, before any transaction. Existing installations upgrade on first use.
function planningTables(): void {
    static $ready=false;
    if ($ready) return;
    try {
        sql('SELECT 1 FROM plan_versions, plan_usage, plan_templates, paid_generations LIMIT 0');
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1]??0)!==1146) throw $error;
        sql('CREATE TABLE IF NOT EXISTS paid_generations (
            generation_id BIGINT UNSIGNED PRIMARY KEY,
            FOREIGN KEY(generation_id) REFERENCES generations(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        sql('CREATE TABLE IF NOT EXISTS plan_versions (
            resource_id BIGINT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL,
            content MEDIUMTEXT NOT NULL, saved_at DATETIME NOT NULL,
            PRIMARY KEY(resource_id,version),
            FOREIGN KEY(resource_id) REFERENCES resources(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        sql('CREATE TABLE IF NOT EXISTS plan_usage (
            visitor CHAR(64) NOT NULL, day DATE NOT NULL, event VARCHAR(16) NOT NULL,
            PRIMARY KEY(day,event,visitor), INDEX returning_visitors(visitor,day)
        ) ENGINE=InnoDB');
        sql('CREATE TABLE IF NOT EXISTS plan_templates (
            user_id BIGINT UNSIGNED PRIMARY KEY, document MEDIUMBLOB NOT NULL,
            FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
    }
    $ready=true;
}

function planEvent(string $event): void {
    global $user;
    $identity=$user?'account:'.$user['id']:'guest:'.($_COOKIE['forge_device']??'');
    if ($identity==='guest:') return;
    try {
        planningTables();
        sql('INSERT IGNORE INTO plan_usage VALUES (?,UTC_DATE(),?)',[hash('sha256',BASE.$identity),$event]);
    } catch (PDOException $error) {
        error_log('Planea: usage measurement unavailable');
    }
}

function planReport(): void {
    planningTables();
    $rows=sql("SELECT event,COUNT(DISTINCT visitor) FROM plan_usage WHERE day>=UTC_DATE()-INTERVAL 29 DAY GROUP BY event")->fetchAll(PDO::FETCH_KEY_PAIR);
    $cohort=sql("SELECT COUNT(*) total, COUNT(CASE WHEN EXISTS (
        SELECT 1 FROM plan_usage r WHERE r.visitor=c.visitor AND r.event='visit'
        AND r.day BETWEEN c.first_day+INTERVAL 7 DAY AND c.first_day+INTERVAL 13 DAY
    ) THEN 1 END) returned FROM (
        SELECT visitor, MIN(day) first_day FROM plan_usage WHERE event='start'
        GROUP BY visitor HAVING first_day BETWEEN UTC_DATE()-INTERVAL 42 DAY AND UTC_DATE()-INTERVAL 13 DAY
    ) c")->fetch();
    echo '<section class="panel"><h2>',t('Unique visitors · last 30 days','Visitantes únicos · últimos 30 días'),'</h2><dl>';
    foreach (['start'=>t('Started a draft','Empezaron un borrador'),'created'=>t('Generated','Generaron un recurso'),
        'saved'=>t('Saved','Guardaron un recurso'),'export'=>t('Requested export','Solicitaron una exportación')] as $key=>$label) {
        echo '<dt>',$label,'</dt><dd>',(int)($rows[$key]??0),'</dd>';
    }
    echo '</dl><p>',t('Returned on days 7–13 after starting (completed cohorts): ','Volvieron entre los días 7 y 13 tras empezar (cohortes completas): '),
        (int)$cohort['returned'],' / ',(int)$cohort['total'],'</p></section>';
}

function nextLesson(int $id,int $uid): ?array {
    $row=resourceRow($id,$uid);
    if (!$row) return null;
    $brief=json_decode($row['brief'],true);
    if (!in_array($brief['type'],['series','lesson'],true)) return null;
    $lessons=json_decode($row['content'],true)['lessons'];
    $last=end($lessons);
    $goal=trim($brief['objective']??'') ?: implode(' ', $last['objectives']);
    return ['id'=>$id,'title'=>$last['title'],'grade'=>gradeLabel($brief['grade']),
        'subject'=>subjectName($brief['subject']),'language'=>$brief['language'],
        'duration'=>$brief['duration']??45,'objective'=>mb_substr($goal,0,800)];
}

function hasPlanTemplate(int $uid): bool {
    planningTables();
    return (bool)sql('SELECT 1 FROM plan_templates WHERE user_id=?',[$uid])->fetchColumn();
}
