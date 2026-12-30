<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Support;

use Illuminate\Support\Facades\Log;
use Plugin\PageBuilder\Services\DesignService;
use Plugin\PageBuilder\Support\SectionPack;

class ThemeLayoutResolver
{
    /**
     * Resolve the orchestration layout into renderable items.
     *
     * The items are the contract between the plugin and the theme driver
     * file: every item knows the blade view it has to be rendered with and
     * the data that view receives.
     *
     * - Order follows the stored layout.
     * - Hidden instances are skipped for visitors, but kept (flagged as
     *   hidden) in design mode so the designer can show and restore them.
     * - Instances of sections that the theme does not declare (anymore) are
     *   skipped instead of breaking the page.
     *
     * @param  string|null  $themeCode       Active theme code (defaults to system setting)
     * @param  string|null  $themesBasePath  Themes base dir (injectable for tests)
     * @param  bool|null    $designMode      Force the design mode (defaults to the request)
     * @param  string|null  $locale          Locale of the content (defaults to the request locale)
     * @return array
     */
    public static function items(
        ?string $themeCode = null,
        ?string $themesBasePath = null,
        ?bool $designMode = null,
        ?string $locale = null
    ): array {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        if ($themeCode === '') {
            return [];
        }

        $designMode = $designMode ?? (function_exists('pb_is_design_mode') && pb_is_design_mode());

        $sections = [];
        foreach (ThemeSectionRegistry::load($themeCode, $themesBasePath) as $section) {
            $sections[$section['code']] = $section;
        }

        $instances = ThemeLayoutStore::instances($themeCode, $themesBasePath);
        $items     = self::buildItems($instances, $sections, $themeCode, $designMode, $locale);

        // The stored layout references sections the theme does not declare
        // anymore (the theme renamed them). When *every* instance is broken
        // the home page would render empty — fall back to the default layout
        // so a theme update never blanks the storefront.
        if (! $items && self::allInstancesInvalid($instances, $sections)) {
            $defaults = ThemeLayoutStore::defaultInstances(ThemeSectionRegistry::load($themeCode, $themesBasePath));
            $items    = self::buildItems($defaults, $sections, $themeCode, $designMode, $locale);
        }

        return self::pinFirstSections($items, $sections);
    }

    /**
     * Resolve the orchestration layout of a single page into renderable items.
     *
     * Same contract as items(), but the section registry comes from the theme's
     * `setup/page-sections.php` (loaded for `$pageSlug`) and the layout comes
     * from the per-page layout store. Pages the theme does not declare resolve
     * to an empty list.
     *
     * @param  string       $pageSlug
     * @param  string|null  $themeCode
     * @param  string|null  $themesBasePath
     * @param  bool|null    $designMode
     * @param  string|null  $locale
     * @return array
     */
    public static function pageItems(
        string $pageSlug,
        ?string $themeCode = null,
        ?string $themesBasePath = null,
        ?bool $designMode = null,
        ?string $locale = null
    ): array {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        $pageSlug  = trim($pageSlug);
        if ($themeCode === '' || $pageSlug === '') {
            return [];
        }

        $designMode = $designMode ?? (function_exists('pb_is_design_mode') && pb_is_design_mode());

        $registry = ThemeSectionRegistry::loadForPage($themeCode, $pageSlug, $themesBasePath);
        if ($registry === []) {
            return [];
        }

        $sections = [];
        foreach ($registry as $section) {
            $sections[$section['code']] = $section;
        }

        $instances = ThemeLayoutStore::pageInstances($themeCode, $pageSlug, $themesBasePath);
        $items     = self::buildItems($instances, $sections, $themeCode, $designMode, $locale);

        // Every stored instance points at a section the theme no longer
        // declares — fall back to the default layout instead of a blank page.
        if (! $items && self::allInstancesInvalid($instances, $sections)) {
            $defaults = ThemeLayoutStore::defaultInstances($registry);
            $items    = self::buildItems($defaults, $sections, $themeCode, $designMode, $locale);
        }

        return self::pinFirstSections($items, $sections);
    }

