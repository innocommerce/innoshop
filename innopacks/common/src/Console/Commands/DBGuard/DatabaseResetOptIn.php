<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Console\Commands\DBGuard;

/**
 * Snapshot of the "allow database reset" opt-in.
 *
 * WHY A SNAPSHOT
 *   Laravel loads .env through Dotenv, and Dotenv puts the values into the
 *   process environment (Illuminate\Support\Env::$putenv = true). A plain
 *   getenv('ALLOW_DB_RESET') therefore also sees a value that only exists in
 *   .env — one stray line in .env (or in a deploy template) would silently
 *   disable the database guard for good.
 *
 *   bootstrap/app.php is evaluated before the LoadEnvironmentVariables
 *   bootstrapper runs, so capturing the value there yields the *real* process
 *   environment only. The snapshot is taken once and never refreshed.
 */
class DatabaseResetOptIn
{
    /**
     * The captured value, null when the snapshot was never taken.
     */
    protected static ?string $value = null;

    /**
     * Capture the opt-in value from the real process environment.
     */
    public static function capture(): void
    {
        if (static::$value !== null) {
            return;
        }

        $value = getenv('ALLOW_DB_RESET');

        if ($value === false) {
            $value = $_SERVER['ALLOW_DB_RESET'] ?? $_ENV['ALLOW_DB_RESET'] ?? '';
        }

        static::$value = (string) $value;
    }

    /**
     * Whether the destructive operation was explicitly allowed.
     */
    public static function granted(): bool
    {
        // Not captured before .env was loaded → the environment can not be
        // trusted, so the destructive operation stays blocked.
        if (static::$value === null) {
            return false;
        }

        return in_array(static::$value, ['1', 'true', 'yes'], true);
    }
}
