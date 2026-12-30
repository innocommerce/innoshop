<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\ThemeSectionRegistry;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * The field vocabulary v2 (text + list) must exist in the registry, in the
 * designer and in both locales.
 */
class ThemeListFieldContractTest extends BaseTestCase
{
    private string $pluginPath = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->pluginPath = base_path('plugins/PageBuilder');
    }

    /** T12: the vocabulary knows `text` and `list` — the v1 types stay valid. */
    public function test_field_vocabulary_contains_text_and_list(): void
    {
        $this->assertContains('text', ThemeSectionRegistry::FIELD_TYPES);
        $this->assertContains('list', ThemeSectionRegistry::FIELD_TYPES);

        foreach (['locale-text', 'locale-textarea', 'image', 'link', 'switch', 'number'] as $type) {
            $this->assertContains($type, ThemeSectionRegistry::FIELD_TYPES);
        }
    }

    /** A list item may not be a list itself — no nested lists. */
    public function test_list_item_fields_cannot_be_lists(): void
    {
        $this->assertNotContains('list', ThemeSectionRegistry::LIST_ITEM_FIELD_TYPES);
        $this->assertContains('text', ThemeSectionRegistry::LIST_ITEM_FIELD_TYPES);
        $this->assertContains('locale-text', ThemeSectionRegistry::LIST_ITEM_FIELD_TYPES);
    }

    /** T9: the designer ships a repeatable row editor for the list type. */
    public function test_designer_renders_the_list_field_editor(): void
    {
        $file = $this->pluginPath.'/Views/design/components/list-field.blade.php';

        $this->assertFileExists($file);

        $html = (string) file_get_contents($file);
        $this->assertStringContainsString("Vue.component('list-field'", $html);
        $this->assertStringContainsString('add: function', $html);
        $this->assertStringContainsString('remove: function', $html);
        $this->assertStringContainsString('move: function', $html);
        // every item field type the vocabulary allows has a control
        foreach (['text', 'locale-text', 'locale-textarea', 'image', 'link', 'switch', 'number'] as $type) {
            $this->assertStringContainsString("field.type === '".$type."'", $html);
        }
    }

    /** The generic field editor dispatches the two new types. */
    public function test_layout_section_editor_dispatches_text_and_list(): void
    {
        $editor = (string) file_get_contents($this->pluginPath.'/Views/design/editors/layout-section.blade.php');

        $this->assertStringContainsString("field.type === 'text'", $editor);
        $this->assertStringContainsString("field.type === 'list'", $editor);
        $this->assertStringContainsString('<list-field', $editor);
        $this->assertStringContainsString(':item-fields="field.item_fields || []"', $editor);
    }

    /** Native sections show their current effective rows (reference) until edited. */
    public function test_list_field_editor_supports_reference_rows(): void
    {
        $file = $this->pluginPath.'/Views/design/components/list-field.blade.php';
        $html = (string) file_get_contents($file);

        // reference prop（当前生效行）+ 空值回落 + 「未接管」态样式与提示
        $this->assertStringContainsString('reference: { type: Array', $html);
        $this->assertStringContainsString('isReference', $html);
        $this->assertStringContainsString('list_field_reference_hint', $html);
        $this->assertStringContainsString('pb-list-field__item--reference', $html);
    }

    /** The generic editor hands the field's reference rows to the list editor. */
    public function test_layout_section_passes_reference_to_list_field(): void
    {
        $editor = (string) file_get_contents($this->pluginPath.'/Views/design/editors/layout-section.blade.php');

        $this->assertStringContainsString(':reference="field.reference || []"', $editor);
    }

    /** The design page loads the new component. */
    public function test_design_page_includes_the_list_component(): void
    {
        $index = (string) file_get_contents($this->pluginPath.'/Views/design/index.blade.php');

        $this->assertStringContainsString('PageBuilder::design.components.list-field', $index);
    }

    /**
     * The primary-locale flag lives inside the "Locales" button (16×12), not as
     * its own column in the main row — narrow containers (list item rows) need
     * the width for the input itself, otherwise long text gets clipped.
     */
    public function test_locale_field_flag_sits_inside_the_locales_button(): void
    {
        $html = (string) file_get_contents($this->pluginPath.'/Views/design/components/locale-field.blade.php');

        // 新布局：按钮内小国旗
        $this->assertStringContainsString('pb-locale-open-flag', $html);
        $this->assertStringContainsString('@error="hideFlag"', $html);
        // 旧布局的独立国旗列已删除（弹窗行里的 pb-locale-flag-img 是另一个类，保留）
        $this->assertStringNotContainsString('class="pb-locale-flag"', $html);

        // 本文件的注释里不能出现 @ 指令字样（verbatim/php），注释标记也只能有一对。
        // 指令扫描发生在注释剥离之前：注释里出现 @verbatim/@php 会把注释当成块
        // 结构摘走 → 注释永远剥不掉 → 残留文本被编译成指令 → 模板炸（已踩坑）。
        $this->assertSame(1, substr_count($html, '@verbatim'), '@verbatim must appear exactly once (the real directive)');
        $this->assertSame(0, substr_count($html, '@php'), 'no @php allowed in this file');
        $this->assertSame(1, substr_count($html, '{--'), 'exactly one Blade comment opener');
        $this->assertSame(1, substr_count($html, '--}}'), 'exactly one Blade comment closer');
    }

    /** T11: the list editor labels exist in both locales and reach the designer. */
    public function test_list_field_lang_keys_exist(): void
    {
        $keys = [
            'list_field_add',
            'list_field_item',
            'list_field_empty',
            'list_field_remove',
            'list_field_move_up',
            'list_field_move_down',
            'list_field_reference_hint',
        ];

        foreach (['zh-cn', 'en'] as $locale) {
            $lang = require $this->pluginPath.'/Lang/'.$locale.'/modules.php';

            foreach ($keys as $key) {
                $this->assertArrayHasKey($key, $lang);
                $this->assertNotSame('', trim((string) $lang[$key]));
            }
        }

        $app = (string) file_get_contents($this->pluginPath.'/Views/design/scripts/app.blade.php');

        foreach ($keys as $key) {
            $this->assertStringContainsString($key.':', $app);
        }
    }
}
