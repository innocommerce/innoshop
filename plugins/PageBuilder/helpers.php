<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */
if (! function_exists('pb_get_bootstrap_columns')) {
    /**
     * Get Bootstrap column classes
     *
     * @param  int  $columns  Number of columns
     * @return string
     */
    function pb_get_bootstrap_columns(int $columns): string
    {
        switch ($columns) {
            case 3:
                return 'col-6 col-md-6 col-lg-4';
            case 4:
                return 'col-6 col-md-4 col-lg-3';
            case 6:
                return 'col-4 col-md-3 col-lg-2';
            default:
                return 'col-6 col-md-4 col-lg-3';
        }
    }
}

if (! function_exists('pb_theme_sections')) {
    /**
     * Get the section registry of a theme.
     *
     * A theme opts in by shipping `themes/{code}/setup/sections.php`.
     *
     * @param  string|null  $themeCode
     * @return array
     */
    function pb_theme_sections(?string $themeCode = null): array
    {
        return \Plugin\PageBuilder\Support\ThemeSectionRegistry::load($themeCode);
    }
}

if (! function_exists('pb_theme_layout')) {
    /**
     * Get the orchestration layout of a theme.
     *
     * The layout is the ordered list of section instances the front page has
     * to render. Without stored data it falls back to the default layout:
     * one visible instance per registered section, in registry order.
     *
     * @param  string|null  $themeCode
     * @return array
     */
    function pb_theme_layout(?string $themeCode = null): array
    {
        return \Plugin\PageBuilder\Support\ThemeLayoutStore::instances($themeCode);
    }
}

if (! function_exists('pb_theme_layout_items')) {
    /**
     * Get the renderable items of the theme layout.
     *
     * Every item carries the blade view it has to be rendered with and the
     * data that view receives — this is the contract the theme driver file
     * and the designer canvas use.
     *
     * @param  string|null  $themeCode
     * @return array
     */
    function pb_theme_layout_items(?string $themeCode = null): array
    {
        return \Plugin\PageBuilder\Support\ThemeLayoutResolver::items($themeCode);
    }
}

if (! function_exists('pb_theme_layout_emptied')) {
    /**
     * Whether the orchestration layout was explicitly emptied.
     *
     * Three states have to stay distinguishable — the theme driver file
     * cannot tell them apart from the layout list alone:
     *
     * - never orchestrated → the default layout applies (every registered
     *   section, visible, in registry order);
     * - explicitly emptied → the admin deleted every section on purpose, so
     *   the home page really renders empty;
     * - orchestrated → the stored instances apply.
     *
     * Without this distinction an emptied layout falls back to the default
     * sections and "delete all sections" silently does nothing.
     *
     * @param  string|null  $themeCode
     * @return bool
     */
    function pb_theme_layout_emptied(?string $themeCode = null): bool
    {
        return \Plugin\PageBuilder\Support\ThemeLayoutStore::isEmptied($themeCode);
    }
}

if (! function_exists('pb_page_sections')) {
    /**
     * Get the per-page section registry of a theme.
     *
     * A theme opts a single page into orchestration by shipping
     * `themes/{code}/setup/page-sections.php` returning `[slug => [section...]]`.
     *
     * @param  string       $pageSlug
     * @param  string|null  $themeCode
     * @return array
     */
    function pb_page_sections(string $pageSlug, ?string $themeCode = null): array
    {
        return \Plugin\PageBuilder\Support\ThemeSectionRegistry::loadForPage($themeCode, $pageSlug);
    }
}

if (! function_exists('pb_page_layout')) {
    /**
     * Get the orchestration layout of a single page of a theme.
     *
     * @param  string       $pageSlug
     * @param  string|null  $themeCode
     * @return array
     */
    function pb_page_layout(string $pageSlug, ?string $themeCode = null): array
    {
        return \Plugin\PageBuilder\Support\ThemeLayoutStore::pageInstances($themeCode, $pageSlug);
    }
}

