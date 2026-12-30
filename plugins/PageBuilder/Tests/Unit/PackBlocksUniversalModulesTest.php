<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL-3.0)
 *
 * 成品区块包接入通用模块库（issue #31）。
 *
 * 背景：成品区块（SectionPack，9 个 pb-* 区块）的视图/CSS/字段/预设全在插件侧，
 * 却只走「主题注册表」通道——主题不注册就看不见，且只在首页编排可用，
 * 单页构建器完全看不到。这把一个插件能力降级成了每主题的手工接线，
 * 违反插件核心意义：通用 + 自由度 + 弱关联。
 *
 * 本票之后：成品区块走插件通用模块库（与幻灯片/富文本同通道），
 * 任意页面（首页编排 + 任意单页）拖了就能用，零主题注册；
 * 主题的 pb_pack_section() 注册从「可用性闸门」降级为「覆写手段」，
 * 设计器库按 code 去重（主题注册了 → 只在主题区块组出现）。
 *
 * 守住的契约：
 *   T1 模块库供给：SectionPack::CODES 全部以模块形态出现，带 fields schema /
 *      sections 视图路径 / 非空默认 content                                → AC1
 *   T2 外部注册口：page_builder.section_pack 注入的区块同样进模块库        → AC1+边界
 *   T3 视图通道：sanitizeViewPath 接受 front.sections. 前缀（仍拒绝越界）；
 *      plugin 实例解析到 sections 命名空间视图                             → AC3
 *   T4 设计器编辑通道：vue-app 对 schema 模块选通用字段编辑器（源码级契约）→ AC2/AC3
 *   T5 库去重：主题已注册的 pack code 从模块库列表中剔除                   → AC2
 *
 * 数据库安全：纯静态方法断言 + Reflection，不触碰数据库。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Repositories\ModuleRepo;
use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Support\SectionPack;
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeLayoutResolver;
use Plugin\PageBuilder\Services\PageBuilderService;
use Plugin\PageBuilder\Services\DesignService;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;
use ReflectionMethod;

class PackBlocksUniversalModulesTest extends BaseTestCase
{
    /**
     * 模拟外部插件经 filter 注册的区块声明（形状照抄 SectionPackExternalTest）。
     */
    private function externalDeclaration(): array
    {
        return [
            'title'   => '案例列表',
            'view'    => 'CaseShow::front.sections.pb-case-list',
            'fields'  => [
                ['name' => 'title', 'type' => 'locale-text', 'label' => '标题', 'default' => ''],
                ['name' => 'limit', 'type' => 'number', 'label' => '数量', 'default' => 6],
            ],
            'presets' => [
                ['title' => '成品案例列表', 'content' => ['style' => 'card', 'limit' => 6]],
            ],
        ];
    }

    private function listenExternal(array $declarations): void
    {
        listen_hook_filter('page_builder.section_pack', function ($sections) use ($declarations) {
            return array_merge($sections, $declarations);
        });
    }

    /**
     * 读出私有 resolvePluginInstance（同 ModuleHandlerMapTest 的 Reflection 范式）。
     */
    private function resolvePluginInstance(array $instance): array
    {
        $method = new ReflectionMethod(ThemeLayoutResolver::class, 'resolvePluginInstance');
        $method->setAccessible(true);

        return $method->invoke(null, $instance);
    }

    /** T1 → AC1：成品区块全部以通用模块形态供给。 */
    public function test_pack_blocks_are_supplied_as_universal_modules(): void
    {
        $byCode = [];
        foreach (ModuleRepo::getModules() as $module) {
            $byCode[$module['code']] = $module;
        }

        foreach (SectionPack::CODES as $code) {
            $this->assertArrayHasKey($code, $byCode, "成品区块 {$code} 应出现在通用模块库");

            $module = $byCode[$code];
            $this->assertNotEmpty($module['fields'] ?? [], "{$code} 应携带 fields schema（通用字段编辑器的数据源）");
            $this->assertSame(
                'PageBuilder::front.sections.'.$code,
                $module['view_path'] ?? '',
                "{$code} 的视图应指向插件 sections 命名空间（单一来源，不复制视图）"
            );
            $this->assertIsArray($module['content'] ?? null, "{$code} 应有默认 content（拖入即可用）");
            $this->assertNotEmpty($module['title'] ?? '', "{$code} 应有标题");
        }
    }

