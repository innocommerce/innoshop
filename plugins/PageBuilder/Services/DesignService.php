<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Services;

use Exception;
use Illuminate\Support\Str;
use InnoShop\Common\Libraries\Link;
use InnoShop\Common\Repositories\ArticleRepo;
use InnoShop\Common\Repositories\BrandRepo;
use InnoShop\Common\Repositories\PageRepo;
use InnoShop\Common\Repositories\ProductRepo;
use InnoShop\Common\Resources\BrandSimple;
use InnoShop\Common\Resources\ProductSimple;
use InnoShop\Common\Services\StorageService;
use Plugin\PageBuilder\Support\SectionPack;

class DesignService
{
    /**
     * @return self
     */
    public static function getInstance(): DesignService
    {
        return new self;
    }

    /**
     * Handle and normalize request modules data
     *
     * @param  array  $modulesData  Modules data from request
     * @return array
     */
    public function handleRequestModules(array $modulesData): array
    {
        $modulesData = $modulesData['modules'];
        if (empty($modulesData)) {
            return [];
        }

        foreach ($modulesData as $index => $moduleData) {
            $moduleId = $moduleData['module_id'] ?? '';
            if (empty($moduleId)) {
                $moduleData['module_id'] = Str::random(16);
            }

            $viewPath = $moduleData['view_path'] ?? '';
            if ($viewPath == 'design.') {
                $moduleData['view_path'] = '';
            }

            $modulesData[$index] = $moduleData;
        }

        return ['modules' => $modulesData];
    }

    /**
     * Handle module content based on module code
     *
     * @param  string  $moduleCode  Module code identifier
     * @param  array  $content  Module content data
     * @return array
     * @throws Exception
     */
    public function handleModuleContent(string $moduleCode, array $content): array
    {
        $content['module_code'] = $moduleCode;

        $handlerMap = $this->getModuleHandlerMap();

        if (isset($handlerMap[$moduleCode])) {
            $handlerMethod = $handlerMap[$moduleCode];
            if (method_exists($this, $handlerMethod)) {
                $content = $this->$handlerMethod($content);
            }
        } elseif (SectionPack::has($moduleCode)) {
            // 外部注册口的成品区块：code 是动态的，不在静态 map 里，
            // 按声明识别后走同一通用 handler（与内置 9 区块同待遇，#31）。
            $content = $this->handlePackSection($content);
        }

        $content                = $this->normalizeMultilingualFields($content);
        $content['width_class'] = pb_get_width_class($content['width'] ?? 'wide');

        return fire_hook_filter('service.design.module.content', $content);
    }

    /**
     * Get module handler method mapping
     *
     * 键 = 模块 code。两类键都要在：
     *   · **规范 code**（ModuleRepo 里的 code，如 left-image-right-text / video /
     *     card-slider）—— 少了它，那个模块的图片不会过 image_origin()
     *     （相对路径 → 前台裂图）、商品数据不会刷新；
     *   · **旧模块名**（image401 / rich_text / brand / tab_product …）——
     *     存量数据里可能还是旧 code，留着做向后兼容，别删。
     *
     * 规范 code 里唯一不需要 handler 的是 rich-text：它的视图直接渲染
     * $content["content"]，多语言归一化已在 normalizeMultilingualFields() 里完成。
     * （契约有单测守着：Tests/Unit/ModuleHandlerMapTest.php）
     *
     * @return array
     */
    private function getModuleHandlerMap(): array
    {
        $map = [
            // ===== 规范 code（ModuleRepo）=====
            'slideshow'              => 'handleSlideShow',
            'single-image'           => 'handleImage401',
            'four-image'             => 'handleImage401',
            'four-image-plus'        => 'handleImage401',
            'multi-row-images'       => 'handleImage401',
            'left-image-right-text'  => 'handleLeftImageRightText',
            'image-text-list'        => 'handleImageTextList',
            'brands'                 => 'handleBrands',
            'card-slider'            => 'handleCardSlider',
            'custom-products'        => 'handleProducts',
            'category-products'      => 'handleCategoryProducts',
            'brand-products'         => 'handleBrandProducts',
            'latest-products'        => 'handleLatest',
            'video'                  => 'handleVideo',
            'article'                => 'handleArticle',

            // ===== 旧模块名（存量数据兼容，勿删）=====
            'image401'          => 'handleImage401',
            'image402'          => 'handleImage401',
            'image200'          => 'handleImage401',
            'image300'          => 'handleImage401',
            'image301'          => 'handleImage401',
            'brand'             => 'handleBrand',
            'tab_product'       => 'handleTabProducts',
            'icons'             => 'handleIcons',
            'rich_text'         => 'handleRichText',
            'page'              => 'handlePage',
        ];

        // ===== 成品区块（SectionPack，#31）=====
        // 静态内容 + 少量图片字段（before/after/background/行内 image/avatar），
        // 走通用 handlePackSection：图片「能解析就解析、解析不出保留原值」。
        // 外部注册口（page_builder.section_pack）的区块 code 是动态的，
        // 在 handleModuleContent 里按 SectionPack::has() 同样接入。
        foreach (SectionPack::CODES as $packCode) {
            $map[$packCode] = 'handlePackSection';
        }

        return $map;
    }

