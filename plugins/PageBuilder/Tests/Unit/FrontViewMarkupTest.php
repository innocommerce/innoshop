<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 前台视图 markup 守卫（主题适配反馈的两个 bug）：
 *
 * 1. @php 块内禁止 Blade 注释 —— {{-- ... --}} 在 @php 块内不会被
 *    Blade 注释编译器剥掉（编译顺序：@php 整体直过在前），编译产物留下
 *    字面量 → PHP 解析错误 → 页面 500（page.blade.php 实测，探针
 *    --no-strip-php-comments 可复现）。@php 块内只能用 PHP 注释。
 * 2. 模块内层 div 禁止输出 id="module-N" —— 外层包装（home/page 的
 *    section、编辑器预览的 module-section partial）已经占了这个 id，
 *    内层再输出 = 重复 DOM id（image-text-list / video 实测撞车）。
 *    id 归外层包装所有（与「内容容器 id 归布局」同一铁律）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class FrontViewMarkupTest extends BaseTestCase
{
    private function bladeFiles(string $subdir): array
    {
        $dir = dirname(__DIR__, 2).'/Views/'.$subdir;
        $files = glob($dir.'/*.blade.php') ?: [];
        $this->assertNotEmpty($files, $subdir.' 下没有 blade 文件？');

        return $files;
    }

    /**
     * 把模板切成 @php...@endphp 块（含单行 @php(...) 变体除外的多行块）。
     *
     * @return string[] 每个 @php 块的内容（不含 @php / @endphp 本身）
     */
    private function phpBlocks(string $source): array
    {
        $blocks = [];
        if (preg_match_all('/@php\s*\n(.*?)@endphp/s', $source, $m)) {
            $blocks = $m[1];
        }

        return $blocks;
    }

    public function test_no_blade_comment_inside_multiline_php_blocks(): void
    {
        foreach (['front', 'front/modules', 'front/partials', 'front/sections', 'design', 'design/editors', 'design/scripts'] as $subdir) {
            foreach ($this->bladeFiles($subdir) as $file) {
                $source = (string) file_get_contents($file);
                foreach ($this->phpBlocks($source) as $i => $block) {
                    $this->assertStringNotContainsString(
                        '{{--',
                        $block,
                        basename($file)." 第 ".($i + 1)." 个 @php 块内含 Blade 注释 —— 编译后残留字面量导致 500，改用 // 或 /* */。"
                    );
                }
            }
        }
    }

    public function test_module_views_do_not_emit_module_dom_id(): void
    {
        foreach ($this->bladeFiles('front/modules') as $file) {
            $source = (string) file_get_contents($file);
            $this->assertStringNotContainsString(
                'id="module-{{ $module_id',
                $source,
                basename($file).' 内层输出了 id="module-N"，与外层包装 section 撞 id —— id 归外层所有。'
            );
        }
    }

    public function test_outer_wrappers_own_the_module_dom_id(): void
    {
        // 反向守卫：外层包装必须保留 id（防止修过头全删了，设计器 editModule 定位依赖它）
        foreach (['front/home.blade.php', 'front/page.blade.php', 'front/partials/module-section.blade.php'] as $view) {
            $source = (string) file_get_contents(dirname(__DIR__, 2).'/Views/'.$view);
            $this->assertMatchesRegularExpression(
                '/id="module-\{/',
                $source,
                $view.' 丢了外层 module id —— 只能删内层重复 id，外层的要保留。'
            );
        }
    }
}
