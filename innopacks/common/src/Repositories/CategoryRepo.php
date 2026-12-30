<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Repositories;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InnoShop\Common\Handlers\TranslationHandler;
use InnoShop\Common\Models\Category;
use InnoShop\Common\Resources\CategoryFrontend;
use Throwable;

class CategoryRepo extends BaseRepo
{
    public function getActiveCategories($limit = 10): Collection
    {
        $filters = ['active' => true];

        return $this->builder($filters)->limit($limit)->get();
    }

    /**
     * @param  array|null  $categoryIDs
     * @return array
     */
    public function getTwoLevelCategories(?array $categoryIDs = []): array
    {
        // Locale must be part of the key: CategoryFrontend serializes
        // fallbackName() in the REQUEST's locale, so a locale-less key lets
        // whichever language warm the cache first poison all others for the
        // TTL (e.g. zh-cn first → /en renders Chinese category names).
        $cacheKey = 'category:two_level:'.locale_code().':'.md5(json_encode($categoryIDs ?? []));

        return Cache::remember($cacheKey, 3600, function () use ($categoryIDs) {
            $query = Category::query()
                ->with([
                    'translation',
                    'children.translation',
                    'children.children.translation',
                ])
                ->where(function (Builder $q) {
                    $q->where('parent_id', 0)->orWhereNull('parent_id');
                })
                ->where('active', 1);

            if ($categoryIDs) {
                $query->whereIn('id', $categoryIDs);
            }

            $catalogs = $query->orderBy('position')->get();

            // The frontend tree is L1-L3 only. Without this, CategoryFrontend
            // serializes each L3 node and lazy-loads its (unused) children,
            // producing ~1 SQL per L3 node (~440 queries on a typical catalog).
            $catalogs->each(function (Category $l1) {
                $l1->children->each(function (Category $l2) {
                    $l2->children->each(function (Category $l3) {
                        $l3->setRelation('children', collect());
                    });
                });
            });

            return CategoryFrontend::collection($catalogs)->jsonSerialize();
        });
    }

    /**
     * @return array
     */
    public function getPerPageItems(): array
    {
        $perPages      = [];
        $configPerPage = system_setting('product_per_page', 12);
        for ($index = 1; $index <= 5; $index++) {
            $perPages[] = $configPerPage * $index;
        }

        return $perPages;
    }

    /**
     * Format categories for cascader component (uses Eloquent children relation)
     *
     * @param  Collection  $categories
     * @return array
     */
    public static function formatCategoriesForCascader($categories): array
    {
        $result = [];
        foreach ($categories as $category) {
            $node = [
                'value' => $category->id,
                'label' => $category->fallbackName(),
            ];
            if ($category->children && ! $category->children->isEmpty()) {
                $node['children'] = self::formatCategoriesForCascader($category->children);
            }
            $result[] = $node;
        }

        return $result;
    }

    /**
     * Format categories for cascader using inline children (no extra queries).
     *
     * @param  Collection  $categories
     * @return array
     */
    public static function formatCategoriesForCascaderInline($categories): array
    {
        $result = [];
        foreach ($categories as $category) {
            // Prefer JOIN-selected cascader_label (no Translation models);
            // fall back to fallbackName() for callers that still eager-load.
            $label = $category->cascader_label ?? null;
            if ($label === null || $label === '') {
                $label = $category->fallbackName();
            }

            $node = [
                'value' => $category->id,
                'label' => $label,
            ];
            $children = $category->inlineChildren ?? collect();
            if ($children->isNotEmpty()) {
                $node['children'] = self::formatCategoriesForCascaderInline($children);
            }
            $result[] = $node;
        }

        return $result;
    }

