<?php

declare(strict_types=1);

namespace Asrs\Core;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;
use Throwable;

/**
 * Registrador centralizado de errores y excepciones en disco (Parte A).
 *
 * Registra errores PHP, warnings, notices, errores fatales y excepciones no
 * capturadas en core/logs/asrs_error.log sin alterar todavía la salida en pantalla.
 */
final class ErrorLogger
{
    private const LOG_DIR = __DIR__ . DIRECTORY_SEPARATOR . 'logs';
    private const LOG_FILE = self::LOG_DIR . DIRECTORY_SEPARATOR . 'asrs_error.log';

    /**
     * Claves consideradas sensibles que nunca deben escribirse en logs.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'pass',
        'password',
        'pwd',
        'secret',
        'token',
        'auth',
        'authorization',
        'cookie',
        'session',
        'dsn',
        'db_pass',
    ];

    private static bool $registered = false;
    private static bool $exceptionHandled = false;

    /**
     * Metadatos contextuales de la operación en curso.
     *
     * @var array<string, mixed>
     */
    private static array $context = [];

    /**
     * Registra los manejadores globales de errores, excepciones y apagado.
     */
    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);

        self::$registered = true;
    }

    /**
     * Establece metadatos contextuales para enriquecer diagnósticos posteriores.
     *
     * @param array<string, mixed> $context
     */
    public static function setContext(array $context): void
    {
        self::$context = self::sanitizeContext($context);
    }

    /**
     * Limpia los metadatos contextuales tras completar una operación exitosa.
     */
    public static function clearContext(): void
    {
        self::$context = [];
    }

    /**
     * Manejador global de errores de PHP (warnings, notices, user errors).
     * Retorna false para preservar el comportamiento actual de salida en pantalla.
     */
    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        $trace = self::formatBacktrace(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));

        self::writeLogEntry(
            errorType: self::mapSeverityToLabel($severity),
            message: $message,
            file: $file,
            line: $line,
            stackTrace: $trace,
            extraContext: []
        );

        // Parte A: preservar el flujo estándar de PHP en pantalla
        return false;
    }

    /**
     * Manejador global de excepciones no capturadas.
     * Registra el detalle completo en disco y re-lanza para preservar la salida actual.
     *
     * @throws Throwable
     */
    public static function handleException(Throwable $exception): void
    {
        self::$exceptionHandled = true;
        self::logThrowable($exception);
        self::clearContext();

        // Parte A: mantener el comportamiento actual en pantalla
        throw $exception;
    }

    /**
     * Captura errores fatales al finalizar el ciclo de ejecución de PHP.
     */
    public static function handleShutdown(): void
    {
        if (self::$exceptionHandled) {
            return;
        }

        $lastError = error_get_last();
        if ($lastError === null) {
            return;
        }

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array($lastError['type'], $fatalTypes, true)) {
            return;
        }

        self::writeLogEntry(
            errorType: self::mapSeverityToLabel($lastError['type']),
            message: $lastError['message'],
            file: $lastError['file'],
            line: $lastError['line'],
            stackTrace: '[No hay stack trace disponible en shutdown para errores fatales]',
            extraContext: []
        );
    }

    /**
     * Registra explícitamente una excepción o error Throwable en core/logs/asrs_error.log.
     *
     * @param array<string, mixed> $extraContext
     */
    public static function logThrowable(Throwable $exception, array $extraContext = []): void
    {
        $trace = self::formatThrowableTrace($exception);

        self::writeLogEntry(
            errorType: $exception::class,
            message: $exception->getMessage(),
            file: $exception->getFile(),
            line: $exception->getLine(),
            stackTrace: $trace,
            extraContext: $extraContext
        );
    }

    /**
     * Construye y escribe la entrada estructurada en core/logs/asrs_error.log.
     *
     * @param array<string, mixed> $extraContext
     */
    private static function writeLogEntry(
        string $errorType,
        string $message,
        string $file,
        int $line,
        string $stackTrace,
        array $extraContext
    ): void {
        $timestamp = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
        $environment = Config::ENV;
        $requestInfo = self::resolveRequestInfo();
        $mergedContext = array_merge(self::$context, self::sanitizeContext($extraContext));
        $sanitizedMessage = self::redactSensitiveText($message);

        $contextJson = $mergedContext !== []
            ? json_encode($mergedContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : '{}';

        if ($contextJson === false) {
            $contextJson = '{"serialization_error":true}';
        }

        $entry = sprintf(
            "[%s] [ENV:%s] [%s] %s\nFile: %s:%d\nRequest: %s\nContext: %s\nStack Trace:\n%s\n%s\n",
            $timestamp,
            $environment,
            $errorType,
            $sanitizedMessage,
            $file,
            $line,
            $requestInfo,
            $contextJson,
            $stackTrace,
            str_repeat('-', 80)
        );

        try {
            self::ensureLogDirectoryExists();

            $bytes = file_put_contents(self::LOG_FILE, $entry, FILE_APPEND | LOCK_EX);
            if ($bytes === false || $bytes !== strlen($entry)) {
                throw new RuntimeException('No se pudo escribir completamente la entrada en ' . self::LOG_FILE);
            }
        } catch (Throwable $writeFailure) {
            // Fallback explícito al log del sistema si falla el disco local
            error_log('[ASRS ErrorLogger] Fallo al escribir en ' . self::LOG_FILE . ': ' . $writeFailure->getMessage());
            error_log('[ASRS ErrorLogger] Entrada original: ' . $entry);
        }
    }

    /**
     * Crea core/logs si no existe y valida que sea un directorio escribible.
     */
    private static function ensureLogDirectoryExists(): void
    {
        if (!is_dir(self::LOG_DIR)) {
            if (!mkdir(self::LOG_DIR, 0755, true) && !is_dir(self::LOG_DIR)) {
                throw new RuntimeException('No se pudo crear el directorio de logs: ' . self::LOG_DIR);
            }
        }
    }

    /**
     * Obtiene método HTTP y URI de la petición actual o identifica ejecución CLI.
     */
    private static function resolveRequestInfo(): string
    {
        if (PHP_SAPI === 'cli') {
            return 'CLI';
        }

        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? $_SERVER['REQUEST_METHOD']
            : 'UNKNOWN';

        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? $_SERVER['REQUEST_URI']
            : '/';

        return $method . ' ' . $uri;
    }

    /**
     * Formatea el stack trace de una excepción sin incluir argumentos de llamada
     * para evitar exponer credenciales o tokens pasados por parámetro.
     */
    private static function formatThrowableTrace(Throwable $exception): string
    {
        $frames = [];
        $current = $exception;
        $depth = 0;

        while ($current !== null && $depth < 5) {
            if ($depth > 0) {
                $frames[] = 'Caused by ' . $current::class . ': ' . self::redactSensitiveText($current->getMessage());
            }

            $frames[] = self::formatBacktrace($current->getTrace());
            $current = $current->getPrevious();
            $depth++;
        }

        return implode("\n", array_filter($frames, static fn (string $chunk): bool => $chunk !== ''));
    }

    /**
     * Convierte un arreglo de frames de backtrace en texto legible sin argumentos.
     *
     * @param array<int, array<string, mixed>> $trace
     */
    private static function formatBacktrace(array $trace): string
    {
        if ($trace === []) {
            return '#0 {main}';
        }

        $lines = [];
        foreach ($trace as $index => $frame) {
            $file = isset($frame['file']) && is_string($frame['file']) ? $frame['file'] : '[internal function]';
            $line = isset($frame['line']) && is_int($frame['line']) ? (string) $frame['line'] : '0';
            $class = isset($frame['class']) && is_string($frame['class']) ? $frame['class'] : '';
            $type = isset($frame['type']) && is_string($frame['type']) ? $frame['type'] : '';
            $function = isset($frame['function']) && is_string($frame['function']) ? $frame['function'] : '{closure}';

            $callable = $class . $type . $function . '()';
            $lines[] = sprintf('#%d %s(%s): %s', $index, $file, $line, $callable);
        }

        return implode("\n", $lines);
    }

    /**
     * Filtra claves sensibles del contexto antes de serializarlo al log.
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private static function sanitizeContext(array $context): array
    {
        $sanitized = [];

        foreach ($context as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            $isSensitive = false;

            foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
                if (str_contains($normalizedKey, $sensitiveKey)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeContext($value);
                continue;
            }

            $sanitized[$key] = is_string($value) ? self::redactSensitiveText($value) : $value;
        }

        return $sanitized;
    }

    /**
     * Redacta posibles credenciales si coincidieran con la contraseña configurada.
     */
    private static function redactSensitiveText(string $text): string
    {
        if (Config::DB_PASS !== '' && str_contains($text, Config::DB_PASS)) {
            $text = str_replace(Config::DB_PASS, '[REDACTED]', $text);
        }

        return $text;
    }

    /**
     * Traduce códigos numéricos de error PHP a etiquetas legibles.
     */
    private static function mapSeverityToLabel(int $severity): string
    {
        return match ($severity) {
            E_ERROR => 'E_ERROR',
            E_WARNING => 'E_WARNING',
            E_PARSE => 'E_PARSE',
            E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR',
            E_CORE_WARNING => 'E_CORE_WARNING',
            E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            E_USER_ERROR => 'E_USER_ERROR',
            E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED',
            E_USER_DEPRECATED => 'E_USER_DEPRECATED',
            default => 'E_UNKNOWN_' . $severity,
        };
    }
}
