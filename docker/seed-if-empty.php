<?php

/**
 * Seeds the demo data only when the database is still empty, so restarting the
 * container does not duplicate the sample customers and orders.
 */
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Works from the repository (docker/..) and from /usr/local/bin inside the image.
$base = is_file(__DIR__.'/../vendor/autoload.php') ? dirname(__DIR__) : getcwd();

require $base.'/vendor/autoload.php';

$app = require $base.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::table('customers')->count() === 0) {
    Artisan::call('db:seed', ['--force' => true]);
    echo Artisan::output();
}
