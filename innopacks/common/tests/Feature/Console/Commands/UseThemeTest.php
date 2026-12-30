<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Console\Commands;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use InnoShop\Common\Tests\TestCase;

class UseThemeTest extends TestCase
{
    private string $themeCode = 'test_theme_use_cmd';

    protected function tearDown(): void
    {
        File::deleteDirectory(theme_path($this->themeCode));
        File::deleteDirectory(public_path('static/themes/'.$this->themeCode));

        parent::tearDown();
    }

    public function test_switches_theme_and_syncs_public_assets(): void
    {
        $this->createTempTheme();

        $exit = Artisan::call('theme:use', ['code' => $this->themeCode]);

        $this->assertSame(0, $exit);
        $this->assertSame($this->themeCode, system_setting('theme'));
        $this->assertFileExists(public_path('static/themes/'.$this->themeCode.'/css/app.css'));
        $this->assertStringContainsString('body { color: red; }', File::get(public_path('static/themes/'.$this->themeCode.'/css/app.css')));
    }

    public function test_default_code_clears_theme_setting(): void
    {
        $this->createTempTheme();
        Artisan::call('theme:use', ['code' => $this->themeCode]);
        $this->assertSame($this->themeCode, system_setting('theme'));

        $exit = Artisan::call('theme:use', ['code' => 'default']);

        $this->assertSame(0, $exit);
        $this->assertSame('', system_setting('theme'));
    }

    public function test_nonexistent_theme_fails_and_keeps_current_setting(): void
    {
        // A theme must exist for the command to list the available ones;
        // the storefront ships no themes by default, so create one.
        $this->createTempTheme();

        Artisan::call('theme:use', ['code' => 'default']);

        $exit = Artisan::call('theme:use', ['code' => 'theme_that_does_not_exist']);

        $this->assertSame(1, $exit);
        $this->assertSame('', system_setting('theme'));

        // Artisan::output() drains the buffer, so capture it once.
        $output = Artisan::output();
        $this->assertStringContainsString('Available themes:', $output);
        $this->assertStringContainsString($this->themeCode, $output);
    }

    public function test_invalid_theme_code_fails(): void
    {
        $exit = Artisan::call('theme:use', ['code' => '../escape']);

        $this->assertSame(1, $exit);
    }

    private function createTempTheme(): void
    {
        File::ensureDirectoryExists(theme_path($this->themeCode.'/views'));
        File::ensureDirectoryExists(theme_path($this->themeCode.'/public/css'));
        File::put(theme_path($this->themeCode.'/public/css/app.css'), 'body { color: red; }');
    }
}
