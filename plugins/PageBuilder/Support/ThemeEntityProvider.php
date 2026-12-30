<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Support;

use Illuminate\Support\Collection;
use Throwable;

/**
 * Resolves entity ids into the normalized rows theme partials consume.
 *
 * The designer stores plain id arrays for `entity` fields; right before a
 * partial renders, ids are turned into real entity data here:
 *
 *     [{id, name, image, url, code}, ...]
 *
 * - name/image follow the current (or given) locale, falling back to any
 *   non-empty translation;
 * - entities that no longer exist are dropped silently (stale ids must not
 *   leak into the front page);
 * - a provider failure resolves to [] — the theme partial then falls back to
 *   its own static default, never a front-page crash.
 *
 * The lookup itself is pluggable (fake() replaces it in tests) so the
 * resolver logic stays a pure unit.
 */
class ThemeEntityProvider
{
    /**
     * Test hook: replaces the real database lookup.
     *
     * @var callable|null
     */
    private static $fakeResolver = null;

    /**
     * Model class + translation title field per entity type. Article /
     * catalog / page translations carry `title`, commerce entities carry
     * `name` (InnoShop core schema).
     *
     * @var array<string, array<string>>
     */
    private const TYPE_MAP = [
        'product'          => [\InnoShop\Common\Models\Product::class, 'name'],
        'category'         => [\InnoShop\Common\Models\Product\Category::class, 'name'],
        'brand'            => [\InnoShop\Common\Models\Brand::class, 'name'],
        'article'          => [\InnoShop\Common\Models\Article::class, 'title'],
        'article_category' => [\InnoShop\Common\Models\Catalog::class, 'title'],
        'page'             => [\InnoShop\Common\Models\Page::class, 'title'],
    ];

    /**
     * Swap the real lookup (tests only). Pass null to restore.
     *
     * @param  callable|null  $resolver  fn(string $type, array $ids, ?string $locale): array
     * @return void
     */
    public static function fake(?callable $resolver): void
    {
        self::$fakeResolver = $resolver;
    }

    /**
     * Resolve entity ids (order preserved) into normalized rows.
     *
     * @param  string  $entityType  One of ThemeSectionRegistry::ENTITY_TYPES
     * @param  array<int, int>  $ids
     * @param  string|null  $locale  Defaults to the current locale
     * @return array<int, array>
     */
    public static function resolve(string $entityType, array $ids, ?string $locale = null): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (self::$fakeResolver !== null) {
            return (self::$fakeResolver)($entityType, $ids, $locale);
        }

        $ids = array_values(array_filter($ids, static fn ($id) => $id > 0));
        if ($ids === [] || ! isset(self::TYPE_MAP[$entityType])) {
            return [];
        }

        try {
            [$modelClass, $titleField] = self::TYPE_MAP[$entityType];

            /** @var Collection $models */
            $models = $modelClass::query()
                ->with('translations')
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id');
        } catch (Throwable $e) {
            // 数据库查询失败（表缺失 / 连接异常）：按空处理，partial 走自己的默认
            return [];
        }

        $locale = trim((string) ($locale ?: locale_code()));

        $rows = [];
        foreach ($ids as $id) {
            $model = $models->get($id);
            if ($model === null) {
                continue; // 实体已删除：静默丢弃
            }

            $rows[] = self::normalizeRow($entityType, $model, $titleField, $locale);
        }

        return $rows;
    }

    /**
     * Build the normalized row for one entity.
     *
     * @param  string  $entityType
     * @param  mixed  $model
     * @param  string  $titleField
     * @param  string  $locale
     * @return array
     */
    private static function normalizeRow(string $entityType, $model, string $titleField, string $locale): array
    {
        $imagePath = '';
        try {
            $imagePath = self::imagePath($entityType, $model);
        } catch (Throwable $e) {
            $imagePath = '';
        }

        return [
            'id'    => (int) $model->id,
            'name'  => self::title($model, $titleField, $locale),
            'image' => $imagePath !== '' ? (string) image_origin($imagePath) : '',
            'url'   => self::url($entityType, $model),
            // SKU/编码仅商品有意义，其余类型空串
            'code'  => $entityType === 'product' ? (string) ($model->spu_code ?? $model->sku_code ?? '') : '',
        ];
    }

    /**
     * The entity title in the given locale, falling back to any non-empty
     * translation (a page translated in one locale only must still show).
     *
     * @param  mixed  $model
     * @param  string  $titleField
     * @param  string  $locale
     * @return string
     */
    private static function title($model, string $titleField, string $locale): string
    {
        try {
            $title = trim((string) $model->translate($locale, $titleField));
            if ($title !== '') {
                return $title;
            }

            foreach ($model->translations as $translation) {
                $title = trim((string) ($translation->{$titleField} ?? ''));
                if ($title !== '') {
                    return $title;
                }
            }
        } catch (Throwable $e) {
            return '';
        }

        return '';
    }

    /**
     * The raw image path of an entity (product: first gallery image;
     * article: image lives on the translation row).
     *
     * @param  string  $entityType
     * @param  mixed  $model
     * @return string
     */
    private static function imagePath(string $entityType, $model): string
    {
        $image = $model->image ?? '';

        if ($entityType === 'product') {
            $images = is_array($model->images ?? null) ? $model->images : [];
            $image  = $images[0] ?? ($model->image ?? '');
        }

        if ($image === '' && isset($model->translation?->image)) {
            $image = (string) $model->translation->image;
        }

        return trim((string) $image);
    }

    /**
     * The front URL of an entity. Models with a getUrlAttribute resolve via
     * the accessor; categories / catalogs fall back to their slug routes.
     * Any routing failure yields '' (the partial decides what a missing link
     * renders as), never an exception.
     *
     * @param  string  $entityType
     * @param  mixed  $model
     * @return string
     */
    private static function url(string $entityType, $model): string
    {
        try {
            switch ($entityType) {
                case 'category':
                    $slug = trim((string) ($model->slug ?? ''));

                    return $slug !== '' ? (string) front_route('categories.slug_show', ['slug' => $slug]) : '';
                case 'article_category':
                    $slug = trim((string) ($model->slug ?? ''));

                    return $slug !== '' ? (string) front_route('catalogs.slug_show', ['slug' => $slug]) : '';
                default:
                    // product / brand / article / page 都有 getUrlAttribute
                    return isset($model->url) ? (string) $model->url : '';
            }
        } catch (Throwable $e) {
            return '';
        }
    }
}
