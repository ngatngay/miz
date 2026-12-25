<?php

defined('ACCESS') or exit('Not access');

@ini_set('display_errors', true);
@ini_set('memory_limit', '256M');
@ini_set('max_execution_time', 3600);

error_reporting(-1);


// Kiểm tra user root

if (php_sapi_name() === 'cli') {
    @ini_set('display_errors', 'Off');
    @ini_set('log_errors', 'On');

    $is_root = false;

    if (function_exists('posix_geteuid')) {
        $is_root = posix_geteuid() === 0;
    } else {
        $user = getenv('USER') ?: getenv('USERNAME');
        $is_root = ($user === 'root');
    }

    if (!$is_root) {
        exit("Chỉ user root mới được phép chạy.\n");
    }
}


// LOAD LIBRARY

require __DIR__ . '/library/functions.php';

foreach (glob(__DIR__ . '/library/*.class.php') as $file) {
    require $file;
}


// INIT DATABASE

$DB = new PDO('sqlite:/miz-data/data.db', options: [
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$DB->exec("CREATE TABLE IF NOT EXISTS `domains` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `domains` TEXT NOT NULL DEFAULT '',
    `status` TEXT NOT NULL DEFAULT 'on',
    `mode` TEXT NOT NULL,
    `data` TEXT NOT NULL,
    `date_created` INTEGER NOT NULL,
    `date_updated` INTEGER NOT NULL
)");

$DB->exec("CREATE TABLE IF NOT EXISTS `settings` (
    `key` TEXT NOT NULL PRIMARY KEY,
    `value` TEXT NOT NULL
)");

$DB->exec("CREATE TABLE IF NOT EXISTS `crons` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user` TEXT NOT NULL DEFAULT 'www',
    `expression` TEXT NOT NULL,
    `cmd` TEXT NOT NULL,
    `desc` TEXT NOT NULL DEFAULT ''
)");

$DB->exec("CREATE TABLE IF NOT EXISTS `ftps` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user` TEXT NOT NULL UNIQUE,
    `password` TEXT NOT NULL,
    `path` TEXT NOT NULL DEFAULT ''
)");
