<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Support\Facades\Log;
use Plugin\PageBuilder\Support\ThemeContentResolver;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * Field vocabulary v3 (`select`) + named presets — T24 to T29.
 *
 * A select field is a layout/style switch the theme declares with options;
 * the designer renders a dropdown, the resolver keeps only values that are
 * among the declared options (anything else degrades to '' so the partial
 * falls back to the theme panel / lang).
 *
 * `presets` turns one section into several finished entries in the palette:
 * each preset carries its own title and pre-filled content. The legacy
 * singular `preset` (早期形态) stays valid and falls back to one
 * anonymous preset.
 */
class ThemeSelectFieldPresetsTest extends BaseTestCase
{
    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        $this->fixtureDir = sys_get_temp_dir().'/pb-registry-'.uniqid();
    }

    protected function tearDown(): void
    {
        ThemeSectionRegistry::flush();

        if ($this->fixtureDir !== '' && is_dir($this->fixtureDir)) {
            $this->deleteDir($this->fixtureDir);
        }

        parent::tearDown();
    }

    private function deleteDir(string $dir): void
    {
        foreach (glob($dir.'/*') ?: [] as $item) {
            is_dir($item) ? $this->deleteDir($item) : unlink($item);
        }
        rmdir($dir);
    }

    private function writeRegistry(string $themeCode, string $content): void
    {
        $dir = $this->fixtureDir.'/'.$themeCode.'/setup';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($dir.'/sections.php', $content);
    }

    /** T24: the vocabulary knows `select`, at top level and inside list rows. */
    public function test_field_vocabulary_contains_select(): void
    {
        $this->assertContains('select', ThemeSectionRegistry::FIELD_TYPES);
        $this->assertContains('select', ThemeSectionRegistry::LIST_ITEM_FIELD_TYPES);
        // select 是标量开关 —— 列表里不能嵌列表的规矩不受影响
        $this->assertNotContains('list', ThemeSectionRegistry::LIST_ITEM_FIELD_TYPES);
    }

    /** T24: options are normalized — value-less entries dropped, label falls back to value. */
    public function test_select_field_normalizes_its_options(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'view'   => 'home.sections.hero',
                    'fields' => [
                        [
                            'name'    => 'layout',
                            'type'    => 'select',
                            'label'   => 'Layout',
                            'options' => [
                                ['value' => 'full', 'label' => 'Full width'],
                                ['value' => '', 'label' => 'no value'],
                                'not-an-array',
                                ['label' => 'no value key'],
                                ['value' => 'split'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);

        $field = $sections[0]['fields'][0];
        $this->assertSame('select', $field['type']);
        $this->assertSame('layout', $field['name']);

        // 「no value」「not-an-array」「no value key」三条被丢掉，剩两条
        $this->assertCount(2, $field['options']);
        $this->assertSame(['value' => 'full', 'label' => 'Full width', 'label_key' => ''], $field['options'][0]);
        // label 缺省取 value
        $this->assertSame(['value' => 'split', 'label' => 'split', 'label_key' => ''], $field['options'][1]);
    }

    /** T24: a select without usable options is dropped, the section survives. */
    public function test_select_field_without_options_is_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'view'   => 'home.sections.hero',
                    'fields' => [
                        ['name' => 'layout', 'type' => 'select'],
                        ['name' => 'title', 'type' => 'locale-text'],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertCount(1, $sections[0]['fields']);
        $this->assertSame('title', $sections[0]['fields'][0]['name']);
        Log::shouldHaveReceived('warning')->once();
    }

    /** T24: a select item field inside a list keeps its options too. */
    public function test_list_item_select_field_keeps_options(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'trust',
                    'view'   => 'home.sections.trust',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'item_fields' => [
                                ['name' => 'label', 'type' => 'locale-text'],
                                [
                                    'name'    => 'tone',
                                    'type'    => 'select',
                                    'options' => [
                                        ['value' => 'light'],
                                        ['value' => 'dark'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);

        $items = $sections[0]['fields'][0]['item_fields'];
        $this->assertCount(2, $items);
        $this->assertSame('select', $items[1]['type']);
        $this->assertCount(2, $items[1]['options']);
        $this->assertSame(['value' => 'light', 'label' => 'light', 'label_key' => ''], $items[1]['options'][0]);
    }

    /** T24: a select item field without options is skipped, the list survives. */
    public function test_list_item_select_without_options_is_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'trust',
                    'view'   => 'home.sections.trust',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'item_fields' => [
                                ['name' => 'label', 'type' => 'locale-text'],
                                ['name' => 'tone', 'type' => 'select'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertCount(1, $sections[0]['fields']);
        $this->assertCount(1, $sections[0]['fields'][0]['item_fields']);
        $this->assertSame('label', $sections[0]['fields'][0]['item_fields'][0]['name']);
        Log::shouldHaveReceived('warning')->once();
    }

    /** T25: declared presets win — one entry per preset, `preset` mirrors the first. */
    public function test_presets_are_normalized(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'title'  => 'Hero',
                    'view'   => 'home.sections.hero',
                    'preset' => ['title' => ['en' => 'legacy']],
                    'presets' => [
                        ['title' => '全屏横幅', 'content' => ['layout' => 'full']],
                        ['title' => '分栏横幅', 'content' => ['layout' => 'split']],
                        'not-an-array',
                        ['title' => 'no content'],
                        ['content' => ['layout' => 'anonymous']],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $section  = $sections[0];

        // 非法条目（'not-an-array'）丢弃，其余 4 条保留
        $this->assertCount(4, $section['presets']);
        $this->assertSame('全屏横幅', $section['presets'][0]['title']);
        $this->assertSame(['layout' => 'full'], $section['presets'][0]['content']);
        $this->assertSame('分栏横幅', $section['presets'][1]['title']);
        // 有 title 没 content 的条目：content 兜底空数组
        $this->assertSame('no content', $section['presets'][2]['title']);
        $this->assertSame([], $section['presets'][2]['content']);
        // 无 title 的条目：title 空串（画板回落区块标题）
        $this->assertSame('', $section['presets'][3]['title']);
        $this->assertSame(['layout' => 'anonymous'], $section['presets'][3]['content']);

        // 向后兼容：`preset` 键 = 第一条 content（早期形态）
        $this->assertSame(['layout' => 'full'], $section['preset']);

        Log::shouldHaveReceived('warning')->once();
    }

    /** T25: without `presets`, the singular `preset` falls back to one anonymous entry. */
    public function test_singular_preset_falls_back_to_one_anonymous_preset(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'view'   => 'home.sections.hero',
                    'preset' => ['title' => ['en' => 'Hello']],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $section  = $sections[0];

        $this->assertCount(1, $section['presets']);
        $this->assertSame('', $section['presets'][0]['title']);
        $this->assertSame(['title' => ['en' => 'Hello']], $section['presets'][0]['content']);
        $this->assertSame(['title' => ['en' => 'Hello']], $section['preset']);
    }

    /** T25: a section with no preset at all still gets exactly one empty preset. */
    public function test_section_without_presets_gets_one_empty_preset(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                ['code' => 'hero', 'view' => 'home.sections.hero'],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $section  = $sections[0];

        $this->assertCount(1, $section['presets']);
        $this->assertSame([], $section['presets'][0]['content']);
        $this->assertSame([], $section['preset']);
    }

    /** T25: an empty `presets` array also falls back to the singular behavior. */
    public function test_empty_presets_array_falls_back_to_singular(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'    => 'hero',
                    'view'    => 'home.sections.hero',
                    'preset'  => ['layout' => 'legacy'],
                    'presets' => [],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $section  = $sections[0];

        $this->assertCount(1, $section['presets']);
        $this->assertSame(['layout' => 'legacy'], $section['presets'][0]['content']);
        $this->assertSame(['layout' => 'legacy'], $section['preset']);
    }

    /**
     * The section declaration the resolver consumes (hand-normalized, same
     * shape ThemeSectionRegistry produces).
     */
    private function selectSection(): array
    {
        return [
            'code'   => 'hero',
            'view'   => 'home.sections.hero',
            'fields' => [
                [
                    'name'        => 'title',
                    'type'        => 'locale-text',
                    'label'       => 'Title',
                    'label_key'   => '',
                    'description' => '',
                    'default'     => null,
                    'reference'   => null,
                    'options'     => [],
                ],
                [
                    'name'        => 'layout',
                    'type'        => 'select',
                    'label'       => 'Layout',
                    'label_key'   => '',
                    'description' => '',
                    'default'     => 'split',
                    'reference'   => null,
                    'options'     => [
                        ['value' => 'full', 'label' => 'Full', 'label_key' => ''],
                        ['value' => 'split', 'label' => 'Split', 'label_key' => ''],
                    ],
                ],
            ],
        ];
    }

    /** T26: a stored value among the options passes through. */
    public function test_select_keeps_a_declared_value(): void
    {
        $resolved = ThemeContentResolver::resolve($this->selectSection(), ['layout' => 'full'], 'zh-cn', 'zh-cn', true);

        $this->assertSame('full', $resolved['layout']);
    }

    /** T26: a value that is not among the options degrades to '' (fall back). */
    public function test_select_degrades_a_stale_value_to_empty(): void
    {
        $resolved = ThemeContentResolver::resolve($this->selectSection(), ['layout' => 'garbage'], 'zh-cn', 'zh-cn', true);

        $this->assertSame('', $resolved['layout']);
    }

    /** T26: a multilingual map stored by mistake also degrades to '' — not a localized field. */
    public function test_select_degrades_a_localization_map_to_empty(): void
    {
        $resolved = ThemeContentResolver::resolve($this->selectSection(), ['layout' => ['zh-cn' => 'full']], 'zh-cn', 'zh-cn', true);

        $this->assertSame('', $resolved['layout']);
    }

    /** T26: an unfilled select takes the registry default for inserted copies. */
    public function test_select_fills_the_default_for_copies(): void
    {
        $resolved = ThemeContentResolver::resolve($this->selectSection(), ['title' => ['en' => 'Hi']], 'zh-cn', 'zh-cn', true);

        $this->assertSame('split', $resolved['layout']);
    }

    /** T26: native instances do not prefill — unfilled select stays empty. */
    public function test_select_stays_empty_for_native_instances(): void
    {
        $resolved = ThemeContentResolver::resolve($this->selectSection(), ['title' => ['en' => 'Hi']], 'zh-cn', 'zh-cn', false);

        $this->assertSame('', $resolved['layout']);
    }

    /** T27: a select item field inside list rows follows the same rules. */
    public function test_list_row_select_values_are_cast(): void
    {
        $section = $this->selectSection();
        $section['fields'][] = [
            'name'        => 'items',
            'type'        => 'list',
            'label'       => 'Items',
            'label_key'   => '',
            'description' => '',
            'default'     => null,
            'reference'   => null,
            'options'     => [],
            'item_fields' => [
                [
                    'name'        => 'tone',
                    'type'        => 'select',
                    'label'       => 'Tone',
                    'label_key'   => '',
                    'description' => '',
                    'default'     => null,
                    'reference'   => null,
                    'options'     => [
                        ['value' => 'light', 'label' => 'Light', 'label_key' => ''],
                        ['value' => 'dark', 'label' => 'Dark', 'label_key' => ''],
                    ],
                ],
            ],
        ];

        $resolved = ThemeContentResolver::resolve($section, [
            'items' => [
                ['tone' => 'dark'],
                ['tone' => 'stale'],
                ['tone' => ['zh-cn' => 'light']],
            ],
        ], 'zh-cn', 'zh-cn', true);

        $this->assertSame('dark', $resolved['items'][0]['tone']);
        $this->assertSame('', $resolved['items'][1]['tone']);
        $this->assertSame('', $resolved['items'][2]['tone']);
    }

    /** T28: both field editors render a clearable select consuming the declared options. */
    public function test_field_editors_render_a_select_control(): void
    {
        $editor = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/editors/layout-section.blade.php');

        $this->assertStringContainsString("field.type === 'select'", $editor);
        $this->assertStringContainsString('el-select', $editor);
        $this->assertStringContainsString('clearable', $editor);
        // options 来自注册表声明
        $this->assertStringContainsString('v-for="option in field.options"', $editor);
        // 清空 = '' = 回落主题默认
        $this->assertStringContainsString('@change="setField(field.name, $event)"', $editor);

        $listField = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/components/list-field.blade.php');

        $this->assertStringContainsString("field.type === 'select'", $listField);
        $this->assertStringContainsString('@change="setItem(index, field.name, $event)"', $listField);
    }

    /** T28: a stale value outside the options shows the placeholder, not the raw value. */
    public function test_editor_coerces_stale_select_values_to_empty(): void
    {
        $editor = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/editors/layout-section.blade.php');

        // fieldValue 里 select 分支把不在 options 里的值归一成 ''
        $this->assertStringContainsString("field.type === 'select'", $editor);
        $this->assertStringContainsString('option.value === raw', $editor);
    }

    /** T29: the palette expands multi-preset sections into one entry per preset. */
    public function test_palette_expands_presets(): void
    {
        $app = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/scripts/vue-app.blade.php');

        // libraryItems 展开：按 presets 循环出条目，条目携带 preset_index
        $this->assertStringContainsString('preset_index', $app);
        $this->assertStringContainsString('section.presets', $app);
        // 插入时按条目的 preset_index 取对应 content
        $this->assertStringContainsString('presetIndex', $app);
        $this->assertStringContainsString('presets[presetIndex].content', $app);

        // 画板 v-for 的 key 必须带上 preset_index —— 同 code 多条目不撞车
        // （生产版 Vue 不告警，但搜索过滤时 keyed diff 可能错位补丁）
        $sidebar = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/layouts/sidebar.blade.php');
        $this->assertStringContainsString("(item.preset_index != null ? '-' + item.preset_index : '')", $sidebar);
        // 条目名必须优先取条目自身 title（preset 成品名），否则被区块标题遮蔽同名
        $this->assertStringContainsString('item.title || getModuleName(item.code)', $sidebar);
    }
}
