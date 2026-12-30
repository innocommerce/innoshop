<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Support;

/**
 * Normalizes the content of an orchestration instance for rendering.
 *
 * The designer stores the raw content (multilingual maps for text fields,
 * link objects, ...) inside the layout JSON. The theme partials need plain
 * values, so every field declared in the section registry is normalized
 * here, right before the partial is rendered.
 *
 * - locale-text / locale-textarea: the value of the current locale, with the
 *   fallback chain current locale -> front locale -> any non-empty value.
 * - image: the image path (a multilingual map is resolved like a text field).
 * - link: the link object, its multilingual name is resolved like a text field.
 * - switch: a boolean.
 * - number: an int / float.
 * - text: a plain string (language independent — icon classes, slugs, ...).
 * - select: a string that must be one of the declared options; anything else
 *   resolves to '' — the "fall back to the theme panel / lang" signal.
 * - entity: an array of entity ids, resolved into normalized entity rows
 *   ({id, name, image, url, code}) through ThemeEntityProvider; anything
 *   that is not a plain id array resolves to [] (the partial falls back to
 *   its own static default).
 * - list: an array of rows; every row is cast with its own item field types.
 *
 * An empty content stays empty on purpose: that is the signal for the theme
 * partial to fetch its own data (the theme settings panel stays the source
 * of truth for the sections the theme ships itself).
 */
class ThemeContentResolver
{
    /**
     * Normalize the content of an instance against its section declaration.
     *
     * @param  array  $section        Section declaration (registry entry)
     * @param  array  $content        Raw content stored in the layout
     * @param  string|null  $locale         Current locale (defaults to the request locale)
     * @param  string|null  $fallbackLocale Front locale (defaults to the front locale)
     * @param  bool  $fillDefaults   Whether unfilled fields fall back to the
     *                               registry default. Inserted copies pass
     *                               true (they render as standalone sections);
     *                               native instances pass false — their
     *                               partials fall back per field to the theme
     *                               settings panel, so an unfilled field must
     *                               resolve to empty instead of the registry
     *                               default (filling it would shadow the panel
     *                               value with the shipped lang copy).
     * @return array
     */
    public static function resolve(
        array $section,
        array $content,
        ?string $locale = null,
        ?string $fallbackLocale = null,
        bool $fillDefaults = true
    ): array {
        if ($content === []) {
            return [];
        }

        $locale         = trim((string) ($locale ?? locale_code()));
        $fallbackLocale = trim((string) ($fallbackLocale ?? front_locale_code()));

        $fields = is_array($section['fields'] ?? null) ? $section['fields'] : [];

        $resolved = $content;

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $value = $content[$name] ?? null;
            if (! self::filled($value) && $fillDefaults) {
                $value = $field['default'] ?? null;
            }

            $resolved[$name] = self::cast($field, $value, $locale, $fallbackLocale);
        }

