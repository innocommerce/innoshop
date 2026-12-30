<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL-3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 插件前台视图的**内容容器 id** 契约。
 *
 * 背景（2026-12-10）：插件的 `Views/front/home.blade.php` 与
 * `Views/front/page.blade.php` 各自输出一个 `<div id="appContent">`，
 * 而内容容器 id 是**布局的职责** —— 核心 layout（`innopacks/front/resources/
 * views/layouts/app.blade.php`）与几乎所有主题的 layout 都已经有一个
 * `id="appContent"` 的容器。插件再输出一个 = 同一个页面出现两个同 id 节点：
 *
 *   · HTML 非法，`$('#appContent')` 命中两个节点（主题 JS 常用它量高度）；
 *   · 插件自己的容器嵌在布局容器里面，纯属重复。
 *
 * 契约：**id 归布局，插件只用插件自己的 class**。插件前台视图不得再输出
 * `id="appContent"`；需要被插件自己的 CSS/JS 定位时用 `.pb-app-content`。
 */
class FrontContainerIdTest extends BaseTestCase
{
    private function pluginFile(string $relative): string
    {
        return dirname(__DIR__, 2).'/'.$relative;
    }

    public static function frontViewProvider(): array
    {
        return [
            'home canvas' => ['Views/front/home.blade.php'],
            'page'        => ['Views/front/page.blade.php'],
        ];
    }

    /**
     * 读出视图源码里**真正会输出到 HTML** 的部分。
     *
     * Blade 注释（{{-- … --}}）不输出，所以断言前先剥掉 —— 否则注释里
     * 解释「不要再输出 id="appContent"」的字样会被自己判成违规。
     */
    private function markup(string $relative): string
    {
        $path = $this->pluginFile($relative);
        $this->assertFileExists($path);

        $markup = (string) file_get_contents($path);

        return (string) preg_replace('/\{\{--.*?--\}\}/s', '', $markup);
    }

    #[DataProvider('frontViewProvider')]
    public function test_front_view_does_not_emit_duplicate_app_content_id(string $relative): void
    {
        $this->assertStringNotContainsString(
            'id="appContent"',
            $this->markup($relative),
            "{$relative} 输出了 id=\"appContent\"，与布局的同名 id 重复（HTML 非法，\$('#appContent') 会命中两个节点）"
        );
    }

    #[DataProvider('frontViewProvider')]
    public function test_front_view_uses_plugin_scoped_container_class(string $relative): void
    {
        $this->assertStringContainsString(
            'pb-app-content',
            $this->markup($relative),
            "{$relative} 应当用插件自己的 class（pb-app-content）定位容器，替代重复的 id"
        );
    }
}
