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
use InnoShop\Common\Models\PageModule;
use Plugin\PageBuilder\Controllers\Front\PageController;

class PageControllerFallbackTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The plugin is not booted inside the test process (installed() = false),
        // so its view namespace and helper functions have to be registered manually.
        View::addNamespace('PageBuilder', base_path('plugins/PageBuilder/Views'));
        require_once base_path('plugins/PageBuilder/helpers.php');
    }

    /**
     * AC4: a page without module data falls back to the core rendering chain
     * (theme pages/{slug}.blade.php -> template -> pages.show).
     */
    public function test_page_without_module_data_falls_back_to_core_chain(): void
    {
        $page = $this->createPage('pb-fallback-probe');

        $result = (new PageController())->show($page);

        $this->assertInstanceOf(\Illuminate\Contracts\View\View::class, $result);
        $this->assertSame('pages.show', $result->getName());
    }

    /**
     * AC4: a page with module data still renders through the builder.
     */
    public function test_page_with_module_data_renders_through_builder(): void
    {
        $page = $this->createPage('pb-builder-probe');
        $this->createModules($page, [
            ['code' => 'custom_block', 'content' => ['title' => 'Hello']],
        ]);

        $result = (new PageController())->show($page);

        $this->assertSame('PageBuilder::front.page', $result->getName());
    }

    /**
     * AC4: module rows without any renderable module (no code or empty content)
     * must not produce an empty builder page — fall back to the core chain.
     */
    public function test_page_with_unusable_module_data_falls_back_to_core_chain(): void
    {
        $page = $this->createPage('pb-empty-probe');
        $this->createModules($page, [
            ['code' => '', 'content' => ['title' => 'Hello']],
            ['code' => 'custom_block', 'content' => []],
        ]);

        $result = (new PageController())->show($page);

        $this->assertSame('pages.show', $result->getName());
    }

    /**
     * The designer preview iframe needs the builder canvas (#page-modules-box),
     * so design mode must always render through the builder — even for pages
     * that carry no module data yet.
     */
    public function test_design_mode_always_renders_through_builder(): void
    {
        $page = $this->createPage('pb-design-probe');
        $this->app['request']->query->add(['design' => '1']);
        $this->actingAsAdmin();

        $result = (new PageController())->show($page);

        $this->assertSame('PageBuilder::front.page', $result->getName());
    }

    /**
     * B6/B8: without an admin session ?design=1 must not replace the page body
     * with the "no module data" placeholder — anonymous visitors get the
     * normal page rendering.
     */
    public function test_design_mode_is_ignored_for_anonymous_visitors(): void
    {
        $page = $this->createPage('pb-design-anonymous-probe');
        $this->app['request']->query->add(['design' => '1']);

        $result = (new PageController())->show($page);

        $this->assertSame('pages.show', $result->getName());
    }

    /**
     * The view counter must be increased exactly once, no matter which chain renders.
     */
    public function test_view_counter_is_increased_once_per_render(): void
    {
        $page = $this->createPage('pb-counter-probe');

        (new PageController())->show($page);

        $this->assertSame(1, (int) $page->fresh()->viewed);
    }

    private function createPage(string $slug): Page
    {
        return Page::query()->create([
            'slug'   => $slug,
            'active' => true,
            'viewed' => 0,
        ]);
    }

    /**
     * @param  array  $modules
     */
    private function createModules(Page $page, array $modules): void
    {
        PageModule::query()->create([
            'page_id'     => $page->id,
            'module_data' => $modules,
        ]);
    }
}
