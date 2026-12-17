<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);
$corePath = $rootPath . '/core';

require $corePath . '/Autoloader.php';

use Asrs\Core\Autoloader;
use Asrs\Core\ErrorLogger;
use Asrs\Core\Router;

Autoloader::register();
ErrorLogger::register();

$router = new Router();
$router->dispatch();
