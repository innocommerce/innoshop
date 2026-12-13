<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        if (! file_exists(storage_path('installed'))) {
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
        app()->forgetInstance('innoshop.settings.loaded');

        load_settings();

        $this->assertSame('1', config('inno.system.mcp_enabled'));
        $this->assertSame('1', system_setting('mcp_enabled'));
    }

    #[Test]
    public function test_the_settings_table_is_read_only_once_per_request(): void
    {
        SettingRepo::getInstance()->updateSystemValue('probe_key', 'first');
        app()->forgetInstance('innoshop.settings.loaded');

        DB::enableQueryLog();

        load_settings();
        load_settings();

        $settingsQueries = array_filter(
            DB::getQueryLog(),
            fn (array $query): bool => str_contains($query['query'], 'settings')
        );

        // The runtime marker makes the second call a no-op: one read per request.
        $this->assertCount(1, $settingsQueries);
        $this->assertSame('first', system_setting('probe_key'));
    }
}
