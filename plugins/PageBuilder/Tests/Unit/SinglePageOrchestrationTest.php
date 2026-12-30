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
use Illuminate\Support\Facades\View;
use InnoShop\Common\Models\Page;
use InnoShop\Common\Models\PageModule;
use InnoShop\Common\Repositories\SettingRepo;
use Plugin\PageBuilder\Controllers\Front\PageController;
use Plugin\PageBuilder\Services\PageBuilderService;
use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Support\ThemeLayoutResolver;
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 单页编排（C 方案）：主题在 setup/page-sections.php 声明单页区块后，
 * 单页可像首页一样编排；未声明的页面保持既有行为。
 */
class SinglePageOrchestrationTest extends BaseTestCase
{
    use RefreshDatabase;

    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        FrontEffectsAssets::setLayoutItemsForTest([], false);
        $this->fixtureDir = sys_get_temp_dir().'/pb-page-orch-'.uniqid();

        View::addNamespace('PageBuilder', base_path('plugins/PageBuilder/Views'));
        require_once base_path('plugins/PageBuilder/helpers.php');
    }

    protected function tearDown(): void
    {
        ThemeSectionRegistry::flush();
        ThemeSectionRegistry::useBasePath(null);
        FrontEffectsAssets::setLayoutItemsForTest([], false);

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

    private function writePageRegistry(string $themeCode, string $content): void
    {
        $dir = $this->fixtureDir.'/'.$themeCode.'/setup';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($dir.'/page-sections.php', $content);
    }

    private function writeHomeRegistry(string $themeCode, array $codes): void
    {
        $dir = $this->fixtureDir.'/'.$themeCode.'/setup';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $entries = [];
        foreach ($codes as $code) {
            $entries[] = "    ['code' => '$code', 'view' => 'home.sections.$code'],";
        }
        file_put_contents($dir.'/sections.php', "<?php\n\nreturn [\n".implode("\n", $entries)."\n];\n");
    }

    private function writeAboutPageRegistry(string $themeCode): void
    {
        $this->writePageRegistry($themeCode, <<<'PHP'
            <?php

            return [
                'about' => [
                    ['code' => 'about-hero', 'title' => 'Hero', 'view' => 'pages.about.sections.hero', 'first' => true],
                    ['code' => 'about-intro', 'title' => 'Intro', 'view' => 'pages.about.sections.intro', 'fields' => [
                        ['name' => 'title', 'type' => 'locale-text', 'label' => 'Title', 'default' => ['en' => 'Default title']],
                    ]],
                ],
            ];
            PHP);
    }

    private function useTheme(string $themeCode): void
    {
        config(['inno.system.theme' => $themeCode]);
        ThemeSectionRegistry::useBasePath($this->fixtureDir);
    }

    private function createPage(string $slug): Page
    {
        return Page::query()->create([
            'slug'   => $slug,
            'active' => true,
            'viewed' => 0,
        ]);
    }

    /** AJAX preview fragments must carry section-pushed header assets (external pack CSS). */
    public function test_preview_fragment_includes_pushed_header_assets(): void
    {
        $viewsDir = $this->fixtureDir.'/views';
        mkdir($viewsDir.'/front/sections', 0777, true);
        file_put_contents($viewsDir.'/front/sections/pb-fake-pack.blade.php',
            "@push('header')<link rel=\"stylesheet\" href=\"/fixture-pack.css\">@endpush\n@push('footer')<script>window.__pbFixtureInit=(window.__pbFixtureInit||0)+1;</script>@endpush\n<div class=\"pack-grid\">OK</div>");
        $finder = View::getFinder();
        $hints  = method_exists($finder, 'getHints') ? ($finder->getHints()['PageBuilder'] ?? []) : [];
        View::addNamespace('PageBuilder', array_merge([$viewsDir], (array) $hints));

        $this->actingAsAdmin();
        config(['inno.system.theme' => 'lindenhouse']);

        $request = \Illuminate\Http\Request::create('/panel/pbuilder/contact/layout/preview?design=1', 'POST', [
            'instance_id' => 'inst_prev1',
            'code'        => 'pb-fake-pack',
            'origin'      => 'plugin',
            'view_path'   => 'PageBuilder::front.sections.pb-fake-pack',
            'content'     => [],
        ]);
        $controller = new \Plugin\PageBuilder\Controllers\Panel\PageBuilderController(
            app(\Plugin\PageBuilder\Services\PageBuilderService::class)
        );
        $html = $controller->previewLayoutInstance($request, null);

        $this->assertStringContainsString('pack-grid', $html);
        $this->assertStringContainsString('/fixture-pack.css', $html);
        $this->assertStringContainsString('window.__pbFixtureInit', $html);
    }

    /** AC1: per-page registry loads and normalizes; home registry is unaffected. */
    public function test_page_registry_loads_for_declared_page_only(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        $this->writeHomeRegistry('lindenhouse', ['hero']);

        $sections = ThemeSectionRegistry::loadForPage('lindenhouse', 'about', $this->fixtureDir);

        $this->assertCount(2, $sections);
        $this->assertSame('about-hero', $sections[0]['code']);
        $this->assertSame('pages.about.sections.hero', $sections[0]['view']);
        $this->assertTrue($sections[0]['first']);
        $this->assertSame('locale-text', $sections[1]['fields'][0]['type']);

        $this->assertTrue(ThemeSectionRegistry::pageExists('lindenhouse', 'about', $this->fixtureDir));
        $this->assertFalse(ThemeSectionRegistry::pageExists('lindenhouse', 'service', $this->fixtureDir));
        $this->assertSame([], ThemeSectionRegistry::loadForPage('lindenhouse', 'service', $this->fixtureDir));

        // Home registry semantics unchanged.
        $this->assertCount(1, ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir));
        $this->assertTrue(ThemeSectionRegistry::exists('lindenhouse', $this->fixtureDir));
    }

    /** AC1: a theme without setup/page-sections.php declares no single page. */
    public function test_theme_without_page_registry_declares_no_pages(): void
    {
        $this->writeHomeRegistry('lindenhouse', ['hero']);

        $this->assertFalse(ThemeSectionRegistry::pageExists('lindenhouse', 'about', $this->fixtureDir));
        $this->assertSame([], ThemeSectionRegistry::loadForPage('lindenhouse', 'about', $this->fixtureDir));
    }

    /** AC2: default page layout follows the page registry order. */
    public function test_page_layout_defaults_to_page_registry_order(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');

        $instances = ThemeLayoutStore::pageInstances('lindenhouse', 'about', $this->fixtureDir);

        $this->assertCount(2, $instances);
        $this->assertSame('about-hero', $instances[0]['code']);
        $this->assertSame('sec_about-hero', $instances[0]['id']);
        $this->assertSame('about-intro', $instances[1]['code']);
        $this->assertTrue($instances[0]['visible']);
        $this->assertNull(ThemeLayoutStore::storedPageInstances('lindenhouse', 'about'));
        $this->assertFalse(ThemeLayoutStore::isPageEmptied('lindenhouse', 'about'));
    }

    /** AC2: saving a page layout is isolated per page and never wipes the home layout. */
    public function test_saving_page_layout_is_isolated_from_home_and_other_pages(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        $this->writeHomeRegistry('lindenhouse', ['hero', 'trust']);

        ThemeLayoutStore::save('lindenhouse', [
            ['id' => 'sec_hero', 'code' => 'hero', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ]);
        ThemeLayoutStore::savePage('lindenhouse', 'about', [
            ['id' => 'sec_about-intro', 'code' => 'about-intro', 'origin' => 'theme', 'visible' => true, 'content' => ['title' => ['en' => 'Hi']]],
        ]);

        $this->assertCount(1, ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir));
        $this->assertFalse(ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir)[0]['visible']);

        $pageLayout = ThemeLayoutStore::pageInstances('lindenhouse', 'about', $this->fixtureDir);
        $this->assertCount(1, $pageLayout);
        $this->assertSame('about-intro', $pageLayout[0]['code']);
        $this->assertSame(['title' => ['en' => 'Hi']], $pageLayout[0]['content']);

        // Saving the home layout again keeps the stored page layout.
        ThemeLayoutStore::save('lindenhouse', [
            ['id' => 'sec_trust', 'code' => 'trust', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);
        $this->assertCount(1, ThemeLayoutStore::pageInstances('lindenhouse', 'about', $this->fixtureDir));
    }

    /** AC2: an explicitly emptied page layout stays empty. */
    public function test_emptied_page_layout_is_detected(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        ThemeLayoutStore::savePage('lindenhouse', 'about', []);

        $this->assertTrue(ThemeLayoutStore::isPageEmptied('lindenhouse', 'about'));
        $this->assertSame([], ThemeLayoutStore::pageInstances('lindenhouse', 'about', $this->fixtureDir));
        $this->assertFalse(ThemeLayoutStore::isEmptied('lindenhouse'));
    }

    /** AC2: legacy raw-list home storage stays readable and writable next to page layouts. */
    public function test_legacy_home_layout_storage_is_preserved_when_saving_a_page(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        SettingRepo::getInstance()->updatePluginValue('page_builder', ThemeLayoutStore::SETTING_KEY, [
            'lindenhouse' => [
                ['id' => 'sec_legacy', 'code' => 'legacy', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ],
        ]);

        ThemeLayoutStore::savePage('lindenhouse', 'about', [
            ['id' => 'sec_about-hero', 'code' => 'about-hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $home = ThemeLayoutStore::instances('lindenhouse', $this->fixtureDir);
        $this->assertCount(1, $home);
        $this->assertSame('sec_legacy', $home[0]['id']);

        // Saving the home layout in the new format keeps the page layout too.
        ThemeLayoutStore::save('lindenhouse', [
            ['id' => 'sec_home', 'code' => 'home', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $storedPage = ThemeLayoutStore::storedPageInstances('lindenhouse', 'about');
        $this->assertNotNull($storedPage);
        $this->assertSame('about-hero', $storedPage[0]['code']);
    }

    /** AC3: page items resolve with pinning and default fallback. */
    public function test_page_items_resolve_with_pin_and_invalid_fallback(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');

        $items = ThemeLayoutResolver::pageItems('about', 'lindenhouse', $this->fixtureDir, false);
        $this->assertCount(2, $items);
        $this->assertSame('about-hero', $items[0]['code']);
        $this->assertSame('pages.about.sections.hero', $items[0]['view']);
        $this->assertTrue($items[0]['pinned']);

        // Stored layout puts intro first, hero later — first => true pins hero on top.
        ThemeLayoutStore::savePage('lindenhouse', 'about', [
            ['id' => 'sec_about-intro', 'code' => 'about-intro', 'origin' => 'theme', 'visible' => true, 'content' => []],
            ['id' => 'sec_about-hero', 'code' => 'about-hero', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);

        $items = ThemeLayoutResolver::pageItems('about', 'lindenhouse', $this->fixtureDir, false);
        $this->assertSame('about-hero', $items[0]['code']);
        $this->assertSame('about-intro', $items[1]['code']);

        // Every stored instance invalid → fall back to default order.
        ThemeLayoutStore::savePage('lindenhouse', 'about', [
            ['id' => 'sec_gone', 'code' => 'gone', 'origin' => 'theme', 'visible' => true, 'content' => []],
        ]);
        $items = ThemeLayoutResolver::pageItems('about', 'lindenhouse', $this->fixtureDir, false);
        $this->assertCount(2, $items);

        // Undeclared page resolves to nothing.
        $this->assertSame([], ThemeLayoutResolver::pageItems('service', 'lindenhouse', $this->fixtureDir, false));
    }

    /** AC3: buildItem resolves a section declared on a page. */
    public function test_build_item_supports_page_registry(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        $this->writeHomeRegistry('lindenhouse', ['hero']);
        ThemeSectionRegistry::useBasePath($this->fixtureDir);

        $item = ThemeLayoutResolver::buildItem([
            'id' => 'sec_about-intro', 'code' => 'about-intro', 'origin' => 'theme', 'visible' => true, 'content' => [],
        ], 'lindenhouse', null, 'about');
        $this->assertNotNull($item);
        $this->assertSame('pages.about.sections.intro', $item['view']);

        // Without the page slug the home registry is used → intro is unknown
        // (designer marks it invalid instead of pointing at a view).
        $missing = ThemeLayoutResolver::buildItem([
            'id' => 'sec_about-intro', 'code' => 'about-intro', 'origin' => 'theme', 'visible' => true, 'content' => [],
        ], 'lindenhouse');
        $this->assertIsArray($missing);
        $this->assertTrue($missing['invalid']);
        $this->assertSame('', $missing['view']);
    }

    /** AC4: service exposes single page orchestration and saves the page layout. */
    public function test_service_exposes_and_saves_single_page_orchestration(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        $this->writeHomeRegistry('lindenhouse', ['hero']);
        $this->useTheme('lindenhouse');

        $page    = $this->createPage('about');
        $service = new PageBuilderService;

        $this->assertTrue($service->isOrchestrationMode('home'));
        $this->assertTrue($service->isOrchestrationMode('about'));
        $this->assertTrue($service->isOrchestrationMode((string) $page->id));

        $undeclared = $this->createPage('service');
        $this->assertFalse($service->isOrchestrationMode((string) $undeclared->id));

        $data = $service->getPageData('about');
        $this->assertTrue($data['source']['orchestration']);
        $this->assertSame('about', $data['page_slug']);
        $this->assertCount(2, $data['source']['theme_sections']);
        $this->assertCount(2, $data['design_settings']['layout']);
        $this->assertSame('about-hero', $data['design_settings']['layout'][0]['code']);

        $result = $service->saveThemeLayout([
            ['id' => 'sec_about-intro', 'code' => 'about-intro', 'origin' => 'theme', 'visible' => false, 'content' => []],
        ], 'about');
        $this->assertSame('lindenhouse', $result['theme_code']);
        $this->assertSame('about', $result['page_slug']);
        $this->assertCount(1, $result['instances']);
        $this->assertFalse($result['instances'][0]['visible']);

        // Home layout was never touched by the page save.
        $this->assertNull(ThemeLayoutStore::storedInstances('lindenhouse'));
    }

    /** AC7: orchestrated single page delegates to the core chain, assets registered, viewed once. */
    public function test_orchestrated_page_renders_through_core_chain_with_layout_assets(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        $this->useTheme('lindenhouse');

        $page = $this->createPage('about');

        $result = (new PageController())->show($page);

        $this->assertSame('pages.show', $result->getName());
        $this->assertSame(1, (int) $page->fresh()->viewed);

        $head = FrontEffectsAssets::headHtml();
        $this->assertStringContainsString('rich-text-responsive.css', $head);
        $this->assertStringNotContainsString('design-mode.css', $head, 'visitor request must not inject design-mode.css');
    }

    /** AC7: design mode of an orchestrated page injects canvas styles. */
    public function test_orchestrated_page_design_mode_registers_canvas_assets(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        $this->useTheme('lindenhouse');

        $page = $this->createPage('about');
        $this->app['request']->query->add(['design' => '1']);
        $this->actingAsAdmin();

        $result = (new PageController())->show($page);

        $this->assertSame('pages.show', $result->getName());

        $head = FrontEffectsAssets::headHtml();
        $this->assertStringContainsString('rich-text-responsive.css', $head);
        $this->assertStringContainsString('design-mode.css', $head);
    }

    /** AC7: single-page orchestration takes precedence over legacy page modules. */
    public function test_orchestrated_page_ignores_legacy_page_modules(): void
    {
        $this->writeAboutPageRegistry('lindenhouse');
        $this->useTheme('lindenhouse');

        $page = $this->createPage('about');
        PageModule::query()->create([
            'page_id'     => $page->id,
            'module_data' => [['code' => 'custom_block', 'content' => ['title' => 'Legacy']]],
        ]);

        $result = (new PageController())->show($page);

        $this->assertSame('pages.show', $result->getName());
    }

    /** AC7: undeclared page keeps the legacy builder rendering (module data still wins). */
    public function test_undeclared_page_keeps_legacy_builder(): void
    {
        $this->writeHomeRegistry('lindenhouse', ['hero']);
        $this->useTheme('lindenhouse');

        $page = $this->createPage('service');
        PageModule::query()->create([
            'page_id'     => $page->id,
            'module_data' => [['code' => 'custom_block', 'content' => ['title' => 'Legacy']]],
        ]);

        $result = (new PageController())->show($page);

        $this->assertSame('PageBuilder::front.page', $result->getName());
    }
}
