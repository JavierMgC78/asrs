<?php

declare(strict_types=1);

namespace Asrs\Core;

use InvalidArgumentException;
use PDOException;
use RuntimeException;

/**
 * Generador y gestor de archivos de caché estáticos en PHP nativo.
 *
 * Opera bajo demanda por tabla fuente permitida, almacenando temporalmente
 * los resultados en una única propiedad estática reutilizada de forma secuencial.
 */
final class CacheGenerator
{
    /**
     * Directorio base de almacenamiento de cachés (fuera de public/).
     */
    private const CACHE_DIR = __DIR__ . DIRECTORY_SEPARATOR . 'caches';

    /**
     * Lista blanca de tablas permitidas y sus consultas SQL estáticas.
     * Evita inyección SQL y rutas arbitrarias en el sistema de archivos.
     *
     * @var array<string, string>
     */
    private const ALLOWED_TABLES = [
        'asrs_routes' => 'SELECT * FROM `asrs_routes`',
        'asrs_roles' => 'SELECT * FROM `asrs_roles`',
    ];

    /**
     * Almacenamiento temporal secuencial para la operación de caché en curso.
     *
     * @var array<int|string, mixed>
     */
    private static array $data = [];

    /**
     * Coordina el flujo secuencial para la caché de una tabla:
     * verifica su existencia, consulta los datos si falta y genera el archivo.
     *
     * @param string $tableName Nombre exacto de la tabla fuente permitida.
     * @return array<int|string, mixed> Datos cacheados listos para su uso.
     *
     * @throws InvalidArgumentException Si la tabla no está en la lista blanca.
     * @throws RuntimeException Si falla la consulta, no hay datos o falla la escritura.
     */
    public static function cacheHandler(string $tableName): array
    {
        ErrorLogger::setContext([
            'component' => 'CacheGenerator',
            'table' => $tableName,
        ]);

        self::assertAllowedTable($tableName);

        if (!self::is_cache_exist($tableName)) {
            self::get_data_cache($tableName);
            self::create_cache_file($tableName);
        }

        $cacheFile = self::buildCachePath($tableName);
        $cachedData = require $cacheFile;

        if (!is_array($cachedData)) {
            throw new RuntimeException(
                "El archivo de caché para '{$tableName}' no devolvió un arreglo válido."
            );
        }

        ErrorLogger::clearContext();

        return $cachedData;
    }

    /**
     * Fuerza la regeneración explícita del archivo de caché desde la base de datos
     * (útil vía CLI o panel administrativo tras modificar rutas).
     *
     * @param string $tableName Nombre exacto de la tabla fuente permitida.
     * @return array<int|string, mixed> Datos actualizados y recién cacheados.
     *
     * @throws InvalidArgumentException Si la tabla no está en la lista blanca.
     * @throws RuntimeException Si falla la consulta, no hay datos o falla la escritura.
     */
    public static function refreshCache(string $tableName): array
    {
        ErrorLogger::setContext([
            'component' => 'CacheGenerator',
            'action' => 'refreshCache',
            'table' => $tableName,
        ]);

        self::assertAllowedTable($tableName);
        self::get_data_cache($tableName);
        self::create_cache_file($tableName);

        $cacheFile = self::buildCachePath($tableName);
        $cachedData = require $cacheFile;

        if (!is_array($cachedData)) {
            throw new RuntimeException(
                "El archivo de caché regenerado para '{$tableName}' no devolvió un arreglo válido."
            );
        }

        ErrorLogger::clearContext();

        return $cachedData;
    }

    /**
     * Verifica si existe el archivo de caché core/caches/{$tableName}.php.
     *
     * @param string $tableName Nombre exacto de la tabla fuente permitida.
     * @return bool
     *
     * @throws InvalidArgumentException Si la tabla no está en la lista blanca.
     */
    public static function is_cache_exist(string $tableName): bool
    {
        self::assertAllowedTable($tableName);
        $cacheFile = self::buildCachePath($tableName);

        return is_file($cacheFile) && is_readable($cacheFile);
    }

