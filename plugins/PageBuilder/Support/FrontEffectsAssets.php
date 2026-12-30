<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 前台效果资产注入（批次 1）。
 *
 * 注入通道：主题 layout 的 `@hookinsert('front.layout.app.head.bottom')`
 * （核心主题骨架自带，所有适配主题均有）—— 插件经 listen_blade_insert
 * 挂监听，主题零 enqueue 负担。
 *
 * 注入判定（存量主题零影响的保证）：
 * - 设计模式（?design=1 + 管理员会话）恒注入 —— 设计器画布随时可预览效果；
 * - 访客请求只有当当前页面的编排 items 里存在**合法**效果值时才注入，
 *   不声明效果字段的主题前台一个多余字节都不加。
 */

namespace Plugin\PageBuilder\Support;

class FrontEffectsAssets
{
    /**
     * Whether the current request needs the effects assets.
     *
     * @param  array  $items      Render items of the page (pb_theme_layout_items()).
     * @param  bool   $designMode Whether the request is a designer preview.
     * @return bool
     */
    public static function shouldEnqueue(array $items, bool $designMode = false): bool
    {
        if ($designMode) {
            return true;
        }

        return self::hasEffectContent($items) || self::hasPackSection($items);
    }

    /**
     * Whether any render item carries a valid effect value.
     *
     * Items come in many shapes (plugin modules, invalid sections, junk
     * hand-edited layouts) — everything without a `data.content` array is
     * simply skipped, and content values are validated against the effect
     * catalog, so dirty stored values never trigger an injection.
     *
     * @param  array  $items
     * @return bool
     */
    public static function hasEffectContent(array $items): bool
    {
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $content = $item['data']['content'] ?? null;
            if (! is_array($content)) {
                continue;
            }

            if (ThemeEffectCatalog::allAttributes($content) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the page renders a section from the plugin's section pack.
     *
     * The pack is the plugin's own contract — recognizing it by code has
     * nothing to do with any theme name. The judgement asks the **catalog**
     * (built-in codes + the external `page_builder.section_pack` registry),
     * not a hand-copied constant (#34): an externally registered block is a
     * pack block too, and a new built-in code no longer needs a second place
     * to be remembered.
     *
     * @param  array  $items
     * @return bool
     */
    public static function hasPackSection(array $items): bool
    {
        // 取一次外部声明，避免逐条 item 触发 hook filter。
        $external = SectionPack::external();

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $code = (string) ($item['code'] ?? '');
            if ($code === '') {
                continue;
            }

            if (SectionPack::isPackCode($code, $external)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Head HTML for the current request (used by the Boot.php hook listener).
     *
     * @return string
     */
    public static function headHtml(): string
    {
        $designMode = function_exists('pb_is_design_mode') && pb_is_design_mode();
        $items      = function_exists('pb_theme_layout_items') ? (array) pb_theme_layout_items() : [];

        // 单页构建器 / 老主题首页构建器渲染路径（#31）：这两条路径不在
        // pb_theme_layout_items() 里（那是首页编排的 items），渲染时把处理过
        // 的模块登记进来，pack/效果资产的 opt-in 判定才能看到它们。
        $items = array_merge($items, self::$pageModuleItems, self::$layoutItems);

        $html = self::htmlFor($items, $designMode);

        // 单页编排（C 方案）：主题 driver 渲染 pages/{slug}，不经过插件视图的
        // @push('header')，画布样式与模块响应式样式由这里统一注入。
        if (self::$pageLayoutRegistered) {
            $base = [];
            $base[] = '<link rel="stylesheet" href="'.e(plugin_asset('PageBuilder', 'css/front/rich-text-responsive.css')).'">';
            $base[] = '<link rel="stylesheet" href="'.e(plugin_asset('PageBuilder', 'css/front/multi-row-images-responsive.css')).'">';
            $base[] = '<link rel="stylesheet" href="'.e(plugin_asset('PageBuilder', 'css/front/single-image-responsive.css')).'">';

            if ($designMode) {
                $base[] = '<link rel="stylesheet" href="'.e(plugin_asset('PageBuilder', 'css/front/design-mode.css')).'">';
            }

            if ($designMode || self::hasPluginModuleItem(self::$layoutItems)) {
                $base[] = '<script src="'.e(asset('vendor/swiper/swiper-bundle.min.js')).'"></script>';
                $base[] = '<link rel="stylesheet" href="'.e(asset('vendor/swiper/swiper-bundle.min.css')).'">';
            }

            if ($html !== '') {
                $base[] = $html;
            }

            $html = implode("\n", $base);
        }

        return $html;
    }

    /**
     * Module items registered by the builder render paths (single pages and
     * the legacy builder home), merged into the asset decision (#31).
     *
     * @var array<int, array>
     */
    private static array $pageModuleItems = [];

    /**
     * Render items of a single page orchestration layout (C 方案), registered
     * by PageController::renderPage() before the theme driver renders.
     *
     * @var array<int, array>
     */
    private static array $layoutItems = [];

    /**
     * Whether the current request renders a single page orchestration layout.
     *
     * @var bool
     */
    private static bool $pageLayoutRegistered = false;

    /**
     * Register the resolved items of a single page orchestration layout.
     *
     * @param  array  $items  ThemeLayoutResolver::pageItems() 形态
     * @return void
     */
    public static function registerPageLayoutItems(array $items): void
    {
        self::$layoutItems           = $items;
        self::$pageLayoutRegistered  = true;
    }

    /**
     * Test seam: reset the registered single page layout items.
     *
     * @param  array  $items
     * @param  bool   $registered
     * @return void
     */
    public static function setLayoutItemsForTest(array $items, bool $registered = true): void
    {
        self::$layoutItems          = $items;
        self::$pageLayoutRegistered = $registered;
    }

    /**
     * Whether any item is a plugin-origin module (needs the vendor assets the
     * module library expects, e.g. swiper for the slideshow block).
     *
     * @param  array  $items
     * @return bool
     */
    private static function hasPluginModuleItem(array $items): bool
    {
        foreach ($items as $item) {
            if (is_array($item) && ($item['origin'] ?? '') === 'plugin') {
                return true;
            }
        }

        return false;
    }

    /**
     * Register the processed modules of the page being rendered.
     *
     * Called by PageController::renderByBuilder() and HomeController's builder
     * home path before the view renders — the head hook fires during view
     * rendering, i.e. after registration.
     *
     * @param  array  $processedModules  code/content/module_id/name/view_path 形态
     * @return void
     */
    public static function registerModuleItems(array $processedModules): void
    {
        $items = [];
        foreach ($processedModules as $module) {
            if (! is_array($module)) {
                continue;
            }

            $items[] = [
                'code' => (string) ($module['code'] ?? ''),
                'data' => ['content' => $module['content'] ?? []],
            ];
        }

        self::$pageModuleItems = $items;
    }

    /**
     * Test seam: reset the registered module items.
     *
     * @param  array  $items
     * @return void
     */
    public static function setPageModuleItemsForTest(array $items): void
    {
        self::$pageModuleItems = $items;
    }

    /**
     * The asset tags, or '' when the page does not need them.
     *
     * Two independent groups, each opt-in:
     * - effects.css/js — the page carries valid effect values (or design mode);
     * - sections.css/js — the page renders a section-pack block (or design mode).
     *
     * @param  array  $items
     * @param  bool   $designMode
     * @return string
     */
    public static function htmlFor(array $items, bool $designMode): string
    {
        $tags = [];

        if ($designMode || self::hasEffectContent($items)) {
            $tags[] = '<link rel="stylesheet" href="'.e(plugin_asset('PageBuilder', 'css/front/effects.css')).'">'."\n"
                .'<script defer src="'.e(plugin_asset('PageBuilder', 'js/front/effects.js')).'"></script>';
        }

        if ($designMode || self::hasPackSection($items)) {
            $tags[] = '<link rel="stylesheet" href="'.e(plugin_asset('PageBuilder', 'css/front/sections.css')).'">'."\n"
                .'<script defer src="'.e(plugin_asset('PageBuilder', 'js/front/sections.js')).'"></script>';
        }

        return implode("\n", $tags);
    }
}
