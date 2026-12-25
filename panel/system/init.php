<?php

require '/miz/miz.php';

define('SITE_HEADER', __DIR__ . '/header.php');
define('SITE_FOOTER', __DIR__ . '/footer.php');

function panel_item_id(): ?int
{
    $id = $_GET['id'] ?? $_POST['id'] ?? null;
    if ($id === null) {
        return null;
    }

    if (!is_string($id) || (string) (int) $id !== $id || (int) $id < 1) {
        exit('ID không hợp lệ.');
    }

    return (int) $id;
}

function t_success($msg) {
    echo '<div class="alert alert-success">';
    echo $msg;
    echo '</div>';
}

function run_miz_bin(string $script, array $args = []): bool
{
    $cmd = '/miz/bin/' . $script;
    foreach ($args as $arg) {
        $cmd .= ' ' . escapeshellarg((string) $arg);
    }

    passthru($cmd, $exit_code);
    return $exit_code === 0;
}

function run_miz_bin_from_web(string $script, array $args = [], ?string &$std_output = null): bool
{
    $cmd = '/miz/bin/' . $script;
    foreach ($args as $arg) {
        $cmd .= ' ' . escapeshellarg((string) $arg);
    }

    $lines = [];
    exec($cmd . ' 2>&1', $lines, $exit_code);
    $std_output = implode("\n", $lines);

    return $exit_code === 0;
}
