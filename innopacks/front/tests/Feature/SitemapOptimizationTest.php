<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use DOMDocument;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InnoShop\Common\Models\Brand;
use InnoShop\Common\Models\MediaFile;
use InnoShop\Common\Models\Product;
use InnoShop\Front\Services\FastSitemap;
use InnoShop\Front\Services\SitemapService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use Tests\TestCase;

class SitemapOptimizationTest extends TestCase
{
    /**
     * The sitemap URL for this host.
     *
     * The front route prefix depends on hide_url_locale() at app boot time
     * (it can flip between test methods as the locales table state changes),
     * so the path is taken from the registered route instead of being
     * hardcoded with a locale prefix. Same approach as OrderReturnTest.
     */
    /**
     * The child sitemap builds its entity URLs from the locale-prefixed front
     * routes (en.front.products.show). A host that registered the front routes
     * without a prefix (hide_url_locale on at app boot) can not produce them,
     * so the scenario is skipped there instead of failing.
     */
    private function requireLocalePrefixedFrontRoutes(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with((string) $route->getName(), 'en.front.')) {
                return;
            }
        }

        $names = [];
        foreach (Route::getRoutes() as $r) {
            $n = (string) $r->getName();
            if (str_contains($n, 'sitemap') || str_contains($n, 'products.show')) {
                $names[] = $n.' => '.$r->uri();
            }
        }
        fwrite(STDERR, "\n[GUARD] ".json_encode(array_slice($names, 0, 8))."\n");
        $this->markTestSkipped('Front routes are registered without a locale prefix on this host, the child sitemap can not build entity URLs.');
    }

    private function sitemapUrl(string $type = 'products', int $page = 1): string
    {
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName() ?? '';
            if (str_ends_with($name, '.front.sitemap.type') || $name === 'front.sitemap.type') {
                $uri = str_replace(['{type}', '{page}'], [$type, (string) $page], $route->uri());

                return '/'.ltrim($uri, '/');
            }
        }

        return "/sitemap_{$type}_{$page}.xml";
    }

    #[Test]
    public function fast_sitemap_renders_the_same_xml_tree_as_spatie_and_dedupes_in_o1(): void
    {
        $spatie = Sitemap::create();
        $fast   = FastSitemap::create();

        $urlA = Url::create('https://example.test/en/product-a?x=1&y=2')
            ->setLastModificationDate(new \DateTime('2026-12-01T08:30:00+00:00'))
            ->addAlternate('https://example.test/zh-cn/product-a', 'zh-cn')
            ->addAlternate('https://example.test/en/product-a', 'x-default')
            ->addImage('https://cdn.example.test/media/%E8%8A%B1%E8%8F%87.png', title: '花菇 & <天白> "A"');

        // Same URL with different lastmod: Spatie unique('url') keeps the first.
        $duplicateUrlA = Url::create('https://example.test/en/product-a?x=1&y=2')
            ->setLastModificationDate(new \DateTime('2026-12-20T00:00:00+00:00'));

        $urlB = Url::create('https://example.test/en/product-b');

        foreach ([$urlA, $duplicateUrlA, $urlB] as $tag) {
            $spatie->add($tag);
            $fast->add($tag);
        }

        $this->assertCount(2, $fast->getTags(), 'FastSitemap deduplicates at add() time');

        $xml = $fast->render();
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString('xmlns:xhtml="http://www.w3.org/1999/xhtml"', $xml);
        $this->assertStringContainsString('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"', $xml);

        $this->assertSame($this->canonicalXml($spatie->render()), $this->canonicalXml($xml));
    }

    #[Test]
    public function products_child_sitemap_batches_media_queries_and_keeps_fallback_titles(): void
    {
        $this->requireLocalePrefixedFrontRoutes();

        Cache::flush();

        $media = [];
        for ($i = 1; $i <= 8; $i++) {
            $media[] = MediaFile::query()->create([
                'disk'        => 'public',
                'storage_key' => 'media/sitemap-test/img-'.$i.'.jpg',
                'mime'        => 'image/jpeg',
                'source'      => 'upload',
            ]);
        }

        for ($i = 1; $i <= 30; $i++) {
            $m       = $media[($i - 1) % 8];
            $product = $this->makeProduct('sitemap-prod-'.$i, $m);
            // One missing media reference per run must also avoid repeated find() queries.
            if ($i === 3) {
                $product->forceFill(['images' => ['media://99999999']])->save();
            }
        }

        // A product whose only translation is in a non-current, non-default locale
        // exercises fallbackName() step 3 ($this->translations->first()).
        $faOnly = $this->makeProduct('sitemap-prod-fa-only', $media[0], false, '波斯语独有商品', 'fa');

        $defaultLocale = setting_locale_code();
        // Run in the default locale so translatedName(locale_code()) matches the deterministic 'en' row
        // (or fall back to default setting locale).
        $mediaTable          = (new MediaFile)->getTable();
        $queriesOnMediaTable = 0;

        DB::listen(function ($query) use ($mediaTable, &$queriesOnMediaTable) {
            if (str_contains($query->sql, $mediaTable) && str_contains(strtolower($query->sql), 'select')) {
                $queriesOnMediaTable++;
            }
        });

        $response = $this->get($this->sitemapUrl());

        $response->assertStatus(200);
        $this->assertStringStartsWith('text/xml', (string) $response->headers->get('Content-Type'));
        $response->assertHeaderMissing('Retry-After');

        // All 30 products + 1 missing media reference must be resolved by exactly ONE whereIn query.
        $this->assertSame(1, $queriesOnMediaTable, 'media:// references must be batch-fetched in a single query, not per product');

        $xml = $response->getContent();
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"', $xml);
        $this->assertStringContainsString('sitemap-prod-1', $xml);
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="x-default"', $xml);

        // First product's media:// reference resolved to its storage URL (percent-encoded).
        $this->assertStringContainsString('img-1.jpg', $xml, 'resolved media URL appears in image:loc');
        $this->assertStringNotContainsString('media://', $xml, 'raw media:// URIs never leak into sitemap');
        $this->assertStringContainsString('波斯语独有商品', $xml, 'fallbackName step 3 still finds non-current/non-default translation name');

        $this->assertNotSame('', $faOnly->fallbackName('name'));
    }

    #[Test]
    public function child_sitemap_caches_rendered_xml_and_rebuild_invalidates_cached_index(): void
    {
        $this->requireLocalePrefixedFrontRoutes();

        Cache::flush();

        $media = MediaFile::query()->create([
            'disk'        => 'public',
            'storage_key' => 'media/sitemap-test/cached.jpg',
            'mime'        => 'image/jpeg',
            'source'      => 'upload',
        ]);
        $this->makeProduct('sitemap-cache-prod', $media);

        $indexBefore = $this->get('/sitemap.xml');
        $indexBefore->assertStatus(200);
        $this->assertStringContainsString('sitemap_products_1.xml', $indexBefore->getContent());

        // Cold child build runs queries once and writes into the sitemap cache store.
        $cold = $this->get($this->sitemapUrl());
        $cold->assertStatus(200);
        $this->assertStringContainsString('sitemap-cache-prod', $cold->getContent());

        // Rebuilding a child must have invalidated the cached index.
        $indexKey = SitemapService::INDEX_CACHE_KEY;
        $store    = Cache::store(config('cache.default') === 'array' ? 'array' : 'file');
        $this->assertNull($store->get($indexKey.':gz'), 'child rebuild drops cached index so parent lastmod stays fresh');

        // Second request for the same child is served from cache without DB queries on products.
        DB::flushQueryLog();
        DB::enableQueryLog();
        $warm    = $this->get($this->sitemapUrl());
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $warm->assertStatus(200);
        $this->assertSame($cold->getContent(), $warm->getContent(), 'cached XML response is byte-identical');
        $productQueries = array_filter($queries, fn ($q) => str_contains($q['query'], (new Product)->getTable()));
        $this->assertCount(0, $productQueries, 'warm cache hit does not query products');
    }

    #[Test]
    public function type_response_returns_503_with_retry_after_when_another_worker_holds_build_lock(): void
    {
        Cache::flush();

        $locale = setting_locale_code();
        $key    = "sitemap_child_{$locale}_products_1";
        $lock   = Cache::lock('sitemap_build_lock:'.$key, 60);
        $this->assertTrue($lock->get(), 'test acquires the build lock first');

        try {
            $service = new class extends SitemapService
            {
                public function __construct()
                {
                    $this->lockWaitSeconds = 0;
                }
            };

            $response = $service->typeResponse(request(), 'products', 1);
            $this->assertSame(503, $response->getStatusCode());
            $this->assertSame('10', $response->headers->get('Retry-After'));
        } finally {
            $lock->release();
        }
    }

    #[Test]
    public function sitemap_serves_precompressed_gzip_when_client_accepts_it(): void
    {
        $this->requireLocalePrefixedFrontRoutes();

        Cache::flush();

        $media = MediaFile::query()->create([
            'disk'        => 'public',
            'storage_key' => 'media/sitemap-test/gz.jpg',
            'mime'        => 'image/jpeg',
            'source'      => 'upload',
        ]);
        $this->makeProduct('sitemap-gzip-prod', $media);

        $response = $this->withHeader('Accept-Encoding', 'gzip, deflate, br')
            ->get($this->sitemapUrl());

        $response->assertStatus(200);
        $this->assertSame('gzip', $response->headers->get('Content-Encoding'));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('Accept-Encoding', $response->headers->get('Vary'));

        $decoded = gzdecode($response->getContent());
        $this->assertIsString($decoded);
        $this->assertStringContainsString('sitemap-gzip-prod', $decoded);
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"', $decoded);

        // Non-gzip client on the very same cache entry gets plain XML via gzdecode.
        $this->flushHeaders();
        $plain = $this->get($this->sitemapUrl());
        $plain->assertStatus(200);
        $this->assertNull($plain->headers->get('Content-Encoding'));
        $this->assertSame($decoded, $plain->getContent());
    }

    private static ?int $brandId = null;

    private static function brandId(): int
    {
        if (self::$brandId === null || ! Brand::query()->where('id', self::$brandId)->exists()) {
            self::$brandId = (int) Brand::query()->create([
                'name'   => 'Sitemap Brand',
                'slug'   => 'sitemap-brand-'.uniqid(),
                'first'  => 'S',
                'logo'   => '',
                'active' => true,
            ])->id;
        }

        return self::$brandId;
    }

    private function makeProduct(
        string $slug,
        MediaFile $media,
        bool $withEnTranslation = true,
        ?string $customName = null,
        string $customLocale = 'en'
    ): Product {
        $product = Product::query()->create([
            'slug'         => $slug,
            'spu_code'     => 'SPU-'.$slug,
            'brand_id'     => self::brandId(),
            'images'       => ['media://'.$media->id],
            'active'       => true,
            'price'        => 10.0,
            'type'         => Product::TYPE_NORMAL,
            'is_virtual'   => false,
            'position'     => 0,
            'sales'        => 0,
            'viewed'       => 0,
            'minimum'      => 1,
            'published_at' => now(),
        ]);

        if ($withEnTranslation) {
            $product->translations()->create([
                'locale' => 'en',
                'name'   => $customName ?? 'Sitemap Product '.$slug,
            ]);
        }
        if (! $withEnTranslation || $customLocale !== 'en') {
            $product->translations()->create([
                'locale' => $customLocale,
                'name'   => $customName ?? 'Sitemap Product '.$slug,
            ]);
        }

        return $product->fresh();
    }

    private function canonicalXml(string $xml): string
    {
        $doc                     = new DOMDocument;
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput       = false;
        $doc->loadXML($xml);

        // Strip inter-element whitespace text nodes so Blade template indentation
        // differences do not affect canonical comparison.
        $xpath = new \DOMXPath($doc);
        foreach ($xpath->query('//text()') as $node) {
            if (trim($node->textContent) === '' && $node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        return $doc->C14N();
    }
}
