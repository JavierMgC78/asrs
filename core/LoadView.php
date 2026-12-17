<?php

declare(strict_types=1);

namespace Asrs\Core;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Motor de carga y composición de vistas (Layouts + Contents + Assets CSS/JS).
 *
 * Parte 1: soporta modo de prueba controlado (Config::LOAD_VIEW_TEST_MODE)
 * y fallback seguro a 404 cuando no se proporciona una ruta válida.
 */
final class LoadView
{
    /**
     * Patrón estricto para nombres de aplicación, layout y vista (anti-traversal).
     */
    private const SAFE_SEGMENT_PATTERN = '/^[a-zA-Z0-9_-]+$/';

    /**
     * Orquesta la resolución, captura y renderizado de vista y layout.
     *
     * @param array<string, mixed>|null $routeData Datos de ruta resuelta (opcional).
     * @param array<string, mixed>      $viewData  Variables adicionales para la vista/layout.
     *
     * @throws InvalidArgumentException Si algún segmento de ruta de vista es inválido.
     * @throws RuntimeException         Si falta un archivo de layout o contenido requerido.
     */
    public function viewHandler(?array $routeData = null, array $viewData = []): void
    {
        $resolved = self::resolveTargetView($routeData);

        $appName = $resolved['app'];
        $layoutName = $resolved['layout'];
        $contentName = $resolved['content'];
        $httpStatus = $resolved['status'];

        ErrorLogger::setContext([
            'component' => 'LoadView',
            'app' => $appName,
            'layout' => $layoutName,
            'content' => $contentName,
            'http_status' => $httpStatus,
        ]);

        self::assertSafeSegment($appName, 'app');
        self::assertSafeSegment($layoutName, 'layout');
        self::assertSafeSegment($contentName, 'content');

        $rootDir = dirname(__DIR__);
        $viewsBaseDir = $rootDir . DIRECTORY_SEPARATOR . 'apps' . DIRECTORY_SEPARATOR . $appName . DIRECTORY_SEPARATOR . 'Views';

        $layoutFile = self::resolveExistingViewFile($viewsBaseDir, $layoutName, 'layout');
        $contentFile = self::resolveExistingViewFile($viewsBaseDir, $contentName, 'content');

        $assets = self::resolveAssets($rootDir, $appName, $layoutName, $contentName);

        $content = self::renderFileToString($contentFile, $viewData);

        if (PHP_SAPI !== 'cli' && !headers_sent() && $httpStatus !== 200) {
            http_response_code($httpStatus);
        }

        $layoutVars = array_merge($viewData, [
            'content' => $content,
            'cssFiles' => $assets['css'],
            'jsFiles' => $assets['js'],
            'baseUrl' => self::resolveBaseUrl(),
            'currentUri' => self::resolveCurrentUri(),
        ]);

        $finalOutput = self::renderFileToString($layoutFile, $layoutVars);

        ErrorLogger::clearContext();

        echo $finalOutput;
    }

    /**
     * Determina la aplicación, layout, contenido y código HTTP según LOAD_VIEW_TEST_MODE.
     *
     * @param array<string, mixed>|null $routeData
     * @return array{app: string, layout: string, content: string, status: int}
     */
    private static function resolveTargetView(?array $routeData): array
    {
        if (Config::LOAD_VIEW_TEST_MODE) {
            return [
                'app' => 'appChild',
                'layout' => 'layout_default',
                'content' => 'prueba',
                'status' => 200,
            ];
        }

        $hasValidRoute = is_array($routeData)
            && isset($routeData['content_name'])
            && is_string($routeData['content_name'])
            && trim($routeData['content_name']) !== '';

        if (!$hasValidRoute) {
            return [
                'app' => 'appChild',
                'layout' => 'layout_default',
                'content' => '404',
                'status' => 404,
            ];
        }

        $app = isset($routeData['app']) && is_string($routeData['app']) && trim($routeData['app']) !== ''
            ? trim($routeData['app'])
            : 'appChild';

        $layout = 'layout_default';
        if (isset($routeData['layout_name']) && is_string($routeData['layout_name']) && trim($routeData['layout_name']) !== '') {
            $layout = trim($routeData['layout_name']);
        } elseif (isset($routeData['layout']) && is_string($routeData['layout']) && trim($routeData['layout']) !== '') {
            $layout = trim($routeData['layout']);
        }

        $content = trim($routeData['content_name']);

        $status = isset($routeData['http_status']) && is_int($routeData['http_status'])
            ? $routeData['http_status']
            : 200;

        return [
            'app' => $app,
            'layout' => $layout,
            'content' => $content,
            'status' => $status,
        ];
    }

