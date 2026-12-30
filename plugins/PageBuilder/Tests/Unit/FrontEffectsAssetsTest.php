<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 效果资产注入判定（批次 1）。
 *
 * 规则：
 * - 设计模式恒注入（设计器画布必须随时可预览效果）；
 * - 访客请求只有当当前页面的编排 items 里存在有效效果值时才注入
 *   （不声明效果的主题，前台一个多余字节都不加 —— 存量零影响）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class FrontEffectsAssetsTest extends BaseTestCase
{
    /**
     * 一个不带效果字段的编排 item（存量主题形态）。
     */
    private function plainItem(string $code = 'hero'): array
    {
        return [
            'id'     => 'sec_'.$code,
            'code'   => $code,
            'origin' => 'theme',
            'view'   => 'themes/'.$code,
            'data'   => [
                'instance' => ['id' => 'sec_'.$code, 'code' => $code],
                'content'  => ['title' => ['en' => 'Hello']],
            ],
        ];
    }

    public function test_visitor_gets_no_assets_when_no_item_declares_effects(): void
    {
        $items = [$this->plainItem(), $this->plainItem('features')];

        $this->assertFalse(FrontEffectsAssets::shouldEnqueue($items, false));
    }

    public function test_visitor_gets_assets_when_an_item_declares_effects(): void
    {
        $item                  = $this->plainItem('hero');
        $item['data']['content']['reveal'] = 'up';

        $this->assertTrue(FrontEffectsAssets::shouldEnqueue([$item], false));
    }

    public function test_dirty_effect_values_do_not_trigger_injection(): void
    {
        $item                  = $this->plainItem('hero');
        $item['data']['content']['reveal'] = 'sideways';

        $this->assertFalse(FrontEffectsAssets::shouldEnqueue([$item], false));
    }

    public function test_plugin_modules_without_effects_do_not_trigger_injection(): void
    {
        $item           = $this->plainItem('latest-products');
        $item['origin'] = 'plugin';
        $item['data']['content'] = ['products' => []];

        $this->assertFalse(FrontEffectsAssets::shouldEnqueue([$item], false));
    }

    public function test_design_mode_always_enqueues(): void
    {
        $this->assertTrue(FrontEffectsAssets::shouldEnqueue([], true));
        $this->assertTrue(FrontEffectsAssets::shouldEnqueue([$this->plainItem()], true));
    }

    public function test_items_without_data_shape_are_ignored_safely(): void
    {
        $this->assertFalse(FrontEffectsAssets::shouldEnqueue([['id' => 'x'], 'junk', null], false));
    }
}
