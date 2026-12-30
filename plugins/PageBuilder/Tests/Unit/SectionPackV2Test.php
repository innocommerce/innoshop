<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 成品区块包 v2（插件侧目录 + 一行注册 + 三个新区块）。
 *
 * 锁定行为：
 * - 插件侧目录是字段语义与成品预填的唯一权威（Support/SectionPack）；
 * - 主题一行 pb_pack_section('<code>') 即可注册，字段/预填不用抄；
 * - 每个区块自带 reveal / hover 效果档位字段（值域走效果目录白名单）；
 * - 三个新区块（trust-badges / testimonials / cta-band）视图与样式齐备；
 * - 目录里没有任何主题码（通用插件红线）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\SectionPack;
use Plugin\PageBuilder\Support\ThemeEffectCatalog;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class SectionPackV2Test extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在。');

        return (string) file_get_contents($path);
    }

    public function test_catalog_lists_all_pack_sections(): void
    {
        $expected = [
            'pb-logo-marquee',
            'pb-stats-band',
            'pb-timeline',
            'pb-compare-slider',
            'pb-expanding-panels',
            'pb-trust-badges',
            'pb-testimonials',
            'pb-cta-band',
        ];

        foreach ($expected as $code) {
            $this->assertContains($code, SectionPack::CODES, "目录缺 {$code}。");
        }

        $this->assertSame(
            SectionPack::CODES,
            ThemeEffectCatalog::SECTION_PACK,
            '资产注入判定用的 SECTION_PACK 必须与目录一致。'
        );
    }

    public function test_every_section_has_fields_and_presets(): void
    {
        foreach (SectionPack::CODES as $code) {
            $fields = SectionPack::fields($code);
            $this->assertNotEmpty($fields, "{$code} 缺字段声明。");

            $presets = SectionPack::presets($code);
            $this->assertNotEmpty($presets, "{$code} 缺成品预填（pack 区块必须配 presets）。");
            $this->assertArrayHasKey('content', $presets[0]);
            $this->assertNotEmpty($presets[0]['content'], "{$code} 预填内容为空 —— 插入即空区块。");
        }
    }

    public function test_every_section_declares_effect_tier_fields(): void
    {
        foreach (SectionPack::CODES as $code) {
            $names = array_column(SectionPack::fields($code), 'name');

            $this->assertContains('reveal', $names, "{$code} 缺 reveal 档位字段。");
            $this->assertContains('hover', $names, "{$code} 缺 hover 档位字段。");
        }
    }

    public function test_effect_options_follow_catalog_whitelist(): void
    {
        foreach (SectionPack::CODES as $code) {
            foreach (SectionPack::fields($code) as $field) {
                if (! in_array($field['name'], ['reveal', 'hover'], true)) {
                    continue;
                }

                $values = array_column($field['options'], 'value');
                $this->assertSame(
                    '',
                    $values[0],
                    "{$code}.{$field['name']} 首个选项必须是空串（无效果）。"
                );

                foreach (array_slice($values, 1) as $value) {
                    $this->assertContains(
                        $value,
                        ThemeEffectCatalog::values($field['name']),
                        "{$code}.{$field['name']} 的选项 {$value} 不在效果目录白名单内。"
                    );
                }
            }
        }
    }

    public function test_section_helper_builds_registerable_declaration(): void
    {
        $section = SectionPack::section('pb-trust-badges');

        $this->assertSame('pb-trust-badges', $section['code']);
        $this->assertSame('PageBuilder::front.sections.pb-trust-badges', $section['view']);
        $this->assertNotEmpty($section['title']);
        $this->assertNotEmpty($section['fields']);
        $this->assertNotEmpty($section['presets']);
    }

    public function test_section_helper_accepts_overrides(): void
    {
        $section = SectionPack::section('pb-cta-band', ['title' => 'Custom CTA']);

        $this->assertSame('Custom CTA', $section['title']);
        // 未覆盖的键仍走插件侧目录
        $this->assertSame('PageBuilder::front.sections.pb-cta-band', $section['view']);
        $this->assertNotEmpty($section['fields']);
    }

    public function test_unknown_code_returns_empty(): void
    {
        $this->assertSame([], SectionPack::fields('pb-not-exist'));
        $this->assertSame([], SectionPack::presets('pb-not-exist'));
        $this->assertFalse(SectionPack::has('pb-not-exist'));
    }

    public function test_helper_function_is_registered(): void
    {
        $this->assertTrue(function_exists('pb_pack_section'));

        $section = pb_pack_section('pb-testimonials');
        $this->assertSame('pb-testimonials', $section['code']);
    }

    public function test_new_section_views_exist_and_render_expected_markers(): void
    {
        $views = [
            'pb-trust-badges' => ['pb-tb-list', 'pb-tb-icon'],
            'pb-testimonials' => ['pb-tm-list', 'pb-tm-text'],
            'pb-cta-band'     => ['pb-cta-inner', 'pb-cta-btn'],
        ];

        foreach ($views as $code => $markers) {
            $blade = $this->read('Views/front/sections/'.$code.'.blade.php');

            foreach ($markers as $marker) {
                $this->assertStringContainsString($marker, $blade, "{$code} 视图缺 {$marker}。");
            }

            // 空内容对访客渲染空（设计模式才出占位）
            $this->assertStringContainsString('pb_is_design_mode()', $blade);
        }
    }

    public function test_all_pack_views_consume_effect_attrs(): void
    {
        foreach (SectionPack::CODES as $code) {
            $blade = $this->read('Views/front/sections/'.$code.'.blade.php');
            $this->assertStringContainsString(
                'pb_effect_attrs($content)',
                $blade,
                "{$code} 视图没消费效果档位字段（reveal/hover 无效）。"
            );
        }
    }

    public function test_sections_css_covers_new_blocks_and_reduced_motion(): void
    {
        $css = $this->read('Public/css/front/sections.css');

        foreach (['pb-trust-badges', 'pb-testimonials', 'pb-cta-band'] as $block) {
            $this->assertStringContainsString('.'.$block, $css, "sections.css 缺 {$block} 样式。");
        }

        $this->assertStringContainsString('prefers-reduced-motion', $css);
    }

    public function test_catalog_has_no_theme_code(): void
    {
        $source = $this->read('Support/SectionPack.php');

        // 通用插件红线：目录里不许出现任何主题码（主题名特判）
        foreach (['lindenhouse', 'basennova', 'perlee', 'skincare'] as $themeCode) {
            $this->assertStringNotContainsString(
                $themeCode,
                $source,
                "SectionPack 出现主题码 {$themeCode} —— 插件认契约不认主题名。"
            );
        }
    }
}