    /**
     * Handle a pack section module (built-in or externally registered).
     *
     * 成品区块内容静态、服务端渲染，无商品/幻灯片之类的数据刷新需求；
     * 这里只做图片路径解析（与 ThemeContentResolver 的 image 字段处理同语义）：
     * 顶层 before_image / after_image / background / image + 任意列表行里的
     * image / avatar。解析规则同 resolveModuleImage（#24 口径）：
     * 能解析就解析成 URL，解析不出保留原值，绝不编占位图。
     *
     * @param  array  $content
     * @return array
     */
    private function handlePackSection(array $content): array
    {
        foreach (['before_image', 'after_image', 'background', 'image'] as $key) {
            if (isset($content[$key]) && is_string($content[$key]) && $content[$key] !== '') {
                $content[$key] = $this->resolveModuleImage($content[$key]);
            }
        }

        // 列表行里的 image / avatar（不认声明——图片字段名通用，猜测零风险：
        // 不是图片路径的值 resolveModuleImage 原样保留）
        foreach ($content as $key => $value) {
            if (! is_array($value) || ! $this->isNumericArray($value)) {
                continue;
            }

            foreach ($value as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                foreach (['image', 'avatar'] as $imageKey) {
                    if (isset($item[$imageKey]) && is_string($item[$imageKey]) && $item[$imageKey] !== '') {
                        $content[$key][$index][$imageKey] = $this->resolveModuleImage($item[$imageKey]);
                    }
                }
            }
        }

        // 多语言归一化认**字段声明**，不猜：声明里 locale-text / locale-textarea
        // 是权威词表（顶层字段 + list 的 item_fields），列表行 routes.label /
        // stats.value 这些不在 legacy topFields 词表里，漏归一就是视图
        // trim((string)…) 的 Array-to-string 500（2026-12-16 单页预览实测）。
        // 按「值形状猜 locale map」不可靠（测试库 locales() 为空、link 对象易误判），
        // 声明驱动零猜测：外部注册口的区块同样带 fields 声明。
        $code = (string) ($content['module_code'] ?? '');
        if ($code !== '' && SectionPack::has($code)) {
            $content = $this->normalizePackLocaleFields($content, SectionPack::section($code)['fields'] ?? []);
        }

        return $content;
    }

    /**
     * Normalize declared locale fields (top level and list item_fields) into
     * strings, using the module's fields declaration as the source of truth.
     *
     * @param  array  $content
     * @param  array  $fields  SectionPack::section($code)['fields']
     * @return array
     */
    private function normalizePackLocaleFields(array $content, array $fields): array
    {
        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            $type = (string) ($field['type'] ?? '');

            if ($name === '' || ! isset($content[$name])) {
                continue;
            }

            if (in_array($type, ['locale-text', 'locale-textarea'], true)) {
                if (is_array($content[$name])) {
                    $content[$name] = $this->getMultilingualValue($content[$name]);
                }

                continue;
            }

            if ($type === 'list' && is_array($content[$name])) {
                $content[$name] = $this->normalizePackListItems($content[$name], $field['item_fields'] ?? []);
            }
        }

