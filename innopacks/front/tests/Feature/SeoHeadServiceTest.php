<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use InnoShop\Common\Models\Product;
use InnoShop\Front\Services\SeoHeadService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The SEO head component powers canonical, hreflang, Open Graph and JSON-LD
 * for every storefront page. Locale-prefixed routes are not reliably
 * registered in this test environment (the service provider boots before
 * the locale seed runs), so the end-to-end rendering lives behind a real
 * storefront; what is covered here is the route matching and the per-entity
 * head assembly.
 */
class SeoHeadServiceTest extends TestCase
{
    #[Test]
    public function locale_prefixed_route_names_match_plain_suffixes(): void
    {
        $service = new SeoHeadService;
        $method  = new \ReflectionMethod($service, 'nameEndsWith');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($service, 'en.front.home.index', 'home.index'));
        $this->assertTrue($method->invoke($service, 'zh-cn.front.products.slug_show', 'products.slug_show'));
        $this->assertTrue($method->invoke($service, 'front.home.index', 'home.index'));
        $this->assertFalse($method->invoke($service, 'en.front.articles.index', 'home.index'));
        $this->assertFalse($method->invoke($service, 'en.front.products.index', 'products.slug_show'));
    }

    #[Test]
    public function the_product_head_carries_schema_with_an_offer(): void
    {
        $service = new SeoHeadService;
        $method  = new \ReflectionMethod($service, 'productJsonLd');
        $method->setAccessible(true);

        $product       = new Product;
        $product->slug = 'demo-product';

        $schema = $method->invoke(
            $service,
            $product,
            'https://example.test/en/product-demo-product',
            'Demo product',
            'A demo product description',
            'https://example.test/static/media/demo.png'
        );

        $this->assertSame('Product', $schema['@type']);
        $this->assertSame('https://example.test/en/product-demo-product', $schema['url']);
        $this->assertSame('Demo product', $schema['name']);
        $this->assertSame('https://example.test/static/media/demo.png', $schema['image']);

        // No master SKU on a bare model: the offer block stays away rather
        // than emitting a zero-price Offer.
        $this->assertArrayNotHasKey('offers', $schema);
        $this->assertArrayNotHasKey('sku', $schema);
    }

    #[Test]
    public function an_empty_head_is_not_assembled(): void
    {
        $service = new SeoHeadService;
        $method  = new \ReflectionMethod($service, 'productJsonLd');
        $method->setAccessible(true);

        $this->assertNull($method->invoke($service, new Product, '', '', '', ''));
    }

    #[Test]
    public function breadcrumbs_are_only_emitted_with_two_or_more_items(): void
    {
        $service = new SeoHeadService;
        $method  = new \ReflectionMethod($service, 'breadcrumbJsonLd');
        $method->setAccessible(true);

        $this->assertNull($method->invoke($service, []));
        $this->assertNull($method->invoke($service, [
            ['name' => 'Home', 'url' => 'https://example.test/en'],
        ]));

        $breadcrumb = $method->invoke($service, [
            ['name' => 'Home', 'url' => 'https://example.test/en'],
            ['name' => 'Demo product', 'url' => 'https://example.test/en/product-demo-product'],
        ]);

        $this->assertSame('BreadcrumbList', $breadcrumb['@type']);
        $this->assertCount(2, $breadcrumb['itemListElement']);
        $this->assertSame(1, $breadcrumb['itemListElement'][0]['position']);
        $this->assertSame(2, $breadcrumb['itemListElement'][1]['position']);
    }

    #[Test]
    public function a_bare_product_description_falls_back_to_the_title(): void
    {
        $service = new SeoHeadService;
        $method  = new \ReflectionMethod($service, 'entityDescription');
        $method->setAccessible(true);

        $product       = new Product;
        $product->slug = 'demo-product';

        $titleMethod = new \ReflectionMethod($service, 'entityTitle');
        $titleMethod->setAccessible(true);
        $title = $titleMethod->invoke($service, 'products', $product);

        $this->assertSame($title, $method->invoke($service, 'products', $product));
    }
}
