<?php

function setting_get_keepalive(): int
{
    global $DB;

    $value = $DB->query(
        "SELECT `value` FROM `settings` WHERE `key` = 'http_keepalive'"
    )->fetchColumn();

    return $value === false ? 60 : (int) $value;
}

function dump(...$vars)
{
    var_dump(...$vars);
}

function dd(...$vars)
{
    dump(...$vars);
    exit;
}

function e($str)
{
    return htmlspecialchars((string) $str);
}

function str_replace_file($find, $replace, $file)
{
    // Check if file exists and is readable
    if (!file_exists($file) || !is_readable($file)) {
        return false;
    }

    // Read file contents
    $content = file_get_contents($file);
    if ($content === false) {
        return false;
    }

    // Replace text
    $content = str_replace($find, $replace, $content);

    // Write back to file
    if (!is_writable($file)) {
        return false;
    }

    return file_put_contents($file, $content) !== false;
}
