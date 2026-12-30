<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 通用成品区块包（批次 3）。
 *
 * 插件发布一组主题可声明的成品区块（view 指向 PageBuilder::front.sections.*），
 * 注入判定按 SECTION_PACK 清单识别（插件自有契约，与主题码无关）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Support\SectionPack;
use Plugin\PageBuilder\Support\ThemeEffectCatalog;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class SectionPackTest extends BaseTestCase
{
    /**
     * 一个 pack 区块的编排 item（theme origin，与主题声明形态一致）。
     */
    private function packItem(string $code = 'pb-stats-band'): array
    {
        return [
            'id'     => 'sec_'.$code,
            'code'   => $code,
            'origin' => 'theme',
            'view'   => 'PageBuilder::front.sections.'.$code,
            'data'   => [
                'instance' => ['id' => 'sec_'.$code, 'code' => $code],
                'content'  => ['title' => 'Stats'],
            ],
        ];
    }

    public function test_catalog_declares_the_pack_sections(): void
    {
        // v2 起清单由 Support/SectionPack 单一来源维护，此处只锁「每个 code 都在清单里」
        foreach (SectionPack::CODES as $code) {
            $this->assertContains(
                $code,
                ThemeEffectCatalog::SECTION_PACK,
                "{$code} 不在资产注入判定清单里 —— 区块用了但插件不会注入 sections.css/js。"
            );
        }
    }

    public function test_pack_section_triggers_section_assets_on_visitor_request(): void
    {
        $this->assertTrue(FrontEffectsAssets::hasPackSection([$this->packItem()]));
        $this->assertTrue(FrontEffectsAssets::shouldEnqueue([$this->packItem()], false));
    }

    public function test_theme_sections_do_not_trigger_section_assets(): void
    {
        $item = $this->packItem('hero');
        $item['view'] = 'themes/skincare/home.sections.hero';

        $this->assertFalse(FrontEffectsAssets::hasPackSection([$item]));
    }

    public function test_mixed_page_enqueues_both_asset_groups(): void
    {
        $themeItem              = $this->packItem('hero');
        $themeItem['data']['content']['reveal'] = 'up';

        $items = [$themeItem, $this->packItem('pb-timeline')];

        // effects 值与 pack 区块同时存在 → 两组资产都要（htmlFor 拼接）
        $html = FrontEffectsAssets::htmlFor($items, false);
        $this->assertStringContainsString('effects.css', $html);
        $this->assertStringContainsString('sections.css', $html);
    }

    public function test_pack_only_page_gets_section_assets_without_effects_assets(): void
    {
        $html = FrontEffectsAssets::htmlFor([$this->packItem()], false);

        $this->assertStringContainsString('sections.css', $html);
        $this->assertStringContainsString('sections.js', $html);
        $this->assertStringNotContainsString('effects.css', $html);
    }

    public function test_effects_only_page_keeps_batch_1_behavior(): void
    {
        $item           = $this->packItem('hero');
        $item['view']   = 'themes/skincare/home.sections.hero';
        $item['data']['content']['reveal'] = 'up';

        $html = FrontEffectsAssets::htmlFor([$item], false);

        $this->assertStringContainsString('effects.css', $html);
        $this->assertStringNotContainsString('sections.css', $html);
    }
}