        return $content;
    }

    /**
     * Normalize declared locale sub-fields inside each list item.
     *
     * @param  array  $items
     * @param  array  $itemFields
     * @return array
     */
    private function normalizePackListItems(array $items, array $itemFields): array
    {
        $localeNames = [];
        foreach ($itemFields as $itemField) {
            if (in_array($itemField['type'] ?? '', ['locale-text', 'locale-textarea'], true)
                && ($itemField['name'] ?? '') !== '') {
                $localeNames[] = $itemField['name'];
            }
        }

        if ($localeNames === []) {
            return $items;
        }

        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach ($localeNames as $name) {
                if (isset($item[$name]) && is_array($item[$name])) {
                    $items[$index][$name] = $this->getMultilingualValue($item[$name]);
                }
            }
        }

        return $items;
    }

    /**
     * Normalize multilingual fields, convert array format to current language string
     *
     * @param  array  $content
     * @return array
     */
    private function normalizeMultilingualFields(array $content): array
    {
        $topFields = ['title', 'subtitle', 'floor', 'description', 'content', 'button_text', 'text', 'sub_text'];
        foreach ($topFields as $field) {
            if (isset($content[$field])) {
                $content[$field] = $this->getMultilingualValue($content[$field]);
            }
        }

        $content = $this->normalizeNestedArrays($content);

        $content = $this->normalizeCountFields($content);

        return $content;
    }

    /**
     * Get multilingual field value
     *
     * 回落规则（#33）：当前语种 → 前台语种 → 任一有值语种，
     * 与主题区块路径（ThemeContentResolver::localized）保持一致。
     * 关键点：**空串不算值** —— 通用字段编辑器把未填写的语种存成空串，
     * 若空串直接命中回落链（`??` 只跳过 null），换个语种看前台就是空白。
     *
     * @param  mixed  $value
     * @return string
     */
    private function getMultilingualValue($value): string
    {
        if (is_array($value) && ! $this->isNumericArray($value)) {
            $locale      = locale_code();
            $frontLocale = front_locale_code();

            foreach ([$locale, $frontLocale] as $code) {
                if ($code !== '' && $this->isFilledValue($value[$code] ?? null)) {
                    return (string) $value[$code];
                }
            }

            // 与键顺序无关：任一有值语种即可。
            foreach ($value as $item) {
                if ($this->isFilledValue($item)) {
                    return (string) $item;
                }
            }

            return '';
        }

        if (! is_string($value) && ! is_object($value)) {
            return (string) $value;
        }

        return $value;
    }

    /**
     * Whether a multilingual value counts as filled (an empty string is NOT filled).
     *
     * Only scalars are treated as values: an array here means the field was
     * never a locale map, and casting it to a string would raise
     * "Array to string conversion".
     *
     * @param  mixed  $value
     * @return bool
     */
    private function isFilledValue($value): bool
    {
        if (is_bool($value) || $value === null) {
            return false;
        }

        if (! is_scalar($value)) {
            return false;
        }

        return trim((string) $value) !== '';
    }

    /**
     * Normalize multilingual fields in nested arrays
     *
     * @param  array  $content
     * @return array
     */
    private function normalizeNestedArrays(array $content): array
    {
        $locale      = locale_code();
        $frontLocale = front_locale_code();

        if (isset($content['images']) && is_array($content['images'])) {
            foreach ($content['images'] as $index => $image) {
                if (is_array($image)) {
                    if (isset($image['image'])) {
                        $content['images'][$index]['image'] = $this->getMultilingualValue($image['image']);
                    }
                    foreach (['title', 'subtitle', 'button_text', 'text', 'sub_text', 'description'] as $field) {
                        if (isset($image[$field])) {
                            $content['images'][$index][$field] = $this->getMultilingualValue($image[$field]);
                        }
                    }
                }
            }
        }

        if (isset($content['imageTextItems']) && is_array($content['imageTextItems'])) {
            foreach ($content['imageTextItems'] as $index => $item) {
                if (is_array($item)) {
                    foreach (['title', 'subtitle', 'text', 'sub_text', 'description'] as $field) {
                        if (isset($item[$field])) {
                            $content['imageTextItems'][$index][$field] = $this->getMultilingualValue($item[$field]);
                        }
                    }
                }
            }
        }

        return $content;
    }

    /**
     * Normalize count fields for collections and arrays
     *
     * @param  array  $content
     * @return array
     */
    private function normalizeCountFields(array $content): array
    {
        if (isset($content['products'])) {
            $products = $content['products'];
            if (is_object($products) && method_exists($products, 'count')) {
                $content['products_count'] = $products->count();
            } elseif (is_array($products)) {
                $content['products']       = collect($products);
                $content['products_count'] = count($products);
            } else {
                $content['products']       = collect();
                $content['products_count'] = 0;
            }
        } else {
            $content['products']       = collect();
            $content['products_count'] = 0;
        }

        $content['images_count'] = isset($content['images']) && is_array($content['images'])
            ? count($content['images'])
            : 0;

        $content['imageTextItems_count'] = isset($content['imageTextItems']) && is_array($content['imageTextItems'])
            ? count($content['imageTextItems'])
            : 0;

        return $content;
    }

    /**
     * Check if array is numeric indexed
     *
     * @param  array  $array
     * @return bool
     */
    private function isNumericArray(array $array): bool
    {
        if (empty($array)) {
            return false;
        }

        return array_keys($array) === range(0, count($array) - 1);
    }

    /**
     * Handle slideshow module
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleSlideShow(array $content): array
    {
        $images = $content['images'] ?? [];
        if (empty($images)) {
            $content['images'] = [];

            return $content;
        }

        $content['images'] = $this->handleImages($images);

        return $content;
    }

    /**
     * Handle brand module
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleBrand(array $content): array
    {
        $brandIds   = $content['brands'] ?? [];
        $brandItems = BrandRepo::getInstance()->getListByBrandIDs($brandIds);
        $brands     = BrandSimple::collection($brandItems)->jsonSerialize();

        $content['brands'] = $brands;

        return $content;
    }

    /**
     * Handle image text list module
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleImageTextList(array $content): array
    {
        $imageTextItems = $content['imageTextItems'] ?? [];
        if (! empty($imageTextItems)) {
            foreach ($imageTextItems as $index => $item) {
                if (isset($item['image'])) {
                    $imageTextItems[$index]['image'] = image_origin($item['image']);
                }

                if (isset($item['link']) && ! empty($item['link']['value'])) {
                    $imageTextItems[$index]['url'] = $this->handleLink($item['link']['type'] ?? '', $item['link']['value'] ?? '');
                }
            }
        }

        $content['imageTextItems'] = $imageTextItems;

        $content['itemHeight']   = $content['itemHeight'] ?? 120;
        $content['padding']      = $content['padding'] ?? 16;
        $content['borderRadius'] = $content['borderRadius'] ?? 8;
        $content['borderWidth']  = $content['borderWidth'] ?? 1;
        $content['borderColor']  = $content['borderColor'] ?? '#f0f0f0';
        $content['borderStyle']  = $content['borderStyle'] ?? 'solid';

        return $content;
    }

    /**
     * Handle image four in line module
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleImage401(array $content): array
    {
        $images = $content['images'] ?? [];
        if (empty($images)) {
            $content['images'] = [];
            $content['full']   = $content['full'] ?? false;

            return $content;
        }

        $content['images'] = $this->handleImages($images);
        $content['full']   = $content['full'] ?? false;

        return $content;
    }

    /**
     * Handle left image right text module
     *
     * 这个模块的图是**顶层单图**（$content["image"]），不是 images[] 数组，
     * 所以不能复用 handleImages()。少了这个 handler，图不会过解析
     * → 前台 <img src="images/…"> 是相对路径 → 裂图。
     *
     * @param  array  $content
     * @return array
     */
    private function handleLeftImageRightText(array $content): array
    {
        $image = $this->pickLocalizedPath($content['image'] ?? '');

        // 空图保持空：视图靠它决定走「有图」还是「无图占位」分支
        $content['image'] = $this->resolveModuleImage($image);

        return $content;
    }

    /**
     * Handle video module
     *
     * 视频封面（$content["coverImage"]）同 left-image-right-text：顶层单图，
     * 不过解析就是相对路径 → 封面裂图。
     *
     * @param  array  $content
     * @return array
     */
    private function handleVideo(array $content): array
    {
        $cover = $this->pickLocalizedPath($content['coverImage'] ?? '');

        $content['coverImage'] = $this->resolveModuleImage($cover);

        return $content;
    }

    /**
     * 把模块里的图片路径解析成可直接用的 URL。
     *
     * 与核心 image_origin() 的区别只有一处，而且是关键的一处：
     *
     *   image_origin() 解析不出本地文件时**兜底成占位图**（asset('images/placeholder.png')），
     *   原始路径就此丢失 —— 谁都救不回来（主题的 service.design.module.content
     *   过滤器拿到的是占位图 URL，不是原始路径）。
     *
     * 本方法的做法是「能解析就解析，解析不出就**保留原值**」：
     *   · 空 → ''（视图据此走「无图」分支，而不是塞一张占位图）；
     *   · 已经是 URL（http/https///data:）→ 原样；
     *   · media:// 引用、storage/ 与 static/ 前缀、public 下真实存在的文件
     *     → image_origin()（站点自己能解析的，插件替它解析掉）；
     *   · 其余（多半是主题自有资源 themes/{code}/public/…）→ **保留原值**，
     *     交给主题的过滤器或前端去解析 —— 插件不该替别人编一个假的。
     *
     * @param  string  $path
     * @return string
     */
    private function resolveModuleImage(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            || str_starts_with($path, '//') || str_starts_with($path, 'data:')) {
            return $path;
        }

        if (str_starts_with($path, 'media://') || str_starts_with($path, 'storage/')
            || str_starts_with($path, 'static/')) {
            return image_origin($path);
        }

        if (file_exists(public_path($path))) {
            return image_origin($path);
        }

        // 云存储驱动下本地可能没有副本，交给 storage_url 决定
        if (StorageService::getInstance()->isCloudDriver()) {
            return image_origin($path);
        }

        return $path;
    }

    /**
     * Handle card slider module
     *
     * 设计器把选中的商品**整份**存进 module_data（含下单时的价格 / 图片），
     * 商品改价或换图后前台还是旧数据。这里在渲染期按 id 回库刷新一次，
     * 与其它商品模块（custom-products / latest-products …）的行为对齐。
     *
     * 刷新失败（商品被删 / SKU 异常 / 库不可用）时保持原样 —— 前台宁可显示
     * 旧数据，也不要整页 500。
     *
     * @param  array  $content
     * @return array
     */
    private function handleCardSlider(array $content): array
    {
        $screens = $content['screens'] ?? [];
        if (! is_array($screens)) {
            return $content;
        }

        foreach ($screens as $index => $screen) {
            $products = $screen['products'] ?? [];
            if (! is_array($products) || $products === []) {
                continue;
            }

            $ids = $this->extractIds($products);
            if ($ids === []) {
                continue;
            }

            try {
                $fresh = ProductSimple::collection(
                    ProductRepo::getInstance()->getListByProductIDs($ids)
                )->resolve();
            } catch (\Throwable $e) {
                continue;
            }

            $byId = [];
            foreach ($fresh as $item) {
                $byId[(int) ($item['id'] ?? 0)] = $item;
            }

            $merged = [];
            foreach ($products as $product) {
                $id = (int) ($product['id'] ?? 0);
                if (isset($byId[$id])) {
                    // 存的数据打底，库里最新的覆盖（图片 / 价格 / 名称刷新）
                    $merged[] = array_merge($product, $byId[$id]);
                }
            }

            if ($merged !== []) {
                $content['screens'][$index]['products'] = $merged;
            }
        }

        return $content;
    }

    /**
     * 取多语言图片里的当前语种值。
     *
     * 字段可能是：
     *   · 字符串            → 原样返回；
     *   · 数组（按语种）   → 当前语种 → 前台语种 → 第一个非空值；
     *   · 空 / 其它类型     → 空串。
     *
     * @param  mixed  $value
     * @return string
     */
    private function pickLocalizedPath(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        if (! is_array($value) || $this->isNumericArray($value)) {
            return '';
        }

        $locale      = locale_code();
        $frontLocale = front_locale_code();

        foreach ([$locale, $frontLocale] as $key) {
            $candidate = $value[$key] ?? null;
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        foreach ($value as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return '';
    }

    /**
     * Handle icons module
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleIcons(array $content): array
    {
        $images = $content['images'] ?? [];
        if (empty($images)) {
            $content['images'] = [];

            return $content;
        }

        $processedImages = [];
        foreach ($images as $image) {
            $processedImages[] = [
                'image'    => image_origin($image['image'] ?? ''),
                'text'     => $image['text'] ?? '',
                'sub_text' => $image['sub_text'] ?? '',
                'link'     => $image['link'] ?? [],
                'url'      => $this->handleLink($image['link']['type'] ?? '', $image['link']['value'] ?? ''),
            ];
        }

        $content['images'] = $processedImages;

        return $content;
    }

    /**
     * Handle rich text module
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleRichText(array $content): array
    {
        if (isset($content['text'])) {
            if (is_array($content['text']) && ! $this->isNumericArray($content['text'])) {
                $locale          = locale_code();
                $frontLocale     = front_locale_code();
                $content['data'] = $content['text'][$locale] ?? ($content['text'][$frontLocale] ?? ($content['text'][array_key_first($content['text'])] ?? ''));
            } else {
                $content['data'] = is_string($content['text']) ? $content['text'] : '';
            }
        } else {
            $content['data'] = '';
        }

        return $content;
    }

    /**
     * Handle tab products
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleTabProducts(array $content): array
    {
        $tabs = $content['tabs'] ?? [];
        if (empty($tabs)) {
            return [];
        }

        foreach ($tabs as $index => $tab) {
            $productIds = $this->extractIds($tab['products'] ?? []);
            if ($productIds) {
                $productItems             = ProductRepo::getInstance()->getListByProductIDs($productIds);
                $tabs[$index]['products'] = $productItems->filter(fn ($product) => $product->active);
            }
        }

        $content['tabs'] = $tabs;

        return $content;
    }

    /**
     * Handle article
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleArticle(array $content): array
    {
        $articleIds          = $this->extractIds($content['articles'] ?? []);
        $content['articles'] = $articleIds
            ? ArticleRepo::getInstance()->getListByArticleIDs($articleIds)
            : collect();

        return $content;
    }

    /**
     * Handle page
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handlePage(array $content): array
    {
        $pageIds = $content['items'] ?? [];
        if (! empty($pageIds)) {
            $content['items'] = PageRepo::getInstance()->getListByPageIDs($pageIds)->jsonSerialize();
        } else {
            $content['items'] = [];
        }

        return $content;
    }

    /**
     * Handle category products - dynamically fetch latest data based on category ID and sort conditions
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleCategoryProducts(array $content): array
    {
        $categoryId = $content['category_id'] ?? 0;
        if (! $categoryId) {
            $content['products'] = collect();

            return $content;
        }

        $filters = $this->buildProductFilters([
            'category_id' => $categoryId,
            'limit'       => $content['limit'] ?? 8,
            'sort'        => $content['sort'] ?? 'sales',
            'order'       => $content['order'] ?? 'asc',
        ]);

        $content['products'] = ProductRepo::getInstance()->withActive()->list($filters);

        return $content;
    }

    /**
     * Handle brand products - get product data by brand ID
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleBrandProducts(array $content): array
    {
        $brandId = $content['brand_id'] ?? 0;
        if (! $brandId) {
            $content['products'] = collect();

            return $content;
        }

        $filters = $this->buildProductFilters([
            'brand_id' => $brandId,
            'limit'    => $content['limit'] ?? 8,
            'sort'     => $content['sort'] ?? 'sales_desc',
        ]);

        $content['products'] = ProductRepo::getInstance()->withActive()->list($filters);

        return $content;
    }

    /**
     * Handle latest products - dynamically fetch latest product data
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleLatest(array $content): array
    {
        $limit   = $content['limit'] ?? 8;
        $columns = $content['columns'] ?? 4;

        $filters = [
            'active'   => 1,
            'per_page' => $limit,
            'page'     => 1,
            'sort'     => 'created_at',
            'order'    => 'desc',
        ];

        $productItems = ProductRepo::getInstance()->withActive()->list($filters);

        $content['products'] = $productItems;

        return $content;
    }

    /**
     * Handle products
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleProducts(array $content): array
    {
        $productIds = $this->extractIds($content['products'] ?? []);
        if ($productIds) {
            $productItems        = ProductRepo::getInstance()->getListByProductIDs($productIds);
            $content['products'] = $productItems->filter(fn ($product) => $product->active);
        } else {
            $content['products'] = collect();
        }

        return $content;
    }

    /**
     * Handle images
     *
     * @throws Exception
     */
    private function handleImages($images): array
    {
        if (empty($images)) {
            return [];
        }

        $locale      = locale_code();
        $frontLocale = front_locale_code();

        foreach ($images as $index => $image) {
            if (isset($image['image'])) {
                if (is_array($image['image']) && ! $this->isNumericArray($image['image'])) {
                    $imagePath = $image['image'][$locale] ?? ($image['image'][$frontLocale] ?? ($image['image'][array_key_first($image['image'])] ?? ''));
                } else {
                    $imagePath = is_string($image['image']) ? $image['image'] : '';
                }
                $images[$index]['image'] = image_origin($imagePath);
            }

            $link = $image['link'] ?? null;
            if (! empty($link)) {
                $type  = $link['type'] ?? '';
                $value = $link['type'] == 'custom' ? ($link['value'] ?? '') : ((int) ($link['value'] ?? 0));

                $images[$index]['link']['link'] = $this->handleLink($type, $value);
            }

            $buttonLink = $image['button_link'] ?? null;
            if (! empty($buttonLink)) {
                $type  = $buttonLink['type'] ?? '';
                $value = $buttonLink['type'] == 'custom' ? ($buttonLink['value'] ?? '') : ((int) ($buttonLink['value'] ?? 0));

                $images[$index]['button_link']['link'] = $this->handleLink($type, $value);
            }
        }

        return $images;
    }

    /**
     * Handle brands module
     *
     * @param  array  $content
     * @return array
     * @throws Exception
     */
    private function handleBrands(array $content): array
    {
        $content['itemHeight']   = $content['itemHeight'] ?? 80;
        $content['padding']      = $content['padding'] ?? 12;
        $content['borderRadius'] = $content['borderRadius'] ?? 8;
        $content['borderWidth']  = $content['borderWidth'] ?? 1;
        $content['borderColor']  = $content['borderColor'] ?? '#f0f0f0';
        $content['borderStyle']  = $content['borderStyle'] ?? 'solid';

        return $content;
    }

    /**
     * Handle links
     *
     * @param  string  $type
     * @param  mixed  $value
     * @return string
     * @throws Exception
     */
    private function handleLink(string $type, $value): string
    {
        return Link::getInstance()->link($type, $value);
    }

    /**
     * Build product query filters
     *
     * @param  array  $params
     * @return array
     */
    private function buildProductFilters(array $params): array
    {
        $filters = [
            'active'   => 1,
            'per_page' => $params['limit'] ?? 8,
            'page'     => 1,
        ];

        if (isset($params['category_id'])) {
            $filters['category_id'] = $params['category_id'];
        }
        if (isset($params['brand_id'])) {
            $filters['brand_id'] = $params['brand_id'];
        }

        if (! empty($params['sort'])) {
            $sortInfo         = $this->parseSortField($params['sort'], $params['order'] ?? 'desc');
            $filters['sort']  = $sortInfo['field'];
            $filters['order'] = $sortInfo['order'];
        }

        return $filters;
    }

    /**
     * Parse sort field, return mapped field name and sort direction
     *
     * @param  string  $sort
     * @param  string  $defaultOrder
     * @return array
     */
    private function parseSortField(string $sort, string $defaultOrder = 'desc'): array
    {
        $sortParts = explode('_', $sort);
        $sortField = $sortParts[0];
        $sortOrder = $sortParts[1] ?? $defaultOrder;

        $fieldMap = [
            'price'    => 'ps.price',
            'created'  => 'created_at',
            'updated'  => 'updated_at',
            'sales'    => 'sales_count',
            'viewed'   => 'viewed_count',
            'position' => 'position',
        ];

        // If field is not in map or is 'rating' (removed field), use default sales sorting
        if (! isset($fieldMap[$sortField]) || $sortField === 'rating') {
            return [
                'field' => 'sales_count',
                'order' => 'desc',
            ];
        }

        return [
            'field' => $fieldMap[$sortField],
            'order' => $sortOrder,
        ];
    }

    /**
     * Extract ID array from mixed format
     *
     * @param  mixed  $items
     * @return array
     */
    private function extractIds($items): array
    {
        if (empty($items)) {
            return [];
        }

        $ids = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                $id = is_array($item) ? ($item['id'] ?? null) : $item;
                if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                    $id = (int) $id;
                    if ($id > 0) {
                        $ids[] = $id;
                    }
                }
            }
        } elseif (is_int($items) || (is_string($items) && ctype_digit($items))) {
            $ids = [(int) $items];
        }

        return array_values(array_unique($ids));
    }
}
