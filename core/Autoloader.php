<?php

declare(strict_types=1);

namespace Asrs\Core;

final class Autoloader
{
    public static function register(): void
    {
        spl_autoload_register(static function (string $class): void {
            $rootDir = dirname(__DIR__);

            // Mapeo explícito: Prefijo del namespace => Carpeta física exacta
            $map = [
                'Asrs\\Core\\'     => $rootDir . '/core/',
                'Apps\\AppChild\\' => $rootDir . '/apps/appChild/',
                'Apps\\Asrs\\'     => $rootDir . '/apps/asrs/',
            ];

            foreach ($map as $prefix => $baseDir) {
                $len = strlen($prefix);

                if (strncmp($prefix, $class, $len) !== 0) {
                    continue;
                }

                $relativeClass = substr($class, $len);
                $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

                if (is_file($file)) {
                    require $file;
                }

                return;
            }
        });
    }
}
