<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Support;

use InnoShop\Common\Repositories\SettingRepo;

class ThemeLayoutStore
{
    /**
     * Plugin setting that holds the orchestration layout of every theme.
     */
    public const SETTING_KEY = 'theme_layouts';

    /**
     * The only namespace a module view path may point into.
     */
    public const MODULE_VIEW_PREFIX = 'PageBuilder::front.modules.';

    /**
     * The namespaces a module view path may point into (#31).
     *
     * front.modules. 是经典模块视图；front.sections. 是成品区块包的视图命名
     * 空间（#31 起成品区块走通用模块库，视图单一来源在插件 sections 目录，
     * 不复制一份到 modules）。两者都是**插件自有**命名空间——外部/主题命名
     * 空间照旧拒绝，@include 的安全边界不变。
     */
    public const MODULE_VIEW_PREFIXES = [
        'PageBuilder::front.modules.',
        'PageBuilder::front.sections.',
    ];

    /**
     * Get the orchestration instances of a theme.
     *
     * Without stored data the layout is the default one: one visible instance
     * per registered section, in registry order.
     *
     * @param  string|null  $themeCode       Active theme code (defaults to system setting)
     * @param  string|null  $themesBasePath  Themes base dir (injectable for tests)
     * @return array
     */
    public static function instances(?string $themeCode = null, ?string $themesBasePath = null): array
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        if ($themeCode === '') {
            return [];
        }

        $stored = self::storedInstances($themeCode);
        if ($stored !== null) {
            return $stored;
        }

