<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 模块视图对**缺省可选键**的容错（#15 附带修复）。
 *
 * 起因：`Views/front/modules/image-text-list.blade.php` 里
 * `@if($content['autoplay'])` 是**硬取键**（同文件其它键都是 `?? 默认`）。
 * 存量内容缺这个键（手改 JSON / 早期数据导入）→ `Undefined array key
 * "autoplay"` → Laravel 转 ErrorException → **前台 500**。
 * `Views/front/modules/video.blade.php` 同病：`autoplay` / `loop` / `muted` /
 * `controls` / `videoType` 都是硬取键。
 *
 * 锁定行为：
 * - 内容缺这些可选键 → 视图照常渲染（等价于 false / 空串），**不抛异常**；
 * - 键存在时的输出**逐字节不变**（`?? false` 与原硬取键在键存在时同义）。
 *
 * 数据库安全：只渲染视图，不触碰数据库。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Support\Facades\View;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class ModuleOptionalContentKeysTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addNamespace('PageBuilder', dirname(__DIR__, 2).'/Views');
    }

    private function render(string $view, array $content): string
    {
        return view($view, [
            'content'   => $content,
            'module_id' => 'test-opt-keys-1',
        ])->render();
    }

    /** image-text-list：内容缺 autoplay 键 → 照常渲染，不 500。 */
    public function test_image_text_list_renders_without_autoplay_key(): void
    {
        $html = $this->render('PageBuilder::front.modules.image-text-list', [
            'columns'              => 4,
            'imageTextItems'       => [
                ['name' => 'Item A', 'image' => 'images/demo/a.jpg'],
            ],
            'imageTextItems_count' => 1,
        ]);

        $this->assertStringContainsString('image-text-grid', $html, '缺 autoplay 键时图文列表未渲染。');
        // 模块内联脚本 / 样式里恒有 `.image-text-grid[data-autoplay="true"]` 选择器
        // （固定几次），markup 上真输出属性会**多一次** —— 用「与 autoplay=false
        // 逐字节相同」来判，比数出现次数稳。
        $withFalse = $this->render('PageBuilder::front.modules.image-text-list', [
            'columns'              => 4,
            'imageTextItems'       => [
                ['name' => 'Item A', 'image' => 'images/demo/a.jpg'],
            ],
            'imageTextItems_count' => 1,
            'autoplay'             => false,
        ]);

        $this->assertSame($withFalse, $html, '缺 autoplay 键的渲染必须与 autoplay=false 逐字节一致。');
    }

    /** video：内容缺 autoplay/loop/muted/controls/videoType → 照常渲染，不 500。 */
    public function test_video_renders_without_optional_flag_keys(): void
    {
        $html = $this->render('PageBuilder::front.modules.video', [
            'videoUrl' => 'https://example.com/demo.mp4',
        ]);

        $this->assertStringContainsString('video-player-wrapper', $html, '缺可选键时视频模块未渲染。');
        $this->assertStringNotContainsString(' autoplay', $html, '缺 autoplay 键时不得输出 autoplay 属性。');
        $this->assertStringNotContainsString(' loop', $html, '缺 loop 键时不得输出 loop 属性。');
        $this->assertStringNotContainsString(' muted', $html, '缺 muted 键时不得输出 muted 属性。');
    }

    /** 键存在时的输出逐字节不变（`?? false` 与硬取键在键存在时同义）。 */
    public function test_existing_keys_output_is_unchanged(): void
    {
        $itl = $this->render('PageBuilder::front.modules.image-text-list', [
            'columns'              => 4,
            'imageTextItems'       => [
                ['name' => 'Item A', 'image' => 'images/demo/a.jpg'],
            ],
            'imageTextItems_count' => 1,
            'autoplay'             => false,
        ]);

        $itlWithout = $this->render('PageBuilder::front.modules.image-text-list', [
            'columns'              => 4,
            'imageTextItems'       => [
                ['name' => 'Item A', 'image' => 'images/demo/a.jpg'],
            ],
            'imageTextItems_count' => 1,
        ]);

        $this->assertSame($itlWithout, $itl, 'autoplay=false 与缺键的渲染必须一致。');

        $video = $this->render('PageBuilder::front.modules.video', [
            'videoType' => 'local',
            'videoUrl'  => 'https://example.com/demo.mp4',
            'autoplay'  => false,
            'loop'      => false,
            'muted'     => false,
            'controls'  => true,
        ]);

        $this->assertStringContainsString('controls', $video, 'controls=true 时必须输出 controls 属性。');
        $this->assertStringNotContainsString(' autoplay', $video, 'autoplay=false 时不得输出 autoplay 属性。');
    }
}
