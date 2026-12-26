<?php

set_time_limit(300);

require '/miz/miz.php';

define('SITE_HEADER', __DIR__ . '/header.php');
define('SITE_FOOTER', __DIR__ . '/footer.php');

function t_success($msg) {
    echo '<div class="alert alert-success">';
    echo $msg;
    echo '</div>';
}
