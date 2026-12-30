<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Console;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use InnoShop\Common\Console\Commands\DBGuard\DatabaseResetOptIn;
use InnoShop\Common\Console\Commands\DBGuard\DbWipeGuard;
use InnoShop\Common\Console\Commands\DBGuard\MigrateFreshGuard;
use InnoShop\Common\Console\Commands\DBGuard\MigrateRefreshGuard;
use InnoShop\Common\Console\Commands\DBGuard\MigrateResetGuard;
use InnoShop\Common\Console\Commands\DBGuard\MigrateRollbackGuard;
use InnoShop\Common\Console\Commands\DBGuard\MigrateSchemaPathGuard;
use InnoShop\Common\Tests\TestCase;

/**
 * Regression test for the destructive-database guard.
 *
 * The guard exists because on 2026-12-12 a session ran `migrate:fresh`
 * against a local MySQL development database while debugging a test, which
 * wiped the whole local dataset. These tests lock two things down:
 *   1. the destructive commands are really taken over by the guard classes
 *      (dropping the registration in CommonServiceProvider must fail the suite);
 *   2. a database that holds data is not wiped.
 */
class DatabaseResetGuardTest extends TestCase
{
    /**
     * The opt-in value the process had when the test started.
     */
    private ?string $originalOptIn = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalOptIn = $this->readOptIn();
    }

    protected function tearDown(): void
    {
        $this->writeOptIn($this->originalOptIn);

        parent::tearDown();
    }

    /**
     * The guard tests must not depend on the ALLOW_DB_RESET value that
     * happens to sit in the process environment. The documented way to run
     * the suite is `ALLOW_DB_RESET=1 php artisan test`, and that opt-in
     * deliberately disables the guard — so the assertions below would fail
     * for the wrong reason. Each test therefore pins the opt-in itself.
     */
    public function test_destructive_commands_are_taken_over_by_the_guard(): void
    {
        $commands = Artisan::all();

        $this->assertInstanceOf(MigrateFreshGuard::class, $commands['migrate:fresh']);
        $this->assertInstanceOf(MigrateRefreshGuard::class, $commands['migrate:refresh']);
        $this->assertInstanceOf(MigrateResetGuard::class, $commands['migrate:reset']);
        $this->assertInstanceOf(MigrateRollbackGuard::class, $commands['migrate:rollback']);
        $this->assertInstanceOf(DbWipeGuard::class, $commands['db:wipe']);
        $this->assertInstanceOf(MigrateSchemaPathGuard::class, $commands['migrate']);
    }

    public function test_migrate_fresh_does_not_wipe_a_database_with_data(): void
    {
        $this->writeOptIn('');
        $this->sqliteFileConnectionWithData();

        $exitCode = Artisan::call('migrate:fresh', [
            '--database' => 'guard_probe',
            '--force'    => true,
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertTrue(DB::connection('guard_probe')->getSchemaBuilder()->hasTable('guard_probe_table'));
    }

    public function test_db_wipe_does_not_wipe_a_database_with_data(): void
    {
        $this->writeOptIn('');
        $this->sqliteFileConnectionWithData();

        $exitCode = Artisan::call('db:wipe', [
            '--database' => 'guard_probe',
            '--force'    => true,
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertTrue(DB::connection('guard_probe')->getSchemaBuilder()->hasTable('guard_probe_table'));
    }

    public function test_migrate_rollback_does_not_wipe_a_database_with_data(): void
    {
        $this->writeOptIn('');
        $this->sqliteFileConnectionWithData();

        $exitCode = Artisan::call('migrate:rollback', [
            '--database' => 'guard_probe',
            '--force'    => true,
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertTrue(DB::connection('guard_probe')->getSchemaBuilder()->hasTable('guard_probe_table'));
    }

    public function test_bounded_rollback_stays_allowed(): void
    {
        // The plugin uninstall path rolls back a single migration file
        // (PluginService::rollbackDatabase → migrate:rollback --step=1 --path=…),
        // which must not be blocked by the guard.
        $this->writeOptIn('');
        $this->sqliteFileConnectionWithData();

        $exitCode = Artisan::call('migrate:rollback', [
            '--database' => 'guard_probe',
            '--force'    => true,
            '--step'     => 1,
        ]);

        $this->assertNotSame(1, $exitCode);
    }

    public function test_opt_in_allows_the_destructive_command(): void
    {
        // The other way round: with the explicit opt-in the guard lets the
        // command through — that is the escape hatch the guard message points
        // at, so it must keep working.
        $this->writeOptIn('1');
        $this->sqliteFileConnectionWithData();

        $exitCode = Artisan::call('db:wipe', [
            '--database' => 'guard_probe',
            '--force'    => true,
        ]);

        $this->assertNotSame(1, $exitCode);
        $this->assertFalse(DB::connection('guard_probe')->getSchemaBuilder()->hasTable('guard_probe_table'));
    }

    /**
     * Read the captured opt-in value.
     */
    protected function readOptIn(): ?string
    {
        $property = new \ReflectionProperty(DatabaseResetOptIn::class, 'value');
        $property->setAccessible(true);

        return $property->getValue();
    }

    /**
     * Pin the captured opt-in value for the current test.
     */
    protected function writeOptIn(?string $value): void
    {
        $property = new \ReflectionProperty(DatabaseResetOptIn::class, 'value');
        $property->setAccessible(true);
        $property->setValue(null, $value);
    }

    /**
     * Register a SQLite file connection holding one table.
     */
    protected function sqliteFileConnectionWithData(): void
    {
        $path = sys_get_temp_dir().'/guard_probe_'.uniqid().'.sqlite';
        touch($path);

        config([
            'database.connections.guard_probe' => [
                'driver'   => 'sqlite',
                'database' => $path,
                'prefix'   => '',
            ],
        ]);

        DB::purge('guard_probe');

        $schema = DB::connection('guard_probe')->getSchemaBuilder();
        $schema->create('guard_probe_table', function ($table) {
            $table->increments('id');
        });

        // The migrator needs its repository table to look at.
        $schema->create('migrations', function ($table) {
            $table->increments('id');
            $table->integer('batch');
            $table->string('migration');
        });
    }
}
