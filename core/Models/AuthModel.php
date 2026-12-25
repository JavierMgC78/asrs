<?php

declare(strict_types=1);

namespace Asrs\Core\Models;

use Asrs\Core\Connection;

/**
 * Modelo de autenticación del núcleo ASRS.
 *
 * Gestiona consultas preparadas sobre asrs_users, asrs_roles y asrs_sessions
 * bajo el patrón Split Token sin utilizar sesiones nativas de PHP.
 */
final class AuthModel
{
    /**
     * Busca un usuario activo por nombre de usuario o correo electrónico,
     * incluyendo su rol activo asociado.
     *
     * @return array<string, mixed>|null
     */
    public function findActiveUserByIdentifier(string $identifier): ?array
    {
        $pdo = Connection::getConnection();

        $sql = <<<'SQL'
            SELECT
                u.*,
                r.slug AS role_slug
            FROM asrs_users u
            INNER JOIN asrs_roles r ON r.id = u.role_id
            WHERE u.status = 1
              AND r.status = 1
              AND (u.username = :username OR u.email = :email)
            LIMIT 1
        SQL;

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':username' => $identifier,
            ':email' => $identifier,
        ]);

        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    /**
     * Registra una nueva sesión Split Token en asrs_sessions.
     */
    public function createSession(
        int $userId,
        string $selector,
        string $validatorHash,
        string $userAgent,
        string $ipAddress,
        string $expiresAt
    ): void {
        $pdo = Connection::getConnection();

        $sql = <<<'SQL'
            INSERT INTO asrs_sessions (
                user_id,
                selector,
                validator_hash,
                user_agent,
                ip_address,
                expires_at
            ) VALUES (
                :user_id,
                :selector,
                :validator_hash,
                :user_agent,
                :ip_address,
                :expires_at
            )
        SQL;

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':selector' => $selector,
            ':validator_hash' => $validatorHash,
            ':user_agent' => $userAgent,
            ':ip_address' => $ipAddress,
            ':expires_at' => $expiresAt,
        ]);
    }

    /**
     * Actualiza la fecha del último inicio de sesión del usuario.
     */
    public function updateLastLogin(int $userId): void
    {
        $pdo = Connection::getConnection();

        $sql = 'UPDATE asrs_users SET last_login_at = NOW() WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $userId]);
    }
}