        return self::defaultInstances(ThemeSectionRegistry::load($themeCode, $themesBasePath));
    }

    /**
     * Default layout: one visible instance per registered section.
     *
     * @param  array  $sections
     * @return array
     */
    public static function defaultInstances(array $sections): array
    {
        $instances = [];

        foreach ($sections as $section) {
            $code = trim((string) ($section['code'] ?? ''));
            if ($code === '') {
                continue;
            }

            $instances[] = [
                'id'      => 'sec_'.$code,
                'code'    => $code,
                'origin'  => 'theme',
                'visible' => true,
                'content' => [],
            ];
        }

        return $instances;
    }

    /**
     * Stored instances of a theme.
     *
     * Returns null when the theme has no layout yet (the caller falls back to
     * the default layout). An explicitly emptied layout stays empty.
     *
     * @param  string  $themeCode
     * @return array|null
     */
    public static function storedInstances(string $themeCode): ?array
    {
        $layouts = plugin_setting('page_builder', self::SETTING_KEY);
        if (! is_array($layouts) || ! array_key_exists($themeCode, $layouts)) {
            return null;
        }

        $layout = $layouts[$themeCode];
        if (! is_array($layout)) {
            return null;
        }

        // Structured layout: `['instances' => [...], 'pages' => [slug => ...]]`.
        // A layout that only holds per-page layouts has never saved the home
        // page — return null so the home page keeps its default layout.
        if (array_key_exists('instances', $layout)) {
            $instances = $layout['instances'];
        } elseif (array_key_exists('pages', $layout)) {
            return null;
        } else {
            // Legacy format (v2.0.x): the theme entry itself is the list.
            $instances = $layout;
        }

        if (! is_array($instances)) {
            return null;
        }

        return self::normalizeInstances($instances);
    }

    /**
     * Get the orchestration instances of a single page of a theme.
     *
     * Without stored data the layout is the default one: one visible instance
     * per section declared in `setup/page-sections.php` for that slug.
     *
     * @param  string|null  $themeCode
     * @param  string       $pageSlug
     * @param  string|null  $themesBasePath
     * @return array
     */
    public static function pageInstances(?string $themeCode = null, string $pageSlug = '', ?string $themesBasePath = null): array
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        $pageSlug  = trim($pageSlug);
        if ($themeCode === '' || $pageSlug === '') {
            return [];
        }

        $stored = self::storedPageInstances($themeCode, $pageSlug);
        if ($stored !== null) {
            return $stored;
        }

        return self::defaultInstances(ThemeSectionRegistry::loadForPage($themeCode, $pageSlug, $themesBasePath));
    }

    /**
     * Stored instances of a single page of a theme (null = never saved).
     *
     * @param  string  $themeCode
     * @param  string  $pageSlug
     * @return array|null
     */
    public static function storedPageInstances(string $themeCode, string $pageSlug): ?array
    {
        $layouts = plugin_setting('page_builder', self::SETTING_KEY);
        if (! is_array($layouts) || ! array_key_exists($themeCode, $layouts)) {
            return null;
        }

        $layout = $layouts[$themeCode];
        if (! is_array($layout) || ! is_array($layout['pages'] ?? null)
            || ! array_key_exists($pageSlug, $layout['pages'])) {
            return null;
        }

        $page = $layout['pages'][$pageSlug];
        if (! is_array($page)) {
            return null;
        }

        $instances = array_key_exists('instances', $page) ? $page['instances'] : $page;
        if (! is_array($instances)) {
            return null;
        }

        return self::normalizeInstances($instances);
    }

    /**
     * Persist the layout of a theme. Layouts are isolated per theme code.
     *
     * @param  string  $themeCode
     * @param  array  $instances
     * @return void
     */
    public static function save(string $themeCode, array $instances): void
    {
        $themeCode = trim($themeCode);
        if ($themeCode === '') {
            return;
        }

        $layouts = plugin_setting('page_builder', self::SETTING_KEY);
        if (! is_array($layouts)) {
            $layouts = [];
        }

        $entry = ['instances' => self::normalizeInstances($instances)];

        // Keep the per-page layouts of the same theme untouched.
        $existing = $layouts[$themeCode] ?? null;
        if (is_array($existing) && is_array($existing['pages'] ?? null) && $existing['pages'] !== []) {
            $entry['pages'] = $existing['pages'];
        }

        $layouts[$themeCode] = $entry;

        SettingRepo::getInstance()->updatePluginValue('page_builder', self::SETTING_KEY, $layouts);
    }

    /**
     * Persist the layout of a single page of a theme.
     *
     * Keeps the home layout (and every other page layout) of the same theme
     * untouched. Layouts are isolated per theme code and per page slug.
     *
     * @param  string  $themeCode
     * @param  string  $pageSlug
     * @param  array   $instances
     * @return void
     */
    public static function savePage(string $themeCode, string $pageSlug, array $instances): void
    {
        $themeCode = trim($themeCode);
        $pageSlug  = trim($pageSlug);
        if ($themeCode === '' || $pageSlug === '') {
            return;
        }

        $layouts = plugin_setting('page_builder', self::SETTING_KEY);
        if (! is_array($layouts)) {
            $layouts = [];
        }

        $hasEntry = array_key_exists($themeCode, $layouts) && is_array($layouts[$themeCode]);
        $entry    = $hasEntry ? $layouts[$themeCode] : [];

        // Legacy format: the theme entry itself was the home instance list.
        if ($hasEntry && ! array_key_exists('instances', $entry) && ! array_key_exists('pages', $entry)) {
            $entry = ['instances' => $entry];
        }

        if (! is_array($entry['pages'] ?? null)) {
            $entry['pages'] = [];
        }

        $entry['pages'][$pageSlug] = ['instances' => self::normalizeInstances($instances)];
        $layouts[$themeCode]       = $entry;

        SettingRepo::getInstance()->updatePluginValue('page_builder', self::SETTING_KEY, $layouts);
    }

    /**
     * Whether the orchestration layout of a theme was explicitly emptied.
     *
     * "Never orchestrated" and "orchestrated but empty" are different states:
     * the first falls back to the default layout, the second means the admin
     * deleted every section on purpose and the home page has to stay empty.
     *
     * @param  string|null  $themeCode
     * @return bool
     */
    public static function isEmptied(?string $themeCode = null): bool
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        if ($themeCode === '') {
            return false;
        }

        return self::storedInstances($themeCode) === [];
    }

    /**
     * Whether the layout of a single page was explicitly emptied.
     *
     * @param  string|null  $themeCode
     * @param  string       $pageSlug
     * @return bool
     */
    public static function isPageEmptied(?string $themeCode = null, string $pageSlug = ''): bool
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        $pageSlug  = trim($pageSlug);
        if ($themeCode === '' || $pageSlug === '') {
            return false;
        }

        return self::storedPageInstances($themeCode, $pageSlug) === [];
    }

    /**
     * Restrict a module view path to the plugin module library.
     *
     * A module may carry its own `view_path` so that a custom module view
     * can replace the library default. It must never point anywhere else:
     * the stored layout ends up in an `@include()` on every front end
     * request, so an unrestricted path would let a panel user render
     * arbitrary blade views (and their data) on the storefront.
     *
     * @param  mixed  $viewPath
     * @return string
     */
    public static function sanitizeViewPath(mixed $viewPath): string
    {
        $viewPath = trim((string) $viewPath);
        if ($viewPath === '') {
            return '';
        }

        foreach (self::MODULE_VIEW_PREFIXES as $prefix) {
            if (! str_starts_with($viewPath, $prefix)) {
                continue;
            }

            $suffix = substr($viewPath, strlen($prefix));
            if ($suffix === '' || ! preg_match('/^[A-Za-z0-9_\-]+$/', $suffix)) {
                return '';
            }

            return $viewPath;
        }

        return '';
    }

    /**
     * Normalize stored instances, dropping structurally broken entries.
     *
     * Instances of sections that no longer exist (the theme renamed them) are
     * kept on purpose — the front end skips them and the designer marks them
     * as invalid instead of losing the user's arrangement.
     *
     * @param  array  $instances
     * @return array
     */
    public static function normalizeInstances(array $instances): array
    {
        $normalized = [];

        foreach ($instances as $instance) {
            if (! is_array($instance)) {
                continue;
            }

            $code = trim((string) ($instance['code'] ?? ''));
            if ($code === '') {
                continue;
            }

            $origin = (string) ($instance['origin'] ?? 'theme');
            if (! in_array($origin, ['theme', 'plugin'], true)) {
                $origin = 'theme';
            }

            $normalized[] = [
                'id'        => (string) ($instance['id'] ?? ('sec_'.$code.'_'.count($normalized))),
                'code'      => $code,
                'origin'    => $origin,
                'visible'   => (bool) ($instance['visible'] ?? true),
                'content'   => is_array($instance['content'] ?? null) ? $instance['content'] : [],
                'name'      => (string) ($instance['name'] ?? ''),
                'view_path' => self::sanitizeViewPath($instance['view_path'] ?? ''),
            ];
        }

        return $normalized;
    }
}
