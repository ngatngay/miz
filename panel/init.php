<?php

set_time_limit(300);

if (!is_file('/miz-data/.passwd') || !filesize('/miz-data/.passwd')) {
    exit('Please run miz-passwd.');
}

if (!is_file('/miz-data/.passwd-mysql') || !filesize('/miz-data/.passwd-mysql')) {
    exit('Please run miz-passwd-mysql.');
}

require '/miz/miz.php';

define('SITE_HEADER', __DIR__ . '/header.php');
define('SITE_FOOTER', __DIR__ . '/footer.php');

function t_success($msg) {
    echo '<div class="alert alert-success">';
    echo $msg;
    echo '</div>';
}