if (! function_exists('pb_page_layout_items')) {
    /**
     * Get the renderable items of a single page layout.
     *
     * @param  string       $pageSlug
     * @param  string|null  $themeCode
     * @return array
     */
    function pb_page_layout_items(string $pageSlug, ?string $themeCode = null): array
    {
        return \Plugin\PageBuilder\Support\ThemeLayoutResolver::pageItems($pageSlug, $themeCode);
    }
}

if (! function_exists('pb_page_layout_emptied')) {
    /**
     * Whether the orchestration layout of a single page was explicitly emptied.
     *
     * @param  string       $pageSlug
     * @param  string|null  $themeCode
     * @return bool
     */
    function pb_page_layout_emptied(string $pageSlug, ?string $themeCode = null): bool
    {
        return \Plugin\PageBuilder\Support\ThemeLayoutStore::isPageEmptied($themeCode, $pageSlug);
    }
}

if (! function_exists('pb_page_has_sections')) {
    /**
     * Whether a theme declares orchestration sections for a page.
     *
     * @param  string       $pageSlug
     * @param  string|null  $themeCode
     * @return bool
     */
    function pb_page_has_sections(string $pageSlug, ?string $themeCode = null): bool
    {
        return \Plugin\PageBuilder\Support\ThemeSectionRegistry::pageExists($themeCode, $pageSlug);
    }
}

if (! function_exists('pb_module_view_path')) {
    /**
     * Resolve the blade view of a module.
     *
     * A module may carry its own `view_path`; without it the view is looked
     * up in the plugin module library.
     *
     * @param  array  $module
     * @return string
     */
    function pb_module_view_path(array $module): string
    {
        $viewPath = trim((string) ($module['view_path'] ?? ''));
        if ($viewPath !== '') {
            return $viewPath;
        }

        // 成品区块（#31）：视图单一来源在插件 sections 命名空间，
        // view_path 缺失（存量数据）时按 code 回落。
        $code = (string) ($module['code'] ?? '');
        if ($code !== '' && \Plugin\PageBuilder\Support\SectionPack::has($code)) {
            return \Plugin\PageBuilder\Support\SectionPack::view($code);
        }

        return 'PageBuilder::front.modules.'.($module['code'] ?? '');
    }
}

if (! function_exists('pb_is_design_mode')) {
    /**
     * Whether the current request is a designer preview request.
     *
     * The designer renders the page inside an iframe with `?design=1`. That
     * request always has to be answered by the builder, otherwise the module
     * library could not be dragged onto the preview canvas.
     *
     * The request must additionally carry an authenticated backend admin
     * session. Without that gate anybody (and every crawler) could append
     * `?design=1` to a public URL and receive the designer canvas: a
     * self-canonical duplicate of the home page, and — on content pages —
     * a page whose body is replaced by the "no module data" placeholder.
     *
     * @return bool
     */
    function pb_is_design_mode(): bool
    {
        if (! request()->get('design')) {
            return false;
        }

        return auth('admin')->check();
    }
}

if (! function_exists('pb_design_robots_meta')) {
    /**
     * The robots meta tag for designer preview requests.
     *
     * The canvas is a duplicate of the page it previews — it must never be
     * indexed. Empty string outside the design mode, so the front end stays
     * byte-identical for regular visitors.
     *
     * @return string
     */
    function pb_design_robots_meta(): string
    {
        if (! pb_is_design_mode()) {
            return '';
        }

        return '<meta name="robots" content="noindex,nofollow">';
    }
}

