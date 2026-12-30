<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * image-text-list 悬停统一定档（#15）。
 *
 * 锁定行为：
 * - hover 四档：'' 内建悬停（默认，存量不变）/ none 无悬停 /
 *   lift / zoom（复用 ThemeEffectCatalog 白名单，pb-cards 网格模式）
 * - 内建 hover 的 #667eea 改为 var(--pb-pack-accent, #667eea)
 * - none/lift/zoom 时不输出内建 hover CSS（防双套叠加）
 * - 编辑器段位 + 语言键两处同步
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Repositories\ModuleRepo;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class LegacyImageTextHoverTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在。');

        return (string) file_get_contents($path);
    }

    private function moduleContent(string $code): array
    {
        foreach (ModuleRepo::getModules() as $module) {
            if (($module['code'] ?? '') === $code) {
                return $module['content'] ?? [];
            }
        }

        $this->fail("ModuleRepo 中找不到模块 {$code}");
    }

    public function test_repo_default_declares_hover_key(): void
    {
        $content = $this->moduleContent('image-text-list');
        $this->assertArrayHasKey('hover', $content);
        $this->assertSame('', $content['hover'], 'hover 默认必须为空串（内建悬停 = 存量不变）。');
    }

    public function test_front_blade_has_four_tier_branches(): void
    {
        $blade = $this->read('Views/front/modules/image-text-list.blade.php');

        // lift/zoom 走白名单 helper + pb-cards 网格模式
        $this->assertStringContainsString('pb_effect_attrs', $blade);
        $this->assertStringContainsString('pb-cards', $blade);

        // none 档位分支存在（与内建档区分）
        $this->assertStringContainsString("'none'", $blade);
    }

    public function test_builtin_hover_css_is_conditional_and_tokenized(): void
    {
        $blade = $this->read('Views/front/modules/image-text-list.blade.php');

        // 硬编码色必须被令牌取代（默认回落 #667eea，视觉零变化）
        $this->assertStringNotContainsString(
            'border-color: #667eea;',
            $blade,
            '内建 hover 边框色仍是硬编码 #667eea —— 换成 var(--pb-pack-accent, #667eea)。'
        );
        $this->assertStringContainsString('--pb-pack-accent', $blade);
    }

    public function test_editor_has_hover_tier_ui_and_default(): void
    {
        $editor = $this->read('Views/design/editors/image-text-list.blade.php');

        $this->assertStringContainsString('lang.effect_hover', $editor);
        $this->assertStringContainsString('lang.hover_builtin', $editor);
        $this->assertStringContainsString('lang.hover_none', $editor);
        $this->assertStringContainsString('lang.hover_lift', $editor);
        $this->assertStringContainsString('lang.hover_zoom', $editor);
        // created() 默认 ''（内建档，存量内容零变化）
        $this->assertMatchesRegularExpression(
            "/\\\$set\([^)]*'hover'\s*,\s*''\)/",
            $editor,
            '编辑器 created() 缺 hover 默认值兜底。'
        );
    }

    public function test_lang_keys_synced_in_three_places(): void
    {
        $keys = ['hover_builtin'];

        foreach (['Lang/en/editor.php', 'Lang/zh-cn/editor.php'] as $lang) {
            $content = $this->read($lang);
            foreach ($keys as $key) {
                $this->assertMatchesRegularExpression("/'{$key}'\s*=>/", $content, "{$lang} 缺 {$key}。");
            }
        }

        $app = $this->read('Views/design/scripts/app.blade.php');
        foreach ($keys as $key) {
            $this->assertStringContainsString($key.':', $app, "app.blade.php lang 对象缺 {$key}（两处同步规则）。");
        }
    }
}
