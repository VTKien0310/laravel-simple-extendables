<?php

namespace Tests\Support;

use RuntimeException;

/**
 * The pair of Redis databases one Pest process uses and flushes before every test (see `tests/Pest.php`).
 *
 * `FLUSHDB` ignores key prefixes, so parallel workers stay apart only when each has its own databases. Redis has 16
 * by default and development uses 0 and 1, so the tests reserve 8 to 11: enough for two workers.
 *
 * | Process                             | default | cache |
 * |-------------------------------------|---------|-------|
 * | One-process run (no `TEST_TOKEN`)   | 10      | 11    |
 * | Parallel worker N (`TEST_TOKEN=N`)  | 6 + 2N  | 7 + 2N |
 *
 * Worker 2 shares 10 and 11 with the one-process run. The two never overlap: `bin/pest-suite` runs its phases in turn.
 */
final class ParallelWorkerRedisDatabases
{
    private const int MAX_WORKERS = 2;

    private const int SERIAL_DEFAULT_DATABASE = 10;

    private const int FIRST_WORKER_DEFAULT_DATABASE = 8;

    /**
     * The paratest worker number of this process, or null when Pest runs in one process.
     */
    public static function workerToken(): ?int
    {
        $token = $_SERVER['TEST_TOKEN'] ?? null;

        if ($token === null || $token === '' || $token === false) {
            return null;
        }

        if (! ctype_digit((string) $token) || (int) $token < 1 || (int) $token > self::MAX_WORKERS) {
            throw new RuntimeException(
                "Parallel Pest worker [{$token}] has no Redis databases: the suite supports at most "
                .self::MAX_WORKERS.' workers. Run Pest with `--processes='.self::MAX_WORKERS.'` or fewer.'
            );
        }

        return (int) $token;
    }

    /**
     * @return array{default: string, cache: string}
     */
    public static function expected(): array
    {
        $token = self::workerToken();

        $default = $token === null
            ? self::SERIAL_DEFAULT_DATABASE
            : self::FIRST_WORKER_DEFAULT_DATABASE + 2 * ($token - 1);

        return ['default' => (string) $default, 'cache' => (string) ($default + 1)];
    }

    /**
     * Points a parallel worker at its own databases. It must run before the first application boots, because
     * `config/database.php` reads these variables through `env()`.
     *
     * All three sources are written: Laravel reads `$_SERVER` and `$_ENV` before `getenv()`, and the worker inherits
     * the `phpunit.xml` values of the parent process in each of them.
     */
    public static function applyToWorkerEnvironment(): void
    {
        if (self::workerToken() === null) {
            return;
        }

        $databases = self::expected();

        foreach (['REDIS_DB' => $databases['default'], 'REDIS_CACHE_DB' => $databases['cache']] as $name => $value) {
            $_SERVER[$name] = $value;
            $_ENV[$name] = $value;
            putenv("{$name}={$value}");
        }
    }
}
