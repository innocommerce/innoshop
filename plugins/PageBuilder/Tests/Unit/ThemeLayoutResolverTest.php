<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Log;
use Plugin\PageBuilder\Support\ThemeLayoutResolver;
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class ThemeLayoutResolverTest extends BaseTestCase
{
    use RefreshDatabase;

    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        $this->fixtureDir = sys_get_temp_dir().'/pb-resolver-'.uniqid();

        // The plugin is not booted inside the test process (installed() = false),
        // so its helper functions have to be registered manually.
        require_once base_path('plugins/PageBuilder/helpers.php');
    }

    protected function tearDown(): void
    {
        ThemeSectionRegistry::flush();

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

    private function writeRegistry(string $themeCode, array $sections): void
    {
        $dir = $this->fixtureDir.'/'.$themeCode.'/setup';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $entries = [];
        foreach ($sections as $section) {
            $entries[] = "        ['code' => '{$section['code']}', 'view' => '{$section['view']}'"
                .($section['first'] ?? false ? ", 'first' => true" : '')
                .(isset($section['fields']) ? ", 'fields' => ".$this->exportFields($section['fields']) : '')
                .(isset($section['content_note']) ? ", 'content_note' => ".var_export($section['content_note'], true) : '')
                .(isset($section['settings_url']) ? ", 'settings_url' => ".var_export($section['settings_url'], true) : '')
                .'],';
        }

        file_put_contents(
            $dir.'/sections.php',
            "<?php\n\nreturn [\n".implode("\n", $entries)."\n    ];\n"
        );
    }

    /**
     * Export field declarations as a PHP array literal for the fixture registry.
     *
     * @param  array  $fields
     * @return string
     */
    private function exportFields(array $fields): string
    {
        $parts = [];
        foreach ($fields as $field) {
            $default = array_key_exists('default', $field)
                ? ", 'default' => ".var_export($field['default'], true)
                : '';
            $parts[] = "['name' => '{$field['name']}', 'type' => '{$field['type']}'{$default}]";
        }

        return '['.implode(', ', $parts).']';
    }

    /**
     * @param  array  $instances
     */
    private function storeLayout(string $themeCode, array $instances): void
    {
        ThemeLayoutStore::save($themeCode, $instances);
    }

    /** T9: hidden instances are skipped for visitors. */
    public function test_hidden_instances_are_skipped_for_visitors(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
            ['code' => 'trust', 'view' => 'home.sections.trust'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertCount(1, $items);
        $this->assertSame('hero', $items[0]['code']);
        $this->assertFalse($items[0]['hidden']);
    }

    /** T9: hidden instances stay visible (flagged) in design mode so they can be restored. */
    public function test_hidden_instances_stay_available_in_design_mode(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
            ['code' => 'trust', 'view' => 'home.sections.trust'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, true);

        $this->assertCount(2, $items);
        $this->assertSame('trust', $items[1]['code']);
        $this->assertTrue($items[1]['hidden']);
    }

    /** T9: deleted instances are gone, the order follows the layout. */
    public function test_order_follows_the_layout_and_deleted_instances_are_gone(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
            ['code' => 'scent', 'view' => 'home.sections.scent'],
            ['code' => 'trust', 'view' => 'home.sections.trust'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertCount(2, $items);
        $this->assertSame('trust', $items[0]['code']);
        $this->assertSame('hero', $items[1]['code']);
    }

    /** T10: theme sections and inserted plugin modules can be mixed. */
    public function test_theme_and_plugin_instances_can_be_mixed(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
            ['code' => 'trust', 'view' => 'home.sections.trust'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_slideshow', 'code' => 'slideshow', 'origin' => 'plugin', 'visible' => true, 'content' => ['title' => 'Hi']],
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertCount(3, $items);

        $this->assertSame('hero', $items[0]['code']);
        $this->assertSame('theme', $items[0]['origin']);
        $this->assertSame('home.sections.hero', $items[0]['view']);

        $this->assertSame('slideshow', $items[1]['code']);
        $this->assertSame('plugin', $items[1]['origin']);
        $this->assertSame('PageBuilder::front.modules.slideshow', $items[1]['view']);
        $this->assertSame('sec_slideshow', $items[1]['data']['module_id']);
        $this->assertSame('Hi', $items[1]['data']['content']['title']);

        $this->assertSame('trust', $items[2]['code']);
        $this->assertSame('home.sections.trust', $items[2]['view']);
    }

    /**
     * A plugin module may carry its own view_path — but only inside the plugin
     * module library (`PageBuilder::front.modules.*`).
     *
     * The path ends up in an `@include()` on every front end request, so a
     * path pointing anywhere else would let a panel user render arbitrary
     * blade views (and their data) on the storefront.
     */
    public function test_plugin_instance_honours_its_view_path(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
        ]);

        $this->storeLayout('lindenhouse', [
            [
                'id'        => 'sec_custom',
                'code'      => 'custom_block',
                'origin'    => 'plugin',
                'visible'   => true,
                'content'   => [],
                'view_path' => 'PageBuilder::front.modules.custom_block',
            ],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertSame('PageBuilder::front.modules.custom_block', $items[0]['view']);
    }

    /** T12: instances of sections the theme does not declare (anymore) are skipped. */
    public function test_unknown_section_instances_are_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_gone', 'code' => 'removed-by-theme-update', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertCount(1, $items);
        $this->assertSame('hero', $items[0]['code']);
        Log::shouldHaveReceived('warning')->once();
    }

    /** AC13: an instance of a section the theme no longer declares is marked invalid. */
    public function test_unknown_section_instances_are_marked_invalid_in_design_mode(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_gone', 'code' => 'removed-by-theme-update', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, true);

        $this->assertCount(2, $items);
        $this->assertFalse($items[0]['invalid']);
        $this->assertTrue($items[1]['invalid']);
        $this->assertSame('removed-by-theme-update', $items[1]['code']);
        $this->assertSame('', $items[1]['view']);
    }

    /** A section that declares `first => true` is pinned to the top. */
    public function test_first_sections_are_pinned_to_the_top(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero', 'first' => true],
            ['code' => 'trust', 'view' => 'home.sections.trust'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertCount(2, $items);
        $this->assertSame('hero', $items[0]['code']);
        $this->assertSame('trust', $items[1]['code']);
        // The pinned flag is what the designer canvas uses to hide the
        // move buttons and to reject drag-drops above the pinned section.
        $this->assertTrue($items[0]['pinned']);
        $this->assertFalse($items[1]['pinned']);
    }

    /** A theme without registry has no items at all. */
    public function test_theme_without_registry_has_no_items(): void
    {
        $this->assertSame([], ThemeLayoutResolver::items('vortex', $this->fixtureDir, false));
    }

    /**
     * Editability follows the registry fields: a theme instance (native or
     * inserted copy) is editable when its section declares fields; sections
     * without fields keep their content in the theme settings panel. Plugin
     * modules always bring their own editor.
     */
    public function test_editability_follows_the_registry_fields(): void
    {
        $this->writeRegistry('lindenhouse', [
            [
                'code'   => 'hero',
                'view'   => 'home.sections.hero',
                'fields' => [
                    ['name' => 'title', 'type' => 'locale-text'],
                ],
            ],
            ['code' => 'trust', 'view' => 'home.sections.trust'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_hero_1', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => ['title' => 'Hi']],
            ['id' => 'mod_1', 'code' => 'slideshow', 'origin' => 'plugin', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, true);

        $this->assertCount(4, $items);
        // Native hero declares fields → editable in the builder.
        $this->assertTrue($items[0]['editable']);
        // Native trust declares no fields → stays in the theme settings panel.
        $this->assertFalse($items[1]['editable']);
        // Inserted copies and plugin modules keep their editors.
        $this->assertTrue($items[2]['editable']);
        $this->assertTrue($items[3]['editable']);
    }

    /**
     * A section that is not editable in the builder still tells the designer
     * where its content lives: the theme declares it in the registry and the
     * item carries it, so the designer can point at the real place instead of
     * guessing a generic one.
     */
    public function test_items_carry_the_declared_content_location(): void
    {
        $this->writeRegistry('lindenhouse', [
            [
                'code'         => 'trust',
                'view'         => 'home.sections.trust',
                'content_note' => 'Managed on the theme settings page.',
                'settings_url' => 'themes_settings.index#tab-setting-home',
            ],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, true);

        $this->assertCount(1, $items);
        $this->assertFalse($items[0]['editable']);
        $this->assertSame('Managed on the theme settings page.', $items[0]['content_note']);
        $this->assertStringContainsString('themes/settings', $items[0]['settings_url']);
        $this->assertStringEndsWith('#tab-setting-home', $items[0]['settings_url']);
    }

    /**
     * A native instance overrides only the fields it fills: unfilled fields
     * resolve to empty so the theme partial falls back per field to the theme
     * settings panel. An inserted copy instead gets the registry defaults so
     * it renders as a standalone section.
     */
    public function test_native_instances_fall_back_per_field_without_registry_defaults(): void
    {
        $this->writeRegistry('lindenhouse', [
            [
                'code'   => 'hero',
                'view'   => 'home.sections.hero',
                'fields' => [
                    ['name' => 'title', 'type' => 'locale-text'],
                    ['name' => 'subtitle', 'type' => 'locale-text', 'default' => ['zh-cn' => '默认副标题', 'en' => 'Default subtitle']],
                ],
            ],
        ]);

        $content = ['title' => ['zh-cn' => '自定义标题', 'en' => 'Custom title']];

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => $content],
            ['id' => 'sec_hero_1', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => $content],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false, 'zh-cn');

        // Native: filled field wins, unfilled field resolves to '' (partial
        // falls back to the theme settings panel), and the instance is flagged.
        $this->assertSame('自定义标题', $items[0]['data']['content']['title']);
        $this->assertSame('', $items[0]['data']['content']['subtitle']);
        $this->assertTrue($items[0]['overridden']);

        // Copy: unfilled field gets the registry default (standalone render).
        $this->assertSame('自定义标题', $items[1]['data']['content']['title']);
        $this->assertSame('默认副标题', $items[1]['data']['content']['subtitle']);
        $this->assertFalse($items[1]['overridden']);
    }

    /** A native instance without content is not flagged as overridden. */
    public function test_native_instance_without_content_is_not_overridden(): void
    {
        $this->writeRegistry('lindenhouse', [
            [
                'code'   => 'hero',
                'view'   => 'home.sections.hero',
                'fields' => [
                    ['name' => 'title', 'type' => 'locale-text'],
                ],
            ],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, true);

        $this->assertFalse($items[0]['overridden']);
        $this->assertSame([], $items[0]['data']['content']);
    }

    /**
     * AC5/E4：编排里的实例全部失效（主题升级改了区块 code）时，
     * 首页不能白屏 —— 回落到默认布局（注册表顺序、全部可见）。
     */
    public function test_layout_with_only_invalid_instances_falls_back_to_the_default_layout(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
            ['code' => 'trust', 'view' => 'home.sections.trust'],
        ]);

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_gone', 'code' => 'renamed-by-theme-update', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertCount(2, $items);
        $this->assertSame('hero', $items[0]['code']);
        $this->assertSame('trust', $items[1]['code']);
    }

    /**
     * AC5：显式清空的编排（管理员把区块全删了）必须真的渲染成空，
     * 不能回落成默认区块。
     */
    public function test_explicitly_emptied_layout_renders_no_items(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
        ]);

        $this->storeLayout('lindenhouse', []);

        $this->assertSame([], ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false));
    }

    /**
     * AC6：插件模块的 view_path 只能指向模块库内部。
     * 越界的路径（历史遗留脏数据 / 被构造出来的请求参数）必须被丢弃。
     */
    public function test_view_path_outside_the_module_library_is_rejected(): void
    {
        $this->writeRegistry('lindenhouse', [
            ['code' => 'hero', 'view' => 'home.sections.hero'],
        ]);

        $this->storeLayout('lindenhouse', [
            [
                'id'        => 'sec_slideshow',
                'code'      => 'slideshow',
                'origin'    => 'plugin',
                'visible'   => true,
                'content'   => ['title' => 'Hi'],
                'view_path' => 'admin.setting.index',
            ],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertSame('PageBuilder::front.modules.slideshow', $items[0]['view']);
    }
}
