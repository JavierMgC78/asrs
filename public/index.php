<?php

declare(strict_types=1);


$rootPath = dirname(__DIR__);
echo 'rootPath <br>';
echo $rootPath;
$corePath = $rootPath . '/core';
echo '<br> corePath <br>';
echo $corePath;


require $corePath . '/Autoloader.php';

use Asrs\Core\Autoloader;
use Asrs\Core\Config;
use Asrs\Core\Connection;
use Asrs\Core\CacheGenerator;


Autoloader::register();

CacheGenerator::cacheHandler('asrs_routes');

echo "<h1>Etiqueta prueba de index</h1>";