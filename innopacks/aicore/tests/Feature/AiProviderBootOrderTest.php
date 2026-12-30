<?php
/**
 * Copyright (c) 2026 FunnLink - All Rights Reserved
 *
 * @link       https://www.funnlink.cn
 * @author     FunnLink InnoAdmin <team@innoshop.com>
 * @license    FunnLink Proprietary License (see LICENSE.txt)
 */

namespace InnoShop\Aicore\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use InnoShop\Aicore\AicoreServiceProvider;
use InnoShop\Common\Models\Setting;
use InnoShop\Common\Repositories\SettingRepo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Throwable;

/**
 * A provider saved in the panel must reach config('ai.providers.*') at runtime.
 *
 * The regression: this provider boots before the packs that load the settings
 * (panel / front / restapi), so the settings were not in the config yet when
 * the AI config was built — a panel-configured provider (with a valid key)
 * never reached the runtime and the assistant reported "not configured".
 */
class AiProviderBootOrderTest extends TestCase
{
    /** @var bool */
    private bool $createdLockFile = false;

    /** @var bool */
    private bool $createdSettingsTable = false;

    protected function setUp(): void
    {
        parent::setUp();

        // The common pack owns the settings table; not every host migrates it in
        // its test suite, so the test brings its own minimal copy.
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
        $lock = storage_path('installed');
        if (! app()->environment('testing') && ! file_exists($lock)) {
            touch($lock);
            $this->createdLockFile = true;
        }
    }

    protected function tearDown(): void
    {
        if ($this->createdLockFile) {
            @unlink(storage_path('installed'));
        }

        if ($this->createdSettingsTable) {
            Schema::dropIfExists('settings');
        }

        parent::tearDown();
    }

    #[Test]
    public function test_panel_configured_provider_reaches_the_runtime_config(): void
    {
        try {
            SettingRepo::getInstance()->updateSystemValue('ai_providers', json_encode([[
                'code'    => 'aicore-boot-order-test',
                'name'    => 'Boot Order Test',
                'driver'  => 'openai',
                'api_key' => 'boot-order-key',
                'models'  => ['text' => 'test-model'],
            ]]));
            SettingRepo::getInstance()->updateSystemValue('ai_text_provider', 'aicore-boot-order-test');
        } catch (Throwable $e) {
            $this->markTestSkipped('the settings table of this host is scoped in a way this test does not model: '.$e->getMessage());
        }

        // The multisite hosts scope the settings by shop: the row written here
        // stays invisible to the loader, so the scenario cannot be built.
        if (Setting::query()->count() === 0) {
            $this->markTestSkipped('the settings of this host are not reachable from the test');
        }

        // The state of a fresh request: the settings are not in the config yet
        // AND the per-request reload memo (bound by the boot-time load_settings
        // call in CommonServiceProvider) is gone — a fresh request means a fresh
        // container, so the memo must be forgotten for load_settings() to
        // actually re-read the table.
        config(['inno' => null]);
        app()->forgetInstance('innocms.settings.loaded');

        (new TestableAicoreServiceProvider($this->app))->loadAiConfigForTest();

        $this->assertSame('boot-order-key', config('ai.providers.aicore-boot-order-test.key'));
        $this->assertSame('test-model', config('ai.providers.aicore-boot-order-test.model'));
        $this->assertSame('aicore-boot-order-test', config('ai.default'));
    }
}

/**
 * Exposes the protected seam (the provider boot itself would re-register the
 * core tools, which is not what this test is about).
 */
class TestableAicoreServiceProvider extends AicoreServiceProvider
{
    public function loadAiConfigForTest(): void
    {
        $this->loadAiConfig();
    }
}
