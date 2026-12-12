<?php

declare(strict_types=1);

namespace Asrs\Core;

use PDO;
use PDOException;

class Connection
{
    private static ?PDO $instance = null;

    /**
     * Obtiene una instancia única de conexión PDO (Patrón Singleton).
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host    = Config::DB_HOST;
            $db      = Config::DB_NAME;
            $user    = Config::DB_USER;
            $pass    = Config::DB_PASS;
            $charset = Config::DB_CHARSET;

            $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // Máxima seguridad con tipos nativos
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                // En entorno de producción, registrar el error en logs internos sin exponer credenciales
                throw new PDOException(
                    "Error de conexión a la base de datos: " . $e->getMessage(),
                    (int) $e->getCode()
                );
            }
        }

        return self::$instance;
    }
}
