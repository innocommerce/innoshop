<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Console\Commands\DBGuard;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Guard for destructive database commands (migrate:fresh / migrate:refresh /
 * migrate:reset / migrate:rollback / db:wipe / migrate --schema-path).
 *
 * WHY
 *   On 2026-12-12 a session ran `php artisan migrate:fresh --force` against a
 *   local MySQL development database while debugging a feature test. The
 *   PHPUnit suite already runs on sqlite :memory: (phpunit.xml), so the reset
 *   was not only unnecessary — it wiped the whole local dataset (products,
 *   suppliers, articles, settings).
 *
 * WHEN IT IS ALLOWED
 *   - the target is the in-memory SQLite test database;
 *   - the operator opted in explicitly with ALLOW_DB_RESET=1 in the real
 *     process environment (see DatabaseResetOptIn);
 *   - the target database has no tables at all (fresh install: nothing to lose).
 */
trait GuardsDestructiveDatabase
{
    /**
     * Determine whether the destructive operation may proceed.
     */
    protected function destructiveDatabaseAllowed(): bool
    {
        $connection          = $this->destructiveGuardConnection();
        [$driver, $database] = $this->destructiveGuardTarget($connection);

        // In-memory SQLite is the PHPUnit database — nothing of value is lost.
        if ($driver === 'sqlite' && $database === ':memory:') {
            return true;
        }

        if (DatabaseResetOptIn::granted()) {
            return true;
        }

        // A database without any table holds no data — wiping it is harmless
        // (this is the case of the installation wizard on a fresh schema).
        if ($this->destructiveGuardTargetIsEmpty($connection, $driver, $database)) {
            return true;
        }

        $this->error("拒绝执行 {$this->destructiveGuardCommandName()}：目标库 {$database} 会被整库清空。");
        $this->line('  · 单元/功能测试请用 phpunit.xml 里配置的 sqlite :memory:（不要清 MySQL 库）');
        $this->line('  · 确需清空时，显式加环境变量：ALLOW_DB_RESET=1 php artisan '.$this->destructiveGuardExample());
        $this->line('  · 清空前请先备份（mysqldump），本地库含真实数据时不要裸跑');

        return false;
    }

    /**
     * Resolve the connection the command would operate on.
     */
    protected function destructiveGuardConnection(): string
    {
        $option = $this->input->hasOption('database') ? $this->option('database') : null;

        return (string) ($option ?: config('database.default', 'mysql'));
    }

    /**
     * Driver and database name of the connection, taken from the *effective*
     * configuration (a `url` in the connection config overrides driver,
     * database and host).
     *
     * @return array{0: string, 1: string}
     */
    protected function destructiveGuardTarget(string $connection): array
    {
        try {
            $db     = DB::connection($connection);
            $config = $db->getConfig();

            return [
                (string) Arr::get($config, 'driver', 'mysql'),
                (string) ($db->getDatabaseName() ?: Arr::get($config, 'database', '')),
            ];
        } catch (Throwable) {
            $config = config("database.connections.{$connection}", []);

            return [
                (string) Arr::get($config, 'driver', 'mysql'),
                (string) Arr::get($config, 'database', ''),
            ];
        }
    }

    /**
     * Whether the target database holds no table at all.
     */
    protected function destructiveGuardTargetIsEmpty(string $connection, string $driver, string $database): bool
    {
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            // Any other driver (a SQLite file, …) may hold data — do not assume.
            return false;
        }

        try {
            $row = DB::connection($connection)->selectOne(
                'select count(*) as aggregate from information_schema.tables where table_schema = ?',
                [$database]
            );

            return (int) ($row->aggregate ?? 0) === 0;
        } catch (Throwable) {
            // The schema can not be inspected (it may not exist yet) — there is
            // no data to lose, so the operation is allowed to continue.
            return true;
        }
    }

    /**
     * The command name, used in the refusal message.
     */
    abstract protected function destructiveGuardCommandName(): string;

    /**
     * The command line shown in the refusal message.
     */
    protected function destructiveGuardExample(): string
    {
        return $this->destructiveGuardCommandName().' --force';
    }
}
