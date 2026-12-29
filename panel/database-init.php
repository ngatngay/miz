<?php

define('ACCESS', true);
require __DIR__ . '/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
    exit('Yêu cầu không hợp lệ.');
}
