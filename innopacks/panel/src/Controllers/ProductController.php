<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InnoShop\Aicore\Jobs\GenerateProductContentJob;
use InnoShop\Common\Models\Attribute;
use InnoShop\Common\Models\Product;
use InnoShop\Common\Repositories\AttributeRepo;
use InnoShop\Common\Repositories\BrandRepo;
use InnoShop\Common\Repositories\ProductRepo;
use InnoShop\Common\Repositories\TaxClassRepo;
use InnoShop\Common\Repositories\WeightClassRepo;
use InnoShop\Common\Resources\SkuListItem;
use InnoShop\Panel\Requests\ProductRequest;
use InnoShop\Panel\Resources\ProductNameResource;
use Throwable;

class ProductController extends BaseController
{
    /**
     * @param  Request  $request
     * @return mixed
     * @throws Exception
     */
    public function index(Request $request): mixed
    {
        $filters = $request->all();

        $data = [
            'searchFields'  => ProductRepo::getSearchFieldOptions(),
            'filterButtons' => ProductRepo::getFilterButtonOptions(),
            'sortOptions'   => ProductRepo::getSortOptions(),
            'products'      => ProductRepo::getInstance()->list($filters),
        ];

        return inno_view('panel::products.index', $data);
    }

    /**
     * Cascader options for bulk category assignment (lazy-loaded from index).
     */
    public function categoryOptions(): JsonResponse
    {
        return response()->json(ProductRepo::getCategoryOptions());
    }

    /**
     * Product creation page.
     *
     * @return mixed
     * @throws Exception
     */
    public function create(): mixed
    {
        return $this->form(new Product);
    }

