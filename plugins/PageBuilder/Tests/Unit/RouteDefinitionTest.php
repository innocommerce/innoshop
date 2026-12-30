<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 插件首页路由的归属契约。
 *
 * 背景（2026-12-09 审查 B1/B2/B3）：v2.0.0 删掉了 `Routes/root.php`，
 * 只留下 `Routes/front.php`。但框架给 front.php 的路由加 locale 前缀 ——
 * 多语言站点上 front.php 的 `/` 变成了 `/{locale}/`，裸 `/` 落回核心控制器：
 *
 *   GET /       → InnoShop\Front\Controllers\HomeController@index   ← 核心
 *   GET /en     → Plugin\PageBuilder\...\HomeController@index        ← 插件
 *
 * 后果：首页接管开关对根 URL 完全失效；sitemap（`{locale}.front.home.index`）
 * 与根 URL 指向两个不同的首页；两者各自 self-canonical → 重复内容。
 *
 * 契约：插件在**任何** locale 配置下都必须持有裸 `/` 槽位。
 *
 * ── 断言口径（Laravel 路由表的两套索引，别搞混）────────────────────────
 * - URI 槽位（真正决定请求派发）：`RouteCollection::addToCollections()`
 *   写 `routes[$method][$domainAndUri]`，**后注册者覆盖先注册者**。
 *   插件的 provider 在核心的 FrontServiceProvider 之后 boot → 插件赢。
 * - 名字查找（只用于 URL 生成）：`RouteCollection::addLookups()` 里有
 *   `! $this->inNameLookup($name)` 判断 → **先注册者保留**。
 *   核心先注册了 `front.home.index`，所以 `route('front.home.index')`
 *   仍指向核心那条路由 —— 但两者 URI 都是 `/`，生成的 URL 完全一样，
 *   不影响任何行为。
 *
 * 所以断言必须落在 URI 槽位上（`routesWithUri()`），不能只看
 * `getByName()` 的返回值，否则测的是「谁先注册」而不是「谁在服务请求」。
 */
class RouteDefinitionTest extends BaseTestCase
{
    private function pluginPath(string $relative): string
    {
        return dirname(__DIR__, 2).'/'.$relative;
    }

    /**
     * 按框架的方式加载插件的路由文件。
     *
     * 框架的加载方式（innopacks/plugin/src/PluginServiceProvider.php）：
     * - root.php  → `Route::middleware('front')->name('front.')`（永远无前缀）
     * - front.php → 无前缀模式 `name('front.')`；多语言模式 `prefix($locale)->name("$locale.front.")`
     *
     * 加载完必须刷新名字索引：Laravel 在 `Route::get(...)` 返回之后才执行
     * `->name('home.index')`，所以注册那一刻路由上的名字还只有组前缀
     * （`en.front.`）。框架在 boot 结束时统一跑一次
     * `RouteCollection::refreshNameLookups()` 把名字索引按最终名字重建 ——
     * 测试里晚于 boot 注册路由，就得自己补这一步，否则
     * `getByName('en.front.home.index')` 查不到。
     *
     * @param  string       $file       相对插件根的路由文件
     * @param  string|null  $prefix     URI 前缀（多语言模式）
     * @param  string|null  $namePrefix 路由名前缀
     */
    private function loadRouteFile(string $file, ?string $prefix = null, ?string $namePrefix = null): void
    {
        $path = $this->pluginPath($file);

        $registrar = Route::middleware('front');
        if ($prefix !== null) {
            $registrar = $registrar->prefix($prefix);
        }
        if ($namePrefix !== null) {
            $registrar = $registrar->name($namePrefix);
        }

        $registrar->group(function () use ($path) {
            require $path;
        });

        Route::getRoutes()->refreshNameLookups();
    }