    /** T2 → AC1+边界：外部注册口的区块同样进通用模块库。 */
    public function test_external_pack_blocks_join_the_universal_library(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->externalDeclaration()]);

        $codes = array_column(ModuleRepo::getModules(), 'code');
        $this->assertContains('pb-external-demo', $codes, '外部注册的成品区块应同样进入通用模块库');

        $module = null;
        foreach (ModuleRepo::getModules() as $item) {
            if ($item['code'] === 'pb-external-demo') {
                $module = $item;
                break;
            }
        }
        $this->assertSame('CaseShow::front.sections.pb-case-list', $module['view_path'] ?? '', '外部区块视图保留声明里的插件命名空间');
        $this->assertNotEmpty($module['fields'] ?? [], '外部区块同样携带 fields schema');
    }

    /** T3a → AC3：sanitizeViewPath 接受 front.sections. 前缀，仍拒绝越界路径。 */
    public function test_sections_view_prefix_is_allowed_but_foreign_namespaces_stay_rejected(): void
    {
        $this->assertSame(
            'PageBuilder::front.sections.pb-origin-map',
            ThemeLayoutStore::sanitizeViewPath('PageBuilder::front.sections.pb-origin-map'),
            '插件自有 sections 命名空间应被白名单接受'
        );
        $this->assertSame('PageBuilder::front.modules.brands', ThemeLayoutStore::sanitizeViewPath('PageBuilder::front.modules.brands'), '既有 modules 前缀不受影响');
        $this->assertSame('', ThemeLayoutStore::sanitizeViewPath('Theme::front.sections.pb-origin-map'), '主题/外部命名空间仍然拒绝');
        $this->assertSame('', ThemeLayoutStore::sanitizeViewPath('PageBuilder::front.sections ../../escape'), '路径穿越仍然拒绝');
    }

    /** T3b → AC3：plugin 实例（成品区块）解析到 sections 命名空间视图。 */
    public function test_plugin_instance_resolves_pack_view_to_sections_namespace(): void
    {
        $item = $this->resolvePluginInstance([
            'id'        => 'mod_pbtest',
            'code'      => 'pb-origin-map',
            'origin'    => 'plugin',
            'visible'   => true,
            'content'   => [],
            'view_path' => 'PageBuilder::front.sections.pb-origin-map',
        ]);

        $this->assertSame('PageBuilder::front.sections.pb-origin-map', $item['view']);
        $this->assertSame('plugin', $item['origin']);
    }

    /** T3c → AC3：view_path 为空时按 code 回落 sections 命名空间（存量数据兜底）。 */
    public function test_pack_module_without_view_path_falls_back_to_sections_namespace(): void
    {
        $item = $this->resolvePluginInstance([
            'id'      => 'mod_pbtest2',
            'code'    => 'pb-origin-map',
            'origin'  => 'plugin',
            'visible' => true,
            'content' => [],
        ]);

        $this->assertSame('PageBuilder::front.sections.pb-origin-map', $item['view'], 'pb-* code 的默认视图应回落到 sections 命名空间');
    }

    /** T4b → AC3/AC4：模块渲染路径的成品区块内容多语言归一化（预览 500 防线）。 */
    public function test_pack_module_content_is_normalized_on_the_module_render_path(): void
    {
        $service = DesignService::getInstance();

        // pb-origin-map：顶层 title + 列表行 label（legacy topFields 词表覆盖不到的字段）
        $content = $service->handleModuleContent('pb-origin-map', [
            'title'    => ['en' => 'Shipping from Our Factory', 'zh_cn' => '从工厂到市场'],
            'subtitle' => ['en' => 'Subtitle'],
            'routes'   => [
                ['origin' => 'ningbo', 'destination' => 'rotterdam', 'label' => ['en' => 'Europe']],
            ],
        ]);
        $this->assertIsString($content['title'], '顶层 locale-text 必须归一化成字符串（视图 trim((string)) 的前提）');
        $this->assertIsString($content['routes'][0]['label'], '列表行 locale-text 子字段必须归一化成字符串');
        $this->assertSame('ningbo', $content['routes'][0]['origin'], '非多语言子字段原样保留');
        $this->assertSame('rotterdam', $content['routes'][0]['destination']);

        // pb-compare-slider：顶层 before_label 不在 legacy topFields 词表里
        $compare = $service->handleModuleContent('pb-compare-slider', [
            'before_label' => ['en' => 'Before', 'zh_cn' => '前'],
            'after_label'  => ['en' => 'After'],
        ]);
        $this->assertIsString($compare['before_label']);
        $this->assertIsString($compare['after_label']);

        // link 对象（button_link）不是 locale map，必须原样保留结构
        $link = ['type' => 'product', 'value' => '12', 'link' => ''];
        $cta   = $service->handleModuleContent('pb-cta-band', ['button_link' => $link]);
        $this->assertSame($link, $cta['button_link'], 'link 对象不是 locale map，归一化不许动它');
    }

    /** T4 → AC2/AC3：设计器对 schema 模块选通用字段编辑器（vue-app 源码级契约）。 */
    public function test_designer_uses_generic_editor_for_schema_modules(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/Views/design/scripts/vue-app.blade.php');

        // editingModuleComponent / editingLayoutComponent 需识别模块声明的 fields schema，
        // schema 模块复用 layout-section-editor（字段词表一套 UI），存量模块继续 bespoke editor。
        $this->assertStringContainsString('layout-section-editor', $source);
        $this->assertStringContainsString('sourceModuleFields', $source, '应存在按模块声明取 fields schema 的数据源计算属性');
    }

    /** T5 → AC2：主题已注册的 pack code 从模块库列表剔除（去重）。 */
    public function test_theme_declared_pack_codes_are_removed_from_module_library(): void
    {
        $modules = [
            ['code' => 'slideshow', 'title' => '幻灯片'],
            ['code' => 'pb-origin-map', 'title' => '产地航线图'],
            ['code' => 'pb-cta-band', 'title' => 'CTA 横幅'],
        ];
        $themeSections = [
            ['code' => 'hero', 'title' => '首屏'],
            ['code' => 'pb-origin-map', 'title' => '产地航线图（主题覆写）'],
        ];

        $filtered = PageBuilderService::dedupeModuleLibrary($modules, $themeSections);

        $codes = array_column($filtered, 'code');
        $this->assertNotContains('pb-origin-map', $codes, '主题已注册的 pack code 不应再出现在模块库（去重）');
        $this->assertContains('pb-cta-band', $codes, '主题未注册的 pack code 保留在模块库');
        $this->assertContains('slideshow', $codes, '普通模块不受去重影响');
    }

    /** T6 → AC3/AC5：单页/老主题首页渲染路径注册模块资产——pack 区块有样式、未用零字节。 */
    public function test_module_render_path_registers_pack_assets_for_head_injection(): void
    {
        FrontEffectsAssets::setPageModuleItemsForTest([]);

        $this->assertSame('', FrontEffectsAssets::headHtml(), '没有任何 pack/效果内容时不注入资产（opt-in 红线）');

        // 单页构建器渲染路径（PageController::renderByBuilder）把处理过的模块
        // 登记给资产判定器（headHtml 是 Boot 钩子的真实入口，读注册表）：
        // 含 pack 区块 → sections.css/js 注入。
        FrontEffectsAssets::registerModuleItems([
            ['code' => 'pb-origin-map', 'content' => ['title' => ['en' => 'x']], 'module_id' => 'm1', 'name' => '', 'view_path' => ''],
        ]);
        $html = FrontEffectsAssets::headHtml();
        $this->assertStringContainsString('sections.css', $html, '单页渲染路径上的 pack 区块必须拿到 sections.css（否则裸排版）');
        $this->assertStringContainsString('sections.js', $html);

        // 含合法效果值 → effects 资产也注入
        FrontEffectsAssets::registerModuleItems([
            ['code' => 'rich-text', 'content' => ['reveal' => 'fade'], 'module_id' => 'm2', 'name' => '', 'view_path' => ''],
        ]);
        $this->assertStringContainsString('effects.css', FrontEffectsAssets::headHtml());

        // 清场后回到零注入
        FrontEffectsAssets::setPageModuleItemsForTest([]);
        $this->assertSame('', FrontEffectsAssets::headHtml(), '清场后不注入');

        // 两条渲染路径都已接线（源码级契约，对齐 DesignerVueContractTest 范式）
        $pageSource  = file_get_contents(dirname(__DIR__, 2).'/Controllers/Front/PageController.php');
        $homeSource  = file_get_contents(dirname(__DIR__, 2).'/Controllers/Front/HomeController.php');
        $this->assertStringContainsString('registerModuleItems', $pageSource, '单页构建器渲染路径必须登记模块资产判定');
        $this->assertStringContainsString('registerModuleItems', $homeSource, '老主题首页构建器渲染路径必须登记模块资产判定');
    }
}
