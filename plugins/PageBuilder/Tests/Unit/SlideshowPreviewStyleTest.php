<?php

/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 设计器 AJAX 预览渲染必须携带模块样式与可用脚本（#28）。
 *
 * 锁定行为：
 * - slideshow 是唯一用 @push('header') 输出样式的模块视图；局部视图（AJAX 预览）
 *   没有 layout，@push 内容被静默丢弃 → .swiper-slide img{width:100%} 缺失 →
 *   画布图片回落自然宽度（看起来"不是全屏"）。样式必须与 markup 共置（内联）。
 * - 轮播初始化脚本依赖 DOMContentLoaded，AJAX 注入时事件已错过 → 永不执行。
 *   脚本必须带 readyState / Swiper 就绪守卫（brands / image-text-list 同病同修）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Support\Facades\View;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class SlideshowPreviewStyleTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在。');

        return (string) file_get_contents($path);
    }

    /**
     * 渲染预览局部视图（与 previewModule 端点同一模板），样式必须随输出返回。
     */
    public function test_preview_partial_render_carries_the_module_styles(): void
    {
        View::addNamespace('PageBuilder', dirname(__DIR__, 2).'/Views');

        $module  = ['code' => 'slideshow', 'module_id' => 'test-slideshow-1', 'view_path' => null];
        $content = [
            'width'       => 'full',
            'width_class' => 'swiper-fullscreen',
            'images'      => [
                ['image' => 'images/demo/banner/banner-1-en.jpg', 'title_align' => 'center'],
            ],
        ];

        $html = view('PageBuilder::front.partials.module-section', [
            'module'    => $module,
            'content'   => $content,
            'module_id' => 'test-slideshow-1',
        ])->render();

        // 图片拉满宽的规则必须出现在预览输出里（AJAX 回填后画布才不会裸排版）
        $this->assertStringContainsString('.swiper-slide img', $html, '预览输出缺少幻灯片样式块——画布图片会回落自然宽度。');
        $this->assertStringContainsString('width: 100%', $html, '预览输出缺少 .swiper-slide img 的拉满宽规则。');
        // swiper 资源也必须随片段走（画布首屏没有幻灯片时无人加载它们）
        $this->assertStringContainsString('swiper-bundle.min.css', $html, '预览输出缺少 swiper 样式资源。');
        $this->assertStringContainsString('swiper-bundle.min.js', $html, '预览输出缺少 swiper 脚本资源。');
    }

    public function test_slideshow_view_styles_are_inline_not_pushed(): void
    {
        $view = $this->read('Views/front/modules/slideshow.blade.php');

        $this->assertStringNotContainsString('@push(', $view, 'slideshow 不得再用推送式样式——局部预览渲染会静默丢弃样式。');
        $this->assertStringContainsString('<style>', $view, 'slideshow 样式必须内联在视图里（与其它模块视图一致）。');
    }

    public function test_slideshow_init_survives_ajax_injection(): void
    {
        $view = $this->read('Views/front/modules/slideshow.blade.php');

        $this->assertStringContainsString('typeof window.Swiper', $view, '初始化必须探测 window.Swiper 是否就绪（AJAX 注入时 swiper bundle 仍在异步加载）。');
        $this->assertStringNotContainsString("document.addEventListener('DOMContentLoaded'", $view, '轮播初始化不得再裸依赖 DOMContentLoaded——AJAX 注入时该事件已错过，永不执行。');
    }

    public function test_brands_and_image_text_list_init_survive_ajax_injection(): void
    {
        foreach (['brands', 'image-text-list'] as $code) {
            $view = $this->read('Views/front/modules/'.$code.'.blade.php');
            $this->assertStringContainsString('readyState', $view, $code.' 的初始化脚本必须带 readyState 守卫。');
        }
    }
}
