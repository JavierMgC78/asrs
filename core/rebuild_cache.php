<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

require __DIR__ . '/Autoloader.php';

use Asrs\Core\Autoloader;
use Asrs\Core\CacheGenerator;
use Asrs\Core\ErrorLogger;

Autoloader::register();
ErrorLogger::register();

$table = $argv[1] ?? 'asrs_routes';
$data = CacheGenerator::refreshCache($table);

fwrite(STDOUT, sprintf("Caché '%s' regenerada correctamente (%d registros).\n", $table, count($data)));
