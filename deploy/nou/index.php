<?php

/*
 * Front controller for the copy at https://kazinst.md/nou.
 * Web root: ~/public_html/nou (this file). Application: ~/kazinst-nou (outside the web root).
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$base = dirname(__DIR__, 2).'/kazinst-nou';

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
