<?php
if (PHP_SAPI!=='cli-server' || !preg_match('/^chalkraft_test_[0-9a-f]{16}$/D',getenv('TEST_DB')?:'')) exit;
return array_replace(require dirname(__DIR__).'/scripts/dev-runtime.php',[
    'DB_NAME'=>getenv('TEST_DB'),
    'BASE_URL'=>'http://127.0.0.1:'.(int)getenv('TEST_PORT'),
    'OPENAI_API_KEY'=>'local-fixture',
    'OPENAI_BASE_URL'=>'http://127.0.0.1:'.(int)getenv('TEST_PROVIDER'),
    'STUDIO_IMAGE_MODEL'=>'fixture-image','STUDIO_SPEECH_MODEL'=>'fixture-speech',
    'GLOBAL_CACHE'=>false
]);
