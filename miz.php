<?php

defined('ACCESS') or exit('Not access');

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '0');
ini_set('memory_limit', '-1');

if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) {
    echo "Chỉ user root mới được phép chạy.\n";
    exit(1);
}

// LOAD LIBRARY

foreach (glob(__DIR__ . '/library/*.php') as $file) {
    require $file;
}


// INIT DATABASE

$DB = new PDO('sqlite:/miz-data/data.db', options: [
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT,
]);
$DB->exec('PRAGMA journal_mode = WAL');
$DB->exec('PRAGMA foreign_keys = ON');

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

$DB->exec("CREATE TABLE IF NOT EXISTS `database_users` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user` TEXT NOT NULL UNIQUE CHECK (`user` GLOB 'db_?*'),
    `password` TEXT NOT NULL
)");

$DB->exec("CREATE TABLE IF NOT EXISTS `databases` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `name` TEXT NOT NULL UNIQUE CHECK (`name` GLOB 'db_?*')
)");

$DB->exec("CREATE TABLE IF NOT EXISTS `database_grants` (
    `user_id` INTEGER NOT NULL REFERENCES `database_users` (`id`) ON DELETE CASCADE,
    `database_id` INTEGER NOT NULL REFERENCES `databases` (`id`) ON DELETE CASCADE,
    PRIMARY KEY (`user_id`, `database_id`)
)");

$DB->exec("CREATE INDEX IF NOT EXISTS `database_grants_database_id` ON `database_grants` (`database_id`)");

$DB->exec("CREATE TABLE IF NOT EXISTS `database_remotes` (
    `host` TEXT PRIMARY KEY NOT NULL,
    `note` TEXT NOT NULL DEFAULT ''
)");