        return $resolved;
    }

    /**
     * Cast a raw field value to the type the theme partial expects.
     *
     * @param  array  $field  Field declaration (the type drives the cast)
     * @param  mixed  $value
     * @param  array|null  $entityContext  Pre-resolved entity rows (see toList)
     * @return mixed
     */
    private static function cast(array $field, $value, string $locale, string $fallbackLocale, ?array $entityContext = null)
    {
        $type = (string) ($field['type'] ?? '');

        switch ($type) {
            case 'locale-text':
            case 'locale-textarea':
                return self::localized($value, $locale, $fallbackLocale);

            case 'image':
                return is_array($value)
                    ? self::localized($value, $locale, $fallbackLocale)
                    : $value;

            case 'link':
                return self::normalizeLink($value, $locale, $fallbackLocale);

            case 'switch':
                return self::toBool($value);

            case 'number':
                return self::toNumber($value);

            case 'text':
                return self::toText($value, $locale, $fallbackLocale);

            case 'select':
                return self::toSelect($value, is_array($field['options'] ?? null) ? $field['options'] : []);

            case 'entity':
                return self::toEntity($value, $field, $locale, $entityContext);

            case 'list':
                $itemFields = is_array($field['item_fields'] ?? null) ? $field['item_fields'] : [];

                return self::toList($value, $itemFields, $locale, $fallbackLocale);

            default:
                return $value;
        }
    }

    /**
     * A plain text value (icon class, slug, ...) — language independent.
     *
     * @param  mixed  $value
     */
    private static function toText($value, string $locale, string $fallbackLocale): string
    {
        if (is_array($value)) {
            // 主题误把多语言 map 存进了 text 字段：按当前语言取值，
            // 至少别在前台抛「数组转字符串」。
            return self::localized($value, $locale, $fallbackLocale);
        }

        if ($value === null || is_bool($value)) {
            return $value ? '1' : '';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }

    /**
     * A select value: one of the declared options, or empty.
     *
     * Anything that is not among the declared option values resolves to ''
     * on purpose — an empty value is the "fall back to the theme panel /
     * lang" signal, so a stale option (renamed or removed between theme
     * versions) degrades gracefully instead of leaking a dead value into
     * the partial. A multilingual map stored by mistake also resolves to ''
     * — a select is not a localized field.
     *
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    private static function toSelect($value, array $options): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        $text = trim((string) $value);
        if ($text === '') {
            return '';
        }

        foreach ($options as $option) {
            if (is_array($option) && trim((string) ($option['value'] ?? '')) === $text) {
                return $text;
            }
        }

        return '';
    }

    /**
     * An entity reference: the stored id array, resolved to entity rows.
     *
     * The stored value must be a plain array of ids — deduped, positive ints
     * only. Anything else (a string, a multilingual map stored by mistake,
     * ...) resolves to [] on purpose: an empty array is the "fall back to
     * the partial's own default" signal, same semantics as an empty select.
     * Ids of entities that no longer exist are dropped by the provider —
     * stale references degrade gracefully instead of leaking into the page.
     *
     * @param  mixed  $value
     * @param  array  $field  Field declaration (entity_type drives the lookup)
     * @param  string  $locale
     * @param  array|null  $entityContext  Pre-resolved rows, keyed by
     *                                     entity_type then entity id. Supplied
     *                                     by toList so that N rows of the same
     *                                     entity type cost ONE provider call.
     * @return array<int, array>
     */
    private static function toEntity($value, array $field, string $locale, ?array $entityContext = null): array
    {
        $entityType = trim((string) ($field['entity_type'] ?? ''));
        if ($entityType === '') {
            return []; // 没有实体类型：无从查起（注册表已会丢掉这种字段）
        }

        $ids = self::entityIds($value);
        if ($ids === []) {
            return [];
        }

        $rows = null;

        // 预聚合上下文命中：直接取已解析的行，不再查库（列表多行的 N+1 收口）
        if ($entityContext !== null && isset($entityContext[$entityType])) {
            $rows = [];
            foreach ($ids as $id) {
                if (isset($entityContext[$entityType][$id])) {
                    $rows[] = $entityContext[$entityType][$id];
                }
            }
        } else {
            $rows = ThemeEntityProvider::resolve($entityType, $ids, $locale);
        }

        $entities = [];
        foreach ($rows as $row) {
            // provider 允许丢弃条目（返回 null / 缺 id）：残缺行不进前台
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }

            $entities[] = $row;
        }

        return $entities;
    }

    /**
     * A list of rows: every row is cast with its own item field types.
     *
     * Entity sub-fields (vocabulary v5) are resolved BEFORE the row loop: all
     * rows sharing an entity type contribute their ids to one provider call,
     * so a 12-row list costs one query per entity type instead of twelve.
     *
     * @param  mixed  $value
     * @param  array  $itemFields
     * @return array
     */
    private static function toList($value, array $itemFields, string $locale, string $fallbackLocale): array
    {
        if (! is_array($value)) {
            return [];
        }

        $entityContext = self::resolveListEntities($value, $itemFields, $locale);

        $rows = [];
        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            if ($itemFields === []) {
                $rows[] = $row;

                continue;
            }

            $item = [];
            foreach ($itemFields as $field) {
                if (! is_array($field)) {
                    continue;
                }

                $name = trim((string) ($field['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $item[$name] = self::cast($field, $row[$name] ?? null, $locale, $fallbackLocale, $entityContext);
            }

            $rows[] = $item;
        }

        return $rows;
    }

    /**
     * Resolve every entity sub-field of a list in one provider call per type.
     *
     * Returns a map: entity_type => (entity id => normalized row). Rows keep
     * the provider's order; ids that no longer exist are simply absent from
     * the map and therefore dropped from the result (same as the top-level
     * entity field).
     *
     * @param  array  $value  The raw list value
     * @param  array  $itemFields
     * @param  string  $locale
     * @return array<string, array<int, array>>
     */
    private static function resolveListEntities(array $value, array $itemFields, string $locale): array
    {
        // entity_type => 该类型的所有 id（跨行聚合，去重保序）
        $idsByType = [];

        foreach ($itemFields as $field) {
            if (! is_array($field) || ($field['type'] ?? '') !== 'entity') {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            $type = trim((string) ($field['entity_type'] ?? ''));
            if ($name === '' || $type === '') {
                continue;
            }

            foreach ($value as $row) {
                if (! is_array($row)) {
                    continue;
                }

                foreach (self::entityIds($row[$name] ?? null) as $id) {
                    $idsByType[$type][$id] = $id;
                }
            }
        }

        $context = [];
        foreach ($idsByType as $type => $idMap) {
            $ids   = array_values($idMap);
            $rows  = ThemeEntityProvider::resolve($type, $ids, $locale);
            $byId  = [];
            foreach ($rows as $row) {
                if (! is_array($row) || empty($row['id'])) {
                    continue;
                }

                $byId[$row['id']] = $row;
            }

            $context[$type] = $byId;
        }

        return $context;
    }

    /**
     * Clean a stored entity value into a list of positive unique ids.
     *
     * @param  mixed  $value
     * @return array<int, int>
     */
    private static function entityIds($value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $item) {
            if (! is_scalar($item) || is_bool($item)) {
                continue; // 嵌套数组/对象/布尔：不是 id
            }

            $id = (int) $item;
            if ($id <= 0 || in_array($id, $ids, true)) {
                continue;
            }

            $ids[] = $id;
        }

        return $ids;
    }

    /**
     * Resolve a multilingual value to a plain string.
     *
     * @param  mixed  $value
     */
    private static function localized($value, string $locale, string $fallbackLocale): string
    {
        if (is_array($value)) {
            foreach ([$locale, $fallbackLocale] as $code) {
                if ($code !== '' && isset($value[$code]) && self::filled($value[$code])) {
                    return (string) $value[$code];
                }
            }

            foreach ($value as $item) {
                if (self::filled($item)) {
                    return (string) $item;
                }
            }

            return '';
        }

        if ($value === null || is_bool($value)) {
            return $value ? '1' : '';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }

    /**
     * Resolve the multilingual name of a link object.
     *
     * @param  mixed  $value
     * @return mixed
     */
    private static function normalizeLink($value, string $locale, string $fallbackLocale)
    {
        if (! is_array($value)) {
            return $value;
        }

        if (isset($value['text']) && is_array($value['text'])) {
            $value['text'] = self::localized($value['text'], $locale, $fallbackLocale);
        }

        return $value;
    }

    /**
     * @param  mixed  $value
     */
    private static function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return ! in_array(strtolower(trim($value)), ['', '0', 'false', 'off', 'no'], true);
        }

        return (bool) $value;
    }

    /**
     * @param  mixed  $value
     * @return int|float
     */
    private static function toNumber($value)
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        if (is_string($value) && is_numeric($value)) {
            return $value + 0;
        }

        return 0;
    }

    /**
     * Whether a value carries content.
     *
     * @param  mixed  $value
     */
    private static function filled($value): bool
    {
        if ($value === null || $value === '' || $value === []) {
            return false;
        }

        return true;
    }
}
