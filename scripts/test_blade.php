<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

putenv('APP_KEY=base64:dGVzdGtleWZvcnRlc3Rpbmd0ZXN0a2V5Zm9ydGVzdGluZw==');

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $view = $app->make('view');
    $html = $view->make('public.home')->render();
    echo 'SUCCESS: Template compiled OK ('.strlen($html).' bytes)'.PHP_EOL;
} catch (Throwable $exception) {
    echo 'ERROR: '.$exception->getMessage().PHP_EOL;
    exit(1);
}
