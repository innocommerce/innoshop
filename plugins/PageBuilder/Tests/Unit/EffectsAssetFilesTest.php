<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 效果资产文件静态断言（批次 1）。
 *
 * effects.css / effects.js 是全主题共享的前台资产，工程红线直接断言在源码里：
 * - 初始隐藏态必须挂在 JS 加的标记类下（无 JS 时不丢内容）；
 * - 必须尊重 prefers-reduced-motion；
 * - hover 微交互必须只在 (hover: hover) 设备生效；
 * - JS 必须监听 pb:section-updated（设计模式局部刷新后可重入初始化）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class EffectsAssetFilesTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在 —— 效果资产必须随插件发布。');

        return (string) file_get_contents($path);
    }

    public function test_effects_css_targets_the_data_hooks(): void
    {
        $css = $this->read('Public/css/front/effects.css');

        $this->assertStringContainsString('[data-pb-reveal]', $css);
        $this->assertStringContainsString('[data-pb-hover="lift"]', $css);
        $this->assertStringContainsString('[data-pb-hover="zoom"]', $css);
        $this->assertStringContainsString('[data-pb-hover="color"]', $css);
    }

    public function test_effects_css_covers_batch_2_effects(): void
    {
        $css = $this->read('Public/css/front/effects.css');

        // wipe：遮罩扫描擦除（::after 两段式 keyframes）
        $this->assertStringContainsString('[data-pb-reveal="wipe"]', $css);
        // mask：逐词遮罩上推（词盒 + 内层 span）
        $this->assertStringContainsString('[data-pb-reveal="mask"]', $css);
        // parallax：固定背景视差 + 移动端显式回退
        $this->assertStringContainsString('[data-pb-parallax="fixed"]', $css);
        $this->assertStringContainsString('1024px', $css);
    }

    public function test_effects_css_respects_reduced_motion(): void
    {
        $css = $this->read('Public/css/front/effects.css');

        $this->assertStringContainsString('prefers-reduced-motion', $css);
    }

    public function test_effects_css_hidden_state_is_gated_by_the_js_marker_class(): void
    {
        $css = $this->read('Public/css/front/effects.css');

        // 无 JS = 无标记类 = 内容完整可见：初始隐藏规则必须挂在 .pb-fx 下。
        $this->assertStringContainsString('.pb-fx', $css);
        $this->assertStringContainsString('@media (hover: hover)', $css);
    }

    public function test_effects_js_reveals_via_intersection_observer(): void
    {
        $js = $this->read('Public/js/front/effects.js');

        $this->assertStringContainsString('IntersectionObserver', $js);
        $this->assertStringContainsString('prefers-reduced-motion', $js);
        $this->assertStringContainsString('pb-fx', $js);
        $this->assertStringContainsString('pb-in', $js);
    }

    public function test_effects_js_reinitializes_on_design_mode_updates(): void
    {
        $js = $this->read('Public/js/front/effects.js');

        // 契约六（theme-adaptation.md §6）：设计模式局部刷新后初始化必须可重入。
        $this->assertStringContainsString('pb:section-updated', $js);
    }

    public function test_effects_js_covers_batch_2_effects(): void
    {
        $js = $this->read('Public/js/front/effects.js');

        // countup：数字滚动引擎（HTML 先写终值，进视口后动画）
        $this->assertStringContainsString('data-pb-countup', $js);
        // mask：JS 包词（词盒标记类），纯文本元素才包，有子元素降级
        $this->assertStringContainsString('pb-mw', $js);
    }

    public function test_countup_engine_rewrites_text_node_not_element_content(): void
    {
        $js = $this->read('Public/js/front/effects.js');

        // 数字元素可能带子标记（单位 / 标签）：引擎只能改写元素内的文本节点。
        // 写 el.textContent 会把子节点整个删掉 —— 动画收尾也救不回来。
        $this->assertStringNotContainsString(
            'el.textContent =',
            $js,
            '数字引擎写了 el.textContent —— 会抹平元素内的子标记。'
        );

        $this->assertStringContainsString(
            'node.nodeValue =',
            $js,
            '数字引擎必须写文本节点（node.nodeValue），不能整体替换元素内容。'
        );

        $this->assertStringContainsString(
            'createTreeWalker',
            $js,
            '数字引擎必须遍历文本节点，才能只改数字不动结构。'
        );
    }

    public function test_countup_engine_keeps_final_value_and_structure(): void
    {
        $js = $this->read('Public/js/front/effects.js');

        // 取 playCountup 函数体单独断言（mask 包词也用 textContent，别混在一起）
        preg_match('/function playCountup.*?\r?\n  \}\r?\n/s', $js, $matches);
        $this->assertNotEmpty($matches, '找不到 playCountup 函数体。');

        $body = $matches[0];

        $this->assertStringContainsString('nodeValue', $body, '动画写入必须走文本节点。');
        $this->assertStringNotContainsString('textContent =', $body, 'playCountup 不得写 textContent。');
        $this->assertStringContainsString(
            'node.nodeValue = original',
            $body,
            '动画收尾必须写回原始文本（终值 + 原始空白）。'
        );
    }

    /**
     * hover=color 的悬停目标色必须有插件级默认值（v2 审查 P1-11 / issue #26）。
     *
     * 规则是 color: var(--pb-hover-color, currentColor) —— 插件没给默认值时回落
     * currentColor = 颜色完全不变，但编辑器与成品区块都把它当正常档位给管理员
     * → 死选项。:root 里必须有真实默认色（不是 currentColor），主题仍可覆盖。
     */
    public function test_hover_color_has_a_real_default(): void
    {
        $css = str_replace("\r\n", "\n", $this->read('Public/css/front/effects.css'));

        // :root 块里必须定义 --pb-hover-color 的默认值
        preg_match('/:root\s*\{(?<root>.*?)\}/s', $css, $matches);
        $this->assertNotEmpty($matches, 'effects.css 没有 :root 令牌块。');

        $root = $matches['root'];
        $this->assertMatchesRegularExpression(
            '/--pb-hover-color\s*:\s*(?<value>[^;]+);/',
            $root,
            ':root 里必须定义 --pb-hover-color 的默认值 —— 否则 hover=color 选了不变色（死选项）。'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/--pb-hover-color\s*:\s*currentColor/',
            $root,
            '--pb-hover-color 默认值不能是 currentColor（= 无变化，仍是死选项）。'
        );

        // hover=color 规则仍走变量（主题可覆盖）
        $this->assertStringContainsString('color: var(--pb-hover-color', $css);
    }

    public function test_reveal_observer_has_a_never_intersect_fallback(): void
    {
        $js = $this->read('Public/js/front/effects.js');

        // 目标高于约 6.7 倍视口高时，15% 的**面积**阈值永远达不到 —— 内容会
        // 永久停在 opacity:0（彻底消失）。观察器必须带兜底：
        // ① 阈值列表保留 0.15（正常高度区块的进场时序不变）且补更小的档位；
        // ② 放行条件按绝对可见高度兜底（min(15% 高度, 120px)）。
        $this->assertMatchesRegularExpression(
            '/threshold:\s*\[[^\]]*0\.15[^\]]*\]/',
            $js,
            '观察器阈值列表必须保留 0.15（正常区块的进场时序不变）。'
        );

        $this->assertMatchesRegularExpression(
            '/threshold:\s*\[[^\]]*0\.0[0-9]+/',
            $js,
            '观察器阈值列表必须补更小的比例档位（超高目标靠它们拿回调）。'
        );

        $this->assertStringContainsString(
            'REVEAL_MIN_VISIBLE',
            $js,
            '缺「绝对可见高度」兜底常量 —— 超高目标的进场会永远等不到。'
        );

        $this->assertStringContainsString(
            'intersectionRect.height',
            $js,
            '放行判定必须读实际可见高度（intersectionRect），不能只看比例。'
        );
    }
}
