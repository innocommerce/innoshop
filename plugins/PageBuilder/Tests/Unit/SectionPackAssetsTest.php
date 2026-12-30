<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 成品区块包资产静态断言（批次 3）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class SectionPackAssetsTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在 —— 区块包资产必须随插件发布。');

        return (string) file_get_contents($path);
    }

    public function test_pack_views_exist_for_all_five_sections(): void
    {
        foreach (['pb-logo-marquee', 'pb-stats-band', 'pb-timeline', 'pb-compare-slider', 'pb-expanding-panels'] as $code) {
            $this->assertFileExists(
                dirname(__DIR__, 2).'/Views/front/sections/'.$code.'.blade.php',
                '区块包视图缺失：'.$code
            );
        }
    }

    public function test_sections_css_targets_all_pack_blocks(): void
    {
        $css = $this->read('Public/css/front/sections.css');

        $this->assertStringContainsString('.pb-logo-marquee', $css);
        $this->assertStringContainsString('.pb-stats-band', $css);
        $this->assertStringContainsString('.pb-timeline', $css);
        $this->assertStringContainsString('.pb-compare-slider', $css);
        $this->assertStringContainsString('.pb-expanding-panels', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
    }

    public function test_sections_css_marquee_is_seamless_and_pausable(): void
    {
        $css = $this->read('Public/css/front/sections.css');

        // 无缝循环：轨道 ×2 复制 + translateX(-50%)；hover 暂停
        $this->assertStringContainsString('translateX(-50%)', $css);
        $this->assertStringContainsString('animation-play-state: paused', $css);
    }

    public function test_sections_js_handles_the_compare_slider(): void
    {
        $js = $this->read('Public/js/front/sections.js');

        $this->assertStringContainsString('pb-compare-slider', $js);
        $this->assertStringContainsString('pointerdown', $js);
        $this->assertStringContainsString('pb:section-updated', $js);
    }
}
