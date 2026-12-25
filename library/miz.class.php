<?php

class miz
{
    public static function get_sys_cpu()
    {
        $cpu_info = shell_exec("nproc"); // Lấy số lượng CPU core
        return (int)$cpu_info;
    }

    public static function mkdir(string $path, int $permission = 0700): void
    {
        if (!is_dir($path)) {
            mkdir($path, $permission, true);
        }
    }

    public static function get_tpl(string $name): string
    {
        $file = '/miz/template/' . $name;

        if (is_file($file)) {
            return file_get_contents($file);
        }

        return '';
    }

    public static function gen_tpl(string $name, array $data): string
    {
        $content = self::get_tpl($name);

        foreach ($data as $key => $value) {
            if (is_string($value) || is_numeric($value)) {
                $content = str_replace('{{ $' . $key . ' }}', $value, $content);
            }
        }

        return $content;
    }

    public static function tpl_replace_block(string $content, string $name, string $replace): string
    {
        $pattern = '/(#' . preg_quote($name, '/') . '_start)(.*?)(#' . preg_quote($name, '/') . '_end)/s';
        return preg_replace($pattern, "$1\n" . $replace . "\n$3", $content);
    }
}
