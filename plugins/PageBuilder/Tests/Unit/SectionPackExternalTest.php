<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 区块包外部插件注册口（issue #29）。
 *
 * 背景：区块包 v2 目录（SectionPack::CODES）写死 9 个内置区块，第三方插件
 * （CaseShow 案例列表等）无法把自己的成品区块挂进画板。本票加通用注册口
 * `page_builder.section_pack` filter：外部插件 append 区块声明，view 用
 * 插件自己的视图命名空间，声明与内置目录同一套注册/渲染管线。
 *
 * 守住的契约：
 *   T1 filter 注入合法声明 → has/view/fields/section 全链路可用，声明字段自持
 *      （效果档位字段由插件按 #34 的新契约自动追加，见 PackExternalParityTest）→ AC1
 *   T2 主题 pb_pack_section 一行注册外部 code（overrides 合并）            → AC2
 *   T3 坏条目跳过 + 内置 code 不可被外部覆盖                              → AC3
 *   T4 内置 9 区块零变化（快照回归）                                      → AC4
 *   T5 外部 view 以插件命名空间解析（非 PageBuilder:: 前缀）               → AC2
 *   T6 未知 code 的 pb_pack_section 返回空数组（与 docblock 承诺一致）      → 回归
 *   T7 契约文档两处已更新（theme-adaptation.md + THEME-CHANGELOG.md）       → AC5
 *
 * 数据库安全：纯静态方法断言，不触碰数据库。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\SectionPack;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class SectionPackExternalTest extends BaseTestCase
{
    /**
     * 模拟外部插件（形状照抄 CaseShow 计划声明）经 filter 注册的区块。
     */
    private function declaration(): array
    {
        return [
            'title'   => '案例列表',
            'view'    => 'CaseShow::front.sections.pb-case-list',
            'fields'  => [
                ['name' => 'title', 'type' => 'locale-text', 'label' => '标题', 'default' => ''],
                ['name' => 'limit', 'type' => 'number', 'label' => '数量', 'default' => 6],
                ['name' => 'style', 'type' => 'select', 'label' => '样式', 'default' => 'card', 'options' => [
                    ['value' => 'card', 'label' => '卡片'],
                    ['value' => 'list', 'label' => '列表'],
                    ['value' => 'slider', 'label' => '轮播'],
                ]],
                ['name' => 'featured_only', 'type' => 'switch', 'label' => '仅精选', 'default' => false],
            ],
            'presets' => [
                ['title' => '成品案例列表', 'content' => ['style' => 'card', 'limit' => 6]],
            ],
        ];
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

    /** T1 → AC1：filter 注入合法声明，全链路可用；声明字段自持。 */
    public function test_external_declaration_is_merged_and_self_contained(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration()]);

        $this->assertTrue(SectionPack::has('pb-external-demo'), 'filter 注册的区块应可被 has() 识别');
        $this->assertSame('CaseShow::front.sections.pb-case-list', SectionPack::view('pb-external-demo'));

        // 声明自持：声明里的字段原样保留（#34 起插件另追加效果档位字段，
        // 追加规则见 PackExternalParityTest）。
        $declared = $this->declaration()['fields'];
        $fields   = SectionPack::fields('pb-external-demo');
        $this->assertSame($declared, array_slice($fields, 0, count($declared)), '声明字段应原样保留且在前');

        $section = SectionPack::section('pb-external-demo');
        $this->assertSame('pb-external-demo', $section['code']);
        $this->assertSame('案例列表', $section['title']);
        $this->assertSame('CaseShow::front.sections.pb-case-list', $section['view']);
        $this->assertSame($this->declaration()['presets'], $section['presets']);
    }

    /** T2 → AC2：主题侧 pb_pack_section 一行注册外部 code，overrides 可覆盖 title / fields / presets。 */
    public function test_pb_pack_section_resolves_external_code(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration()]);

        $section = pb_pack_section('pb-external-demo', ['title' => '客户案例']);

        $this->assertSame('pb-external-demo', $section['code']);
        $this->assertSame('客户案例', $section['title']);
        $this->assertSame('CaseShow::front.sections.pb-case-list', $section['view']);

        // 声明字段自持（#34 起插件另追加效果档位字段，见 PackExternalParityTest）
        $declared = $this->declaration()['fields'];
        $this->assertSame($declared, array_slice($section['fields'], 0, count($declared)));
    }

    /** T3 → AC3：坏条目跳过 + 内置 code 不可被外部覆盖。 */
    public function test_bad_and_internal_overriding_entries_are_rejected(): void
    {
        $this->listenExternal([
            'pb-no-view'   => ['title' => '没有 view 的声明'],
            'pb-bad-shape' => 'not-an-array',
            'pb-stats-band' => ['title' => '试图覆盖内置区块', 'view' => 'Evil::view', 'fields' => []],
            'pb-good'      => ['title' => 'Good', 'view' => 'Some::view', 'fields' => []],
        ]);

        $this->assertFalse(SectionPack::has('pb-no-view'), '缺 view 的声明应被跳过');
        $this->assertFalse(SectionPack::has('pb-bad-shape'), '非数组声明应被跳过');

        $this->assertTrue(SectionPack::has('pb-stats-band'), '内置 code 仍存在');
        $this->assertSame(
            'PageBuilder::front.sections.pb-stats-band',
            SectionPack::view('pb-stats-band'),
            '内置 code 不可被外部 view 覆盖'
        );
        $this->assertTrue(SectionPack::has('pb-good'), '合法外部声明应被接受');
    }

    /** T4 → AC4：内置 9 区块零变化（快照回归）。 */
    public function test_internal_sections_are_untouched(): void
    {
        $this->assertCount(9, SectionPack::CODES);
        $this->assertSame('PageBuilder::front.sections.pb-cta-band', SectionPack::view('pb-cta-band'));

        // 内置区块的 fields 仍自动追加 reveal / hover 效果档位（v2 现状）
        $names = array_column(SectionPack::fields('pb-cta-band'), 'name');
        $this->assertContains('reveal', $names);
        $this->assertContains('hover', $names);
    }

    /** T5 → AC2：外部 view 必须能走插件命名空间（不被强加 PageBuilder:: 前缀）。 */
    public function test_external_view_is_not_pagebuilder_prefixed(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration()]);

        $this->assertStringStartsNotWith('PageBuilder::', SectionPack::view('pb-external-demo'));
    }

    /** T6 → 回归：未知 code 的 pb_pack_section 返回空数组（helpers docblock 的既有承诺）。 */
    public function test_unknown_code_returns_empty_array(): void
    {
        $this->listenExternal(['pb-external-demo' => $this->declaration()]);

        $this->assertSame([], pb_pack_section('pb-definitely-not-registered'));
        $this->assertSame([], pb_pack_section('pb-definitely-not-registered', ['title' => 'X']));
    }

    /** T7 → AC5：契约文档四步同步（theme-adaptation.md + THEME-CHANGELOG.md）。 */
    public function test_contract_docs_mention_external_registry(): void
    {
        $adaptation = (string) file_get_contents(base_path('plugins/PageBuilder/docs/theme-adaptation.md'));
        $changelog  = (string) file_get_contents(base_path('plugins/PageBuilder/docs/THEME-CHANGELOG.md'));

        $this->assertStringContainsString('page_builder.section_pack', $adaptation, 'theme-adaptation.md 缺外部注册口章节');
        $this->assertStringContainsString('page_builder.section_pack', $changelog, 'THEME-CHANGELOG.md 缺 🟡 新增条目');
    }
}