    /**
     * @param  array  $filters
     * @return Builder
     */
    public function builder(array $filters = []): Builder
    {
        $filters = array_merge($this->filters, $filters);

        $builder = Category::query()->with([
            'translation',
            'translations',
            'parent.translation',
            'children.translation',
            'children.translations',
            'children.children.translation',
            'children.children.translations',
        ]);

        $slug = $filters['slug'] ?? '';
        if ($slug) {
            $builder->where('slug', $slug);
        }

        $parentSlug = $filters['parent_slug'] ?? '';
        if ($parentSlug) {
            $category = Category::query()->where('slug', $parentSlug)->first();
            if ($category) {
                $filters['parent_id'] = $category->id;
            }
        }

        if (isset($filters['parent_id'])) {
            $parentID = (int) $filters['parent_id'];
            if ($parentID == 0) {
                $builder->where(function (Builder $query) {
                    $query->where('parent_id', 0)->orWhereNull('parent_id');
                });
            } else {
                $builder->where('parent_id', $parentID);
            }
        }

        $excludeIDs = $filters['exclude_ids'] ?? [];
        if ($excludeIDs) {
            $builder->whereNotIn('id', $excludeIDs);
        }

        $categoryIDs = $filters['category_ids'] ?? [];
        if ($categoryIDs) {
            $builder->whereIn('id', $categoryIDs);
        }

        if (isset($filters['active'])) {
            $builder->where('active', (bool) $filters['active']);
        }

        $keyword = $filters['keyword'] ?? '';
        if ($keyword) {
            $builder->whereHas('translation', function ($query) use ($keyword) {
                $query->where('name', 'like', "%{$keyword}%");
            });
        }

        return fire_hook_filter('repo.category.builder', $builder->orderBy('position')->orderBy('id'));
    }

    /**
     * Create category.
     *
     * @param  $data
     * @return mixed
     * @throws Throwable
     */
    public function create($data): mixed
    {
        $item = new Category;
        $this->createOrUpdate($item, $data);

        $children = $data['children'] ?? [];
        $this->handleChildren($item, $children);

        return $item;
    }

    /**
     * Update category.
     *
     * @param  $item
     * @param  $data
     * @return mixed
     * @throws Throwable
     */
    public function update($item, $data): mixed
    {
        $this->createOrUpdate($item, $data);

        $children = $data['children'] ?? [];
        $this->handleChildren($item, $children);

        return $item;
    }

    /**
     * Partial update for REST PATCH: merge validated fields onto current state, then run the same pipeline as update().
     *
     * @param  array<string, mixed>  $data  Typically $request->validated()
     *
     * @throws Throwable
     */
    public function patch(Category $category, array $data): mixed
    {
        $category->loadMissing(['translations']);

        $merged = [
            'parent_id'    => $category->parent_id ?? 0,
            'slug'         => $category->slug,
            'image'        => $category->image,
            'position'     => $category->position,
            'active'       => $category->active,
            'translations' => [],
        ];

        foreach ($category->translations as $translation) {
            $merged['translations'][$translation->locale] = $translation->only($translation->getFillable());
        }

        foreach (['parent_id', 'slug', 'image', 'position', 'active'] as $key) {
            if (array_key_exists($key, $data)) {
                $merged[$key] = $data[$key];
            }
        }

        if (isset($data['translations']) && is_array($data['translations'])) {
            foreach ($data['translations'] as $locale => $fields) {
                if (! is_array($fields)) {
                    continue;
                }
                $merged['translations'][$locale] = array_merge(
                    $merged['translations'][$locale] ?? ['locale' => $locale],
                    $fields
                );
            }
        }

        if (array_key_exists('children', $data)) {
            $merged['children'] = $data['children'];
        }

        return $this->update($category, $merged);
    }