    /**
     * Consulta la tabla fuente mediante sentencias preparadas de PDO
     * y almacena el resultado en la propiedad estática interna $data.
     *
     * @param string $tableName Nombre exacto de la tabla fuente permitida.
     * @return void
     *
     * @throws InvalidArgumentException Si la tabla no está en la lista blanca.
     * @throws RuntimeException Si ocurre un error de base de datos o no hay registros.
     */
    public static function get_data_cache(string $tableName): void
    {
        self::assertAllowedTable($tableName);
        self::$data = [];

        $sql = self::ALLOWED_TABLES[$tableName];

        try {
            $pdo = Connection::getConnection();
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Error al consultar los datos de '{$tableName}' para la caché: " . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }

        if ($rows === []) {
            throw new RuntimeException(
                "No se encontraron registros en '{$tableName}' para generar el archivo de caché."
            );
        }

        self::$data = self::indexDataForTable($tableName, $rows);
    }

    /**
     * Exporta el contenido de $data hacia core/caches/{$tableName}.php
     * como un arreglo PHP nativo usando escritura atómica (archivo temporal + rename).
     *
     * @param string $tableName Nombre exacto de la tabla fuente permitida.
     * @return void
     *
     * @throws InvalidArgumentException Si la tabla no está en la lista blanca.
     * @throws RuntimeException Si $data está vacío o falla la escritura atómica.
     */
    public static function create_cache_file(string $tableName): void
    {
        self::assertAllowedTable($tableName);

        if (self::$data === []) {
            throw new RuntimeException(
                "No hay datos cargados en memoria para generar la caché de '{$tableName}'."
            );
        }

        if (!is_dir(self::CACHE_DIR) && !mkdir(self::CACHE_DIR, 0750, true) && !is_dir(self::CACHE_DIR)) {
            throw new RuntimeException(
                'No se pudo crear o acceder al directorio de caché: ' . self::CACHE_DIR
            );
        }

        $targetFile = self::buildCachePath($tableName);
        $tempFile = self::CACHE_DIR . DIRECTORY_SEPARATOR . '.' . $tableName . '.' . bin2hex(random_bytes(8)) . '.tmp';

        $exportedData = var_export(self::$data, true);
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn {$exportedData};\n";

        $bytesWritten = @file_put_contents($tempFile, $content, LOCK_EX);

        if ($bytesWritten === false || $bytesWritten !== strlen($content)) {
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
            throw new RuntimeException(
                "No se pudo escribir el archivo temporal de caché para '{$tableName}'."
            );
        }

        if (!@rename($tempFile, $targetFile)) {
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
            throw new RuntimeException(
                "No se pudo mover el archivo de caché definitivo para '{$tableName}'."
            );
        }

        self::$data = [];
    }

    /**
     * Indexa los registros según la tabla destino.
     * Para 'asrs_routes' indexa por la columna 'uri' conservando la fila completa;
     * para cualquier otra tabla permitida mantiene indexación numérica secuencial.
     *
     * @param string $tableName
     * @param array<int, array<string, mixed>> $rows
     * @return array<int|string, array<string, mixed>>
     *
     * @throws RuntimeException Si en 'asrs_routes' falta 'uri', está vacía o hay duplicados.
     */
    private static function indexDataForTable(string $tableName, array $rows): array
    {
        if ($tableName !== 'asrs_routes') {
            return array_values($rows);
        }

        $indexed = [];

        foreach ($rows as $index => $row) {
            if (!is_array($row) || !array_key_exists('uri', $row) || !is_string($row['uri']) || trim($row['uri']) === '') {
                throw new RuntimeException(
                    "Registro en posición {$index} de 'asrs_routes' no contiene una 'uri' válida para indexar la caché."
                );
            }

            $uri = $row['uri'];

            if (array_key_exists($uri, $indexed)) {
                throw new RuntimeException(
                    "URI duplicada detectada en 'asrs_routes': '{$uri}'. Se aborta para evitar sobrescritura silenciosa."
                );
            }

            $indexed[$uri] = $row;
        }

        return $indexed;
    }

    /**
     * Valida que el nombre de tabla pertenezca estrictamente a la lista blanca.
     *
     * @throws InvalidArgumentException
     */
    private static function assertAllowedTable(string $tableName): void
    {
        ErrorLogger::setContext([
            'component' => 'CacheGenerator',
            'table' => $tableName,
        ]);

        if (!array_key_exists($tableName, self::ALLOWED_TABLES)) {
            throw new InvalidArgumentException(
                "Tabla no autorizada para generación de caché: '{$tableName}'."
            );
        }
    }

    /**
     * Construye la ruta absoluta del archivo de caché sin prefijos adicionales.
     */
    private static function buildCachePath(string $tableName): string
    {
        return self::CACHE_DIR . DIRECTORY_SEPARATOR . $tableName . '.php';
    }
}
