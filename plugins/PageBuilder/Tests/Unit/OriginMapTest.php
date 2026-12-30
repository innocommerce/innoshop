<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 成品区块：pb-origin-map（产地航线地图，047 移植）。
 *
 * 锁定行为：
 * - 城市词表是插件侧唯一权威（Support/GeoCities），经纬度可投影到地图坐标系；
 * - 注册表字段用 select 选城市（管理员不查坐标），航线用 list 多行；
 * - 点阵世界地图资产随插件发布，坐标系与投影一致（弧线能对齐地图）；
 * - 动画是 CSS 描线 + 脉冲，JS 只做进场检测，reduced-motion 降级静态；
 * - 插件认契约不认主题名。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\GeoCities;
use Plugin\PageBuilder\Support\SectionPack;
use Plugin\PageBuilder\Support\ThemeEffectCatalog;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class OriginMapTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在。');

        return (string) file_get_contents($path);
    }

    public function test_block_is_registered_in_both_catalogs(): void
    {
        $this->assertContains('pb-origin-map', SectionPack::CODES);
        $this->assertContains(
            'pb-origin-map',
            ThemeEffectCatalog::SECTION_PACK,
            '不在资产注入清单里 —— 区块用了但插件不会注入 sections.css/js。'
        );
    }

    public function test_city_vocabulary_is_valid(): void
    {
        $codes = GeoCities::codes();

        $this->assertGreaterThanOrEqual(30, count($codes), '城市词表太少，B2B 常见港口覆盖不足。');

        foreach ($codes as $code) {
            $city = GeoCities::city($code);

            $this->assertNotEmpty($city['name'], "{$code} 缺城市名。");
            $this->assertNotEmpty($city['country'], "{$code} 缺国家名（同名城市要靠国家区分）。");
            $this->assertGreaterThanOrEqual(-90, $city['lat']);
            $this->assertLessThanOrEqual(90, $city['lat']);
            $this->assertGreaterThanOrEqual(-180, $city['lng']);
            $this->assertLessThanOrEqual(180, $city['lng']);
        }

        $this->assertSame(
            count($codes),
            count(array_unique($codes)),
            '城市 code 重复。'
        );
    }

    public function test_projection_maps_known_coordinates(): void
    {
        // 赤道 / 本初子午线 → 地图中心
        $center = GeoCities::project(0.0, 0.0);
        $this->assertEquals(GeoCities::VIEW_W / 2, $center['x'], '', 0.001);
        $this->assertEquals(GeoCities::VIEW_H / 2, $center['y'], '', 0.001);

        // 北极 → 顶边
        $north = GeoCities::project(90.0, 0.0);
        $this->assertEquals(0, $north['y'], '', 0.001);

        // 东经 180 → 右边
        $east = GeoCities::project(0.0, 180.0);
        $this->assertEquals(GeoCities::VIEW_W, $east['x'], '', 0.001);
    }

    public function test_route_fields_use_city_select_options(): void
    {
        $fields = SectionPack::fields('pb-origin-map');
        $names  = array_column($fields, 'name');

        $this->assertContains('routes', $names, '缺 routes 航线字段。');
        $this->assertContains('reveal', $names, '缺 reveal 档位字段。');
        $this->assertContains('hover', $names, '缺 hover 档位字段。');

        $routes = null;
        foreach ($fields as $field) {
            if ($field['name'] === 'routes') {
                $routes = $field;
            }
        }

        $this->assertIsArray($routes);
        $this->assertSame('list', $routes['type']);

        $subNames = array_column($routes['item_fields'], 'name');
        $this->assertContains('origin', $subNames);
        $this->assertContains('destination', $subNames);

        foreach ($routes['item_fields'] as $sub) {
            if (! in_array($sub['name'], ['origin', 'destination'], true)) {
                continue;
            }

            $this->assertSame('select', $sub['type'], '起运地/目的地必须是 select（不查坐标）。');

            $values = array_column($sub['options'], 'value');
            $this->assertSame(GeoCities::codes(), $values, '城市下拉必须与词表一一对应。');
        }
    }

    public function test_presets_are_ready_to_insert(): void
    {
        $presets = SectionPack::presets('pb-origin-map');

        $this->assertNotEmpty($presets);
        $this->assertNotEmpty($presets[0]['content']['routes']);

        foreach ($presets[0]['content']['routes'] as $route) {
            $this->assertTrue(GeoCities::has($route['origin']), '预填起点不在词表里。');
            $this->assertTrue(GeoCities::has($route['destination']), '预填终点不在词表里。');
            $this->assertNotSame($route['origin'], $route['destination'], '起运地与目的地不能相同。');
        }
    }

    public function test_view_renders_arcs_and_effect_attrs(): void
    {
        $blade = $this->read('Views/front/sections/pb-origin-map.blade.php');

        $this->assertStringContainsString('pb_effect_attrs($content)', $blade);
        $this->assertStringContainsString('viewBox="0 0 1440 720"', $blade, '地图坐标系必须与词表投影一致。');
        $this->assertStringContainsString('data-pb-map', $blade);
        $this->assertStringContainsString('pb-map-arc', $blade);
        $this->assertStringContainsString('pb-map-pulse', $blade);
        $this->assertStringContainsString('pb_is_design_mode()', $blade);
    }

    public function test_dot_map_asset_ships_with_plugin(): void
    {
        $svg = $this->read('Public/images/front/world-dots.svg');

        $this->assertStringContainsString('viewBox="0 0 1440 720"', $svg, '点阵图坐标系必须与词表投影一致。');

        // 圆点用零长线段 + round linecap 画（一个 <path> 装全部点，比逐个 <circle> 小一个量级）
        $dots = substr_count($svg, 'h.01');
        $this->assertGreaterThan(1500, $dots, "点阵只有 {$dots} 个点，太稀看不出世界地图。");

        // 陆地占全球约三成，点阵不能只画一小块
        $this->assertLessThan(4000, $dots, '点阵密度异常，疑似坐标算错。');
    }

    public function test_css_defines_arc_draw_and_reduced_motion(): void
    {
        $css = $this->read('Public/css/front/sections.css');

        $this->assertStringContainsString('.pb-map-arc', $css);
        $this->assertStringContainsString('.pb-map-pulse', $css);
        $this->assertStringContainsString('stroke-dashoffset', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);

        // 降级规则必须与动画规则同权重，否则 .is-in 的描线动画会把降级盖掉
        $this->assertStringContainsString(
            '.pb-origin-map .pb-map.is-in .pb-map-arc',
            $css,
            'reduced-motion 降级选择器权重不足，描线动画不会被关掉。'
        );

        // 窄屏：地图保持最小宽度 + 标签放大，否则标签缩到看不清
        $this->assertStringContainsString('.pb-map-scroll', $css);
        $this->assertStringContainsString('min-width: 720px', $css);
    }

    /**
     * 移动端标签字号规则必须排在基础规则之后（v2 审查 P1-10 / issue #25）。
     *
     * 移动端规则与基础规则同权重（`.pb-origin-map .pb-map-label`），
     * CSS 同权重靠源码顺序决胜负 —— 移动端规则写在前面就会被基础规则
     * 覆盖，窄屏下标签只有 16px，缩到看不清。
     */
    public function test_mobile_map_label_font_sizes_come_after_the_base_rules(): void
    {
        $css = str_replace("\r\n", "\n", $this->read('Public/css/front/sections.css'));

        $baseLabel  = strpos($css, ".pb-origin-map .pb-map-label {\n  font-size: 16px");
        $baseOrigin = strpos($css, ".pb-origin-map .pb-map-origin-label {\n  font-size: 17px");
        $this->assertNotFalse($baseLabel, '找不到基础标签字号规则。');
        $this->assertNotFalse($baseOrigin, '找不到基础产地标签字号规则。');

        $mobileLabel  = strpos($css, 'font-size: 22px');
        $mobileOrigin = strpos($css, 'font-size: 24px');
        $this->assertNotFalse($mobileLabel, '找不到移动端标签字号规则。');
        $this->assertNotFalse($mobileOrigin, '找不到移动端产地标签字号规则。');

        $this->assertGreaterThan(
            $baseLabel,
            $mobileLabel,
            '移动端标签字号规则排在基础规则之前 —— 同权重被覆盖，窄屏标签缩到 16px。'
        );
        $this->assertGreaterThan(
            $baseOrigin,
            $mobileOrigin,
            '移动端产地标签字号规则排在基础规则之前 —— 同权重被覆盖。'
        );

        // 移动端规则必须落在 max-width: 768px 媒体查询里（不能裸露成全端规则）
        $before    = substr($css, 0, $mobileLabel);
        $lastMedia = strrpos($before, '@media');
        $this->assertNotFalse($lastMedia);
        $this->assertStringStartsWith(
            '@media (max-width: 768px)',
            substr($css, $lastMedia),
            '移动端标签字号规则必须落在 @media (max-width: 768px) 内。'
        );

        // 不许用 !important 糊顺序问题
        $this->assertStringNotContainsString('font-size: 22px !important', $css);
        $this->assertStringNotContainsString('font-size: 24px !important', $css);
    }

    public function test_js_only_gates_entry_visibility(): void
    {
        $js = $this->read('Public/js/front/sections.js');

        $this->assertStringContainsString('data-pb-map', $js);
        $this->assertStringContainsString('IntersectionObserver', $js);
    }

    public function test_no_theme_code_in_plugin_files(): void
    {
        foreach (['Support/GeoCities.php', 'Support/SectionPack.php'] as $file) {
            $source = $this->read($file);

            foreach (['lindenhouse', 'basennova', 'perlee', 'skincare'] as $themeCode) {
                $this->assertStringNotContainsString(
                    $themeCode,
                    $source,
                    "{$file} 出现主题码 {$themeCode} —— 插件认契约不认主题名。"
                );
            }
        }
    }
}
