<?php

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

function tpl_get(string $name): string
{
    $file = '/miz/template/' . $name;

    if (is_file($file)) {
        return file_get_contents($file);
    }

    return '';
}

function tpl_gen(string $name, array $data): string
{
    $content = tpl_get($name);

    foreach ($data as $key => $value) {
        if (is_string($value) || is_numeric($value)) {
            $content = str_replace('{{ $' . $key . ' }}', $value, $content);
        }
    }

    return $content;
}

function tpl_replace_block(string $content, string $name, string $replace): string
{
    $pattern = '/(#' . preg_quote($name, '/') . '_start)(.*?)(#' . preg_quote($name, '/') . '_end)/s';
    return preg_replace($pattern, "$1\n" . $replace . "\n$3", $content);
}

function setting_get_keepalive(): int
{
    global $DB;

    $value = $DB->query(
        "SELECT `value` FROM `settings` WHERE `key` = 'http_keepalive'"
    )->fetchColumn();

    return $value === false ? 60 : (int) $value;
}

function setting_set_keepalive(int $http_keepalive): void
{
    global $DB;

    $DB->prepare(
        "INSERT INTO `settings` (`key`, `value`) VALUES ('http_keepalive', ?)
         ON CONFLICT (`key`) DO UPDATE SET `value` = excluded.`value`"
    )->execute([$http_keepalive]);
}

// 0: không có yêu cầu, 1: chờ cập nhật, 2: đang cập nhật.
function setting_get_update(string $name): int
{
    global $DB;

    $stmt = $DB->prepare('SELECT `value` FROM `settings` WHERE `key` = ?');
    $stmt->execute(['update_' . $name]);

    return (int) $stmt->fetchColumn();
}

function setting_has_update(string $name): bool
{
    return setting_get_update($name) !== 0;
}

function setting_set_update(string $name, bool $update): bool
{
    global $DB;

    return $DB->prepare(
        'INSERT INTO `settings` (`key`, `value`) VALUES (?, ?)
         ON CONFLICT (`key`) DO UPDATE SET `value` = excluded.`value`'
    )->execute(['update_' . $name, (int) $update]);
}

function setting_has_update_error(string $name): bool
{
    return setting_has_update('error_' . $name);
}

function setting_set_update_error(string $name, bool $error): bool
{
    return setting_set_update('error_' . $name, $error);
}

function setting_start_update(string $name): bool
{
    global $DB;

    if (setting_get_update($name) !== 1) {
        return false;
    }

    $stmt = $DB->prepare("UPDATE `settings` SET `value` = '2' WHERE `key` = ? AND `value` = '1'");

    return $stmt->execute(['update_' . $name]) && $stmt->rowCount() === 1;
}

function setting_finish_update(string $name, bool $error): bool
{
    global $DB;

    if (!$DB->beginTransaction()) {
        return false;
    }

    // Giữ yêu cầu mới nếu panel đã đặt lại cờ về 1 trong lúc cập nhật.
    $stmt = $DB->prepare("UPDATE `settings` SET `value` = '0' WHERE `key` = ? AND `value` = '2'");
    $ok = $stmt->execute(['update_' . $name]);
    if ($ok && $stmt->rowCount() === 1) {
        $ok = setting_set_update_error($name, $error);
    }

    if ($ok && $DB->commit()) {
        return true;
    }

    if ($DB->inTransaction()) {
        $DB->rollBack();
    }

    return false;
}
