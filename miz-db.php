<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$DB = new PDO('sqlite:/miz-data/data.db');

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