    /**
     * Crate or update category.
     *
     * @param  Category  $category
     * @param  $data
     * @return void
     * @throws Throwable
     */
    private function createOrUpdate(Category $category, $data): void
    {
        DB::beginTransaction();

        try {
            $categoryData = $this->handleData($data);
            $category->fill($categoryData);
            $category->saveOrFail();

            $translations = $this->handleTranslations($data['translations'] ?? []);
            if ($translations) {
                $category->translations()->delete();
                $category->translations()->createMany($translations);
            }

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param  $data
     * @return array
     */
    private function handleData($data): array
    {
        return [
            'parent_id' => $data['parent_id'] ?? 0,
            'slug'      => $data['slug'] ?? null,
            'image'     => $data['image'] ?? null,
            'position'  => $data['position'] ?? 0,
            'active'    => (bool) ($data['active'] ?? true),
        ];
    }

    /**
     * @param  $translations
     * @return array
     * @throws Exception
     */
    private function handleTranslations($translations): array
    {
        if (empty($translations)) {
            return [];
        }

        // Define field mapping for name to other fields
        $fieldMap = [
            'name' => ['content', 'meta_title', 'meta_description', 'meta_keywords'],
        ];

        // Process translations using TranslationHandler
        return TranslationHandler::process($translations, $fieldMap);
    }

    /**
     * @param  $item
     * @param  $children
     * @return void
     * @throws Throwable
     */
    private function handleChildren($item, $children): void
    {
        if (empty($children)) {
            return;
        }

        foreach ($children as $childData) {
            $childCategory = new Category;

            $childId = $childData['id'] ?? 0;
            if ($childId) {
                $childCategory = Category::query()->find($childId);
            }

            $childData['parent_id'] = $item->id;
            if ($childCategory->id) {
                $this->update($childCategory, $childData);
            } else {
                $this->create($childData);
            }
        }
    }

    /**
     * @param  $keyword
     * @param  int  $limit
     * @return mixed
     */
    public function autocomplete($keyword, int $limit = 10): mixed
    {
        $keyword = trim((string) $keyword);
        $builder = Category::query()->with(['translation']);
        if ($keyword !== '') {
            $builder->whereHas('translation', function ($query) use ($keyword) {
                $query->where('name', 'like', "%{$keyword}%");
            });
        }

        return $builder->orderBy('position')->orderBy('id')->limit($limit)->get();
    }

    /**
     * Get product list by IDs.
     *
     * @param  mixed  $categoryIDs
     * @return mixed
     */
    public function getListByCategoryIDs(mixed $categoryIDs): mixed
    {
        if (empty($categoryIDs)) {
            return [];
        }
        $categoryIDs = $this->normalizeIdList($categoryIDs);

        return $this->sortByIdList(
            Category::query()->with(['translation'])->whereIn('id', $categoryIDs)->get(),
            $categoryIDs
        );
    }

    /**
     * @param  $id
     * @return string
     */
    public function getNameByID($id): string
    {
        return Category::query()->find($id)->description->name ?? '';
    }

    /**
     * @param  $name
     * @param  string  $locale
     * @return mixed
     * @throws Exception
     */
    public function findByName($name, string $locale = ''): mixed
    {
        if (empty($locale)) {
            $locale = locale_code();
        }

        $translation = Category\Translation::query()->where('name', $name)->where('locale', $locale)->first();

        return $translation->category ?? null;
    }

    /**
     * @param  $name
     * @param  string  $locale
     * @return mixed
     * @throws Throwable
     */
    public function findOrCreateByName($name, string $locale = ''): mixed
    {
        $category = $this->findByName($name, $locale);
        if ($category) {
            return $category;
        }

        $data = [];
        foreach (locales() as $locale) {
            $data['translations'][] = [
                'locale' => $locale->code,
                'name'   => $name,
            ];
        }

        return $this->create($data);
    }

    /**
     * Summary of getCategoryOptions
     *
     * @return array
     */
    public function getCategoryOptions(): array
    {
        $options    = [];
        $categories = $this->getActiveCategories();
        foreach ($categories as $category) {
            $options[] = [
                'id'   => $category->id,
                'name' => $category->fallbackName(),
            ];
        }

        return $options;
    }

    /**
     * Reorder categories within the same parent by an ordered ID list.
     *
     * @param  array  $ids  Ordered category IDs (same parent).
     * @return void
     * @throws Throwable
     */
    public function reorder(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return;
        }

        DB::beginTransaction();
        try {
            foreach ($ids as $position => $id) {
                if ($id > 0) {
                    Category::query()->where('id', $id)->update(['position' => $position]);
                }
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get hierarchical category list with breadcrumb style
     *
     * @param  array  $filters
     * @return array
     */
    public function getHierarchicalCategories(array $filters = []): array
    {
        // Get all categories with parent-child relationships
        $allCategories = $this->builder($filters)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        // Build hierarchical structure with breadcrumb paths
        $hierarchical = [];
        $this->buildHierarchy($allCategories, $hierarchical, 0, []);

        return $hierarchical;
    }

    /**
     * Recursively build hierarchy structure with breadcrumb paths
     *
     * @param  Collection  $categories
     * @param  array  $result
     * @param  int  $parentId
     * @param  array  $parentPath
     * @return void
     */
    private function buildHierarchy($categories, &$result, $parentId = 0, $parentPath = [])
    {
        $children = $categories->where('parent_id', $parentId)->sortBy('position');

        foreach ($children as $category) {
            $currentPath    = array_merge($parentPath, [$category->fallbackName()]);
            $breadcrumbName = implode(' > ', $currentPath);

            $result[] = [
                'id'    => $category->id,
                'name'  => $breadcrumbName,
                'level' => count($currentPath) - 1,
            ];

            $this->buildHierarchy($categories, $result, $category->id, $currentPath);
        }
    }
}
