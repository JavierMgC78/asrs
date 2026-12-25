<?php

declare(strict_types=1);

namespace Asrs\Core;

use RuntimeException;

/**
 * Enrutador principal del sistema ASRS (Axe Secure Router System).
 *
 * Normaliza la URI entrante, consulta el mapa compilado en core/caches/asrs_routes.php,
 * aplica la política de zonas (Pública is_public = 1 / Privada is_public = 0)
 * y delega el renderizado final en LoadView.
 */
final class Router
{
    private const ROUTES_CACHE_FILE = __DIR__ . DIRECTORY_SEPARATOR . 'caches' . DIRECTORY_SEPARATOR . 'asrs_routes.php';

    private LoadView $loadView;

    public function __construct(?LoadView $loadView = null)
    {
        $this->loadView = $loadView ?? new LoadView();
    }

    /**
     * Intercepta y despacha la petición actual (o una URI explícita en pruebas).
     */
    public function dispatch(?string $requestUri = null): void
    {
        $normalizedUri = $this->normalizeUri($requestUri ?? $this->extractRequestUri());

        ErrorLogger::setContext([
            'component' => 'Router',
            'uri' => $normalizedUri,
        ]);

        $routes = $this->loadCachedRoutes();
        $route = $routes[$normalizedUri] ?? null;

        if (!is_array($route) || (int) ($route['status'] ?? 0) !== 1) {
            $this->dispatchNotFound();
            return;
        }

        $isPublic = (int) ($route['is_public'] ?? 0);

        if ($isPublic === 0) {
            $this->handlePrivateZone($route);
            return;
        }

        if ($isPublic !== 1) {
            $this->dispatchNotFound();
            return;
        }

        $this->dispatchRoute($route);
    }

    /**
     * Normaliza la URI: elimina query string, colapsa barras, asegura '/' inicial
     * y recorta '/' final excepto en la raíz '/'.
     */
    public function normalizeUri(string $rawUri): string
    {
        $path = parse_url($rawUri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return '/';
        }

        $collapsed = preg_replace('#/+#', '/', $path);
        $normalized = is_string($collapsed) ? $collapsed : '/';

        if (!str_starts_with($normalized, '/')) {
            $normalized = '/' . $normalized;
        }

        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
            if ($normalized === '') {
                $normalized = '/';
            }
        }

        return $normalized;
    }

    /**
     * Obtiene la URI cruda de la petición HTTP actual.
     */
    private function extractRequestUri(): string
    {
        if (PHP_SAPI === 'cli') {
            return '/';
        }

        return isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? $_SERVER['REQUEST_URI']
            : '/';
    }

    /**
     * Carga el mapa compilado de rutas desde core/caches/asrs_routes.php.
     * Si el archivo falta, intenta regenerarlo bajo demanda vía CacheGenerator.
     *
     * @return array<string, array<string, mixed>>
     *
     * @throws RuntimeException Si el mapa no existe o no devuelve un arreglo válido.
     */
    private function loadCachedRoutes(): array
    {
        if (!is_file(self::ROUTES_CACHE_FILE)) {
            $routes = CacheGenerator::cacheHandler('asrs_routes');
            return $routes;
        }

        $routes = require self::ROUTES_CACHE_FILE;

        if (!is_array($routes)) {
            throw new RuntimeException(
                'El archivo de caché de rutas no devolvió un arreglo válido.'
            );
        }

        return $routes;
    }

    /**
     * Despacha una ruta pública activa hacia su controlador (si es POST con
     * controlador configurado) o hacia LoadView para renderizar la vista.
     *
     * @param array<string, mixed> $route
     */
    private function dispatchRoute(array $route): void
    {
        $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $controllerName = isset($route['controller']) && is_string($route['controller']) ? trim($route['controller']) : '';
        $methodName = isset($route['method']) && is_string($route['method']) ? trim($route['method']) : '';

        if ($requestMethod === 'POST' && $controllerName !== '' && $methodName !== '') {
            $appName = isset($route['app']) && is_string($route['app']) && trim($route['app']) !== ''
                ? trim($route['app'])
                : 'appChild';
            $this->invokeControllerAction($appName, $controllerName, $methodName);
            return;
        }

        $routeData = [
            'app' => $route['app'] ?? 'appChild',
            'layout_name' => $route['layout_name'] ?? 'layout_default',
            'content_name' => $route['content_name'] ?? '404',
            'http_status' => 200,
            'uri' => $route['uri'] ?? '/',
            'controller' => $route['controller'] ?? null,
            'method' => $route['method'] ?? null,
        ];

        $this->loadView->viewHandler($routeData);
    }

    /**
     * Resuelve e invoca un controlador de aplicación o del núcleo de forma segura.
     *
     * @throws RuntimeException Si el controlador o método no es válido o no existe.
     */
    private function invokeControllerAction(string $appName, string $controllerName, string $methodName): void
    {
        $identifierPattern = '/^[a-zA-Z_][a-zA-Z0-9_]*$/';
        if (preg_match($identifierPattern, $controllerName) !== 1 || preg_match($identifierPattern, $methodName) !== 1) {
            throw new RuntimeException('Definición de controlador o método inválida en la ruta.');
        }

        $appNamespace = 'Apps\\' . ucfirst($appName) . '\\Controllers\\' . $controllerName;
        $coreNamespace = 'Asrs\\Core\\Controllers\\' . $controllerName;

        $targetClass = null;
        if (class_exists($appNamespace)) {
            $targetClass = $appNamespace;
        } elseif (class_exists($coreNamespace)) {
            $targetClass = $coreNamespace;
        }

        if ($targetClass === null) {
            throw new RuntimeException("No se encontró el controlador '{$controllerName}'.");
        }

        $instance = new $targetClass();
        if (!method_exists($instance, $methodName)) {
            throw new RuntimeException("El método '{$methodName}' no existe en '{$controllerName}'.");
        }

        $instance->{$methodName}();
    }

    /**
     * Despacha el flujo estándar 404 cuando la ruta no existe o está inactiva.
     */
    private function dispatchNotFound(): void
    {
        $this->loadView->viewHandler([
            'app' => 'appChild',
            'layout_name' => 'layout_default',
            'content_name' => '404',
            'http_status' => 404,
        ]);
    }

    /**
     * Punto de extensión para rutas privadas (is_public = 0).
     * Mientras Middleware.php no esté implementado, bloquea el acceso con HTTP 403.
     *
     * @param array<string, mixed> $route
     */
    private function handlePrivateZone(array $route): void
    {
        // Hook preparado para la futura implementación de Asrs\Core\Middleware
        if (class_exists(Middleware::class) && method_exists(Middleware::class, 'authorize')) {
            Middleware::authorize($route);
            $this->dispatchRoute($route);
            return;
        }

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code(403);
            header('Content-Type: text/html; charset=UTF-8');
        }

        echo <<<'HTML'
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Acceso denegado</title>
</head>
<body>
    <main role="alert">
        <h1>403 - Acceso denegado</h1>
        <p>Esta ruta requiere autorización y el módulo de control de acceso aún no está habilitado.</p>
    </main>
</body>
</html>
HTML;
    }
}
