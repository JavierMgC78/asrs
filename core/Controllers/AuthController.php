<?php

declare(strict_types=1);

namespace Asrs\Core\Controllers;

use Asrs\Core\ErrorLogger;
use Asrs\Core\Models\AuthModel;
use DateTimeImmutable;
use Throwable;

/**
 * Controlador de autenticación del núcleo ASRS.
 *
 * Implementa el patrón Split Token (selector + validator hash en BD y cookie HttpOnly)
 * sin utilizar session_start() ni $_SESSION.
 */
final class AuthController
{
    public const COOKIE_NAME = 'asrs_auth_token';
    private const SESSION_TTL_SPEC = '+8 hours';

    private AuthModel $authModel;

    public function __construct(?AuthModel $authModel = null)
    {
        $this->authModel = $authModel ?? new AuthModel();
    }

    /**
     * Procesa la petición POST de inicio de sesión y devuelve JSON.
     */
    public function login(): void
    {
        ErrorLogger::setContext([
            'component' => 'AuthController',
            'action' => 'login',
        ]);

        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                $this->jsonResponse(405, [
                    'success' => false,
                    'message' => 'Método no permitido.',
                ]);
                return;
            }

            $credentials = $this->extractCredentials();
            $identifier = $credentials['identifier'];
            $password = $credentials['password'];

            if ($identifier === '' || $password === '') {
                $this->jsonResponse(400, [
                    'success' => false,
                    'message' => 'Debes ingresar tu usuario o correo electrónico y tu contraseña.',
                ]);
                return;
            }

            $user = $this->authModel->findActiveUserByIdentifier($identifier);
            $storedHash = is_array($user)
                ? (string) ($user['password_hash'] ?? $user['password'] ?? '')
                : '';

            if ($user === null || $storedHash === '' || !password_verify($password, $storedHash)) {
                $this->jsonResponse(401, [
                    'success' => false,
                    'message' => 'Credenciales incorrectas.',
                ]);
                return;
            }

            $userId = (int) $user['id'];
            $selector = bin2hex(random_bytes(12));   // 24 caracteres hex
            $validator = bin2hex(random_bytes(32));  // 64 caracteres hex
            $validatorHash = hash('sha256', $validator);

            $expiresAtDt = new DateTimeImmutable(self::SESSION_TTL_SPEC);
            $expiresAt = $expiresAtDt->format('Y-m-d H:i:s');

            $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 255);
            $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);

            $this->authModel->createSession(
                userId: $userId,
                selector: $selector,
                validatorHash: $validatorHash,
                userAgent: $userAgent,
                ipAddress: $ipAddress,
                expiresAt: $expiresAt
            );

            $this->authModel->updateLastLogin($userId);

            $this->setSplitTokenCookie($selector . ':' . $validator, $expiresAtDt->getTimestamp());

            $roleSlug = (string) ($user['role_slug'] ?? '');
            $redirect = $this->resolveRedirectByRole($roleSlug);

            ErrorLogger::clearContext();

            $this->jsonResponse(200, [
                'success' => true,
                'redirect' => $redirect,
            ]);
        } catch (Throwable $e) {
            ErrorLogger::logThrowable($e, [
                'component' => 'AuthController',
                'action' => 'login',
            ]);
            ErrorLogger::clearContext();

            $this->jsonResponse(500, [
                'success' => false,
                'message' => 'No fue posible procesar el inicio de sesión. Inténtalo más tarde.',
            ]);
        }
    }

    /**
     * Lee credenciales desde cuerpo JSON o formulario POST tradicional.
     *
     * @return array{identifier: string, password: string}
     */
    private function extractCredentials(): array
    {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');

        if (str_contains(strtolower($contentType), 'application/json')) {
            $rawBody = file_get_contents('php://input');
            if (is_string($rawBody) && $rawBody !== '') {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded)) {
                    return [
                        'identifier' => isset($decoded['identifier']) && is_string($decoded['identifier'])
                            ? trim($decoded['identifier'])
                            : '',
                        'password' => isset($decoded['password']) && is_string($decoded['password'])
                            ? $decoded['password']
                            : '',
                    ];
                }
            }
        }

        return [
            'identifier' => isset($_POST['identifier']) && is_string($_POST['identifier'])
                ? trim($_POST['identifier'])
                : '',
            'password' => isset($_POST['password']) && is_string($_POST['password'])
                ? $_POST['password']
                : '',
        ];
    }

    /**
     * Envía la cookie HttpOnly del Split Token ({selector}:{validator}).
     */
    private function setSplitTokenCookie(string $tokenValue, int $expiresTimestamp): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        setcookie(self::COOKIE_NAME, $tokenValue, [
            'expires' => $expiresTimestamp,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Determina la ruta de redirección segura según el rol autenticado.
     */
    private function resolveRedirectByRole(string $roleSlug): string
    {
        return match ($roleSlug) {
            'superadmin', 'admin' => '/admin',
            'cashregister' => '/caja',
            'teacher' => '/docente',
            'student' => '/portal',
            default => '/',
        };
    }

    /**
     * Emite una respuesta JSON limpia con código de estado HTTP.
     *
     * @param array<string, mixed> $payload
     */
    private function jsonResponse(int $statusCode, array $payload): void
    {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
