<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 批次 4：旧版模式模块效果档位。
 *
 * 锁定行为：
 * - ModuleRepo 默认 content 声明 hover / layout 键（编辑器与渲染两端契约）
 * - 产品模块共享 partial（product-list）与 single-image 经 pb_effect_attrs
 *   白名单发射 data-pb-hover（脏值天然丢弃）
 * - legacy home/page 页面按 opt-in 注入 effects 资产（复用 FrontEffectsAssets）
 * - 编辑器语言键两处同步（Lang 目录 editor.php + app.blade.php lang 对象）
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Repositories\ModuleRepo;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class LegacyModuleEffectsTest extends BaseTestCase
{
    private const HOVER_MODULE_CODES = [
        'latest-products',
        'custom-products',
        'category-products',
        'brand-products',
        'single-image',
    ];

    private const NEW_LANG_KEYS = [
        'effect_hover',
        'hover_none',
        'hover_lift',
        'hover_zoom',
        'hover_color',
        'image_layout',
        'layout_stack',
        'layout_columns',
    ];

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

    public function test_card_module_defaults_declare_hover_key(): void
    {
        foreach (self::HOVER_MODULE_CODES as $code) {
            $content = $this->moduleContent($code);
            $this->assertArrayHasKey(
                'hover',
                $content,
                "模块 {$code} 默认 content 缺 hover 键 —— 编辑器 created() 与前台发射都会落空。"
            );
            $this->assertSame('', $content['hover'], "模块 {$code} hover 默认必须为空串（opt-in 红线）。");
        }
    }

    public function test_single_image_default_declares_layout_key(): void
    {
        $content = $this->moduleContent('single-image');
        $this->assertArrayHasKey('layout', $content);
        $this->assertSame('', $content['layout'], 'single-image layout 默认必须为空串（堆叠现状 = opt-in）。');
    }

    public function test_product_list_partial_emits_whitelisted_hover_hook(): void
    {
        $blade = $this->read('Views/front/partials/product-list.blade.php');

        // data-pb-hover 由 pb_effect_attrs 运行时生成（EffectAttrsTest 已锁），
        // 这里锁的是「发射必须走白名单 helper 且字段是 hover」+ 卡片网格修饰类。
        $this->assertStringContainsString('pb_effect_attrs', $blade, '产品列表必须走 pb_effect_attrs 白名单发射。');
        $this->assertStringContainsString("'hover' =>", $blade);
        // pb-cards 必须与钩子同生同灭（无档位时连标记类都不加 = 逐字节不变的 AC1）
        $this->assertStringContainsString(
            "\$pbCardAttrs !== '' ? ' pb-cards' : ''",
            $blade,
            'pb-cards 修饰类必须条件输出 —— 无档位时产品网格不允许任何字节变化。'
        );
    }

    public function test_single_image_emits_hover_hook_and_layout_branch(): void
    {
        $blade = $this->read('Views/front/modules/single-image.blade.php');

        $this->assertStringContainsString('pb_effect_attrs', $blade);
        $this->assertStringContainsString("'hover' =>", $blade);
        $this->assertStringContainsString("'columns'", $blade, 'single-image 缺 columns 排布分支。');
    }

    public function test_legacy_page_views_inject_effect_assets(): void
    {
        foreach (['Views/front/home.blade.php', 'Views/front/page.blade.php'] as $view) {
            $blade = $this->read($view);
            $this->assertStringContainsString(
                'FrontEffectsAssets::htmlFor',
                $blade,
                "{$view} 缺 legacy 资产注入调用。"
            );
        }
    }

    public function test_editor_lang_keys_present_in_php_lang_files(): void
    {
        foreach (['Lang/en/editor.php', 'Lang/zh-cn/editor.php'] as $lang) {
            $content = $this->read($lang);
            foreach (self::NEW_LANG_KEYS as $key) {
                $this->assertMatchesRegularExpression(
                    "/'{$key}'\s*=>/",
                    $content,
                    "{$lang} 缺编辑器语言键 {$key}。"
                );
            }
        }
    }

    public function test_editor_lang_keys_present_in_app_blade_lang_object(): void
    {
        $app = $this->read('Views/design/scripts/app.blade.php');

        foreach (self::NEW_LANG_KEYS as $key) {
            $this->assertStringContainsString(
                $key.':',
                $app,
                "app.blade.php lang 对象缺 {$key} —— 两处同步规则（PHP 语言文件只改一处前端会空白）。"
            );
        }
    }

    public function test_effects_css_has_card_grid_rules_and_si_css_exists(): void
    {
        $css = $this->read('Public/css/front/effects.css');

        // 元素级规则必须被 :not(.pb-cards) 守卫（网格容器不整体联动），
        // 卡片级规则必须落在直接子 div 上（与主题卡片内部标记解耦）。
        $this->assertStringContainsString(':not(.pb-cards)', $css);
        $this->assertStringContainsString('.pb-cards[data-pb-hover="lift"] > div:hover', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);

        $this->assertFileExists(
            dirname(__DIR__, 2).'/Public/css/front/single-image-responsive.css'
        );
    }

    public function test_hover_tier_on_anchor_forces_block_layout(): void
    {
        $css = $this->read('Public/css/front/effects.css');

        // 档位挂在 <a> 上时链接必须块级：inline 盒的 transform 不生效（lift 看
        // 不到效果），zoom 的 overflow:hidden 也不裁剪（图溢出压到相邻图片）。
        // 规则必须落在 effects.css（随效果资产注入），不能只活在按 columns 布局
        // 才加载的 single-image-responsive.css 里 —— 堆叠布局下悬停要看得见。
        $normalized = (string) preg_replace('/\s+/', ' ', $css);

        $this->assertStringContainsString(
            'a[data-pb-hover="lift"], a[data-pb-hover="zoom"] { display: block; }',
            $normalized,
            'effects.css 缺「锚点上的 lift / zoom 档位强制块级」规则。'
        );

        $hoverStart = strpos($css, '@media (hover: hover)');
        $rulePos    = strpos($css, 'a[data-pb-hover="lift"]');
        $nextMedia  = strpos($css, '@media', ($hoverStart === false ? 0 : $hoverStart) + 10);

        $this->assertNotFalse($hoverStart, 'effects.css 缺 @media (hover: hover) 守卫。');
        $this->assertGreaterThan($hoverStart, $rulePos, '块级规则必须落在 (hover: hover) 媒体查询内。');
        $this->assertLessThan(
            $nextMedia === false ? strlen($css) : $nextMedia,
            $rulePos,
            '块级规则必须落在 (hover: hover) 媒体查询内（不能被后面的 @media 截断）。'
        );
    }
}
