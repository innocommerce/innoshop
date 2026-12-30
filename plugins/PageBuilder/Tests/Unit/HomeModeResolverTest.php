<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;
use Plugin\PageBuilder\Support\HomeModeResolver;

class HomeModeResolverTest extends BaseTestCase
{
    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();
        config()->offsetUnset('inno');
        $this->fixtureDir = sys_get_temp_dir().'/pb-resolver-'.uniqid();
    }

    protected function tearDown(): void
    {
        if ($this->fixtureDir !== '' && is_dir($this->fixtureDir)) {
            $this->deleteDir($this->fixtureDir);
        }
        parent::tearDown();
    }

    private function deleteDir(string $dir): void
    {
        foreach (glob($dir.'/*') ?: [] as $item) {
            is_dir($item) ? $this->deleteDir($item) : unlink($item);
        }
        rmdir($dir);
    }

    /** 新站点：无开关、无数据 → 不接管首页，回落主题渲染 */
    public function test_defaults_to_theme_home_when_nothing_configured(): void
    {
        $this->assertFalse(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 存量站点：已有保存的首页模块数据 → 默认接管（向后兼容，行为不变） */
    public function test_defaults_to_builder_home_with_existing_modules(): void
    {
        config([
            'inno.system.theme'            => 'unit-test-no-such-theme',
            'inno.page_builder.modules'    => ['modules' => [['code' => 'slideshow']]],
        ]);

        $this->assertTrue(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 显式开关关：即使存量有数据也回落主题（站长主动止损） */
    public function test_explicit_off_wins_over_existing_modules(): void
    {
        config([
            'inno.page_builder.modules'     => ['modules' => [['code' => 'slideshow']]],
            'inno.page_builder.home_enabled' => false,
        ]);

        $this->assertFalse(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 显式开关开：无数据也接管（纯插件首页模式） */
    public function test_explicit_on_wins_over_missing_modules(): void
    {
        config([
            'inno.system.theme'              => 'unit-test-no-such-theme',
            'inno.page_builder.home_enabled' => true,
        ]);

        $this->assertTrue(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 开关值兼容字符串存储（面板保存可能落 '0'/'1' 字符串） */
    public function test_string_toggle_values_are_normalized(): void
    {
        config([
            'inno.system.theme'              => 'unit-test-no-such-theme',
            'inno.page_builder.home_enabled' => '1',
        ]);
        $this->assertTrue(HomeModeResolver::shouldRenderBuilderHome());

        config(['inno.page_builder.home_enabled' => '0']);
        $this->assertFalse(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 三态开关的「自动」：无首页数据 → 主题渲染（不能因为 auto 是非空串就当成开启） */
    public function test_auto_switch_without_modules_falls_back_to_theme_home(): void
    {
        config([
            'inno.system.theme'              => 'unit-test-no-such-theme',
            'inno.page_builder.home_enabled' => 'auto',
        ]);

        $this->assertFalse(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 三态开关的「自动」+ 存量首页数据 → 继续接管（老站点行为不变） */
    public function test_auto_switch_with_existing_modules_keeps_builder_home(): void
    {
        config([
            'inno.system.theme'              => 'unit-test-no-such-theme',
            'inno.page_builder.home_enabled' => 'auto',
            'inno.page_builder.modules'      => ['modules' => [['code' => 'slideshow']]],
        ]);

        $this->assertTrue(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 三态开关的字符串值：'0' 显式关 / '1' 显式开 */
    public function test_select_switch_values_are_normalized(): void
    {
        config([
            'inno.system.theme'              => 'unit-test-no-such-theme',
            'inno.page_builder.home_enabled' => '0',
        ]);
        $this->assertFalse(HomeModeResolver::shouldRenderBuilderHome());

        config(['inno.page_builder.home_enabled' => '1']);
        $this->assertTrue(HomeModeResolver::shouldRenderBuilderHome());
    }

    /** 适配主题（setup/sections.php 存在）→ 首页永远由主题驱动，开关无效 */
    public function test_adapted_theme_always_renders_theme_home(): void
    {
        mkdir($this->fixtureDir.'/lindenhouse/setup', 0777, true);
        file_put_contents($this->fixtureDir.'/lindenhouse/setup/sections.php', '<?php return [];');

        config(['inno.system.theme' => 'lindenhouse', 'inno.page_builder.home_enabled' => true]);

        $this->assertFalse(HomeModeResolver::shouldRenderBuilderHome('lindenhouse', $this->fixtureDir));
    }

    /** 未适配主题正常按开关/数据判定 */
    public function test_non_adapted_theme_follows_toggle(): void
    {
        mkdir($this->fixtureDir.'/vortex/setup', 0777, true);

        config(['inno.page_builder.home_enabled' => true]);

        $this->assertTrue(HomeModeResolver::shouldRenderBuilderHome('vortex', $this->fixtureDir));
    }

    /** 主题 code 异常（空串）→ 安全侧：回落主题渲染 */
    public function test_blank_theme_code_falls_back_to_theme_home(): void
    {
        config(['inno.page_builder.home_enabled' => true]);

        $this->assertFalse(HomeModeResolver::shouldRenderBuilderHome(''));
    }
}
