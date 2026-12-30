<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 效果目录：效果档位约定（批次 1）的插件侧唯一权威。
 *
 * 主题在 `setup/sections.php` 里用 **select 字段**声明效果档位（不新增字段
 * 类型），字段名取本目录的约定名（reveal / hover），options 取本目录的值表。
 * 主题 partial 经 `pb_effect_attrs($content)` 把已选值输出成容器上的
 * `data-pb-*` 钩子，前台效果由插件的 effects.css / effects.js 统一接管。
 *
 * 红线：插件认契约不认主题名 —— 效果分支只看注册表声明值，任何主题间差异
 * 都只能来自声明数据，不存在按主题码的行为分叉。
 */

namespace Plugin\PageBuilder\Support;

class ThemeEffectCatalog
{
    /**
     * 效果字段约定表：字段名 => 允许值（白名单）。
     *
     * 批次 1：reveal（进场揭示，web-effects 034）、hover（悬停微交互，
     * web-effects 015 / 012 / 009）。
     * 批次 2：reveal 扩 mask（逐词遮罩上推，035）与 wipe（遮罩扫描擦除，
     * 030）；新增 countup（数字滚动，008）与 parallax（固定背景视差，040）。
     * 后续批次扩条目不改结构。
     */
    public const FIELDS = [
        'reveal'   => ['up', 'down', 'left', 'right', 'zoom', 'fade', 'mask', 'wipe'],
        'hover'    => ['lift', 'zoom', 'color'],
        'countup'  => ['on'],
        'parallax' => ['fixed'],
    ];

    /**
     * 容器级效果字段：钩子打在区块容器上（`data-pb-*` 随容器输出）。
     *
     * reveal（进场）/ hover（悬停）/ parallax（固定背景）都作用在整块容器上，
     * 走 `pb_effect_attrs($content)` 输出。
     */
    public const CONTAINER_FIELDS = ['reveal', 'hover', 'parallax'];

    /**
     * 元素级效果字段：钩子打在具体元素上（数字、卡片…），**不由容器属性承载**。
     *
     * countup（数字滚动）的引擎只改写元素内的文本节点 —— 若把钩子打在容器上，
     * 引擎会把容器子节点整个抹平（整块区块塌成一行裸文字）。所以容器属性
     * 里绝不能出现 countup，主题侧要把钩子挂到数字元素本身
     * （theme-adaptation.md §10.6）。
     */
    public const ELEMENT_FIELDS = ['countup'];

    /**
     * 成品区块包（批次 3 / v2）：插件发布的通用区块 code 清单。
     *
     * 主题在注册表里声明 `view => 'PageBuilder::front.sections.<code>'` 的
     * 区块即可从设计器画板成品区插入（配合 `presets` 预填内容）。清单是
     * 插件自有契约 —— 与主题码无关。
     *
     * v2 起清单与字段目录同源（Support/SectionPack::CODES）——本常量是
     * **内置区块清单**的镜像，改动两边必须同步（SectionPackV2Test 锁定）。
     *
     * v2.0.1 #34 起：资产注入判定不再查这份抄本，而是查目录本身
     * （`SectionPack::isPackCode()` —— 内置 code + `page_builder.section_pack`
     * 外部注册口一视同仁）。本常量**保留**（可能被主题侧引用），退化为
     * 「内置区块清单」的公开镜像。
     *
     * @var array<int, string>
     */
    public const SECTION_PACK = [
        'pb-logo-marquee',
        'pb-stats-band',
        'pb-timeline',
        'pb-compare-slider',
        'pb-expanding-panels',
        'pb-trust-badges',
        'pb-testimonials',
        'pb-cta-band',
        'pb-origin-map',
    ];

    /**
     * 全部效果字段（保持声明顺序，输出属性顺序与之一致）。
     *
     * @return array<string, array<int, string>>
     */
    public static function fields(): array
    {
        return self::FIELDS;
    }

    /**
     * 一个效果字段的允许值；未知字段返回空数组（= 没有任何合法值）。
     *
     * @param  string  $field
     * @return array<int, string>
     */
    public static function values(string $field): array
    {
        return self::FIELDS[$field] ?? [];
    }

    /**
     * 容器级字段清单（按目录顺序）。
     *
     * @return array<int, string>
     */
    public static function containerFields(): array
    {
        return array_values(array_filter(
            array_keys(self::FIELDS),
            fn ($field) => in_array($field, self::CONTAINER_FIELDS, true)
        ));
    }

    /**
     * 元素级字段清单（按目录顺序）。
     *
     * @return array<int, string>
     */
    public static function elementFields(): array
    {
        return array_values(array_filter(
            array_keys(self::FIELDS),
            fn ($field) => in_array($field, self::ELEMENT_FIELDS, true)
        ));
    }

    /**
     * 从内容里挑出合法的**容器级**效果值（字段名 => 值），保持目录字段顺序。
     *
     * 空值、非字符串值、白名单外的脏值一律丢弃 —— 钩子只输出前台效果引擎
     * 认识的值，手工改 JSON 塞进来的垃圾不会到达前台。
     *
     * 元素级字段（countup）**不在这里输出** —— 它们的钩子由主题挂在具体
     * 元素上（见 ELEMENT_FIELDS 注释）。
     *
     * @param  array  $content
     * @return array<string, string>
     */
    public static function attributes(array $content): array
    {
        $attributes = [];

        foreach (self::FIELDS as $field => $allowed) {
            if (! in_array($field, self::CONTAINER_FIELDS, true)) {
                continue;
            }

            $value = $content[$field] ?? null;

            if (! is_string($value) || $value === '' || ! in_array($value, $allowed, true)) {
                continue;
            }

            $attributes[$field] = $value;
        }

        return $attributes;
    }

    /**
     * 从内容里挑出全部合法效果值（含元素级），保持目录字段顺序。
     *
     * 资产注入判定用这个 —— 页面只声明了 countup 也必须注入 effects.js，
     * 否则数字滚动引擎缺席（元素级钩子虽不由容器承载，引擎仍要就位）。
     *
     * @param  array  $content
     * @return array<string, string>
     */
    public static function allAttributes(array $content): array
    {
        $attributes = [];

        foreach (self::FIELDS as $field => $allowed) {
            $value = $content[$field] ?? null;

            if (! is_string($value) || $value === '' || ! in_array($value, $allowed, true)) {
                continue;
            }

            $attributes[$field] = $value;
        }

        return $attributes;
    }
}
