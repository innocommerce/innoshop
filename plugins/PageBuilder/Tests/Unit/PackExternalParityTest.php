<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 外部注册口区块与内置区块拉齐（issue #34）。
 *
 * 背景：外部插件经 `page_builder.section_pack` 注册的区块，与插件内置的 9 个
 * 成品区块在两处不等价 —— 都写死在插件侧：
 *
 *   1. 效果档位字段：内置区块的 fields 自动追加 reveal / hover（主题零成本拿到
 *      动效），外部声明原样返回、什么都不追加 → 外部区块默认拿不到插件效果层，
 *      想用就得自己知道字段名、类型与值域白名单（正是「弱关联」要消除的
 *      插件契约认知负担）；
 *   2. 资产注入判定：`FrontEffectsAssets::hasPackSection()` 按
 *      `ThemeEffectCatalog::SECTION_PACK`（内置 9 个的静态抄本）识别「用了区块包」
 *      → 外部 code 永远命中不到；那份抄本本身也是一处会漂移的重复契约。
 *
 * 守住的契约：
 *   T1 外部声明未自带 reveal / hover → 自动追加，且与内置区块同定义      → AC1
 *   T2 外部声明自带同名字段 → 插件不覆盖（外部优先）                     → AC2
 *   T3 外部声明 effects => false → 不追加（显式关闭）                     → AC3
 *   T4 资产判定动态化：外部 code 命中 → 注入区块包资产；未命中 → 零字节  → AC4
 *   T5 `ThemeEffectCatalog::SECTION_PACK` 常量内容不变（向后兼容）        → AC5
 *   T6 判定与字段追加的代码里不出现任何主题码（通用插件红线）             → AC6
 *
 * 数据库安全：只走静态方法与 hook filter 桩，不触碰数据库。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Support\SectionPack;
