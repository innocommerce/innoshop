<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 效果档位约定（批次 1）：`pb_effect_attrs()` 把主题声明的效果字段值
 * 转成 section 容器上的 `data-pb-*` 钩子。
 *
 * 契约（theme-adaptation.md 效果档位章）：
 * - 效果字段 = select 类型，约定字段名 reveal / hover；
 * - 不声明 / 空值 / 脏值 → 输出空串（存量主题零影响）；
 * - 值只能取效果目录（ThemeEffectCatalog）白名单。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Support\ThemeEffectCatalog;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class EffectAttrsTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('pb_effect_attrs')) {
            require_once dirname(__DIR__, 2).'/helpers.php';
        }
    }

    public function test_empty_content_outputs_nothing(): void
    {
        $this->assertSame('', pb_effect_attrs([]));
    }

    public function test_content_without_effect_fields_outputs_nothing(): void
    {
        $content = [
            'title'   => ['en' => 'Hello'],
            'columns' => 4,
        ];

        $this->assertSame('', pb_effect_attrs($content));
    }

    public function test_declared_effect_values_render_data_attributes(): void
    {
        $content = [
            'reveal' => 'up',
            'hover'  => 'lift',
        ];

        $this->assertSame(' data-pb-reveal="up" data-pb-hover="lift"', pb_effect_attrs($content));
    }

    public function test_single_effect_field_renders_only_its_attribute(): void
    {
        $this->assertSame(' data-pb-reveal="fade"', pb_effect_attrs(['reveal' => 'fade']));
        $this->assertSame(' data-pb-hover="zoom"', pb_effect_attrs(['hover' => 'zoom']));
    }

    public function test_dirty_values_are_dropped(): void
    {
        // 未在效果目录白名单里的值、非字符串值、空值都不输出钩子。
        $content = [
            'reveal' => 'sideways',
            'hover'  => ['lift'],
            'title'  => 'x',
        ];

        $this->assertSame('', pb_effect_attrs($content));
    }

    public function test_dirty_effect_value_does_not_block_valid_ones(): void
    {
        $content = [
            'reveal' => 'sideways',
            'hover'  => 'color',
        ];

        $this->assertSame(' data-pb-hover="color"', pb_effect_attrs($content));
    }

    public function test_catalog_defines_the_effect_fields(): void
    {
        $this->assertSame(
            ['up', 'down', 'left', 'right', 'zoom', 'fade', 'mask', 'wipe'],
            ThemeEffectCatalog::values('reveal')
        );
        $this->assertSame(['lift', 'zoom', 'color'], ThemeEffectCatalog::values('hover'));
        $this->assertSame(['on'], ThemeEffectCatalog::values('countup'));
        $this->assertSame(['fixed'], ThemeEffectCatalog::values('parallax'));
        $this->assertSame(['reveal', 'hover', 'countup', 'parallax'], array_keys(ThemeEffectCatalog::fields()));
    }

    public function test_batch_2_effect_values_render_data_attributes(): void
    {
        $content = [
            'reveal'   => 'wipe',
            'parallax' => 'fixed',
        ];

        $this->assertSame(
            ' data-pb-reveal="wipe" data-pb-parallax="fixed"',
            pb_effect_attrs($content)
        );
    }

    public function test_countup_is_never_emitted_as_container_attribute(): void
    {
        // countup 是「数字元素级」钩子（theme-adaptation.md §10.6）：
        // 容器上打钩子 → 数字引擎把容器当数字元素 → textContent 抹平整块内容。
        $this->assertSame('', pb_effect_attrs(['countup' => 'on']));
    }

    public function test_countup_does_not_block_container_attributes(): void
    {
        $this->assertSame(
            ' data-pb-reveal="wipe" data-pb-parallax="fixed"',
            pb_effect_attrs([
                'reveal'   => 'wipe',
                'countup'  => 'on',
                'parallax' => 'fixed',
            ])
        );
    }

    public function test_catalog_separates_container_and_element_fields(): void
    {
        $this->assertSame(
            ['reveal', 'hover', 'parallax'],
            ThemeEffectCatalog::containerFields(),
            '容器级字段 = 效果打在区块容器上。'
        );

        $this->assertSame(
            ['countup'],
            ThemeEffectCatalog::elementFields(),
            '元素级字段 = 效果挂在具体元素上（数字滚动）。'
        );
    }

    public function test_countup_only_content_still_injects_effect_assets(): void
    {
        $items = [
            ['data' => ['content' => ['countup' => 'on']]],
        ];

        $this->assertTrue(
            FrontEffectsAssets::hasEffectContent($items),
            '只声明 countup 的页面仍要注入 effects.js（数字滚动引擎）。'
        );
    }
}