    /**
     * Valida que un identificador de vista/app/layout no contenga secuencias de traversal.
     *
     * @throws InvalidArgumentException
     */
    private static function assertSafeSegment(string $segment, string $label): void
    {
        if (preg_match(self::SAFE_SEGMENT_PATTERN, $segment) !== 1) {
            throw new InvalidArgumentException(
                "Identificador de {$label} inválido para renderizado de vista."
            );
        }
    }

    /**
     * Verifica la existencia y contención real dentro de apps/{app}/Views/.
     *
     * @throws RuntimeException
     */
    private static function resolveExistingViewFile(string $viewsBaseDir, string $name, string $role): string
    {
        $realBaseDir = realpath($viewsBaseDir);
        if ($realBaseDir === false || !is_dir($realBaseDir)) {
            throw new RuntimeException(
                "El directorio base de vistas no existe o no es accesible ({$role})."
            );
        }

        $candidate = $realBaseDir . DIRECTORY_SEPARATOR . $name . '.php';
        $realCandidate = realpath($candidate);

        if ($realCandidate === false || !is_file($realCandidate)) {
            throw new RuntimeException(
                "No se encontró el archivo de vista requerido ({$role}: '{$name}')."
            );
        }

        $normalizedBase = rtrim($realBaseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realCandidate, $normalizedBase)) {
            throw new RuntimeException(
                "Acceso denegado fuera del directorio de vistas ({$role})."
            );
        }

        return $realCandidate;
    }

    /**
     * Resuelve los archivos CSS y JS opcionales para el layout y la vista de contenido.
     *
     * @return array{css: array<int, string>, js: array<int, string>}
     */
    private static function resolveAssets(
        string $rootDir,
        string $appName,
        string $layoutName,
        string $contentName
    ): array {
        $assetsFsBase = $rootDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . $appName;
        $assetsWebBase = 'assets/' . $appName;

        $cssFiles = [];
        $jsFiles = [];

        foreach ([$layoutName, $contentName] as $assetName) {
            $cssFs = $assetsFsBase . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . $assetName . '.css';
            if (is_file($cssFs)) {
                $cssFiles[] = $assetsWebBase . '/css/' . $assetName . '.css';
            }

            $jsFs = $assetsFsBase . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . $assetName . '.js';
            if (is_file($jsFs)) {
                $jsFiles[] = $assetsWebBase . '/js/' . $assetName . '.js';
            }
        }

        return [
            'css' => array_values(array_unique($cssFiles)),
            'js' => array_values(array_unique($jsFiles)),
        ];
    }

    /**
     * Ejecuta un archivo PHP de vista en un ámbito aislado y captura su salida.
     *
     * @param array<string, mixed> $data
     */
    private static function renderFileToString(string $filePath, array $data): string
    {
        $renderer = static function (string $__filePath, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();

            try {
                require $__filePath;
            } catch (Throwable $e) {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                throw $e;
            }

            $output = ob_get_clean();

            return $output !== false ? $output : '';
        };

        return $renderer($filePath, $data);
    }

    /**
     * Calcula la URL base pública para la etiqueta <base> del layout.
     */
    private static function resolveBaseUrl(): string
    {
        if (PHP_SAPI === 'cli') {
            return '/';
        }

        $scriptName = isset($_SERVER['SCRIPT_NAME']) && is_string($_SERVER['SCRIPT_NAME'])
            ? $_SERVER['SCRIPT_NAME']
            : '/index.php';

        $dir = str_replace('\\', '/', dirname($scriptName));

        return rtrim($dir, '/') . '/';
    }

    /**
     * Obtiene la URI actual normalizada para resaltar enlaces activos en el layout.
     */
    private static function resolveCurrentUri(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }

        $rawUri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? $_SERVER['REQUEST_URI']
            : '';

        $path = parse_url($rawUri, PHP_URL_PATH);

        return is_string($path) ? trim($path, '/') : '';
    }
}
