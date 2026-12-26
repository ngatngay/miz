<?php

function miz_mkdir(string $path, int $permission = 0700): void
{
    if (!is_dir($path)) {
        mkdir($path, $permission, true);
    }
}

function miz_get_tpl(string $name): string
{
    $file = '/miz/template/' . $name;

    if (is_file($file)) {
        return file_get_contents($file);
    }

    return '';
}

function miz_gen_tpl(string $name, array $data): string
{
    $content = miz_get_tpl($name);

    foreach ($data as $key => $value) {
        if (is_string($value) || is_numeric($value)) {
            $content = str_replace('{{ $' . $key . ' }}', $value, $content);
        }
    }

    return $content;
}

function miz_tpl_replace_block(string $content, string $name, string $replace): string
{
    $pattern = '/(#' . preg_quote($name, '/') . '_start)(.*?)(#' . preg_quote($name, '/') . '_end)/s';
    return preg_replace($pattern, "$1\n" . $replace . "\n$3", $content);
}
