<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 成品区块多语言回落（issue #33）。
 *
 * 背景：同一份多语言内容，两条取值路径对「空串」的处理不一致 ——
 *   - 主题区块：ThemeContentResolver::localized() 用 filled() 判断，
 *     跳过空串 → 回落到「前台语种 → 任一有值语种」，前台有兜底文案；
 *   - 成品区块：DesignService::getMultilingualValue() 用 `??` 判断，
 *     空串不是 null → 空串直接命中并终止回落 → 非面板语种前台文案为空。
 *
 * 通用字段编辑器（locale-field）把纯字符串旧值迁到面板语种、其余语种存空串，
 * 所以「编辑一次 → 换个语种看 → 空白」是成品区块（首页编排插件实例 +
 * 单页模块）上稳定复现的现象，而同一个区块登记成主题区块却有兜底文案。
 *
 * 守住的契约：
 *   T1 当前语种为空串 → 回落到有值语种（不再返回空串）              → AC1
 *   T2 全部语种都空 → 仍返回空串（不凭空造文案）                    → AC2
 *   T3 当前语种有值 → 逐字节不变（优先级不变）                      → AC3
 *   T4 回落与 map 的键顺序无关                                      → AC5
 *   T5 主题区块路径逐字节不变（它本来就是对的，只锁回归）            → AC4
 *   T6 列表行子字段的 locale-text 同样回落（成品区块的 list 行）    → AC1/AC5
 *
 * 数据库安全：只走公开入口 handleModuleContent()，不写库。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Services\DesignService;
use Plugin\PageBuilder\Support\ThemeContentResolver;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class PackLocaleFallbackTest extends BaseTestCase
{
    /**
     * 当前语种（测试里动态取，避免把语种硬编码进断言）。
     */
    private function currentLocale(): string
    {
        return locale_code();
    }

    /**
     * 一个与当前语种不同的备选语种。
     */
    private function otherLocale(): string
    {
        $locale = $this->currentLocale();

        return $locale === 'zh_cn' ? 'en' : 'zh_cn';
    }

    /** T1 → AC1：当前语种为空串时回落到有值语种，而不是返回空串。 */
    public function test_empty_current_locale_falls_back_to_a_filled_locale(): void
    {
        $service = DesignService::getInstance();

        $content = $service->handleModuleContent('pb-origin-map', [
            'title' => [
                $this->currentLocale() => '',
                $this->otherLocale()    => '从工厂到市场',
            ],
        ]);

        $this->assertSame('从工厂到市场', $content['title'], '当前语种为空串时应回落到有值语种');
    }

    /** T2 → AC2：所有语种都空 → 仍返回空串（不造文案）。 */
    public function test_all_empty_locales_still_yield_an_empty_string(): void
    {
        $service = DesignService::getInstance();

        $content = $service->handleModuleContent('pb-origin-map', [
            'title' => [
                $this->currentLocale() => '',
                $this->otherLocale()    => '',
            ],
        ]);

        $this->assertSame('', $content['title'], '全部语种都为空时应返回空串');
    }

    /** T3 → AC3：当前语种有值时逐字节不变（不回落到别的语种）。 */
    public function test_filled_current_locale_wins(): void
    {
        $service = DesignService::getInstance();

        $content = $service->handleModuleContent('pb-origin-map', [
            'title' => [
                $this->currentLocale() => 'Shipping from Our Factory',
                $this->otherLocale()    => '从工厂到市场',
            ],
        ]);

        $this->assertSame('Shipping from Our Factory', $content['title'], '当前语种有值时不得被别的语种覆盖');
    }

    /** T4 → AC5：回落结果与 map 的键顺序无关。 */
    public function test_fallback_does_not_depend_on_key_order(): void
    {
        $service = DesignService::getInstance();

        $first = $service->handleModuleContent('pb-origin-map', [
            'title' => [
                $this->currentLocale() => '',
                $this->otherLocale()    => '从工厂到市场',
            ],
        ]);

        $second = $service->handleModuleContent('pb-origin-map', [
            'title' => [
                $this->otherLocale()    => '从工厂到市场',
                $this->currentLocale() => '',
            ],
        ]);

        $this->assertSame($first['title'], $second['title'], '回落结果不得依赖键顺序');
        $this->assertSame('从工厂到市场', $second['title']);
    }

    /** T6 → AC1/AC5：列表行子字段的 locale-text 同样回落。 */
    public function test_list_item_locale_field_falls_back_too(): void
    {
        $service = DesignService::getInstance();

        $content = $service->handleModuleContent('pb-origin-map', [
            'routes' => [
                [
                    'origin'      => 'ningbo',
                    'destination' => 'rotterdam',
                    'label'       => [
                        $this->currentLocale() => '',
                        $this->otherLocale()    => '欧洲',
                    ],
                ],
            ],
        ]);

        $this->assertSame('欧洲', $content['routes'][0]['label'], '列表行 locale-text 子字段同样要回落');
        $this->assertSame('ningbo', $content['routes'][0]['origin'], '非多语言子字段原样保留');
    }

    /** T5 → AC4：主题区块路径逐字节不变（它本来就跳过空串，只锁回归）。 */
    public function test_theme_section_path_keeps_its_fallback(): void
    {
        $section = [
            'code'   => 'hero',
            'fields' => [
                ['name' => 'title', 'type' => 'locale-text', 'label' => '标题', 'default' => ''],
            ],
        ];

        $resolved = ThemeContentResolver::resolve(
            $section,
            ['title' => ['en' => '', 'zh_cn' => '从工厂到市场']],
            'en',
            'en'
        );

        $this->assertSame('从工厂到市场', $resolved['title'], '主题区块路径的回落行为不得改变');
    }
}
