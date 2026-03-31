<?php

namespace Brstoker\PeVersionReader\Support;

class Shell
{

    public static function isWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    /**
     * Проверяет наличие бинаря в системе.
     */
    public static function commandExists(string $command): bool
    {
        $check = self::isWindows()
            ? 'where ' . escapeshellarg($command) . ' > NUL 2>&1'
            : 'which ' . escapeshellarg($command) . ' > /dev/null 2>&1';

        exec($check, $output, $code);

        return $code === 0;
    }

    /**
     * Выполняет команду и возвращает вывод.
     * Подавляет stderr кросс-платформенно.
     */
    public static function run(string $command): ?string
    {
        $redirect = self::isWindows() ? ' 2> NUL' : ' 2>/dev/null';

        return shell_exec($command . $redirect);
    }

    /**
     * Проверяет, является ли путь вложенным (содержит слэш любого типа).
     */
    public static function isNested(string $path): bool
    {
        return str_contains($path, '/') || str_contains($path, '\\');
    }

}