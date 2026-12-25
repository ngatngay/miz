<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

umask(0077);
$DB = new PDO('sqlite:/miz-data/data.db');
$DB->beginTransaction();
$DB->exec(file_get_contents(__DIR__ . '/schema.sql'));
$DB->commit();