if (! function_exists('pb_theme_content_width_class')) {
    /**
     * 主题自己声明的「内容宽度」容器类。
     *
     * 模块宽度里的「主题宽度」用它 —— 宽度和左右留白都与主题区块完全一致，
     * 模块和主题自己的区块才能对齐（主题 1440px 内容宽度时尤其明显）。
     *
     * 主题通过 filter 钩子声明，一行即可：
     *   listen_hook_filter('page_builder.content_width_class', function () {
     *       return 'lh-container';   // 主题自己的内容容器类
     *   });
     *
     * 主题没有声明 → 回落框架默认的 .container（与「窄屏」同宽）。
     *
     * @return string
     */
    function pb_theme_content_width_class(): string
    {
        $class = '';

        try {
            if (function_exists('fire_hook_filter')) {
                $result = fire_hook_filter('page_builder.content_width_class', '');
                $class  = is_string($result) ? trim($result) : '';
            }
        } catch (\Throwable $e) {
            $class = '';
        }

        return $class !== '' ? $class : 'container';
    }
}

if (! function_exists('pb_pack_section')) {
    /**
     * 成品区块包一行注册（区块包 v2）。
     *
     * 主题的 setup/sections.php 里：
     *     'sections' => [
     *         pb_pack_section('pb-trust-badges'),
     *         pb_pack_section('pb-testimonials'),
     *     ],
     *
     * 字段声明与成品预填归插件侧（Support/SectionPack），主题零重复劳动；
     * 主题想改标签或预填内容就传 overrides：
     *     pb_pack_section('pb-cta-band', ['title' => __('theme.cta')])
     *
     * 未知 code 返回空数组（注册表会跳过并记日志，不静默错渲）。
     *
     * @param  string  $code
     * @param  array   $overrides
     * @return array
     */
    function pb_pack_section(string $code, array $overrides = []): array
    {
        return \Plugin\PageBuilder\Support\SectionPack::section($code, $overrides);
    }
}

if (! function_exists('pb_effect_attrs')) {
    /**
     * 效果档位钩子：把主题声明的效果字段值转成容器上的 `data-pb-*` 属性串。
     *
     * 主题 partial 在 section 根元素上回显一次即可：
     *   <section class="hero" {!! pb_effect_attrs($content) !!}>
     *
     * 值校验走效果目录白名单（ThemeEffectCatalog）——不声明效果字段、空值、
     * 脏值都返回空串，存量主题前台零影响。
     *
     * @param  array  $content  区块解析后的内容（partial 拿到的 $content）
     * @return string  形如 ' data-pb-reveal="up" data-pb-hover="lift"'，可为空串
     */
    function pb_effect_attrs(array $content): string
    {
        $html = '';

        foreach (\Plugin\PageBuilder\Support\ThemeEffectCatalog::attributes($content) as $field => $value) {
            $html .= ' data-pb-'.$field.'="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'"';
        }

        return $html;
    }
}

if (! function_exists('pb_content_link')) {
    /**
     * 编排链接取值器：link 字段值 → ['url' => 地址, 'new_window' => bool]。
     *
     * 设计器 link-selector 产出的链接对象是 `{type, value, new_window, text?}`，
     * **URL 存在 value 里**（`link` 键恒为空串）。主题区块拿链接必须过这里，
     * 不能直接读 `$link['link']`（恒空 → 按钮永远 `href="#"`）。
     *
     * 实体型链接（product / category / page…）由核心 Link 服务解析，插件不拼 URL；
     * 解析不出（实体下架 / 非法 type）就回落 $fallback，不抛异常。
     *
     * @param  mixed   $link     链接字段值
     * @param  string  $fallback 回落地址
     * @return array{url: string, new_window: bool}
     */
    function pb_content_link(mixed $link, string $fallback = ''): array
    {
        return \Plugin\PageBuilder\Support\ThemeLinkResolver::resolve($link, $fallback);
    }
}

if (! function_exists('pb_get_width_class')) {
    /**
     * Get width class name
     *
     * @param  string|null  $width  Width value
     * @return string
     */
    function pb_get_width_class(?string $width = 'wide'): string
    {
        switch ($width) {
            case 'full':
                return 'swiper-fullscreen';
            case 'wide':
                return 'container-fluid';
            case 'theme':
                return pb_theme_content_width_class();
            case 'narrow':
                return 'container';
            default:
                return 'container';
        }
    }
}
