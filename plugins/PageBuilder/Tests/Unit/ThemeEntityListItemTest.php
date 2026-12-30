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
use Plugin\PageBuilder\Support\ThemeEntityProvider;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * Field vocabulary v5 — `entity` as a list item field.
 *
 * v4 shipped `entity` as a top-level field only; the registry explicitly
 * excluded it from `LIST_ITEM_FIELD_TYPES`. v5 lifts that restriction: a
 * list row may reference real site data (e.g. "each case study row points
 * at one product").
 *
 * Two invariants drive the design:
 *
 * - One UI, one code path. The entity editor UI (mini list + official picker
 *   dialog) must NOT be copy-pasted into the list editor — it is extracted
 *   into a shared `entity-field` component used by both the top-level field
 *   and the list row (plugin capability consistency: same behaviour for
 *   every theme, every level).
 * - One query per entity type. A list with N rows referencing products must
 *   not issue N database queries — the resolver aggregates the ids of all
 *   rows per entity type into a single provider lookup.
 */
class ThemeEntityListItemTest extends BaseTestCase
{
    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        ThemeEntityProvider::fake(null);
        $this->fixtureDir = sys_get_temp_dir().'/pb-registry-'.uniqid();
    }

    protected function tearDown(): void
    {
        ThemeEntityProvider::fake(null);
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

    private function entity(int $id): array
    {
        return ['id' => $id, 'name' => 'Entity '.$id, 'image' => 'img/'.$id.'.jpg', 'url' => '/e/'.$id, 'code' => 'SKU-'.$id];
    }

    /** A list field whose rows carry an entity sub-field. */
    private function listSection(array $itemFields): array
    {
        return [
            'code'   => 'showcase',
            'view'   => 'home.sections.showcase',
            'fields' => [
                [
                    'name'        => 'items',
                    'type'        => 'list',
                    'label'       => 'Items',
                    'label_key'   => '',
                    'description' => '',
                    'default'     => null,
                    'reference'   => null,
                    'options'     => [],
                    'item_fields' => $itemFields,
                    'min'         => 0,
                    'max'         => 0,
                ],
            ],
        ];
    }

    private function entityItemField(string $name = 'product', string $type = 'product', array $extra = []): array
    {
        return array_merge([
            'name'        => $name,
            'type'        => 'entity',
            'label'       => ucfirst($name),
            'label_key'   => '',
            'description' => '',
            'default'     => null,
            'reference'   => null,
            'options'     => [],
            'entity_type' => $type,
            'multiple'    => true,
        ], $extra);
    }

    /** T40: `entity` is a legal list item field type now. */
    public function test_list_item_field_vocabulary_contains_entity(): void
    {
        $this->assertContains('entity', ThemeSectionRegistry::LIST_ITEM_FIELD_TYPES);
        // 嵌套 list 仍然禁止（行中行 UI 没有，partial 也要走无界树）
        $this->assertNotContains('list', ThemeSectionRegistry::LIST_ITEM_FIELD_TYPES);
    }

    /** T41: an entity sub-field without a usable entity_type is dropped, the row survives. */
    public function test_entity_item_field_without_entity_type_is_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'showcase',
                    'view'   => 'home.sections.showcase',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'item_fields' => [
                                ['name' => 'product', 'type' => 'entity'],
                                ['name' => 'title', 'type' => 'locale-text'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $fields   = $sections[0]['fields'][0]['item_fields'];

        // 坏子字段被丢掉，其余子字段保留（行结构不塌）
        $this->assertCount(1, $fields);
        $this->assertSame('title', $fields[0]['name']);
        Log::shouldHaveReceived('warning')->once();
    }

    /** T41: an unknown entity_type in a sub-field drops that sub-field only. */
    public function test_entity_item_field_with_unknown_entity_type_is_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'showcase',
                    'view'   => 'home.sections.showcase',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'item_fields' => [
                                ['name' => 'product', 'type' => 'entity', 'entity_type' => 'unicorn'],
                                ['name' => 'title', 'type' => 'locale-text'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $fields   = $sections[0]['fields'][0]['item_fields'];

        $this->assertCount(1, $fields);
        $this->assertSame('title', $fields[0]['name']);
        Log::shouldHaveReceived('warning')->once();
    }

    /** T41: the sub-field carries entity_type / multiple, and `default` is dropped. */
    public function test_entity_item_field_normalizes_entity_type_and_multiple(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'showcase',
                    'view'   => 'home.sections.showcase',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'item_fields' => [
                                ['name' => 'product', 'type' => 'entity', 'entity_type' => 'product', 'default' => [7, 8]],
                                ['name' => 'brand', 'type' => 'entity', 'entity_type' => 'brand', 'multiple' => false],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $fields   = $sections[0]['fields'][0]['item_fields'];

        $this->assertCount(2, $fields);

        $this->assertSame('entity', $fields[0]['type']);
        $this->assertSame('product', $fields[0]['entity_type']);
        $this->assertTrue($fields[0]['multiple']);
        // ID 是站点数据，跨环境脆弱 —— 声明的 default 一律丢弃
        $this->assertNull($fields[0]['default']);

        $this->assertSame('brand', $fields[1]['entity_type']);
        $this->assertFalse($fields[1]['multiple']);
    }

    /** T42: ids in a list row resolve into normalized entity rows, order preserved. */
    public function test_entity_item_values_resolve_through_the_provider(): void
    {
        ThemeEntityProvider::fake(function (string $type, array $ids, ?string $locale) {
            $this->assertSame('product', $type);
            $this->assertSame([3, 17], $ids);

            return [$this->entity(3), $this->entity(17)];
        });

        $section = $this->listSection([$this->entityItemField()]);

        $resolved = ThemeContentResolver::resolve(
            $section,
            ['items' => [['product' => [3, 17]]]],
            'zh-cn',
            'zh-cn',
            true
        );

        $this->assertSame([$this->entity(3), $this->entity(17)], $resolved['items'][0]['product']);
    }

    /** T42: junk ids are dropped, vanished entities filtered out — same as top level. */
    public function test_entity_item_values_are_deduped_and_invalid_ids_dropped(): void
    {
        ThemeEntityProvider::fake(function (string $type, array $ids, ?string $locale) {
            $this->assertSame([3, 5], $ids);

            // id 5 已被删除：provider 返回 null → 该条丢弃
            return [$this->entity(3), null];
        });

        $section = $this->listSection([$this->entityItemField()]);

        $resolved = ThemeContentResolver::resolve(
            $section,
            ['items' => [['product' => [3, '5', 0, -2, 'abc', [9], 3, true]]]],
            'zh-cn',
            'zh-cn',
            true
        );

        $this->assertSame([$this->entity(3)], $resolved['items'][0]['product']);
    }

    /** T44: a malformed row value resolves to [] instead of blowing up. */
    public function test_non_array_entity_item_values_resolve_to_empty(): void
    {
        ThemeEntityProvider::fake(function () {
            $this->fail('provider must not be called for a malformed value');
        });

        $section = $this->listSection([$this->entityItemField()]);

        foreach (['3', ['zh-cn' => [3]], 42, null, []] as $value) {
            $resolved = ThemeContentResolver::resolve(
                $section,
                ['items' => [['product' => $value]]],
                'zh-cn',
                'zh-cn',
                true
            );
            $this->assertSame([], $resolved['items'][0]['product'], 'value of type '.gettype($value).' must resolve to []');
        }
    }

    /** T44: a sub-field without entity_type resolves to [] instead of throwing. */
    public function test_entity_item_without_entity_type_resolves_to_empty(): void
    {
        ThemeEntityProvider::fake(function () {
            $this->fail('provider must not be called without an entity type');
        });

        $field                 = $this->entityItemField();
        unset($field['entity_type']);
        $section = $this->listSection([$field]);

        $resolved = ThemeContentResolver::resolve(
            $section,
            ['items' => [['product' => [3]]]],
            'zh-cn',
            'zh-cn',
            true
        );

        $this->assertSame([], $resolved['items'][0]['product']);
    }

    /** T43: all rows of one entity type are resolved with a single provider call. */
    public function test_entity_item_ids_are_aggregated_into_one_provider_call(): void
    {
        $calls = [];

        ThemeEntityProvider::fake(function (string $type, array $ids, ?string $locale) use (&$calls) {
            $calls[] = ['type' => $type, 'ids' => $ids];

            return array_map(fn ($id) => $this->entity($id), $ids);
        });

        $section = $this->listSection([$this->entityItemField()]);

        $resolved = ThemeContentResolver::resolve(
            $section,
            ['items' => [
                ['product' => [3, 5]],
                ['product' => [7]],
                ['product' => [9, 3]],
            ]],
            'zh-cn',
            'zh-cn',
            true
        );

        // N 行同类型 → 一次查询（N+1 不成立）
        $this->assertCount(1, $calls, 'rows sharing an entity type must be resolved in one provider call');
        $this->assertSame('product', $calls[0]['type']);
        $this->assertSame([3, 5, 7, 9], $calls[0]['ids'], 'ids are aggregated and deduped');

        // 每行仍拿到自己的那几条（顺序按行内声明顺序）
        $this->assertSame([$this->entity(3), $this->entity(5)], $resolved['items'][0]['product']);
        $this->assertSame([$this->entity(7)], $resolved['items'][1]['product']);
        $this->assertSame([$this->entity(9), $this->entity(3)], $resolved['items'][2]['product']);
    }

    /** T43: different entity types are resolved separately — one call each. */
    public function test_entity_item_types_are_resolved_one_call_per_type(): void
    {
        $calls = [];

        ThemeEntityProvider::fake(function (string $type, array $ids, ?string $locale) use (&$calls) {
            $calls[$type] = ($calls[$type] ?? 0) + 1;

            return array_map(fn ($id) => $this->entity($id), $ids);
        });

        $section = $this->listSection([
            $this->entityItemField('product', 'product'),
            $this->entityItemField('brand', 'brand'),
        ]);

        ThemeContentResolver::resolve(
            $section,
            ['items' => [
                ['product' => [3], 'brand' => [11]],
                ['product' => [5], 'brand' => [12]],
            ]],
            'zh-cn',
            'zh-cn',
            true
        );

        $this->assertSame(1, $calls['product'] ?? 0);
        $this->assertSame(1, $calls['brand'] ?? 0);
    }

    /** T45/T48: the entity editor UI is one shared component, not two copies. */
    public function test_entity_editor_ui_is_a_shared_component(): void
    {
        $componentPath = dirname(__DIR__, 2).'/Views/design/components/entity-field.blade.php';
        $this->assertFileExists($componentPath, 'entity 编辑器必须是独立公共组件（顶层字段与 list 子行共用）');

        $component = (string) file_get_contents($componentPath);

        // 组件必须提供：迷你列表 + 选择 + 移除 + 上下移
        $this->assertStringContainsString('Vue.component(\'entity-field\'', $component);
        $this->assertStringContainsString('pb-entity-item', $component);
        $this->assertStringContainsString('pbEntityPicker.open(', $component);
        $this->assertStringContainsString('removeEntity', $component);
        $this->assertStringContainsString('moveEntity', $component);

        // 顶层字段编辑器必须引用这个组件（不得自带一份 entity UI）
        $layoutSection = (string) file_get_contents(dirname(__DIR__, 2).'/Views/design/editors/layout-section.blade.php');
        $this->assertStringContainsString('<entity-field', $layoutSection, '顶层 entity 字段必须用公共组件');
        $this->assertStringNotContainsString('pb-entity-item', $layoutSection, '顶层编辑器不得复制 entity UI（能力一致铁律）');
    }

    /** T45: the list editor renders the shared component for entity sub-fields. */
    public function test_list_editor_renders_entity_component_for_item_fields(): void
    {
        $listField = (string) file_get_contents(dirname(__DIR__, 2).'/Views/design/components/list-field.blade.php');

        $this->assertStringContainsString('<entity-field', $listField, 'list 子行的 entity 字段必须用公共组件');
        // 子字段的 entity_type / multiple 要透传给组件
        $this->assertStringContainsString(':entity-type="field.entity_type"', $listField);
        $this->assertStringContainsString(':multiple="field.multiple !== false"', $listField);
    }

    /** T46: the designer includes the shared component. */
    public function test_designer_includes_entity_field_component(): void
    {
        $index = (string) file_get_contents(dirname(__DIR__, 2).'/Views/design/index.blade.php');

        $this->assertStringContainsString(
            "@include('PageBuilder::design.components.entity-field')",
            $index,
            '设计器必须引入 entity-field 公共组件'
        );
    }
}
