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
use Throwable;

class ThemeSectionRegistry
{
    /**
     * Field types the editor knows how to render.
     *
     * v1: locale-text / locale-textarea / image / link / switch / number
     * v2: text (plain single line string) / list (repeatable rows)
     * v3: select (layout / style switch declared with options)
     * v4: entity (site data reference — products, categories, ... stored as
     *     an id array, resolved to entity rows by ThemeEntityProvider)
     *
     * @var array<int, string>
     */
    public const FIELD_TYPES = [
        'locale-text',
        'locale-textarea',
        'image',
        'link',
        'switch',
        'number',
        'text',
        'list',
        'select',
        'entity',
    ];

    /**
     * Entity types an `entity` field may reference. The whitelist mirrors the
     * entity types the official panel entity picker dialog supports.
     *
     * @var array<int, string>
     */
    public const ENTITY_TYPES = [
        'product',
        'category',
        'brand',
        'article',
        'article_category',
        'page',
    ];

    /**
     * Field types a list item may use.
     *
     * A list cannot nest another list — the editor has no row-in-row UI and
     * the theme partial would have to walk an unbounded tree.
     *
     * `entity` IS allowed inside a list row (vocabulary v5): the entity
     * editor is a shared component (`entity-field`), so a row gets the very
     * same picker UI as a top-level entity field.
     *
     * @var array<int, string>
     */
    public const LIST_ITEM_FIELD_TYPES = [
        'locale-text',
        'locale-textarea',
        'image',
        'link',
        'switch',
        'number',
        'text',
        'select',
        'entity',
    ];

    /**
     * Per request cache, keyed by theme code + themes base path.
     *
     * @var array<string, array>
     */
    private static array $cache = [];

    /**
     * Overrides the themes base dir. Used by tests to point the registry at
     * a fixture directory instead of the real themes folder.
     *
     * @var string|null
     */
    private static ?string $basePathOverride = null;

    /**
     * Override the themes base dir (tests only).
     *
     * @param  string|null  $path
     * @return void
     */
    public static function useBasePath(?string $path): void
    {
        self::$basePathOverride = $path;
        self::flush();
    }

    /**
     * Resolve the themes base dir.
     *
     * @param  string|null  $themesBasePath
     * @return string
     */
    public static function basePath(?string $themesBasePath = null): string
    {
        return $themesBasePath ?? (self::$basePathOverride ?? base_path('themes'));
    }

    /**
     * Load the section registry of a theme.
     *
     * A theme opts in by shipping `themes/{code}/setup/sections.php`, which
     * returns a list of section declarations. Broken entries are skipped and
     * logged — a malformed registry must never break the front page.
     *
     * @param  string|null  $themeCode       Active theme code (defaults to system setting)
     * @param  string|null  $themesBasePath  Themes base dir (injectable for tests)
     * @return array
     */
    public static function load(?string $themeCode = null, ?string $themesBasePath = null): array
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        if ($themeCode === '') {
            return [];
        }

        $basePath = self::basePath($themesBasePath);
        $cacheKey = $themeCode.'@'.$basePath;

        if (array_key_exists($cacheKey, self::$cache)) {
            return self::$cache[$cacheKey];
        }

        $file = $basePath.'/'.$themeCode.'/setup/sections.php';
        if (! is_file($file)) {
            return self::$cache[$cacheKey] = [];
        }

        try {
            $sections = require $file;
        } catch (Throwable $e) {
            self::report($themeCode, 'registry could not be loaded: '.$e->getMessage());

            return self::$cache[$cacheKey] = [];
        }

        if (! is_array($sections)) {
            self::report($themeCode, 'registry does not return an array');

            return self::$cache[$cacheKey] = [];
        }

        $normalized = [];
        foreach (array_values($sections) as $index => $section) {
            $item = self::normalizeSection($section, $index, $themeCode);
            if ($item !== null) {
                $normalized[] = $item;
            }
        }

