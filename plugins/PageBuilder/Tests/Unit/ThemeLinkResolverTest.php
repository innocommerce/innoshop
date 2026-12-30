<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 编排链接解析（插件侧唯一权威）：link 字段 → ['url' => 地址, 'new_window' => bool]。
 *
 * 锁定行为：
 * - 设计器 link-selector 产出的形态是 {type, value, new_window, text?}，URL 在
 *   value 里（`link` 键恒为空串）——成品区块视图不能再读 `$link['link']`；
 * - 实体型链接（product / category / page…）由核心 Link 服务解析，插件不自己拼 URL；
 * - 解析不出地址 / 实体下架 → 回落（不抛异常、不输出空 href）；
 * - new_window 开关必须透出（target=_blank + rel=noopener）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\ThemeLinkResolver;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class ThemeLinkResolverTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在。');

        return (string) file_get_contents($path);
    }

    public function test_custom_url_is_resolved(): void
    {
        $result = ThemeLinkResolver::resolve([
            'type'       => 'custom',
            'value'      => 'https://example.com/contact',
            'new_window' => false,
        ]);

        $this->assertSame('https://example.com/contact', $result['url']);
        $this->assertFalse($result['new_window']);
    }

    public function test_new_window_flag_is_carried(): void
    {
        $result = ThemeLinkResolver::resolve([
            'type'       => 'custom',
            'value'      => 'https://example.com/contact',
            'new_window' => true,
        ]);

        $this->assertTrue($result['new_window']);
    }

    public function test_already_resolved_shape_keeps_its_url(): void
    {
        // 插件模块管线产出的是 {type, value, link: 最终地址} —— link 键优先。
        $result = ThemeLinkResolver::resolve([
            'type'  => 'custom',
            'value' => 'https://example.com/contact',
            'link'  => 'https://example.com/resolved',
        ]);

        $this->assertSame('https://example.com/resolved', $result['url']);
    }

    public function test_empty_and_invalid_input_falls_back(): void
    {
        $this->assertSame('', ThemeLinkResolver::resolve([])['url']);
        $this->assertSame('', ThemeLinkResolver::resolve(null)['url']);
        $this->assertSame('', ThemeLinkResolver::resolve(['type' => 'custom', 'value' => ''])['url']);
        $this->assertSame('', ThemeLinkResolver::resolve(['type' => '', 'value' => 'x'])['url']);
        $this->assertSame(
            '/fallback',
            ThemeLinkResolver::resolve(['type' => 'catalog', 'value' => '3'], '/fallback')['url'],
            '核心 Link 不认的 type 必须回落，不能输出空地址。'
        );
    }

    public function test_plain_string_link_is_accepted(): void
    {
        $this->assertSame(
            'https://example.com/x',
            ThemeLinkResolver::resolve('https://example.com/x')['url']
        );
    }

    public function test_helper_function_matches_resolver(): void
    {
        $this->assertTrue(function_exists('pb_content_link'));

        $this->assertSame(
            'https://example.com/contact',
            pb_content_link(['type' => 'custom', 'value' => 'https://example.com/contact'])['url']
        );
    }

    public function test_pack_views_use_the_shared_resolver(): void
    {
        foreach (['pb-cta-band', 'pb-trust-badges'] as $code) {
            $blade = $this->read('Views/front/sections/'.$code.'.blade.php');

            $this->assertStringContainsString(
                'pb_content_link(',
                $blade,
                "{$code} 必须用插件侧链接解析器（link 字段的 URL 在 value 里）。"
            );

            $this->assertStringNotContainsString(
                "\$link['link']",
                $blade,
                "{$code} 还在读 \$link['link'] —— 设计器把 URL 存在 value，读 link 恒为空。"
            );
        }
    }
}
