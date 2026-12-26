<?php

define('ACCESS', true);
require __DIR__ . '/system/init.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0 || (string) $id !== $_GET['id']) {
    exit('ID không hợp lệ.');
}

require __DIR__ . '/system/cron-form.php';
