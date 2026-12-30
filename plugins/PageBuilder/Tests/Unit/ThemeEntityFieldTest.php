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
 * Field vocabulary v4 (`entity`) — issue #6, tests T30 to T38.
 *
 * An entity field lets a theme section reference real site data (products,
 * categories, brands, articles, article categories, pages). The designer
 * stores an array of entity ids; the resolver turns them into normalized
 * entity rows (`{id, name, image, url, code}`) through a pluggable provider,
 * so theme partials never query the database themselves.
 *
 * The picker UI is the official panel `panel-entity-picker-dialog`, mounted
 * in a plugin-served iframe (its own Vue 3 stack, no global pollution of the
 * Vue 2 designer app) and bridged back via postMessage.
 */
class ThemeEntityFieldTest extends BaseTestCase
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

    /** A normalized entity row, the shape theme partials receive. */
    private function entity(int $id): array
    {
        return ['id' => $id, 'name' => 'Entity '.$id, 'image' => 'img/'.$id.'.jpg', 'url' => '/e/'.$id, 'code' => 'SKU-'.$id];
    }

    /** T30: the vocabulary knows `entity` at top level only, with a fixed type whitelist. */
    public function test_field_vocabulary_contains_entity(): void
    {
        $this->assertContains('entity', ThemeSectionRegistry::FIELD_TYPES);

        // 官方 picker 支持的 6 类实体：白名单收口在注册表常量里
        $this->assertSame(
            ['product', 'category', 'brand', 'article', 'article_category', 'page'],
            ThemeSectionRegistry::ENTITY_TYPES
        );
    }

    /** T31: an entity field without a usable entity_type is dropped, the section survives. */
    public function test_entity_field_without_entity_type_is_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'showcase',
                    'view'   => 'home.sections.showcase',
                    'fields' => [
                        ['name' => 'products', 'type' => 'entity'],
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

    /** T31: an unknown entity_type is dropped too. */
    public function test_entity_field_with_unknown_entity_type_is_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'showcase',
                    'view'   => 'home.sections.showcase',
                    'fields' => [
                        ['name' => 'picks', 'type' => 'entity', 'entity_type' => 'unicorn'],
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

    /** T31: `multiple` defaults to true; `default` ids are dropped (site data, no prefill). */
    public function test_entity_field_normalizes_entity_type_and_multiple(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'showcase',
                    'view'   => 'home.sections.showcase',
                    'fields' => [
                        ['name' => 'products', 'type' => 'entity', 'entity_type' => 'product', 'default' => [7, 8]],
                        ['name' => 'brands', 'type' => 'entity', 'entity_type' => 'brand', 'multiple' => false],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);
        $fields   = $sections[0]['fields'];

        $this->assertCount(2, $fields);

        $this->assertSame('entity', $fields[0]['type']);
        $this->assertSame('product', $fields[0]['entity_type']);
        $this->assertTrue($fields[0]['multiple']);
        // ID 是站点数据，跨环境脆弱 —— 声明的 default 一律丢弃，不做预填
        $this->assertNull($fields[0]['default']);

        $this->assertSame('brand', $fields[1]['entity_type']);
        $this->assertFalse($fields[1]['multiple']);
    }

    /** T32: stored ids resolve through the provider, order preserved. */
    public function test_entity_values_resolve_through_the_provider(): void
    {
        ThemeEntityProvider::fake(function (string $type, array $ids, ?string $locale) {
            $this->assertSame('product', $type);
            $this->assertSame([3, 17], $ids);
            $this->assertNotSame('', (string) $locale);

            return [$this->entity(3), $this->entity(17)];
        });

        $section = [
            'code'   => 'showcase',
            'view'   => 'home.sections.showcase',
            'fields' => [
                [
                    'name'        => 'products',
                    'type'        => 'entity',
                    'label'       => 'Products',
                    'label_key'   => '',
                    'description' => '',
                    'default'     => null,
                    'reference'   => null,
                    'options'     => [],
                    'entity_type' => 'product',
                    'multiple'    => true,
                ],
            ],
        ];

        $resolved = ThemeContentResolver::resolve($section, ['products' => [3, 17]], 'zh-cn', 'zh-cn', true);

        $this->assertSame([$this->entity(3), $this->entity(17)], $resolved['products']);
    }

    /** T33: ids are deduped, junk entries dropped, vanished entities filtered out. */
    public function test_entity_values_are_deduped_and_invalid_ids_dropped(): void
    {
        ThemeEntityProvider::fake(function (string $type, array $ids, ?string $locale) {
            $this->assertSame([3, 5], $ids);

            // id 5 已被删除：provider 返回 null → 解析结果里该条丢弃
            return [$this->entity(3), null];
        });

        $section = [
            'code'   => 'showcase',
            'view'   => 'home.sections.showcase',
            'fields' => [
                [
                    'name'        => 'products',
                    'type'        => 'entity',
                    'label'       => 'Products',
                    'label_key'   => '',
                    'description' => '',
                    'default'     => null,
                    'reference'   => null,
                    'options'     => [],
                    'entity_type' => 'product',
                    'multiple'    => true,
                ],
            ],
        ];

        $value    = [3, '5', 0, -2, 'abc', [9], 3, true];
        $resolved = ThemeContentResolver::resolve($section, ['products' => $value], 'zh-cn', 'zh-cn', true);

        $this->assertSame([$this->entity(3)], $resolved['products']);
    }

    /** T34: anything that is not a plain id array resolves to []. */
    public function test_non_array_entity_values_resolve_to_empty(): void
    {
        ThemeEntityProvider::fake(function () {
            $this->fail('provider must not be called for a malformed value');
        });

        $section = [
            'code'   => 'showcase',
            'view'   => 'home.sections.showcase',
            'fields' => [
                [
                    'name'        => 'products',
                    'type'        => 'entity',
                    'label'       => 'Products',
                    'label_key'   => '',
                    'description' => '',
                    'default'     => null,
                    'reference'   => null,
                    'options'     => [],
                    'entity_type' => 'product',
                    'multiple'    => true,
                ],
            ],
        ];

        foreach (['3', ['zh-cn' => [3]], 42, null, []] as $value) {
            $resolved = ThemeContentResolver::resolve($section, ['products' => $value], 'zh-cn', 'zh-cn', true);
            $this->assertSame([], $resolved['products'], 'value of type '.gettype($value).' must resolve to []');
        }
    }

    /** T35: the editor renders an entity field with pick / remove / move controls. */
    public function test_editor_renders_an_entity_field(): void
    {
        $editor = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/editors/layout-section.blade.php');

        $this->assertStringContainsString("field.type === 'entity'", $editor);
        // 选择结果写回 content（setField），与其它字段同一条数据通路
        $this->assertStringContainsString('setField(field.name', $editor);

        // 词表 v5 起 entity 的编辑 UI 抽成公共组件（顶层字段与 list 子行共用）——
        // pick / remove / move 控件住在组件里
        $component = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/components/entity-field.blade.php');

        $this->assertStringContainsString('pickEntity()', $component);
        $this->assertStringContainsString('removeEntity(index)', $component);
        $this->assertStringContainsString('moveEntity(index, dir)', $component);
        $this->assertStringContainsString("\$emit('input'", $component);
    }

    /** T39: entity cache writes stay Vue-2 reactive; designer scripts never
     *       call a computed as a function (both caught in browser verify). */
    public function test_entity_cache_writes_are_reactive_and_computed_access_is_clean(): void
    {
        // 浏览器实测抓出的坑：entityCache 新桶必须 $set（Vue 2 普通赋值不
        // 被观察，名字/图片回显会永远卡在 #id 占位上）
        $component = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/components/entity-field.blade.php');

        $this->assertStringContainsString('$set(this.entityCache, row.id, row)', $component);
        $this->assertStringNotContainsString('this.entityCache[row.id] =', $component);

        $vueApp = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/scripts/vue-app.blade.php');
        // 同批 drive-by 修复：libraryItems 是 computed，不能当函数调
        // （filteredModules 存量 TypeError，一访问即抛）
        $this->assertStringContainsString('this.libraryItems.filter(', $vueApp);
        $this->assertStringNotContainsString('this.libraryItems()', $vueApp);
    }

    /** T36: the bridge and the picker page wire the official dialog via postMessage.
     *       面板路由注册名带 `panel.` 组前缀（loadPluginPanelRoutes），视图里必须用
     *       `panel_route()` 解析——裸 route() 在真机 500（factory.test 实锤）。 */
    public function test_bridge_and_picker_page_wire_the_dialog(): void
    {
        $bridge = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/scripts/entity-picker-bridge.blade.php');

        $this->assertStringContainsString('pbEntityPicker', $bridge);
        // 官方弹窗页 + 回显端点都走插件自有 panel 路由（admin 守卫）；
        // 必须用 panel_route()（解析 panel. 前缀后的真实注册名）
        $this->assertStringContainsString("panel_route('pbuilder.entity.picker')", $bridge);
        $this->assertStringContainsString("panel_route('pbuilder.entity.names')", $bridge);
        $this->assertStringContainsString('postMessage', $bridge);
        // 裸 route() 解析不到 panel. 前缀的注册名 —— 一律禁止（回归线；
        // 负向后顾排除 panel_route 自身）
        $this->assertDoesNotMatchRegularExpression("/(?<!panel_)route\('pbuilder\./", $bridge);

        $index = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/index.blade.php');
        $this->assertStringContainsString('design.scripts.entity-picker-bridge', $index);

        $picker = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/entity-picker.blade.php');
        // 官方弹窗组件 + 主题侧已验证的挂载方式（独立 Vue 3 栈）
        $this->assertStringContainsString('panel-entity-picker-dialog', $picker);
        $this->assertStringContainsString('installVue', $picker);
        $this->assertStringContainsString('postMessage', $picker);
        $this->assertStringContainsString('vendor/vue/3.5', $picker);
    }

    /** T37: the panel routes and the controller sanitization exist. */
    public function test_panel_routes_and_controller_exist(): void
    {
        $routes = (string) file_get_contents(base_path('plugins/PageBuilder').'/Routes/panel.php');

        $this->assertStringContainsString("'entityNames'", $routes);
        $this->assertStringContainsString("'entityPicker'", $routes);
        $this->assertStringContainsString("name('pbuilder.entity.names')", $routes);
        $this->assertStringContainsString("name('pbuilder.entity.picker')", $routes);

        $controller = (string) file_get_contents(base_path('plugins/PageBuilder').'/Controllers/Panel/PageBuilderController.php');

        $this->assertStringContainsString('function entityNames', $controller);
        // type 白名单来自注册表常量，ids 整数清洗
        $this->assertStringContainsString('ThemeSectionRegistry::ENTITY_TYPES', $controller);
    }

    /** T38: the editor lang keys exist in both languages AND in the app lang object. */
    public function test_entity_lang_keys_exist(): void
    {
        foreach (['zh-cn', 'en'] as $locale) {
            $lang = (string) file_get_contents(base_path('plugins/PageBuilder').'/Lang/'.$locale.'/modules.php');

            $this->assertStringContainsString("'entity_pick_button'", $lang, $locale.' missing entity_pick_button');
            $this->assertStringContainsString("'entity_empty_hint'", $lang, $locale.' missing entity_empty_hint');
            $this->assertStringContainsString("'entity_picker_missing'", $lang, $locale.' missing entity_picker_missing');
        }

        // 编辑器文案两处同步：PHP 语言文件之外，app.blade.php 的 lang 对象也要有，
        // 否则前端界面拿到 undefined（历史坑，见项目记忆）
        $app = (string) file_get_contents(base_path('plugins/PageBuilder').'/Views/design/scripts/app.blade.php');

        $this->assertStringContainsString('entity_pick_button', $app);
        $this->assertStringContainsString('entity_empty_hint', $app);
        $this->assertStringContainsString('entity_picker_missing', $app);
    }
}