        return self::$cache[$cacheKey] = $normalized;
    }

    /**
     * Whether a theme declares a section registry at all.
     *
     * @param  string|null  $themeCode
     * @param  string|null  $themesBasePath
     * @return bool
     */
    public static function exists(?string $themeCode = null, ?string $themesBasePath = null): bool
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        if ($themeCode === '') {
            return false;
        }

        $basePath = self::basePath($themesBasePath);

        return is_file($basePath.'/'.$themeCode.'/setup/sections.php');
    }

    /**
     * Load the per-page section registry of a theme.
     *
     * A theme opts a single page (e.g. `about`) into orchestration by shipping
     * `themes/{code}/setup/page-sections.php`, returning `[slug => [section...]]`
     * where every section declaration has the very same shape as the home page
     * registry (`setup/sections.php`). Pages that are not declared keep the
     * theme's own page view untouched.
     *
     * @param  string|null  $themeCode       Active theme code (defaults to system setting)
     * @param  string       $pageSlug        Page slug (inno_pages.slug / page route slug)
     * @param  string|null  $themesBasePath  Themes base dir (injectable for tests)
     * @return array
     */
    public static function loadForPage(?string $themeCode, string $pageSlug, ?string $themesBasePath = null): array
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));
        $pageSlug  = trim($pageSlug);
        if ($themeCode === '' || $pageSlug === '') {
            return [];
        }

        $basePath = self::basePath($themesBasePath);
        $cacheKey = $themeCode.'@'.$basePath.'#pages';

        if (! array_key_exists($cacheKey, self::$cache)) {
            self::$cache[$cacheKey] = self::loadPageMap($themeCode, $basePath);
        }

        return self::$cache[$cacheKey][$pageSlug] ?? [];
    }

    /**
     * Whether a theme declares at least one orchestratable section for a page.
     *
     * @param  string|null  $themeCode
     * @param  string       $pageSlug
     * @param  string|null  $themesBasePath
     * @return bool
     */
    public static function pageExists(?string $themeCode = null, string $pageSlug = '', ?string $themesBasePath = null): bool
    {
        return self::loadForPage($themeCode, $pageSlug, $themesBasePath) !== [];
    }

    /**
     * Read and normalize the whole `setup/page-sections.php` map of a theme.
     *
     * @param  string  $themeCode
     * @param  string  $basePath
     * @return array<string, array>
     */
    private static function loadPageMap(string $themeCode, string $basePath): array
    {
        $file = $basePath.'/'.$themeCode.'/setup/page-sections.php';
        if (! is_file($file)) {
            return [];
        }

        try {
            $pages = require $file;
        } catch (Throwable $e) {
            self::report($themeCode, 'page registry could not be loaded: '.$e->getMessage());

            return [];
        }

        if (! is_array($pages)) {
            self::report($themeCode, 'page registry does not return an array');

            return [];
        }

        $map = [];
        foreach ($pages as $slug => $sections) {
            $slug = trim((string) $slug);
            if ($slug === '' || ! is_array($sections)) {
                continue;
            }

            $normalized = [];
            foreach (array_values($sections) as $index => $section) {
                $item = self::normalizeSection($section, $index, $themeCode.'/'.$slug);
                if ($item !== null) {
                    $normalized[] = $item;
                }
            }

            if ($normalized !== []) {
                $map[$slug] = $normalized;
            }
        }

        return $map;
    }

    /**
     * Drop the per request cache (used by tests).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$cache = [];
    }

    /**
     * @param  mixed  $section
     * @return array|null
     */
    private static function normalizeSection(mixed $section, int $index, string $themeCode): ?array
    {
        if (! is_array($section)) {
            self::report($themeCode, "section #{$index} is not an array");

            return null;
        }

        $code = trim((string) ($section['code'] ?? ''));
        $view = trim((string) ($section['view'] ?? ''));

        if ($code === '') {
            self::report($themeCode, "section #{$index} has no code");

            return null;
        }

        if ($view === '') {
            self::report($themeCode, "section '{$code}' has no view");

            return null;
        }

        $presets = self::normalizePresets($section, $code, $themeCode);

        return [
            'code'      => $code,
            'title'     => (string) ($section['title'] ?? $code),
            'title_key' => (string) ($section['title_key'] ?? ''),
            'icon'      => (string) ($section['icon'] ?? ''),
            'view'      => $view,
            'first'     => (bool) ($section['first'] ?? false),
            'fields'    => self::normalizeFields($section['fields'] ?? [], $code, $themeCode),
            // v2.0.1+ 多成品预设：画板按 preset 展开多条目。单数 `preset`
            // （早期形态） 兜底成第一条，这里保留该键 = 第一条 content，
            // 老主题 / 老读取方零感知。
            'presets'   => $presets,
            'preset'    => $presets[0]['content'],
            // 内容位置声明（可选）：区块的内容在哪维护 + 那个地方的地址。
            // 没有声明的区块，设计器里不给跳转按钮 —— 插件不替主题猜。
            'content_note' => trim((string) ($section['content_note'] ?? '')),
            'settings_url' => ThemeContentLocation::resolveUrl($section['settings_url'] ?? null),
        ];
    }

    /**
     * @param  mixed  $fields
     * @return array
     */
    private static function normalizeFields(mixed $fields, string $code, string $themeCode): array
    {
        if (! is_array($fields)) {
            return [];
        }

        $normalized = [];
        foreach ($fields as $field) {
            if (! is_array($field)) {
                self::report($themeCode, "section '{$code}' has a field that is not an array");

                continue;
            }

            $item = self::normalizeField($field, $code, $themeCode);
            if ($item !== null) {
                $normalized[] = $item;
            }
        }

        return $normalized;
    }

    /**
     * Normalize one field declaration.
     *
     * @param  array  $field
     * @return array|null
     */
    private static function normalizeField(array $field, string $code, string $themeCode): ?array
    {
        $name = trim((string) ($field['name'] ?? ''));
        $type = trim((string) ($field['type'] ?? ''));

        if ($name === '' || $type === '') {
            self::report($themeCode, "section '{$code}' has a field without name or type");

            return null;
        }

        if (! in_array($type, self::FIELD_TYPES, true)) {
            self::report($themeCode, "section '{$code}' field '{$name}' has unknown type '{$type}'");

            return null;
        }

        $normalized = [
            'name'        => $name,
            'type'        => $type,
            'label'       => (string) ($field['label'] ?? $name),
            'label_key'   => (string) ($field['label_key'] ?? ''),
            'description' => (string) ($field['description'] ?? ''),
            'default'     => $field['default'] ?? null,
            // 原文案参考（{locale: text}）：设计器里字段为空时以占位符显示
            // 当前实际生效的文案。主题在 sections.php 里自行计算。
            'reference'   => is_array($field['reference'] ?? null) ? $field['reference'] : null,
            'options'     => self::normalizeOptions($field['options'] ?? null, self::isEffectField($name)),
        ];

        if ($type === 'list') {
            $itemFields = self::normalizeItemFields($field['item_fields'] ?? [], $code, $name, $themeCode);

            // 没有可用子字段的列表渲染不出任何东西 —— 整条字段丢掉，
            // 让主题在注册表里看到日志而不是前台一条空白。
            if ($itemFields === []) {
                self::report($themeCode, "section '{$code}' list field '{$name}' has no usable item field");

                return null;
            }

            $min = max(0, (int) ($field['min'] ?? 0));
            $max = max(0, (int) ($field['max'] ?? 0));

            $normalized['item_fields'] = $itemFields;
            $normalized['min']         = $min;
            // max = 0 表示不限条数；给了上限就必须不小于下限。
            $normalized['max']         = ($max > 0 && $max < $min) ? $min : $max;
        }

        // 没有可用选项的 select 渲染不出任何下拉项 —— 整条字段丢掉，
        // 让主题在注册表里看到日志而不是设计器里一个空下拉。
        if ($type === 'select' && $normalized['options'] === []) {
            self::report($themeCode, "section '{$code}' select field '{$name}' has no usable options");

            return null;
        }

        // entity（词表 v4）：站点数据引用。entity_type 必须在白名单里 ——
        // 不知道选什么实体就渲染不出选择器，整条丢弃；default 不收（ID 是
        // 站点数据，跨环境脆弱，预填会指到不存在的实体）。
        if ($type === 'entity') {
            $entityType = trim((string) ($field['entity_type'] ?? ''));
            if (! in_array($entityType, self::ENTITY_TYPES, true)) {
                self::report($themeCode, "section '{$code}' entity field '{$name}' has unknown entity type '{$entityType}'");

                return null;
            }

            $normalized['default']     = null;
            $normalized['entity_type'] = $entityType;
            $normalized['multiple']    = (bool) ($field['multiple'] ?? true);
        }

        return $normalized;
    }

    /**
     * Normalize the options of a select field.
     *
     * An option without a value cannot be stored or matched later — drop it.
     * The label falls back to the value itself.
     *
     * 效果档位字段例外：空 value 的首项是「无」= 不挂效果的显式表达
     * （插件成品区块的 effectOptions() 声明它，文档 §10.6 也这么写）。
     * 把它丢了，设计器下拉里就没有「无」可选 —— 管理员只能靠清空按钮凑合。
     *
     * @param  mixed  $options
     * @param  bool   $keepEmpty  是否保留第一个空 value 选项
     * @return array
     */
    private static function normalizeOptions(mixed $options, bool $keepEmpty = false): array
    {
        if (! is_array($options)) {
            return [];
        }

        $normalized = [];
        $keptEmpty  = false;

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }

            $value = trim((string) ($option['value'] ?? ''));

            if ($value === '') {
                // 只留第一个空 value 选项 —— 多余的空项仍是脏数据。
                if (! $keepEmpty || $keptEmpty) {
                    continue;
                }

                $keptEmpty = true;
            }

            $normalized[] = [
                'value'     => $value,
                'label'     => (string) ($option['label'] ?? $value),
                'label_key' => (string) ($option['label_key'] ?? ''),
            ];
        }

        return $normalized;
    }

    /**
     * Whether the field is an effect tier field (reveal / hover / countup / parallax).
     *
     * 效果档位字段认契约（字段名在效果目录白名单里），不认主题码 ——
     * 任何声明了这些字段的注册表都按同一套规则处理。
     *
     * @param  string  $name
     * @return bool
     */
    private static function isEffectField(string $name): bool
    {
        return array_key_exists($name, ThemeEffectCatalog::FIELDS);
    }

    /**
     * Normalize the presets of a section.
     *
     * `presets` (v2.0.1+) is a list of named, pre-filled contents — the
     * designer palette shows one finished entry per preset. The legacy
     * singular `preset` (早期形态) falls back to one anonymous
     * preset, so old themes keep working untouched. The output always has
     * at least one entry; the `preset` key mirrors the first content.
     *
     * @param  mixed  $section
     * @return array
     */
    private static function normalizePresets(mixed $section, string $code, string $themeCode): array
    {
        $presets = [];

        if (is_array($section['presets'] ?? null)) {
            foreach (array_values($section['presets']) as $index => $preset) {
                if (! is_array($preset)) {
                    self::report($themeCode, "section '{$code}' preset #{$index} is not an array");

                    continue;
                }

                $presets[] = [
                    'title'     => trim((string) ($preset['title'] ?? '')),
                    'title_key' => trim((string) ($preset['title_key'] ?? '')),
                    'content'   => is_array($preset['content'] ?? null) ? $preset['content'] : [],
                ];
            }
        }

        if ($presets === []) {
            // 兼容 v2.0.0 起的单数 preset：兜底成一个匿名预设（画板标题回落区块标题）。
            $presets[] = [
                'title'     => '',
                'title_key' => '',
                'content'   => is_array($section['preset'] ?? null) ? $section['preset'] : [],
            ];
        }

        return $presets;
    }

    /**
     * Normalize the sub fields of a list field.
     *
     * @param  mixed  $itemFields
     * @return array
     */
    private static function normalizeItemFields(mixed $itemFields, string $code, string $name, string $themeCode): array
    {
        if (! is_array($itemFields)) {
            return [];
        }

        $normalized = [];
        foreach ($itemFields as $itemField) {
            if (! is_array($itemField)) {
                self::report($themeCode, "section '{$code}' list field '{$name}' has an item field that is not an array");

                continue;
            }

            $itemName = trim((string) ($itemField['name'] ?? ''));
            $itemType = trim((string) ($itemField['type'] ?? ''));

            if ($itemName === '' || $itemType === '') {
                self::report($themeCode, "section '{$code}' list field '{$name}' has an item field without name or type");

                continue;
            }

            if (! in_array($itemType, self::LIST_ITEM_FIELD_TYPES, true)) {
                self::report($themeCode, "section '{$code}' list field '{$name}' item field '{$itemName}' has unknown type '{$itemType}'");

                continue;
            }

            $options = self::normalizeOptions($itemField['options'] ?? null, self::isEffectField($itemName));

            // 没有可用选项的 select 渲染不出任何下拉项 —— 子字段同样丢掉，
            // 让主题在注册表里看到日志而不是行里一个空下拉。
            if ($itemType === 'select' && $options === []) {
                self::report($themeCode, "section '{$code}' list field '{$name}' item field '{$itemName}' has no usable options");

                continue;
            }

            $item = [
                'name'        => $itemName,
                'type'        => $itemType,
                'label'       => (string) ($itemField['label'] ?? $itemName),
                'label_key'   => (string) ($itemField['label_key'] ?? ''),
                'description' => (string) ($itemField['description'] ?? ''),
                'default'     => $itemField['default'] ?? null,
                'reference'   => is_array($itemField['reference'] ?? null) ? $itemField['reference'] : null,
                'options'     => $options,
            ];

            // entity 子字段（词表 v5）：与顶层字段同一套规则 —— entity_type
            // 必须在白名单里（不知道选什么实体就渲染不出选择器，丢掉该子字段），
            // default 不收（ID 是站点数据，跨环境脆弱）。
            if ($itemType === 'entity') {
                $entityType = trim((string) ($itemField['entity_type'] ?? ''));
                if (! in_array($entityType, self::ENTITY_TYPES, true)) {
                    self::report($themeCode, "section '{$code}' list field '{$name}' item field '{$itemName}' has unknown entity type '{$entityType}'");

                    continue;
                }

                $item['default']     = null;
                $item['entity_type'] = $entityType;
                $item['multiple']    = (bool) ($itemField['multiple'] ?? true);
            }

            $normalized[] = $item;
        }

        return $normalized;
    }

    /**
     * @return void
     */
    private static function report(string $themeCode, string $message): void
    {
        Log::warning("[PageBuilder] theme '{$themeCode}' section registry: {$message}");
    }
}
