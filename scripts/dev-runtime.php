<?php
// Used only by the local development runner.
$fixture=getenv('CHALKRAFT_DEV_FIXTURE_URL') ?: '';
$live=getenv('CHALKRAFT_DEV_AI')==='live';
return array_replace(require dirname(__DIR__).'/config/runtime.example.php', [
    'BASE_URL'=>'http://127.0.0.1:8787',
    'DB_HOST'=>'localhost;unix_socket='.getenv('CHALKRAFT_DEV_SOCKET'),
    'DB_NAME'=>'chalkraft_dev',
    'DB_USER'=>'root',
    'DB_PASSWORD'=>'',
    'OPENAI_API_KEY'=>$fixture?'local-fixture':($live?(getenv('CHALKRAFT_DEV_OPENAI_KEY') ?: ''):''),
    'OPENAI_BASE_URL'=>$fixture?:'https://api.openai.com/v1',
    'DEV_AI_REPLAY'=>(bool)$fixture,
    'GLOBAL_CACHE'=>!$fixture,
    'STUDIO_IMAGE_MODEL'=>$fixture?'fixture-image':'',
    'STUDIO_SPEECH_MODEL'=>$fixture?'fixture-speech':'',
]);
