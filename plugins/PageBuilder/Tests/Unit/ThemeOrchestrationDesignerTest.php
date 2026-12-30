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
use Illuminate\Support\Facades\View;
use InnoShop\Common\Models\Page;
use Plugin\PageBuilder\Controllers\Front\HomeController;
use Plugin\PageBuilder\Services\PageBuilderService;
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class ThemeOrchestrationDesignerTest extends BaseTestCase
{
    use RefreshDatabase;

    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        $this->fixtureDir = sys_get_temp_dir().'/pb-orchestration-'.uniqid();

        // The plugin is not booted inside the test process (installed() = false),
        // so its view namespace and helper functions have to be registered manually.
        View::addNamespace('PageBuilder', base_path('plugins/PageBuilder/Views'));
        require_once base_path('plugins/PageBuilder/helpers.php');
    }

    protected function tearDown(): void
    {
        ThemeSectionRegistry::flush();
        ThemeSectionRegistry::useBasePath(null);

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
            $entries[] = "        ['code' => '$code', 'view' => 'home.sections.$code', 'title' => '".ucfirst($code)."'],";
        }

        file_put_contents(
            $dir.'/sections.php',
            "<?php\n\nreturn [\n".implode("\n", $entries)."\n    ];\n"
        );
    }

    private function useTheme(string $themeCode): void
    {
        config(['inno.system.theme' => $themeCode]);
        ThemeSectionRegistry::useBasePath($this->fixtureDir);
    }

    /** AC7: an adapted theme exposes its sections as a separate library group. */
    public function test_adapted_theme_exposes_theme_sections_in_the_designer_source(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'scent', 'trust']);
        $this->useTheme('lindenhouse');

        $data = (new PageBuilderService)->getPageData('home');

        $this->assertTrue($data['source']['orchestration']);
        $this->assertSame('lindenhouse', $data['source']['theme_code']);

        $this->assertCount(3, $data['source']['theme_sections']);
        $this->assertSame('hero', $data['source']['theme_sections'][0]['code']);
        $this->assertSame('home.sections.hero', $data['source']['theme_sections'][0]['view']);

        // The plugin module library stays untouched next to the theme sections.
        $this->assertNotEmpty($data['source']['modules']);
        $this->assertSame('slideshow', $data['source']['modules'][0]['code']);
    }

    /** AC12: a theme without a registry keeps the plain module designer. */
    public function test_non_adapted_theme_has_no_orchestration(): void
    {
        $this->useTheme('vortex');

        $data = (new PageBuilderService)->getPageData('home');

        $this->assertFalse($data['source']['orchestration']);
        $this->assertSame([], $data['source']['theme_sections']);
        $this->assertSame([], $data['design_settings']['layout']);
    }

    /** Single pages keep the legacy module designer. */
    public function test_single_page_never_uses_orchestration(): void
    {
        $this->writeRegistry('lindenhouse', ['hero']);
        $this->useTheme('lindenhouse');

        $page = Page::query()->create([
            'slug'   => 'pb-orchestration-probe',
            'active' => true,
            'viewed' => 0,
        ]);

        $data = (new PageBuilderService)->getPageData((string) $page->id);

        $this->assertFalse($data['source']['orchestration']);
        $this->assertSame([], $data['source']['theme_sections']);
        $this->assertSame([], $data['design_settings']['layout']);
    }

    /** AC9: the designer receives the stored layout so it can show the current arrangement. */
    public function test_layout_is_exposed_to_the_designer(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);
        $this->useTheme('lindenhouse');

        ThemeLayoutStore::save('lindenhouse', [
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => false, 'content' => []],
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        // Saving rebuilds the whole `inno` config from the database, so the
        // test theme has to be declared again.
        $this->useTheme('lindenhouse');

        $data = (new PageBuilderService)->getPageData('home');

        $layout = $data['design_settings']['layout'];
        $this->assertCount(2, $layout);
        $this->assertSame('trust', $layout[0]['code']);
        $this->assertFalse($layout[0]['visible']);
        $this->assertSame('hero', $layout[1]['code']);
    }

    /** Saving the layout persists it under the active theme code. */
    public function test_saving_the_layout_persists_it_for_the_active_theme(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);
        $this->useTheme('lindenhouse');

        $result = (new PageBuilderService)->saveThemeLayout([
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ]);

        $this->assertSame('lindenhouse', $result['theme_code']);
        $this->assertCount(2, $result['instances']);
        $this->assertFalse($result['instances'][1]['visible']);

        $stored = ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir);
        $this->assertCount(2, $stored);
        $this->assertSame('hero', $stored[0]['code']);
        $this->assertFalse($stored[1]['visible']);
    }

    /** E3: the layout of one theme never leaks into another theme. */
    public function test_saved_layout_is_isolated_per_theme(): void
    {
        $this->writeRegistry('lindenhouse', ['hero']);
        $this->writeRegistry('vortex', ['banner']);
        $this->useTheme('lindenhouse');

        (new PageBuilderService)->saveThemeLayout([
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ]);

        $this->assertCount(1, ThemeLayoutStore::instances('vortex', $this->fixtureDir));
        $this->assertTrue(ThemeLayoutStore::instances('vortex', $this->fixtureDir)[0]['visible']);
    }

    /** The designer canvas of an adapted theme renders the orchestration items. */
    public function test_design_mode_renders_the_orchestration_canvas(): void
    {
        $this->writeRegistry('lindenhouse', ['hero', 'trust']);
        $this->useTheme('lindenhouse');

        $this->app['request']->query->add(['design' => '1']);
        $this->actingAsAdmin();

        $result = (new HomeController())->index();

        $this->assertSame('PageBuilder::front.home', $result->getName());

        $data = $result->getData();
        $this->assertTrue($data['orchestration']);
        $this->assertCount(2, $data['items']);
        $this->assertSame('hero', $data['items'][0]['code']);
        $this->assertSame('home.sections.hero', $data['items'][0]['view']);
    }

    /** A theme without a registry keeps the legacy module canvas even in design mode. */
    public function test_design_mode_keeps_the_legacy_canvas_for_unadapted_themes(): void
    {
        $this->useTheme('vortex');

        $this->app['request']->query->add(['design' => '1']);
        $this->actingAsAdmin();

        $result = (new HomeController())->index();

        $this->assertSame('PageBuilder::front.home', $result->getName());
        $this->assertArrayNotHasKey('items', $result->getData());
    }
}
