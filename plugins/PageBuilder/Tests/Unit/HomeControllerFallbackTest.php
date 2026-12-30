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
use Plugin\PageBuilder\Controllers\Front\HomeController;

class HomeControllerFallbackTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The plugin is not booted inside the test process (installed() = false),
        // so its view namespace and helper functions have to be registered manually.
        View::addNamespace('PageBuilder', base_path('plugins/PageBuilder/Views'));
        require_once base_path('plugins/PageBuilder/helpers.php');

        config([
            'inno.system.theme'               => 'unit-test-no-such-theme',
            'inno.page_builder.home_enabled'  => false,
            'inno.page_builder.modules'       => [
                'modules' => [
                    ['code' => 'custom_block', 'content' => ['title' => 'Hello']],
                ],
            ],
        ]);
    }

    /**
     * The takeover toggle is off → the theme renders the home page.
     */
    public function test_home_falls_back_to_theme_when_takeover_is_off(): void
    {
        $result = (new HomeController())->index();

        $this->assertInstanceOf(\Illuminate\Contracts\View\View::class, $result);
        $this->assertSame('home', $result->getName());
    }

    /**
     * The takeover toggle is on → the builder renders the home page.
     */
    public function test_home_renders_through_builder_when_takeover_is_on(): void
    {
        config(['inno.page_builder.home_enabled' => true]);

        $result = (new HomeController())->index();

        $this->assertSame('PageBuilder::front.home', $result->getName());
    }

    /**
     * The designer preview iframe needs the builder canvas (#home-modules-box),
     * so design mode must always render through the builder.
     */
    public function test_design_mode_always_renders_through_builder(): void
    {
        $this->app['request']->query->add(['design' => '1']);
        $this->actingAsAdmin();

        $result = (new HomeController())->index();

        $this->assertSame('PageBuilder::front.home', $result->getName());
    }

    /**
     * B6: without an admin session ?design=1 must not leak the designer canvas
     * to anonymous visitors — they get the normal home page.
     */
    public function test_design_mode_is_ignored_for_anonymous_visitors(): void
    {
        $this->app['request']->query->add(['design' => '1']);

        $result = (new HomeController())->index();

        $this->assertSame('home', $result->getName());
    }
}
