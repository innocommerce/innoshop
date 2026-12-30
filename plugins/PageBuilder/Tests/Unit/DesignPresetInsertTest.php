<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 画板成品区块的插入路径必须带 preset_index（v2 审查 P1-8 / P1-9，issue #24）。
 *
 * 两条入口（拖拽 / 点击）必须插出**同一个成品**：
 * - 拖拽：克隆出来的条目要带 data-preset-index，onEnd 读出来传给
 *   addSectionButtonClicked(code, index, callback, presetIndex)；
 * - 点击：libraryItemClicked 带上 item.preset_index；
 * - 原生实例缺失时的「恢复」：restoreNativeSection 也要接受 preset_index，
 *   并且成品区块（插件成品包）必须写入预填内容 —— 成品区块没有主题面板
 *   回落，内容空着前台就是空白。
 */
class DesignPresetInsertTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在。');

        return (string) file_get_contents($path);
    }

    /**
     * T1（AC1）：拖拽路径必须读出并传递 preset_index。
     */
    public function test_drag_path_carries_preset_index(): void
    {
        $sidebar = $this->read('Views/design/layouts/sidebar.blade.php');
        $events  = $this->read('Views/design/scripts/iframe-events.blade.php');

        // 条目元素上必须带 preset 下标（多成品区块同 code 多条目）
        $this->assertStringContainsString('data-preset-index', $sidebar);
        $this->assertStringContainsString("item.preset_index != null ? item.preset_index : ''", $sidebar);

        // 拖拽结束时读出来
        $this->assertStringContainsString("data('preset-index')", $events);

        // 并传给添加方法（第四个参数 = presetIndex）
        $this->assertStringContainsString(
            'app.addSectionButtonClicked(moduleCode, index, callback, presetIndex)',
            $events,
            '拖拽路径没把 preset_index 传给 addSectionButtonClicked —— 插进去的永远是第一个成品。'
        );
    }

    /**
     * T2（AC2）：恢复原生实例时，成品区块必须写入预填内容。
     */
    public function test_restore_native_section_writes_preset_content(): void
    {
        $app = $this->read('Views/design/scripts/vue-app.blade.php');

        // 恢复方法接受 preset 下标
        $this->assertStringContainsString('restoreNativeSection(code, presetIndex = null)', $app);

        // 成品区块（插件成品包）才写预填内容：普通主题区块恢复仍是空内容
        // （空内容 = 回落主题设置面板，是既有语义，不能改）
        $this->assertStringContainsString('pbPackCodes', $app);
        $this->assertStringContainsString('presets[presetIndex]', $app);

        // 不再无条件写空内容
        $this->assertStringNotContainsString(
            "content: {},",
            $app,
            'restoreNativeSection 仍写死空内容 —— 成品区块没有主题面板回落，前台是空白。'
        );
    }

    /**
     * T3（AC2 / AC3）：点击路径在原生实例缺失分支也要带上 preset_index。
     */
    public function test_library_item_click_passes_preset_index_to_restore(): void
    {
        $app = $this->read('Views/design/scripts/vue-app.blade.php');

        $this->assertStringContainsString('restoreNativeSection(item.code, presetIndex)', $app);
        $this->assertStringContainsString(
            'typeof item.preset_index === \'number\' ? item.preset_index : null',
            $app
        );
    }
}
