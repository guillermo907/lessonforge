<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli' || !getenv('CHALKRAFT_DEV_SOCKET')) exit(1);
function t(string $en, string $es): string { return $en; }
$config=require __DIR__.'/dev-runtime.php';
$db=new PDO('mysql:host='.$config['DB_HOST'].';dbname='.$config['DB_NAME'].';charset=utf8mb4','root','',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION
]);
$email='admin@chalkraft.test';
$stmt=$db->prepare('INSERT IGNORE INTO users(email,password_hash,role,plan) VALUES(?,?,?,?)');
$stmt->execute([$email,password_hash('ChalkraftLocal2026!',PASSWORD_DEFAULT),'master_admin','max']);
$fresh=$stmt->rowCount()>0;
$stmt=$db->prepare('SELECT id FROM users WHERE email=?');
$stmt->execute([$email]);
$id=(int)$stmt->fetchColumn();

require_once __DIR__.'/dev-provider.php';
$catalog=exampleCatalog();
foreach(['en','es'] as $language) {
    $base=['language'=>$language,'subject'=>'Science','grade'=>'Grade 3','topic'=>$language==='es'?'Ciclo del agua':'Water cycle',
        'source'=>'','objective'=>'','resource_theme'=>'lagoon','resource_font'=>'modern'];
    foreach(['series','worksheet','quiz','email','comment'] as $type) {
        $brief=brief($base+['type'=>$type,'unit_count'=>3,'slide_count'=>3,'question_count'=>$type==='quiz'?11:5,
            'quiz_types'=>QUIZ_KINDS,'template'=>$type==='worksheet'?'reading_comprehension':'mixed']);
        $data=match($type){
            'series'=>fixtureWaterSeries(fixtureContent($brief),$brief),
            'worksheet'=>fixtureWorksheet(fixtureContent($brief),$brief,'water'),
            'quiz'=>convertTypedQuiz(typedFixtureQuiz(fixtureContent($brief),$brief),typedQuizSchema($brief,choiceCount($brief['grade']))),
            default=>privateWaterSample($type,$language)
        };
        $data=sampleDocumentDesign($data,$brief,$type!=='quiz');
        if (!wellFormed($data,$type)) throw new RuntimeException('Invalid local example: '.$language.'/'.$type);
        $catalog[$language.'/local-'.$type]=['title'=>$data['title'],'brief'=>$brief,'content'=>$data];
    }
}
// Keep per-user markers in the isolated development database. Upgraded examples
// are added once alongside any old or teacher-edited versions.
$db->exec('CREATE TABLE IF NOT EXISTS dev_seeded_examples (
    user_id BIGINT UNSIGNED NOT NULL, sample_key VARCHAR(120) NOT NULL,
    PRIMARY KEY(user_id,sample_key), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$mark=$db->prepare('INSERT IGNORE INTO dev_seeded_examples(user_id,sample_key) VALUES(?,?)');
$insert=$db->prepare('INSERT INTO resources(user_id,title,brief,content) VALUES(?,?,?,?)');
$db->beginTransaction();
try {
    foreach ($catalog as $key=>$entry) {
        $mark->execute([$id,'studio-v1/'.$key]);
        if (!$mark->rowCount()) continue;
        if (!$fresh && isset(baseExampleCatalog()[$key])) {
            $entry['title'].=$entry['brief']['language']==='es'?' · Ejemplo del editor':' · Studio example';
            $entry['content']['title']=$entry['title'];
        }
        $insert->execute([$id,$entry['title'],encode($entry['brief']),encode($entry['content'])]);
    }
    $db->commit();
} catch(Throwable $error) {
    $db->rollBack();
    throw $error;
}
