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
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class ThemeLayoutStoreTest extends BaseTestCase
{
    use RefreshDatabase;

    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        $this->fixtureDir = sys_get_temp_dir().'/pb-layout-'.uniqid();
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

    private function writeRegistry(string $themeCode, array $codes): void
    {
        $dir = $this->fixtureDir.'/'.$themeCode.'/setup';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $entries = [];
        foreach ($codes as $code) {
            $entries[] = "        ['code' => '$code', 'view' => 'home.sections.$code'],";
        }

        file_put_contents(
            $dir.'/sections.php',
            "<?php\n\nreturn [\n".implode("\n", $entries)."\n    ];\n"
        );
    }

    /** AC8: without stored data the layout follows the registry order, all visible. */
    public function test_default_layout_follows_registry_order(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'scent', 'trust']);

        $instances = ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir);

        $this->assertCount(3, $instances);
        $this->assertSame('hero', $instances[0]['code']);
        $this->assertSame('scent', $instances[1]['code']);
        $this->assertSame('trust', $instances[2]['code']);

        foreach ($instances as $instance) {
            $this->assertTrue($instance['visible']);
            $this->assertSame('theme', $instance['origin']);
            $this->assertSame([], $instance['content']);
            $this->assertNotEmpty($instance['id']);
        }
    }

    /** A theme without a registry has no layout at all. */
    public function test_theme_without_registry_has_no_layout(): void
    {
        $this->assertSame([], ThemeLayoutStore::instances('vortex', $this->fixtureDir));
    }

    /** E3: the layout of one theme never leaks into another theme. */
    public function test_layout_is_isolated_per_theme(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);
        $this->writeRegistry('vortex', ['banner']);

        ThemeLayoutStore::save('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ]);

        $lindenhouse = ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir);
        $vortex      = ThemeLayoutStore::instances('vortex', $this->fixtureDir);

        $this->assertCount(1, $lindenhouse);
        $this->assertFalse($lindenhouse[0]['visible']);

        $this->assertCount(1, $vortex);
        $this->assertTrue($vortex[0]['visible']);
        $this->assertSame('banner', $vortex[0]['code']);
    }

    /** Saving the layout persists it and keeps the other themes intact. */
    public function test_saved_layout_is_read_back(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);

        ThemeLayoutStore::save('lindenhouse', [
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ]);

        $instances = ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir);

        $this->assertCount(2, $instances);
        $this->assertSame('trust', $instances[0]['code']);
        $this->assertSame('hero', $instances[1]['code']);
        $this->assertFalse($instances[1]['visible']);
    }

    /** An explicitly emptied layout must stay empty instead of falling back to the default. */
    public function test_stored_empty_layout_stays_empty(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);

        ThemeLayoutStore::save('lindenhouse', []);

        $this->assertSame([], ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir));
    }

    /** AC13 groundwork: instances of unknown sections survive in the stored layout. */
    public function test_unknown_section_instances_are_kept(): void
    {
        $this->writeRegistry('lindenhouse', ['hero']);

        ThemeLayoutStore::save('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_gone', 'code' => 'removed-by-theme-update', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $instances = ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir);

        $this->assertCount(2, $instances);
        $this->assertSame('removed-by-theme-update', $instances[1]['code']);
    }

    /** Broken stored data falls back to the default layout instead of breaking the page. */
    public function test_broken_stored_layout_falls_back_to_default(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);

        config(['inno.page_builder.theme_layouts' => ['lindenhouse' => 'not-an-array']]);

        $instances = ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir);

        $this->assertCount(2, $instances);
        $this->assertSame('hero', $instances[0]['code']);
    }

    /**
     * AC5：「从未编排」与「显式清空」是两种不同的状态，主题驱动文件必须能区分 ——
     * 前者渲染默认区块，后者渲染空首页。
     */
    public function test_never_stored_and_explicitly_emptied_are_different_states(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);

        // 从未编排：没有存储记录。
        $this->assertNull(ThemeLayoutStore::storedInstances('lindenhouse'));
        $this->assertFalse(ThemeLayoutStore::isEmptied('lindenhouse'));

        // 显式清空：存了空列表。
        ThemeLayoutStore::save('lindenhouse', []);

        $this->assertSame([], ThemeLayoutStore::storedInstances('lindenhouse'));
        $this->assertTrue(ThemeLayoutStore::isEmptied('lindenhouse'));
    }

    /** 越界的 view_path 在落库时就被丢弃 —— 不给前台留脏数据。 */
    public function test_view_path_outside_the_module_library_is_not_persisted(): void
    {
        $this->writeRegistry('lindenhouse', ['hero']);

        ThemeLayoutStore::save('lindenhouse', [
            [
                'id'        => 'sec_slideshow',
                'code'      => 'slideshow',
                'origin'    => 'plugin',
                'visible'   => true,
                'content'   => [],
                'view_path' => 'admin.setting.index',
            ],
        ]);

        $instances = ThemeLayoutStore::storedInstances('lindenhouse');

        $this->assertSame('', $instances[0]['view_path']);
    }
}
