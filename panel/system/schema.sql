-- Miz | /miz-data/data.db
-- Each hostname in domains.domains is enclosed by LF characters.
-- domains.data holds the remaining site settings as a JSON object.

CREATE TABLE IF NOT EXISTS `domains` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `domains` TEXT NOT NULL DEFAULT '',
    `status` TEXT NOT NULL DEFAULT 'on',
    `mode` TEXT NOT NULL,
    `data` TEXT NOT NULL,
    `date_created` INTEGER NOT NULL,
    `date_updated` INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS `settings` (
    `key` TEXT NOT NULL PRIMARY KEY,
    `value` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `crons` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user` TEXT NOT NULL DEFAULT 'www',
    `expression` TEXT NOT NULL,
    `cmd` TEXT NOT NULL,
    `desc` TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS `ftps` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user` TEXT NOT NULL UNIQUE,
    `password` TEXT NOT NULL,
    `path` TEXT NOT NULL DEFAULT ''
);
