<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 成品区块包目录（区块包 v2）。
 *
 * 背景：区块包 v1 的字段声明 + presets 写在每个主题的 setup/sections.php 里，
 * 80 个主题复制粘贴同一份声明——改一次字段要改 80 处，主题之间也会漂移。
 * v2 把「字段语义 + 成品预填」收回插件侧（这里），主题只写一行注册：
 *
 *     'sections' => [
 *         pb_pack_section('pb-trust-badges'),
 *         pb_pack_section('pb-testimonials'),
 *     ],
 *
 * 主题仍可覆盖：pb_pack_section() 接受 overrides（title / fields / presets），
 * 主题想要自己的字段标签或预填内容就传进去——**默认不用写**。
 *
 * 红线（与插件通用性铁律同源）：
 * - 插件认契约不认主题名：目录里没有任何主题码；
 * - 字段值语义归插件，主题只定制标签与预填；
 * - 全部区块共用同一套效果档位（reveal / hover），值域走 ThemeEffectCatalog 白名单。
 */

namespace Plugin\PageBuilder\Support;

use Illuminate\Support\Facades\Log;

class SectionPack
{
    /**
     * All pack section codes the plugin ships.
     *
     * The list is the authority — ThemeEffectCatalog::SECTION_PACK mirrors it
     * for asset-injection decisions.
     *
     * @var array<int, string>
     */
    public const CODES = [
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
     * Sections registered by external plugins via the `page_builder.section_pack`
     * hook filter.
     *
     * 外部插件（如 CaseShow）append 声明：view / fields / presets 全部自持
     * （view 可用插件自己的视图命名空间）。声明与内置目录走同一套注册管线：
     * 坏条目跳过并记日志，内置 code 不可被外部覆盖。
     *
     * 效果档位字段（reveal / hover）由插件**自动追加**（#34）—— 外部区块与内置
     * 区块同权，外部插件不必自己知道插件效果层的字段名与值域白名单；声明自带
     * 同名字段时不覆盖，声明写 `effects => false` 可显式关闭。
     *
     * @return array<string, array>  code => declaration
     */
    public static function external(): array
    {
        $registered = [];

        if (function_exists('fire_hook_filter')) {
            $registered = fire_hook_filter('page_builder.section_pack', []);
        }

        if (! is_array($registered)) {
            return [];
        }

        $map = [];
        foreach ($registered as $key => $declaration) {
            $code = is_string($key) && trim($key) !== ''
                ? trim($key)
                : (is_array($declaration) ? trim((string) ($declaration['code'] ?? '')) : '');

            if ($code === '' || ! is_array($declaration)) {
                Log::warning('[PageBuilder] external section pack: skipped an entry without a code or a non-array declaration.');

                continue;
            }

            if (in_array($code, self::CODES, true)) {
                Log::warning("[PageBuilder] external section pack '{$code}': built-in code cannot be overridden, entry ignored.");

                continue;
            }

            if (trim((string) ($declaration['view'] ?? '')) === '') {
                Log::warning("[PageBuilder] external section pack '{$code}': declaration has no view, entry skipped.");

                continue;
            }

            $map[$code] = $declaration;
        }

        return $map;
    }

    /**
     * The view of a pack section (built-in or external).
     *
     * @param  string  $code
     * @return string
     */
    public static function view(string $code): string
    {
        if (isset(self::external()[$code])) {
            return (string) self::external()[$code]['view'];
        }

        return 'PageBuilder::front.sections.'.$code;
    }

    /**
     * Whether the given code is a pack section (built-in or externally registered).
     *
     * @param  string  $code
     * @return bool
     */
    public static function has(string $code): bool
    {
        return self::isPackCode($code);
    }

    /**
     * Whether the given code is a pack section (built-in or externally registered).
     *
     * The external map can be passed in to avoid firing the hook filter once
     * per item (the asset judgement walks a whole page of items).
     *
     * @param  string       $code
     * @param  array|null  $external  Pre-fetched external declarations
     * @return bool
     */
    public static function isPackCode(string $code, ?array $external = null): bool
    {
        if (in_array($code, self::CODES, true)) {
            return true;
        }

        $external = $external ?? self::external();

        return isset($external[$code]);
    }

    /**
     * The field declarations of a pack section.
     *
     * @param  string  $code
     * @return array
     */
    public static function fields(string $code): array
    {
        if (! self::has($code)) {
            return [];
        }

        $external = self::external();

        // 外部区块（#34）：与内置区块同权 —— 默认继承插件的效果档位字段
        // （reveal / hover），外部自带的其它字段仍完全自持。
        if (isset($external[$code])) {
            $declared = $external[$code]['fields'] ?? [];
            $fields   = is_array($declared) ? $declared : [];

            if (! self::externalEffectsDisabled($external[$code])) {
                $fields = self::appendEffectFields($fields);
            }

            return $fields;
        }

        $fields = self::fieldSpecs()[$code] ?? [];

        // 每个区块都自带效果档位字段（值域走效果目录白名单）——
        // 区块包 v1 的区块没声明效果字段，v2 补齐：主题零成本拿到动效。
        $fields[] = self::revealField();
        $fields[] = self::hoverField();

        return $fields;
    }

    /**
     * Whether an external declaration opted out of the effect fields.
     *
     * The declaration may write `effects => false` — the flag is a declaration
     * level switch, it never leaks into the registered section / module entry.
     *
     * @param  array  $declaration
     * @return bool
     */
    private static function externalEffectsDisabled(array $declaration): bool
    {
        return array_key_exists('effects', $declaration) && $declaration['effects'] === false;
    }

    /**
     * Append the effect fields (reveal / hover) to a field list.
     *
     * A field the declaration already carries is never overridden — the
     * external plugin knows best what its own block needs.
     *
     * @param  array  $fields
     * @return array
     */
    private static function appendEffectFields(array $fields): array
    {
        $names = [];
        foreach ($fields as $field) {
            if (is_array($field) && ($field['name'] ?? '') !== '') {
                $names[] = (string) $field['name'];
            }
        }

        if (! in_array('reveal', $names, true)) {
            $fields[] = self::revealField();
        }

        if (! in_array('hover', $names, true)) {
            $fields[] = self::hoverField();
        }

        return $fields;
    }

    /**
     * The pre-filled contents (presets) of a pack section.
     *
     * @param  string  $code
     * @return array
     */
    public static function presets(string $code): array
    {
        if (! self::has($code)) {
            return [];
        }

        // 外部区块：presets 取最终包裹形态（[['title' => …, 'content' => […]]]），原样返回。
        if (isset(self::external()[$code])) {
            $declared = self::external()[$code]['presets'] ?? [];

            return is_array($declared) ? $declared : [];
        }

        $presets = self::presetSpecs()[$code] ?? [];

        return [
            [
                'title'   => self::trans('presets.'.$code),
                'content' => $presets,
            ],
        ];
    }

    /**
     * A ready-to-register section declaration.
     *
     * @param  string  $code
     * @param  array   $overrides  title / fields / presets overrides
     * @return array
     */
    public static function section(string $code, array $overrides = []): array
    {
        // 未知 code 返回空数组 —— 与 helpers.php pb_pack_section() 的 docblock
        // 承诺一致；注册表会跳过空声明并记日志，不会静默错渲。
        if (! self::has($code)) {
            return [];
        }

        $external = self::external()[$code] ?? null;

        $section = [
            'code'    => $code,
            'title'   => $overrides['title'] ?? (is_array($external)
                ? (string) ($external['title'] ?? $code)
                : self::trans('blocks.'.$code)),
            'view'    => self::view($code),
            'fields'  => $overrides['fields'] ?? self::fields($code),
            'presets' => $overrides['presets'] ?? self::presets($code),
        ];

        // 外部声明的附加键（icon 等）随声明带入；主题 overrides 仍在之后合并，可覆盖。
        // 'effects' 是声明级开关（#34），不进注册声明。
        if (is_array($external)) {
            $section = array_merge($section, array_diff_key(
                $external,
                ['code' => 1, 'title' => 1, 'view' => 1, 'fields' => 1, 'presets' => 1, 'effects' => 1]
            ));
        }

        return array_merge($section, array_diff_key($overrides, ['title' => 1, 'fields' => 1, 'presets' => 1]));
    }

    /**
     * Pack sections supplied as universal page-builder modules (#31).
     *
     * 成品区块的视图/CSS/字段/预设全在插件侧，就应该和幻灯片/富文本一样走
     * 通用模块库——首页编排、任意单页拖了就能用，零主题注册。主题的
     * pb_pack_section() 注册（SectionPack::section()）仍保留，但从「可用性
     * 闸门」降级为「覆写手段」（改标题/图标/字段），设计器库按 code 去重。
     *
     * 模块形态：
     *   - view_path 指向插件 sections 命名空间（视图单一来源，不复制）；
     *   - fields 原样携带（设计器据此走通用字段编辑器）；
     *   - content 取第一个 preset 的预填内容（拖入即可用，与画板行为一致）；
     *   - 内置 9 区块 + 外部注册口（page_builder.section_pack）的区块都供给。
     *
     * @return array<int, array>
     */
    public static function modules(): array
    {
        $codes = array_merge(self::CODES, array_keys(self::external()));

        $modules = [];
        foreach ($codes as $code) {
            $section = self::section($code);
            if (empty($section)) {
                continue;
            }

            $presets    = is_array($section['presets'] ?? null) ? $section['presets'] : [];
            $content    = is_array($presets[0]['content'] ?? null) ? $presets[0]['content'] : [];

            $modules[] = [
                'title'     => (string) $section['title'],
                'code'      => $code,
                'icon'      => (string) ($section['icon'] ?? '<i class="bi bi-puzzle"></i>'),
                'fields'    => $section['fields'],
                'view_path' => $section['view'],
                'content'   => $content,
            ];
        }

        return $modules;
    }

    /**
     * The reveal effect field (select over the effect catalog whitelist).
     *
     * @return array
     */
    private static function revealField(): array
    {
        return [
            'name'    => 'reveal',
            'type'    => 'select',
            'label'   => self::trans('fields.reveal'),
            'default' => '',
            'options' => self::effectOptions('reveal'),
        ];
    }

    /**
     * The hover effect field (select over the effect catalog whitelist).
     *
     * @return array
     */
    private static function hoverField(): array
    {
        return [
            'name'    => 'hover',
            'type'    => 'select',
            'label'   => self::trans('fields.hover'),
            'default' => '',
            'options' => self::effectOptions('hover'),
        ];
    }

    /**
     * Options of an effect field, built from the effect catalog.
     *
     * @param  string  $field
     * @return array
     */
    private static function effectOptions(string $field): array
    {
        $options = [
            ['value' => '', 'label' => self::trans('options.none')],
        ];

        foreach (ThemeEffectCatalog::values($field) as $value) {
            $options[] = ['value' => $value, 'label' => self::trans('options.'.$value)];
        }

        return $options;
    }

    /**
     * Translate a pack label through the plugin language files.
     *
     * @param  string  $key
     * @return string
     */
    private static function trans(string $key): string
    {
        $full = 'PageBuilder::sections.'.$key;

        if (function_exists('__') && trans($full) !== $full) {
            return (string) trans($full);
        }

        return $key;
    }

    /**
     * Field declarations per pack code.
     *
     * @return array<string, array>
     */
    private static function fieldSpecs(): array
    {
        return [
            'pb-logo-marquee' => [
                [
                    'name'     => 'title',
                    'type'     => 'locale-text',
                    'label'    => self::trans('fields.title'),
                    'default'  => '',
                ],
                [
                    'name'        => 'logos',
                    'type'        => 'list',
                    'label'       => self::trans('fields.logos'),
                    'min'         => 2,
                    'max'         => 24,
                    'item_fields' => [
                        ['name' => 'image', 'type' => 'image', 'label' => self::trans('items.image'), 'default' => ''],
                        ['name' => 'name',  'type' => 'locale-text', 'label' => self::trans('items.name'), 'default' => ''],
                    ],
                ],
            ],

            'pb-stats-band' => [
                [
                    'name'    => 'title',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.title'),
                    'default' => '',
                ],
                [
                    'name'    => 'countup',
                    'type'    => 'select',
                    'label'   => self::trans('fields.countup'),
                    'default' => 'on',
                    'options' => [
                        ['value' => 'on',  'label' => self::trans('options.on')],
                        ['value' => '',   'label' => self::trans('options.off')],
                    ],
                ],
                [
                    'name'        => 'stats',
                    'type'        => 'list',
                    'label'       => self::trans('fields.stats'),
                    'min'         => 2,
                    'max'         => 6,
                    'item_fields' => [
                        ['name' => 'value',  'type' => 'locale-text', 'label' => self::trans('items.value'), 'default' => '12'],
                        ['name' => 'suffix', 'type' => 'text',        'label' => self::trans('items.suffix'), 'default' => '+'],
                        ['name' => 'label',  'type' => 'locale-text', 'label' => self::trans('items.label'), 'default' => ''],
                    ],
                ],
            ],

            'pb-timeline' => [
                [
                    'name'    => 'title',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.title'),
                    'default' => '',
                ],
                [
                    'name'        => 'items',
                    'type'        => 'list',
                    'label'       => self::trans('fields.items'),
                    'min'         => 2,
                    'max'         => 12,
                    'item_fields' => [
                        ['name' => 'year',  'type' => 'locale-text',    'label' => self::trans('items.year'),  'default' => '2020'],
                        ['name' => 'title', 'type' => 'locale-text',    'label' => self::trans('items.title'), 'default' => ''],
                        ['name' => 'text',  'type' => 'locale-textarea', 'label' => self::trans('items.text'),  'default' => ''],
                    ],
                ],
            ],

            'pb-compare-slider' => [
                [
                    'name'    => 'before_image',
                    'type'    => 'image',
                    'label'   => self::trans('fields.before_image'),
                    'default' => '',
                ],
                [
                    'name'    => 'after_image',
                    'type'    => 'image',
                    'label'   => self::trans('fields.after_image'),
                    'default' => '',
                ],
                [
                    'name'    => 'before_label',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.before_label'),
                    'default' => '',
                ],
                [
                    'name'    => 'after_label',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.after_label'),
                    'default' => '',
                ],
            ],

            'pb-expanding-panels' => [
                [
                    'name'        => 'panels',
                    'type'        => 'list',
                    'label'       => self::trans('fields.panels'),
                    'min'         => 2,
                    'max'         => 8,
                    'item_fields' => [
                        ['name' => 'image', 'type' => 'image',        'label' => self::trans('items.image'), 'default' => ''],
                        ['name' => 'title', 'type' => 'locale-text',  'label' => self::trans('items.title'), 'default' => ''],
                        ['name' => 'text',  'type' => 'locale-text',  'label' => self::trans('items.text'),  'default' => ''],
                    ],
                ],
            ],

            'pb-trust-badges' => [
                [
                    'name'    => 'title',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.title'),
                    'default' => '',
                ],
                [
                    'name'        => 'badges',
                    'type'        => 'list',
                    'label'       => self::trans('fields.badges'),
                    'min'         => 2,
                    'max'         => 8,
                    'item_fields' => [
                        ['name' => 'icon',  'type' => 'text',        'label' => self::trans('items.icon'),  'default' => 'bi-shield-check'],
                        ['name' => 'title', 'type' => 'locale-text', 'label' => self::trans('items.title'), 'default' => ''],
                        ['name' => 'text',  'type' => 'locale-text', 'label' => self::trans('items.text'),  'default' => ''],
                        ['name' => 'href',  'type' => 'link',        'label' => self::trans('items.href'),  'default' => ''],
                    ],
                ],
            ],

            'pb-testimonials' => [
                [
                    'name'    => 'title',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.title'),
                    'default' => '',
                ],
                [
                    'name'        => 'quotes',
                    'type'        => 'list',
                    'label'       => self::trans('fields.quotes'),
                    'min'         => 2,
                    'max'         => 12,
                    'item_fields' => [
                        ['name' => 'quote',  'type' => 'locale-textarea', 'label' => self::trans('items.quote'), 'default' => ''],
                        ['name' => 'name',   'type' => 'locale-text',    'label' => self::trans('items.name'),  'default' => ''],
                        ['name' => 'role',   'type' => 'locale-text',    'label' => self::trans('items.role'),  'default' => ''],
                        ['name' => 'avatar', 'type' => 'image',           'label' => self::trans('items.avatar'), 'default' => ''],
                    ],
                ],
            ],

            'pb-origin-map' => [
                [
                    'name'    => 'title',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.title'),
                    'default' => '',
                ],
                [
                    'name'    => 'subtitle',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.subtitle'),
                    'default' => '',
                ],
                [
                    'name'        => 'routes',
                    'type'        => 'list',
                    'label'       => self::trans('fields.routes'),
                    'min'         => 1,
                    'max'         => 6,
                    'item_fields' => [
                        [
                            'name'    => 'origin',
                            'type'    => 'select',
                            'label'   => self::trans('items.origin'),
                            'default' => '',
                            'options' => GeoCities::options(),
                        ],
                        [
                            'name'    => 'destination',
                            'type'    => 'select',
                            'label'   => self::trans('items.destination'),
                            'default' => '',
                            'options' => GeoCities::options(),
                        ],
                        [
                            'name'    => 'label',
                            'type'    => 'locale-text',
                            'label'   => self::trans('items.route_label'),
                            'default' => '',
                        ],
                    ],
                ],
            ],


            'pb-cta-band' => [
                [
                    'name'    => 'title',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.title'),
                    'default' => '',
                ],
                [
                    'name'    => 'subtitle',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.subtitle'),
                    'default' => '',
                ],
                [
                    'name'    => 'button_text',
                    'type'    => 'locale-text',
                    'label'   => self::trans('fields.button_text'),
                    'default' => '',
                ],
                [
                    'name'    => 'button_link',
                    'type'    => 'link',
                    'label'   => self::trans('fields.button_link'),
                    'default' => '',
                ],
                [
                    'name'    => 'background',
                    'type'    => 'image',
                    'label'   => self::trans('fields.background'),
                    'default' => '',
                ],
                [
                    'name'    => 'overlay',
                    'type'    => 'switch',
                    'label'   => self::trans('fields.overlay'),
                    'default' => true,
                ],
            ],
        ];
    }

    /**
     * Pre-filled contents per pack code.
     *
     * @return array<string, array>
     */
    private static function presetSpecs(): array
    {
        return [
            'pb-logo-marquee' => [
                'title' => '',
                'logos' => [
                    ['image' => '', 'name' => ['en' => 'Brand One']],
                    ['image' => '', 'name' => ['en' => 'Brand Two']],
                    ['image' => '', 'name' => ['en' => 'Brand Three']],
                    ['image' => '', 'name' => ['en' => 'Brand Four']],
                ],
            ],

            'pb-stats-band' => [
                'title'   => ['en' => 'Trusted by Buyers Worldwide'],
                'countup' => 'on',
                'stats'   => [
                    ['value' => ['en' => '15'], 'suffix' => 'yrs', 'label' => ['en' => 'Export Experience']],
                    ['value' => ['en' => '40'], 'suffix' => '+',  'label' => ['en' => 'Countries Served']],
                    ['value' => ['en' => '500'], 'suffix' => '+', 'label' => ['en' => 'Monthly Containers']],
                    ['value' => ['en' => '98'], 'suffix' => '%', 'label' => ['en' => 'On-Time Delivery']],
                ],
            ],

            'pb-timeline' => [
                'title' => ['en' => 'Our Journey'],
                'items' => [
                    ['year' => ['en' => '2009'], 'title' => ['en' => 'Founded'], 'text' => ['en' => 'Started as a single workshop exporting hardware.']],
                    ['year' => ['en' => '2015'], 'title' => ['en' => 'Global Sourcing'], 'text' => ['en' => 'Built a qualified supplier network across Asia and Europe.']],
                    ['year' => ['en' => '2021'], 'title' => ['en' => 'Full Service'], 'text' => ['en' => 'Added in-house QC, logistics and after-sales support.']],
                    ['year' => ['en' => '2026'], 'title' => ['en' => 'Digital Platform'], 'text' => ['en' => 'Launched a transparent ordering platform for B2B buyers.']],
                ],
            ],

            'pb-compare-slider' => [
                'before_image' => '',
                'after_image'  => '',
                'before_label' => ['en' => 'Before'],
                'after_label'  => ['en' => 'After'],
            ],

            'pb-expanding-panels' => [
                'panels' => [
                    ['image' => '', 'title' => ['en' => 'Precision Parts'], 'text' => ['en' => 'CNC-machined components to micron tolerances.']],
                    ['image' => '', 'title' => ['en' => 'Custom Assembly'], 'text' => ['en' => 'Turn-key assembly with in-line inspection.']],
                    ['image' => '', 'title' => ['en' => 'Global Delivery'], 'text' => ['en' => 'Door-to-door freight with full export documentation.']],
                    ['image' => '', 'title' => ['en' => 'After-sales'], 'text' => ['en' => 'Spare parts and technical support for the product life cycle.']],
                ],
            ],

            'pb-trust-badges' => [
                'title'  => ['en' => 'Why Buyers Choose Us'],
                'badges' => [
                    ['icon' => 'bi-patch-check', 'title' => ['en' => 'Certified Quality'], 'text' => ['en' => 'ISO 9001 audited production lines.'], 'href' => ''],
                    ['icon' => 'bi-truck',       'title' => ['en' => 'Global Logistics'], 'text' => ['en' => 'FOB / CIF to any major port.'], 'href' => ''],
                    ['icon' => 'bi-clock-history', 'title' => ['en' => 'Fast Lead Time'], 'text' => ['en' => '15-day production for standard items.'], 'href' => ''],
                    ['icon' => 'bi-headset',     'title' => ['en' => 'Dedicated Support'], 'text' => ['en' => 'One contact engineer from order to delivery.'], 'href' => ''],
                ],
            ],

            'pb-testimonials' => [
                'title'  => ['en' => 'What Our Clients Say'],
                'quotes' => [
                    ['quote' => ['en' => 'Samples arrived in five days and the production batch passed every inspection point.'], 'name' => ['en' => 'Procurement Manager'], 'role' => ['en' => 'Industrial Buyer, EU'], 'avatar' => ''],
                    ['quote' => ['en' => 'Clear drawings, honest lead times, and the shipment documents were ready before we asked.'], 'name' => ['en' => 'Import Director'], 'role' => ['en' => 'Distributor, US'], 'avatar' => ''],
                ],
            ],

            'pb-origin-map' => [
                'title'    => ['en' => 'Shipping from Our Factory to Your Market'],
                'subtitle' => ['en' => 'Four decades of export logistics to 40+ countries.'],
                'routes'   => [
                    ['origin' => 'ningbo', 'destination' => 'rotterdam', 'label' => ['en' => 'Europe']],
                    ['origin' => 'ningbo', 'destination' => 'losangeles', 'label' => ['en' => 'North America']],
                    ['origin' => 'ningbo', 'destination' => 'sydney', 'label' => ['en' => 'Oceania']],
                    ['origin' => 'ningbo', 'destination' => 'dubai', 'label' => ['en' => 'Middle East']],
                ],
            ],
            'pb-cta-band' => [
                'title'       => ['en' => 'Get a Quote for Your Project'],
                'subtitle'    => ['en' => 'Send us your drawing or part list — we reply within one business day.'],
                'button_text' => ['en' => 'Send Inquiry'],
                'button_link' => '',
                'background'  => '',
                'overlay'     => true,
            ],
        ];
    }
}