    /**
     * @param  ProductRequest  $request
     * @return RedirectResponse
     * @throws Throwable
     */
    public function store(ProductRequest $request): RedirectResponse
    {
        try {
            $data    = $request->all();
            $product = ProductRepo::getInstance()->create($data);

            return redirect(panel_route('products.index', ['sort' => 'updated_at', 'order' => 'desc']))
                ->with('instance', $product)
                ->with('success', common_trans('base.saved_success'));
        } catch (Exception $e) {
            return redirect(panel_route('products.index'))
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  Product  $product
     * @return mixed
     * @throws Exception
     */
    public function edit(Product $product): mixed
    {
        return $this->form($product);
    }

    /**
     * 处理产品选项数据，为Vue3组件准备JSON格式数据
     *
     * @param  $product
     * @return array
     */
    private function prepareProductOptionsData(Product $product): array
    {
        $existingProductOptions = [];
        $existingOptionValues   = [];

        if ($product->id) {
            // Prepare existing product option data - use correct relationships
            if ($product->productOptions && $product->productOptions->count() > 0) {
                foreach ($product->productOptions as $productOption) {
                    // Skip orphaned bindings whose option has been deleted
                    if (! $productOption->option) {
                        continue;
                    }
                    $existingProductOptions[] = [
                        'option_id'           => $productOption->option_id,
                        'name'                => $productOption->option->getLocalizedName(),
                        'type'                => $productOption->option->type,
                        'option_values_count' => $productOption->option->optionValues->count(),
                        'required'            => $productOption->option->required,
                        'position'            => $productOption->position,
                    ];
                }
            }

            // Prepare existing option value configuration data
            if ($product->productOptionValues && $product->productOptionValues->count() > 0) {
                foreach ($product->productOptionValues as $productOptionValue) {
                    $existingOptionValues[] = [
                        'option_id'        => $productOptionValue->option_id,
                        'option_value_id'  => $productOptionValue->option_value_id,
                        'price_adjustment' => $productOptionValue->price_adjustment,
                        'stock_quantity'   => $productOptionValue->quantity,
                    ];
                }
            }
        }

        return [
            'existingProductOptions' => $existingProductOptions,
            'existingOptionValues'   => $existingOptionValues,
        ];
    }

    /**
     * @param  $product
     * @return mixed
     * @throws Exception
     */
    public function form($product): mixed
    {
        // Preload related product relationships
        if ($product->id) {
            $product->load([
                'relations.relationProduct.translation',
                'productOptions.option.optionValues',
                'productOptionValues.option',
                'productOptionValues.optionValue',
            ]);
        }

        $skus = SkuListItem::collection($product->skus)->jsonSerialize();

        $attributeData = AttributeRepo::getInstance()->getAttributesWithValues();

        // Long-text attributes (textarea/richtext) are edited in a dedicated
        // tab with full editors, not inside the specification table.
        $specAttributes    = [];
        $longtextRows      = $product->productAttributes->keyBy('attribute_id');
        $longtextAttribute = [];
        $specCount         = 0;
        foreach ($attributeData as $attributeItem) {
            if (in_array($attributeItem['type'], Attribute::longTextTypes(), true)) {
                $existing  = $longtextRows->get($attributeItem['id']);
                $valuesMap = $existing ? $existing->valueTextMap() : [];
                // Legacy plain-string values predate multi-language: surface
                // them in the system default locale's editor.
                if ($existing && empty($valuesMap) && trim((string) $existing->value_text) !== '') {
                    $valuesMap = [setting_locale_code() => (string) $existing->value_text];
                }
                $oldValues = old("long_attributes.{$attributeItem['id']}.value_text");
                if (is_array($oldValues)) {
                    $valuesMap = $oldValues;
                }
                $longtextAttribute[] = [
                    'id'         => $attributeItem['id'],
                    'name'       => $attributeItem['name'],
                    'type'       => $attributeItem['type'],
                    'values'     => $valuesMap,
                    'is_visible' => (bool) old("long_attributes.{$attributeItem['id']}.is_visible", $existing->is_visible ?? true),
                ];
            } else {
                $specAttributes[] = $attributeItem;
                if ($longtextRows->has($attributeItem['id'])) {
                    $specCount++;
                }
            }
        }

        $categories = ProductRepo::getCategoryOptions();

        // Process complete data for selected related products
        $selectedRelatedProducts = [];
        if ($product->id && $product->relations) {
            $selectedRelatedProducts = ProductNameResource::collection(
                $product->relations->pluck('relationProduct')
            )->toArray(request());
        }

        // Prepare product option data
        $productOptionsData = $this->prepareProductOptionsData($product);

        $data = [
            'product'                 => $product,
            'skus'                    => $skus,
            'categories'              => $categories,
            'brands'                  => BrandRepo::getInstance()->all()->toArray(),
            'tax_classes'             => TaxClassRepo::getInstance()->all()->toArray(),
            'weightClasses'           => WeightClassRepo::getInstance()->withActive()->all()->toArray(),
            'attribute_count'         => $specCount,
            'all_attributes'          => $specAttributes,
            'longtext_attributes'     => $longtextAttribute,
            'selectedRelatedProducts' => $selectedRelatedProducts,
            'existingProductOptions'  => $productOptionsData['existingProductOptions'],
            'existingOptionValues'    => $productOptionsData['existingOptionValues'],
        ];

        return inno_view('panel::products.form', $data);
    }

    /**
     * @param  ProductRequest  $request
     * @param  Product  $product
     * @return RedirectResponse
     * @throws Throwable
     */
    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        try {
            $data = $request->all();
            ProductRepo::getInstance()->update($product, $data);

            return redirect(panel_route('products.index', ['sort' => 'updated_at', 'order' => 'desc']))
                ->with('instance', $product)
                ->with('success', common_trans('base.updated_success'));
        } catch (Exception $e) {
            return redirect(panel_route('products.edit', $product))
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  Product  $product
     * @return RedirectResponse
     */
    public function destroy(Product $product): RedirectResponse
    {
        try {
            ProductRepo::getInstance()->destroy($product);

            return back()->with('success', common_trans('base.deleted_success'));
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  Product  $product
     * @return RedirectResponse
     */
    public function copy(Product $product): RedirectResponse
    {
        try {
            ProductRepo::getInstance()->copy($product);

            return back()->with('success', common_trans('base.saved_success'));
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Bulk update products
     *
     * @param  Request  $request
     * @return mixed
     */
    public function bulkUpdate(Request $request): mixed
    {
        try {
            $action = $request->input('action');
            $ids    = $request->input('ids', []);
            $data   = $request->input('data', []);

            // Validate required parameters
            if (empty($action) || empty($ids)) {
                return json_fail(__('panel/common.invalid_parameters'));
            }

            // Validate action type
            $allowedActions = ['price', 'categories', 'quantity', 'publish', 'unpublish'];
            if (! in_array($action, $allowedActions)) {
                return json_fail(__('panel/common.invalid_action'));
            }

            $result = ProductRepo::getInstance()->bulkUpdate($ids, $action, $data);

            return json_success(__('panel/product.bulk_update_success', ['count' => $result['count']]));
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * Bulk destroy products
     *
     * @param  Request  $request
     * @return mixed
     */
    public function bulkDestroy(Request $request): mixed
    {
        try {
            $ids = $request->input('ids', []);

            if (empty($ids)) {
                return json_fail(__('panel/common.select_items'));
            }

            $deletedCount = ProductRepo::getInstance()->bulkDestroy($ids);

            return json_success(__('panel/product.bulk_delete_success', ['count' => $deletedCount]));
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * Bulk dispatch AI content generation for selected products.
     * Only empty fields are filled; existing content is preserved.
     *
     * @param  Request  $request
     * @return mixed
     */
    public function bulkAIGenerate(Request $request): mixed
    {
        if (! ai_enabled()) {
            return json_fail('AI module is not enabled', null, 404);
        }

        try {
            $ids = $request->input('ids', []);
            if (empty($ids)) {
                return json_fail(__('panel/common.select_items'));
            }

            $dispatched = 0;
            foreach ($ids as $id) {
                $id = (int) $id;
                if ($id <= 0) {
                    continue;
                }
                GenerateProductContentJob::dispatch($id);
                $dispatched++;
            }

            return json_success(__('panel/product.bulk_ai_dispatched', ['count' => $dispatched]));
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
