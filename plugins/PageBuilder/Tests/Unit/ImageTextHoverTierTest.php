<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * image-text-list 悬停档位（#15）**行为级**验收。
 *
 * LegacyImageTextHoverTest 锁的是源码形状（静态字符串断言）；本文件锁的是
 * **渲染结果**：四档 hover 在前台 HTML 里各自落到什么分支，以及前台效果资产
 * 是否随之注入。源码形状对、渲染错，是这套档位最容易漏的坑。
 *
 * 锁定行为：
 * - '' 内建悬停（存量逐字节不变）：内建 CSS 在，无 data-pb-hover，无 pb-cards；
 * - none 无悬停：无内建 CSS，无 data-pb-hover；
 * - lift / zoom 效果层档位：网格容器带 pb-cards + data-pb-hover，无内建 CSS，
 *   且页面**注入** effects 资产（否则效果引擎缺席 → 档位选了没反应）；
 * - 脏值按 '' 处理（内建档），且**不**注入 effects 资产。
 *
 * 数据库安全：只渲染视图 + 纯函数断言，不触碰数据库。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Support\Facades\View;
use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class ImageTextHoverTierTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addNamespace('PageBuilder', dirname(__DIR__, 2).'/Views');
    }

    /**
     * 渲染 image-text-list 模块视图。
     *
     * @param  string|null  $hover  hover 档位；null = 内容里**根本没有** hover 键（存量内容）
     */
    private function render(?string $hover): string
    {
        $content = [
            'columns'            => 4,
            'imageTextItems'     => [
                ['name' => 'Item A', 'image' => 'images/demo/a.jpg', 'url' => 'https://example.com'],
            ],
            'imageTextItems_count' => 1,
            // 与 ModuleRepo 默认内容同形（视图里 autoplay 是硬取键，非 ?? 取值）
            'autoplay'           => false,
            'autoplaySpeed'      => 3000,
        ];

        if ($hover !== null) {
            $content['hover'] = $hover;
        }

        return view('PageBuilder::front.modules.image-text-list', [
            'content'   => $content,
            'module_id' => 'test-itl-1',
        ])->render();
    }

    /** 断言：内建悬停 CSS 在（存量视觉：上浮 2px + 投影 + 强调色边框 + 图片推镜）。 */
    private function assertBuiltinHoverCssPresent(string $html): void
    {
        $this->assertStringContainsString('.image-text-item:hover', $html, '内建悬停规则缺失。');
        $this->assertStringContainsString('translateY(-2px)', $html, '内建悬停缺上浮位移。');
        $this->assertStringContainsString('box-shadow: 0 4px 12px rgba(0,0,0,0.1)', $html, '内建悬停缺投影。');
        $this->assertStringContainsString('var(--pb-pack-accent, #667eea)', $html, '内建悬停强调色未令牌化。');
        $this->assertStringContainsString('scale(1.05)', $html, '内建悬停缺图片推镜。');
    }

    /** 断言：内建悬停 CSS 不在（档位切走时不得双套叠加）。 */
    private function assertBuiltinHoverCssAbsent(string $html): void
    {
        $this->assertStringNotContainsString('translateY(-2px)', $html, '档位切走后仍输出内建悬停 CSS —— 双套叠加。');
        $this->assertStringNotContainsString('scale(1.05)', $html, '档位切走后仍输出内建图片推镜 —— 双套叠加。');
        $this->assertStringNotContainsString('.image-text-item:hover', $html, '档位切走后仍输出内建悬停选择器。');
    }

    /** AC1：存量内容（无 hover 键 / ''）渲染逐字节一致，内建悬停照旧。 */
    public function test_legacy_content_renders_identical_and_keeps_builtin_hover(): void
    {
        $withoutKey = $this->render(null);
        $withEmpty = $this->render('');

        $this->assertSame($withoutKey, $withEmpty, '无 hover 键与 hover=\'\' 的渲染必须逐字节一致（存量内容零变化）。');
        $this->assertBuiltinHoverCssPresent($withoutKey);
        $this->assertStringNotContainsString('data-pb-hover', $withoutKey, '存量内容不得输出 data-pb-hover。');
        $this->assertStringNotContainsString('pb-cards', $withoutKey, '存量内容不得输出 pb-cards 网格档位类。');
    }

    /** AC2：hover=none → 无内建悬停、无 data-pb-hover。 */
    public function test_none_tier_disables_builtin_hover(): void
    {
        $html = $this->render('none');

        $this->assertBuiltinHoverCssAbsent($html);
        $this->assertStringNotContainsString('data-pb-hover', $html, 'none 档不得输出 data-pb-hover。');
        $this->assertStringNotContainsString('pb-cards', $html, 'none 档不得输出 pb-cards。');
    }

    /**
     * AC3：hover=lift / zoom → 网格容器带 pb-cards + data-pb-hover，无内建 CSS，
     * 且前台注入 effects 资产（否则效果引擎缺席，档位选了没反应）。
     */
    public function test_effect_tiers_emit_cards_mode_and_inject_effects_assets(): void
    {
        foreach (['lift', 'zoom'] as $tier) {
            $html = $this->render($tier);

            $this->assertStringContainsString('data-pb-hover="'.$tier.'"', $html, "{$tier} 档缺 data-pb-hover 钩子。");
            $this->assertStringContainsString('pb-cards', $html, "{$tier} 档缺 pb-cards 卡片网格模式类。");
            $this->assertBuiltinHoverCssAbsent($html);

            // 资产注入：内容带合法 hover 值 → effects 资产必须到位
            $items = [['code' => 'image-text-list', 'data' => ['content' => ['hover' => $tier]]]];
            $this->assertTrue(FrontEffectsAssets::hasEffectContent($items), "{$tier} 档未触发效果资产判定。");
            $this->assertStringContainsString(
                'effects.css',
                FrontEffectsAssets::htmlFor($items, false),
                "{$tier} 档未注入 effects 资产。"
            );
        }
    }

    /** AC4：脏值按 '' 处理（内建档），且不注入 effects 资产。 */
    public function test_dirty_value_falls_back_to_builtin_and_injects_nothing(): void
    {
        $html = $this->render('weird-value');

        $this->assertBuiltinHoverCssPresent($html);
        $this->assertStringNotContainsString('data-pb-hover', $html, '脏值不得输出 data-pb-hover。');
        $this->assertStringNotContainsString('pb-cards', $html, '脏值不得输出 pb-cards。');

        $items = [['code' => 'image-text-list', 'data' => ['content' => ['hover' => 'weird-value']]]];
        $this->assertFalse(FrontEffectsAssets::hasEffectContent($items), '脏值不得触发效果资产注入。');
        $this->assertSame('', FrontEffectsAssets::htmlFor($items, false), '脏值页面不得注入任何前台效果资产。');
    }

    /**
     * AC3 接线：模块内容里的 hover 档位必须**真的**流到资产判定通道
     * （registerModuleItems → 前台 head 判定），否则档位选了没反应。
     */
    public function test_module_hover_reaches_the_asset_decision_channel(): void
    {
        FrontEffectsAssets::registerModuleItems([
            ['code' => 'image-text-list', 'content' => ['hover' => 'lift']],
        ]);

        try {
            $property = new \ReflectionProperty(FrontEffectsAssets::class, 'pageModuleItems');
            $property->setAccessible(true);
            $registered = $property->getValue();

            $this->assertCount(1, $registered);
            $this->assertSame('lift', $registered[0]['data']['content']['hover'] ?? null, 'hover 档位未随模块内容登记进资产判定通道。');
            $this->assertTrue(FrontEffectsAssets::hasEffectContent($registered), '登记后的模块未触发效果资产判定。');
        } finally {
            FrontEffectsAssets::setPageModuleItemsForTest([]);
        }
    }
}
