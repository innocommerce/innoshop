<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Plugin\Tests\Core;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use InnoShop\Plugin\PluginServiceProvider;
use InnoShop\Plugin\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\AbstractLogger;
use ReflectionMethod;

/**
 * A bare Route::get('/', ...) inside a plugin's Routes/panel.php used to
 * overwrite the core GET /panel route (panel.index) and render a blank page
 * whenever the plugin had an unfinished controller.
 */
class PluginPanelRouteProtectionTest extends TestCase
{
    private Container $app;

    private Router $router;

    /** @var AbstractLogger&object{records: array<int, array{level: string, message: string, context: array}>} */
    private AbstractLogger $logSpy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app    = new Container;
        $this->router = new Router(new Dispatcher($this->app), $this->app);
        $this->app->instance('router', $this->router);

        $this->logSpy = new class extends AbstractLogger
        {
            public array $records = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
            }
        };
        $this->app->instance('log', $this->logSpy);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }

    #[Test]
    public function test_bare_root_route_cannot_overwrite_panel_dashboard(): void
    {
        $coreRoute = $this->registerCorePanelRoutes();

        $this->registerPluginRoutes(function (Router $router) {
            $router->prefix('panel')->name('panel.')->group(function () use ($router) {
                $router->get('/', 'PluginController@index')->name('index');
            });
        });

        $this->protect([$coreRoute], 'Analytics');

        $this->assertSame($coreRoute, $this->router->getRoutes()->getByName('panel.index'));
        $panelRoutes = array_values(array_filter($this->router->getRoutes()->getRoutes(), fn ($r) => $r->uri() === 'panel'));
        $this->assertCount(1, $panelRoutes);
        $this->assertSame($coreRoute, $panelRoutes[0]);
        $matched = $this->router->getRoutes()->match(Request::create('https://shop.test/panel', 'GET'));
        $this->assertSame('panel.index', $matched->getName());
        $this->assertSame('DashboardController@index', $matched->getActionName());
        $this->assertNotEmpty($this->logSpy->records);
        $this->assertSame('warning', $this->logSpy->records[0]['level']);
    }

    #[Test]
    public function test_root_uri_is_blocked_even_with_different_route_name(): void
    {
        $coreRoute = $this->registerCorePanelRoutes();

        $this->registerPluginRoutes(function (Router $router) {
            $router->prefix('panel')->name('panel.')->group(function () use ($router) {
                $router->get('/', 'PluginController@index')->name('custom.dashboard');
            });
        });

        $this->protect([$coreRoute], 'Demo');

        $panelRoutes = array_values(array_filter($this->router->getRoutes()->getRoutes(), fn ($r) => $r->uri() === 'panel'));
        $this->assertCount(1, $panelRoutes);
        $this->assertSame($coreRoute, $panelRoutes[0]);
        $this->assertNull($this->router->getRoutes()->getByName('panel.custom.dashboard'));
    }

    #[Test]
    public function test_core_route_name_is_protected_even_with_different_uri(): void
    {
        $coreRoute = $this->registerCorePanelRoutes();

        $this->registerPluginRoutes(function (Router $router) {
            $router->prefix('panel')->name('panel.')->group(function () use ($router) {
                $router->get('/steal-name', 'PluginController@index')->name('index');
            });
        });

        $this->protect([$coreRoute], 'Demo');

        $this->assertSame($coreRoute, $this->router->getRoutes()->getByName('panel.index'));
        $stealUris = array_map(fn ($r) => $r->uri(), $this->router->getRoutes()->getRoutes());
        $this->assertNotContains('panel/steal-name', $stealUris);
    }

    #[Test]
    public function test_valid_sibling_routes_survive_when_bare_root_is_blocked(): void
    {
        $coreRoute = $this->registerCorePanelRoutes();

        $this->registerPluginRoutes(function (Router $router) {
            $router->prefix('panel')->name('panel.')->group(function () use ($router) {
                $router->get('/', 'PluginController@index')->name('index');
                $router->get('/analytics-report', 'PluginReportController@index')->name('analytics.index');
            });
        });

        $this->protect([$coreRoute], 'Analytics');

        $this->assertSame($coreRoute, $this->router->getRoutes()->getByName('panel.index'));
        $reportRoute = $this->router->getRoutes()->getByName('panel.analytics.index');
        $this->assertInstanceOf(Route::class, $reportRoute);
        $this->assertSame('panel/analytics-report', $reportRoute->uri());
    }

    #[Test]
    public function test_collection_is_not_rebuilt_when_nothing_conflicts(): void
    {
        $coreRoute = $this->registerCorePanelRoutes();

        $this->registerPluginRoutes(function (Router $router) {
            $router->prefix('panel')->name('panel.')->group(function () use ($router) {
                $router->get('/analytics-report', 'PluginReportController@index')->name('analytics.index');
            });
        });
        $collectionBefore = $this->router->getRoutes();

        $this->protect([$coreRoute], 'Analytics');

        $this->assertSame($collectionBefore, $this->router->getRoutes());
        $this->assertSame($coreRoute, $this->router->getRoutes()->getByName('panel.index'));
        $this->assertInstanceOf(Route::class, $this->router->getRoutes()->getByName('panel.analytics.index'));
    }

    #[Test]
    public function test_second_plugin_cannot_overwrite_first_plugin_route(): void
    {
        $coreRoute = $this->registerCorePanelRoutes();

        $this->registerPluginRoutes(function (Router $router) {
            $router->prefix('panel')->name('panel.')->group(function () use ($router) {
                $router->get('/shared', 'FirstPluginController@index')->name('shared');
            });
        });
        $firstPluginRoutes = $this->router->getRoutes()->getRoutes();

        $this->registerPluginRoutes(function (Router $router) {
            $router->prefix('panel')->name('panel.')->group(function () use ($router) {
                $router->get('/shared', 'SecondPluginController@index')->name('other');
            });
        });

        $this->protect(array_merge([$coreRoute], $firstPluginRoutes), 'SecondPlugin');

        $matches = array_values(array_filter($this->router->getRoutes()->getRoutes(), fn ($r) => $r->uri() === 'panel/shared'));
        $this->assertCount(1, $matches);
        $this->assertSame('FirstPluginController@index', $matches[0]->getActionName());
    }

    private function registerCorePanelRoutes(): Route
    {
        $route = $this->router->get('panel', 'DashboardController@index')->name('panel.index');
        $this->router->getRoutes()->refreshNameLookups();

        return $route;
    }

    private function registerPluginRoutes(callable $callback): void
    {
        $callback($this->router);
        $this->router->getRoutes()->refreshNameLookups();
    }

    private function protect(array $coreRoutes, string $pluginCode): void
    {
        $provider = new PluginServiceProvider($this->app);
        $method   = new ReflectionMethod($provider, 'removeConflictingPluginRoutes');
        $method->invoke($provider, $this->router, $coreRoutes, $pluginCode);
    }
}
