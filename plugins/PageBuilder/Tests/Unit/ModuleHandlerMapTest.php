<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL-3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Repositories\ModuleRepo;
use Plugin\PageBuilder\Services\DesignService;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;
use ReflectionMethod;

/**
 * 通用模块的「规范 code → handler」契约。
 *
 * 背景（2026-12-10）：handler map 曾经只认**旧模块名**（image401 / image402 /
 * image200 / image300 / image301 / brand / tab_product / icons / rich_text / page …），
 * 而模块库 `ModuleRepo` 里的**规范 code** 是 slideshow / custom-products /
 * category-products / latest-products / rich-text / single-image / four-image /
 * four-image-plus / left-image-right-text / brands / brand-products / card-slider /
 * multi-row-images / image-text-list / article / video。
 *
 * 后果：规范 code 落在 map 之外 = 那个模块的图片**不被解析**
 * （`src` 拿到相对路径 → 前台裂图）、商品数据**不刷新**（价格/图片陈旧）。
 * 2026-12-10 basennova 主题适配时实测命中：`left-image-right-text` 的图裂了。
 *
 * 契约一：模块库里的每一个规范 code，要么在 handler map 里有对应 handler，
 * 要么在 NO_HANDLER_NEEDED 里**显式豁免**并写明理由（不许默默漏掉）。
 *
 * 契约二（模块图的解析规则）：**站点能解析就解析成绝对 URL，解析不出就保留
 * 原值**。核心 image_origin() 解析不出本地文件时会兜底成占位图，原始路径
 * 就此丢失 —— 主题自有资源（themes/{code}/public/…）再也认不出来，
 * 前台只剩一张灰图。插件不替别人编假值。
 */
class ModuleHandlerMapTest extends BaseTestCase
{
    /**
     * 视图直接读 content、无需 handler 的规范 code（code => 理由）。
     */
    private const NO_HANDLER_NEEDED = [
        'rich-text' => '视图直接渲染 $content["content"]，多语言归一化已在 normalizeMultilingualFields() 里完成',
    ];

    /**
     * 读出 handler map（私有方法）。
     */
    private function handlerMap(): array
    {
        $method = new ReflectionMethod(DesignService::class, 'getModuleHandlerMap');
        $method->setAccessible(true);

        return $method->invoke(DesignService::getInstance());
    }

    /**
     * 模块库里的规范 code 列表（真相源 = ModuleRepo）。
     */
    private function canonicalCodes(): array
    {
        $codes = [];
        foreach (ModuleRepo::getModules() as $module) {
            if (! empty($module['code'])) {
                $codes[] = $module['code'];
            }
        }

        return $codes;
    }

    public function test_module_library_exposes_canonical_codes(): void
    {
        $codes = $this->canonicalCodes();

        $this->assertNotEmpty($codes, 'ModuleRepo 没吐出任何模块 code');
        $this->assertContains('left-image-right-text', $codes);
        $this->assertContains('card-slider', $codes);
        $this->assertContains('video', $codes);
    }

    public function test_every_canonical_module_code_has_a_handler_or_is_explicitly_exempt(): void
    {
        $map     = $this->handlerMap();
        $missing = [];

        foreach ($this->canonicalCodes() as $code) {
            if (isset(self::NO_HANDLER_NEEDED[$code])) {
                continue;
            }

            if (! isset($map[$code])) {
                $missing[] = $code;
            }
        }

        $this->assertSame(
            [],
            $missing,
            '这些规范 code 没有 handler（图片不会过 image_origin()、商品不会刷新）：'
            .implode(', ', $missing)
            .'。要么补 handler，要么写进 NO_HANDLER_NEEDED 并说明理由。'
        );
    }

    public function test_legacy_module_names_are_still_mapped_for_backward_compatibility(): void
    {
        $map = $this->handlerMap();

        // 存量数据里可能还有旧 code（image401 / rich_text …），不能因此崩掉
        foreach (['image401', 'image402', 'rich_text', 'brand', 'tab_product', 'icons', 'page'] as $legacy) {
            $this->assertArrayHasKey($legacy, $map, "旧模块名 {$legacy} 丢了映射，存量数据会退化成未处理");
        }
    }

    public function test_left_image_right_text_resolves_image_to_absolute_url(): void
    {
        $content = DesignService::getInstance()->handleModuleContent('left-image-right-text', [
            'image' => 'storage/demo/banner-1.jpg',
        ]);

        $this->assertNotSame(
            'storage/demo/banner-1.jpg',
            $content['image'] ?? null,
            'left-image-right-text 的图片没有解析成绝对 URL → 前台 src 是相对路径 → 裂图'
        );
        $this->assertStringStartsWith(
            'http',
            (string) ($content['image'] ?? ''),
            'left-image-right-text 的图片没有解析成绝对 URL'
        );
    }

    public function test_left_image_right_text_resolves_multilingual_image_to_absolute_url(): void
    {
        $content = DesignService::getInstance()->handleModuleContent('left-image-right-text', [
            'image' => [
                'en'    => 'storage/demo/banner-1-en.jpg',
                'zh_cn' => 'storage/demo/banner-1-cn.jpg',
            ],
        ]);

        $this->assertIsString($content['image'] ?? null, '多语言图片没有归一化成当前语种的字符串');
        $this->assertStringStartsWith('http', (string) ($content['image'] ?? ''));
    }

    public function test_video_resolves_cover_image_to_absolute_url(): void
    {
        $content = DesignService::getInstance()->handleModuleContent('video', [
            'coverImage' => 'storage/demo/banner-1.jpg',
        ]);

        $this->assertNotSame(
            'storage/demo/banner-1.jpg',
            $content['coverImage'] ?? null,
            'video 的封面图没有解析成绝对 URL → 前台 poster 是相对路径 → 裂图'
        );
        $this->assertStringStartsWith('http', (string) ($content['coverImage'] ?? ''));
    }

    /**
     * 站点解析不出的路径（多半是主题自有资源 themes/{code}/public/…）
     * **必须保留原值**。
     *
     * 核心 image_origin() 解析不出本地文件时会兜底成占位图
     * （asset('images/placeholder.png')），原始路径就此丢失 —— 主题的
     * service.design.module.content 过滤器拿到的是占位图 URL，不是原始路径，
     * 主题资源就再也救不回来（前台只剩一张灰图）。
     */
    public function test_unresolvable_path_is_preserved_instead_of_becoming_placeholder(): void
    {
        $path = 'images/theme-owned/banner.webp';

        $content = DesignService::getInstance()->handleModuleContent('left-image-right-text', [
            'image' => $path,
        ]);

        $this->assertSame(
            $path,
            $content['image'] ?? '',
            '站点解析不出的路径被改写成了别的值（多半是占位图）→ 原始路径丢失，主题资源无法再解析'
        );
    }

    public function test_absolute_url_is_left_untouched(): void
    {
        $url = 'https://cdn.example.com/banner.jpg';

        $content = DesignService::getInstance()->handleModuleContent('left-image-right-text', [
            'image' => $url,
        ]);

        $this->assertSame($url, $content['image'] ?? '', '已经是绝对 URL 的图片被改写了');
    }

    public function test_empty_image_stays_empty(): void
    {
        $content = DesignService::getInstance()->handleModuleContent('left-image-right-text', [
            'image' => '',
        ]);

        $this->assertSame('', $content['image'] ?? '', '空图不应被兜底成占位图（视图靠它判断「无图」分支）');
    }
}