use Plugin\PageBuilder\Support\ThemeEffectCatalog;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class PackExternalParityTest extends BaseTestCase
{
    /**
     * 模拟外部插件经 filter 注册的区块声明（形状照抄 SectionPackExternalTest）。
     */
    private function declaration(array $overrides = []): array
    {
        return array_merge([
            'title'   => '案例列表',
            'view'    => 'CaseShow::front.sections.pb-case-list',
            'fields'  => [
                ['name' => 'title', 'type' => 'locale-text', 'label' => '标题', 'default' => ''],
                ['name' => 'limit', 'type' => 'number', 'label' => '数量', 'default' => 6],
            ],
            'presets' => [
                ['title' => '成品案例列表', 'content' => ['limit' => 6]],
            ],
        ], $overrides);
    }

    /**
     * 在 hook 系统里注册一个外部区块声明监听。
     */
    private function listenExternal(array $declarations): void
    {
        listen_hook_filter('page_builder.section_pack', function ($sections) use ($declarations) {
            return array_merge($sections, $declarations);
        });
    }

    /**
     * 取字段声明里某个名字的字段。
     */
    private function fieldByName(array $fields, string $name): ?array
    {
        foreach ($fields as $field) {
            if (($field['name'] ?? '') === $name) {
                return $field;
            }
        }

        return null;
    }

    /** T1 → AC1：外部声明未自带效果档位字段 → 自动追加，且与内置区块同定义。 */
    public function test_external_declaration_inherits_effect_fields(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration()]);

        $external = SectionPack::fields('pb-external-demo');
        $names    = array_column($external, 'name');

        $this->assertContains('reveal', $names, '外部区块应自动继承 reveal 效果档位字段');
        $this->assertContains('hover', $names, '外部区块应自动继承 hover 效果档位字段');

        // 与内置区块的效果字段定义**完全一致**（类型 / 选项 / 值域白名单）
        $builtIn = SectionPack::fields('pb-stats-band');

        foreach (['reveal', 'hover'] as $name) {
            $this->assertSame(
                $this->fieldByName($builtIn, $name),
                $this->fieldByName($external, $name),
                "外部区块的 {$name} 字段定义应与内置区块一致"
            );
        }
    }

    /** T2 → AC2：外部声明自带同名字段 → 插件不覆盖（外部优先）。 */
    public function test_external_own_effect_field_is_not_overridden(): void
    {
        $own = ['name' => 'reveal', 'type' => 'text', 'label' => '自定义进场', 'default' => 'x'];

        $this->listenExternal(['pb-external-demo' => $this->declaration([
            'fields' => [
                ['name' => 'title', 'type' => 'locale-text', 'label' => '标题', 'default' => ''],
                $own,
            ],
        ])]);

        $external = SectionPack::fields('pb-external-demo');

        $this->assertSame($own, $this->fieldByName($external, 'reveal'), '外部自带的 reveal 字段不得被插件覆盖');
        $this->assertContains('hover', array_column($external, 'name'), '没自带的 hover 仍应自动追加');
    }

    /** T3 → AC3：外部声明 effects => false → 不追加效果档位字段。 */
    public function test_external_declaration_can_opt_out_of_effect_fields(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration(['effects' => false])]);

        $names = array_column(SectionPack::fields('pb-external-demo'), 'name');

        $this->assertNotContains('reveal', $names, '显式关闭后不应追加 reveal');
        $this->assertNotContains('hover', $names, '显式关闭后不应追加 hover');
    }

    /** T3b → AC3：opt-out 标记不得漏进注册声明 / 模块条目。 */
    public function test_opt_out_flag_does_not_leak_into_the_declaration(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration(['effects' => false])]);

        $section = SectionPack::section('pb-external-demo');
        $this->assertArrayNotHasKey('effects', $section, '注册声明里不应残留 opt-out 标记');

        foreach (SectionPack::modules() as $module) {
            if ($module['code'] === 'pb-external-demo') {
                $this->assertArrayNotHasKey('effects', $module, '模块条目里不应残留 opt-out 标记');

                return;
            }
        }

        $this->fail('外部区块应出现在通用模块库');
    }

    /** T4 → AC4：资产判定动态化 —— 外部 code 命中即注入区块包资产。 */
    public function test_asset_judgement_recognizes_external_pack_codes(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration()]);

        $this->assertTrue(
            FrontEffectsAssets::hasPackSection([['code' => 'pb-external-demo']]),
            '外部注册口区块应被资产判定识别'
        );

        $this->assertTrue(
            FrontEffectsAssets::hasPackSection([['code' => 'pb-stats-band']]),
            '内置区块仍应被识别'
        );

        $this->assertFalse(
            FrontEffectsAssets::hasPackSection([['code' => 'slideshow']]),
            '非区块包的模块不应被识别'
        );
    }

    /** T4b → AC4：未用区块包的页面仍是零字节（opt-in 红线）。 */
    public function test_pages_without_pack_sections_stay_byte_free(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration()]);

        $html = FrontEffectsAssets::htmlFor([['code' => 'slideshow', 'data' => ['content' => []]]], false);

        $this->assertSame('', $html, '未使用区块包的页面不应注入任何区块包资产');
    }

    /** T5 → AC5：`ThemeEffectCatalog::SECTION_PACK` 常量内容不变（向后兼容）。 */
    public function test_section_pack_constant_stays_unchanged(): void
    {
        $this->assertCount(9, ThemeEffectCatalog::SECTION_PACK);
        $this->assertSame(
            ['pb-logo-marquee', 'pb-stats-band', 'pb-timeline', 'pb-compare-slider', 'pb-expanding-panels',
                'pb-trust-badges', 'pb-testimonials', 'pb-cta-band', 'pb-origin-map'],
            ThemeEffectCatalog::SECTION_PACK,
            '内置区块清单常量不得改动'
        );
    }

    /** T6 → AC6：判定与字段追加的代码里不出现任何主题码（通用插件红线）。 */
    public function test_pack_judgement_has_no_theme_code(): void
    {
        $root = dirname(__DIR__, 2);

        foreach (['Support/SectionPack.php', 'Support/FrontEffectsAssets.php'] as $file) {
            $source = (string) file_get_contents($root.'/'.$file);

            foreach (['perlee', 'basennova', 'lindenhouse', 'skincare'] as $themeCode) {
                $this->assertStringNotContainsString($themeCode, $source, "{$file} 里不应出现主题码 {$themeCode}");
            }
        }
    }
}