    /**
     * 路由表里 URI 等于给定值的全部路由。
     *
     * @param  string  $uri
     * @return array<int, \Illuminate\Routing\Route>
     */
    private function routesWithUri(string $uri): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn ($route) => $route->uri() === $uri
        ));
    }

    /**
     * 真正服务某个 URI 的那条路由（URI 槽位，后注册者胜出）。
     *
     * @param  string  $uri
     * @return \Illuminate\Routing\Route|null
     */
    private function routeForUri(string $uri): ?IlluminateRoute
    {
        $routes = $this->routesWithUri($uri);

        return $routes[0] ?? null;
    }

    private function assertPluginHomeAction(IlluminateRoute $route, string $uri): void
    {
        $this->assertSame(
            'Plugin\\PageBuilder\\Controllers\\Front\\HomeController@index',
            $route->getActionName(),
            "URI '{$uri}' 必须由插件的 HomeController 服务"
        );
    }

    /** 裸 `/` 必须由插件注册 —— root.php 是它的唯一定义点。 */
    public function test_root_route_file_registers_the_bare_home_slot(): void
    {
        $this->assertFileExists($this->pluginPath('Routes/root.php'));

        $this->loadRouteFile('Routes/root.php', null, 'front.');

        $route = $this->routeForUri('/');

        $this->assertNotNull($route, '插件必须注册裸 / 槽位');
        $this->assertSame('/', $route->uri());
        $this->assertPluginHomeAction($route, '/');
    }

    /** 多语言站点：裸 `/` 与 `/{locale}/` 都必须落在插件控制器上。 */
    public function test_plugin_owns_both_the_bare_root_and_the_locale_root(): void
    {
        $this->loadRouteFile('Routes/root.php', null, 'front.');
        $this->loadRouteFile('Routes/front.php', 'en', 'en.front.');

        $bare = $this->routeForUri('/');
        $this->assertNotNull($bare);
        $this->assertSame('/', $bare->uri());
        $this->assertPluginHomeAction($bare, '/');

        $localized = $this->routeForUri('en');
        $this->assertNotNull($localized, '多语言站点必须保留 /{locale}/ 首页路由');
        $this->assertSame('en', $localized->uri());
        $this->assertPluginHomeAction($localized, 'en');
    }

    /** 单语种隐藏前缀：两个文件都声明 `/`，路由表里只能剩一条。 */
    public function test_bare_root_is_registered_only_once_in_single_locale_mode(): void
    {
        $this->loadRouteFile('Routes/root.php', null, 'front.');
        $this->loadRouteFile('Routes/front.php', null, 'front.');

        $routes = $this->routesWithUri('/');

        $this->assertCount(1, $routes, '裸 / 只能有一条路由（同名同槽位会被覆盖）');
        $this->assertPluginHomeAction($routes[0], '/');
    }

    /**
     * 名字查找仍要能生成正确的 URL —— 核心先注册了同名路由，
     * 插件不能把这个能力弄坏（canonical / sitemap 都靠它）。
     */
    public function test_home_route_names_still_generate_the_root_urls(): void
    {
        $this->loadRouteFile('Routes/root.php', null, 'front.');
        $this->loadRouteFile('Routes/front.php', 'en', 'en.front.');

        $named = Route::getRoutes()->getByName('front.home.index');
        $this->assertNotNull($named, 'front.home.index 必须可查');
        $this->assertSame('/', $named->uri(), 'front.home.index 必须仍指向根 URL');

        $localized = Route::getRoutes()->getByName('en.front.home.index');
        $this->assertNotNull($localized, 'en.front.home.index 必须可查');
        $this->assertSame('en', $localized->uri());

        $this->assertSame('/', $this->routePath('front.home.index'));
        $this->assertSame('/en', $this->routePath('en.front.home.index'));
    }

    /**
     * 生成出来的 URL 的路径部分（根 URL 生成成 "http://host" 时路径为空）。
     */
    private function routePath(string $name): string
    {
        $path = parse_url(route($name), PHP_URL_PATH);

        return '/'.ltrim((string) $path, '/');
    }
}