    /**
     * Build the render items of a list of layout instances.
     *
     * @param  array         $instances
     * @param  array         $sections
     * @param  string        $themeCode
     * @param  bool          $designMode
     * @param  string|null   $locale
     * @return array
     */
    private static function buildItems(
        array $instances,
        array $sections,
        string $themeCode,
        bool $designMode,
        ?string $locale
    ): array {
        $items = [];

        foreach ($instances as $instance) {
            $item = self::resolveInstance($instance, $sections, $themeCode, $designMode, $locale);
            if ($item === null) {
                continue;
            }

            if (! $item['visible'] && ! $designMode) {
                continue;
            }

            $item['hidden'] = ! $item['visible'];
            $items[]         = $item;
        }

        return $items;
    }

    /**
     * Whether every stored instance points at a section the theme no longer
     * declares.
     *
     * Only then may the layout fall back to the default one — a layout the
     * admin emptied on purpose, or one where every section is hidden, has to
     * stay empty.
     *
     * @param  array  $instances
     * @param  array  $sections
     * @return bool
     */
    private static function allInstancesInvalid(array $instances, array $sections): bool
    {
        if ($instances === []) {
            return false;
        }

        foreach ($instances as $instance) {
            $origin = (string) ($instance['origin'] ?? 'theme');
            $code   = (string) ($instance['code'] ?? '');

            if ($origin === 'plugin') {
                return false;
            }

            if (isset($sections[$code])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Build a render item for a single layout instance.
     *
     * Used by the designer to preview an instance that is not stored yet
     * (right after it has been inserted into the layout).
     *
     * @param  array  $instance
     * @param  string|null  $themeCode
     * @param  string|null  $locale
     * @param  string|null  $pageSlug   When given, the section registry is loaded for that page
     * @return array|null
     */
    public static function buildItem(array $instance, ?string $themeCode = null, ?string $locale = null, ?string $pageSlug = null): ?array
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        if ($themeCode === '') {
            return null;
        }

        $pageSlug = trim((string) $pageSlug);
        $registry = $pageSlug !== ''
            ? ThemeSectionRegistry::loadForPage($themeCode, $pageSlug)
            : ThemeSectionRegistry::load($themeCode);

        $sections = [];
        foreach ($registry as $section) {
            $sections[$section['code']] = $section;
        }

        $item = self::resolveInstance($instance, $sections, $themeCode, true, $locale);
        if ($item === null) {
            return null;
        }

        $item['hidden'] = ! $item['visible'];

        return $item;
    }

    /**
     * Resolve a single layout instance.
     *
     * @return array|null
     */
    private static function resolveInstance(
        array $instance,
        array $sections,
        string $themeCode,
        bool $designMode = false,
        ?string $locale = null
    ): ?array {
        $code   = (string) ($instance['code'] ?? '');
        $origin = (string) ($instance['origin'] ?? 'theme');

        if ($origin === 'plugin') {
            return self::resolvePluginInstance($instance);
        }

        if (! isset($sections[$code])) {
            Log::warning("[PageBuilder] theme '{$themeCode}' layout references the unknown section '{$code}' — skipped");

            // Visitors never see it; the designer marks it as invalid so the
            // editor can drop the leftover instead of losing it silently.
            if (! $designMode) {
                return null;
            }

            return [
                'id'       => (string) $instance['id'],
                'code'     => $code,
                'origin'   => 'theme',
                'visible'  => (bool) $instance['visible'],
                'invalid'  => true,
                'editable' => false,
                'pinned'   => false,
                'title'    => (string) ($instance['name'] ?? $code),
                'name'     => (string) ($instance['name'] ?? ''),
                'view'     => '',
                'data'     => [
                    'instance' => $instance,
                    'content'  => $instance['content'],
                ],
            ];
        }

        $section = $sections[$code];
        $native  = (string) ($instance['id'] ?? '') === 'sec_'.$code;
        $content = is_array($instance['content'] ?? null) ? $instance['content'] : [];

        // 原生实例（id = sec_{code}）的内容解析不填 registry 默认值：留空字段
        // 由主题 partial 逐字段回落到主题设置面板的当前值。填默认值会把用户
        // 没碰过的字段也用主题 lang 文案接管掉，面板改动就被遮住了。
        // 副本（设计器插入）保持填默认值 —— 它们要渲染成独立完整区块。
        return [
            'id'         => (string) $instance['id'],
            'code'       => $code,
            'origin'     => 'theme',
            'visible'    => (bool) $instance['visible'],
            'invalid'    => false,
            'editable'   => self::isEditable($section),
            'pinned'     => ! empty($section['first']),
            'overridden' => $native && $content !== [],
            'title'      => (string) ($instance['name'] ?? $section['title']),
            'name'       => (string) ($instance['name'] ?? ''),
            'view'       => $section['view'],
            // 内容位置声明（主题在注册表里声明）：设计器据此告诉用户这个区块
            // 的内容在哪维护 —— 插件不替主题猜一个地址。
            'content_note' => (string) ($section['content_note'] ?? ''),
            'settings_url'  => (string) ($section['settings_url'] ?? ''),
            'data'       => [
                'instance' => $instance,
                'content'  => ThemeContentResolver::resolve($section, $content, $locale, null, ! $native),
            ],
        ];
    }

    /**
     * Whether the designer may edit the content of an instance.
     *
     * A theme section is editable when its registry declaration carries
     * fields — the builder edits exactly those declared fields. Sections
     * without fields (e.g. array-shaped content the v1 field vocabulary
     * cannot express) keep their content in the theme settings panel; their
     * pencil in the designer only explains where to edit.
     *
     * @param  array  $section
     * @return bool
     */
    private static function isEditable(array $section): bool
    {
        return ! empty($section['fields']);
    }

    /**
     * Resolve a plugin module instance (a module inserted into the theme layout).
     *
     * @return array
     */
    private static function resolvePluginInstance(array $instance): array
    {
        $code    = (string) $instance['code'];
        $content = is_array($instance['content'] ?? null) ? $instance['content'] : [];

        // The view path ends up in an @include() on every front end request —
        // it may only point into the plugin module library.
        $viewPath = ThemeLayoutStore::sanitizeViewPath($instance['view_path'] ?? '');

        $module = [
            'code'      => $code,
            'content'   => DesignService::getInstance()->handleModuleContent($code, $content),
            'module_id' => (string) $instance['id'],
            'name'      => (string) ($instance['name'] ?? ''),
            'view_path' => $viewPath,
        ];

        $view = 'PageBuilder::front.modules.'.$code;
        if ($module['view_path'] !== '') {
            $view = $module['view_path'];
        } elseif (SectionPack::has($code)) {
            // 成品区块（#31）：视图单一来源在插件 sections 命名空间。
            // view_path 缺失（存量数据/手工构造）时按 code 回落，不落空。
            $view = SectionPack::view($code);
        }

        return [
            'id'       => (string) $instance['id'],
            'code'     => $code,
            'origin'   => 'plugin',
            'visible'  => (bool) $instance['visible'],
            'invalid'  => false,
            'editable' => true,
            'pinned'   => false,
            'title'    => (string) ($instance['name'] ?? $code),
            'name'     => (string) ($instance['name'] ?? ''),
            'view'     => $view,
            'data'     => [
                'module'    => $module,
                'content'   => $module['content'],
                'module_id' => $module['module_id'],
            ],
        ];
    }

    /**
     * Keep sections that declare `first => true` at the top of the layout.
     *
     * @param  array  $items
     * @param  array  $sections
     * @return array
     */
    private static function pinFirstSections(array $items, array $sections): array
    {
        $pinned = [];
        $rest   = [];

        foreach ($items as $item) {
            $section = $item['origin'] === 'theme' ? ($sections[$item['code']] ?? null) : null;

            if ($section !== null && ! empty($section['first'])) {
                $pinned[] = $item;
            } else {
                $rest[] = $item;
            }
        }

        return array_merge($pinned, $rest);
    }
}
