<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Support\Facades\Route;
use Plugin\PageBuilder\Support\ThemeContentLocation;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 「主题区块的内容在哪维护」的跳转地址解析。
 *
 * 背景（2026-12-09）：设计器里点主题区块的铅笔，原来弹层写死一个链接
 * `panel_route('themes_settings.index')`，并断言「内容在后台『主题设置』页维护」。
 * 插件其实**不知道**主题把内容放在哪 —— 那个链接只是插件的假设。
 * 对没把内容放核心主题设置页的主题，这就是死链。
 *
 * 契约：主题在 `setup/sections.php` 里可选声明 `settings_url`，插件按下面的
 * 规则解析；解析不出来就返回空串 → 弹层不给跳转按钮（宁可说不知道，
 * 也不给一个可能落空的链接）。
 */
class ThemeContentLocationTest extends BaseTestCase
{
    /**
     * panel 路由名 → panel 绝对地址。
     */
    public function test_panel_route_name_resolves_to_the_panel_url(): void
    {
        $this->assertTrue(
            Route::has('panel.themes_settings.index'),
            '测试基座必须加载 panel 路由表，否则本用例测不到东西'
        );

        $url = ThemeContentLocation::resolveUrl('themes_settings.index');

        $this->assertNotSame('', $url);
        $this->assertStringContainsString('themes/settings', $url);
    }

    /**
     * 锚点原样保留在 URL 尾部 —— 主题用它把入口指到设置页里的具体 tab。
     */
    public function test_anchor_is_preserved(): void
    {
        $url = ThemeContentLocation::resolveUrl('themes_settings.index#tab-setting-home');

        $this->assertStringEndsWith('#tab-setting-home', $url);
        $this->assertStringContainsString('themes/settings', $url);
    }

    /**
     * 路由不存在 → 空串。绝不能回落到 panel 首页那种「看着能点、其实不对」的地址。
     */
    public function test_unknown_route_resolves_to_empty(): void
    {
        $this->assertSame('', ThemeContentLocation::resolveUrl('no.such.route'));
        $this->assertSame('', ThemeContentLocation::resolveUrl('no.such.route#anchor'));
    }

    /**
     * 危险协议一律拒绝。
     */
    public function test_dangerous_schemes_are_rejected(): void
    {
        $this->assertSame('', ThemeContentLocation::resolveUrl('javascript:alert(1)'));
        $this->assertSame('', ThemeContentLocation::resolveUrl('data:text/html,<script>x</script>'));
        $this->assertSame('', ThemeContentLocation::resolveUrl('vbscript:msgbox(1)'));
    }

    /**
     * 站内相对路径原样保留。
     */
    public function test_site_relative_path_is_kept(): void
    {
        $this->assertSame('/panel/themes/settings', ThemeContentLocation::resolveUrl('/panel/themes/settings'));
        $this->assertSame(
            '/panel/themes/settings#tab-setting-home',
            ThemeContentLocation::resolveUrl('/panel/themes/settings#tab-setting-home')
        );
    }

    /**
     * 绝对 http(s) 地址原样保留（主题可能把入口指到自己的文档站）。
     */
    public function test_absolute_http_url_is_kept(): void
    {
        $this->assertSame('https://example.com/docs', ThemeContentLocation::resolveUrl('https://example.com/docs'));
        $this->assertSame('http://example.com/docs#x', ThemeContentLocation::resolveUrl('http://example.com/docs#x'));
    }

    /**
     * 没声明 / 只声明空白 → 空串。
     */
    public function test_empty_declaration_resolves_to_empty(): void
    {
        $this->assertSame('', ThemeContentLocation::resolveUrl(''));
        $this->assertSame('', ThemeContentLocation::resolveUrl('   '));
        $this->assertSame('', ThemeContentLocation::resolveUrl(null));
        $this->assertSame('', ThemeContentLocation::resolveUrl('#only-anchor'));
    }
}
