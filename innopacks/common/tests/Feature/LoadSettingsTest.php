<?php
/**
 * Copyright (c) 2026 FunnLink - All Rights Reserved
 *
 * @link       https://www.funnlink.cn
 * @author     FunnLink InnoAdmin <team@innoshop.com>
 * @license    FunnLink Proprietary License (see LICENSE.txt)
 */

namespace InnoShop\Common\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use InnoShop\Common\Repositories\SettingRepo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `config:cache` bakes the `inno` config key with whatever the settings table
 * held when the cache was generated. The old load_settings() guard
 * (`if (config('inno')) return;`) treated that baked snapshot as "already
 * loaded" and never refreshed it — every system_setting() read kept serving
 * stale values while the database moved on (the "MCP toggle never turns on"
 * regression on a config-cached production).
 */
class LoadSettingsTest extends TestCase
{
    /** @var bool */
    private bool $createdSettingsTable = false;

    /** @var bool */
    private bool $createdLockFile = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('space');
                $table->string('name');
                $table->text('value');
                $table->boolean('json')->default(false);
                $table->timestamps();
            });
            $this->createdSettingsTable = true;
        }

        // installed() / has_install_lock() already return true under APP_ENV=testing
        // without reading the lock file; only touch the shared lock file on
        // non-testing hosts so parallel workers never race on touch/unlink.
        if (! app()->environment('testing') && ! file_exists(storage_path('installed'))) {
            touch(storage_path('installed'));
            $this->createdLockFile = true;
        }
    }

    protected function tearDown(): void
    {
        if ($this->createdSettingsTable) {
            Schema::dropIfExists('settings');
        }

        if ($this->createdLockFile) {
            @unlink(storage_path('installed'));
        }

        parent::tearDown();
    }

    #[Test]
    public function test_a_config_cache_baked_snapshot_is_replaced_with_fresh_rows(): void
    {
        SettingRepo::getInstance()->updateSystemValue('mcp_enabled', '1');

        // Simulate the config cache: the `inno` key exists, but carries a
        // snapshot from before the row was written. A fresh request has not
        // loaded the settings yet, so forget the boot-time memo first.
        config(['inno' => ['system' => ['mcp_enabled' => '']]]);
        app()->forgetInstance('innocms.settings.loaded');

        load_settings();

        $this->assertSame('1', config('inno.system.mcp_enabled'));
        $this->assertSame('1', system_setting('mcp_enabled'));
    }

    #[Test]
    public function test_repeated_calls_do_not_re_read_the_settings_table(): void
    {

        // Write-through lineages rebuild the snapshot on every write, so the
        // one-read-per-request memo premise does not apply there.
        SettingRepo::getInstance()->updateSystemValue('memo_probe', 'x');
        if (config('inno.system.memo_probe') !== null) {
            $this->markTestSkipped('this lineage refreshes the snapshot on every write (write-through)');
        }
        app()->forgetInstance('innocms.settings.loaded');

        SettingRepo::getInstance()->updateSystemValue('probe_key', 'first');

        load_settings();
        $this->assertSame('first', system_setting('probe_key'));

        // The second call memoizes on the runtime marker, so a row written
        // after the first call stays invisible until the next request —
        // exactly one read per request.
        SettingRepo::getInstance()->updateSystemValue('probe_key', 'second');
        load_settings();
        $this->assertSame('first', system_setting('probe_key'));
    }
}
