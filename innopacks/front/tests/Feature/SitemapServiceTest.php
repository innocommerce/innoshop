<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use InnoShop\Common\Models\Category;
use InnoShop\Front\Services\SitemapService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Sitemap\Sitemap;
use Tests\TestCase;

/**
 * The sitemap is built per locale, so the routes it links to have to be
 * resolved through the locale prefixed route names. The old implementation
 * hardcoded the locale-less route name and threw on a multi-language store.
 */
class SitemapServiceTest extends TestCase
{
    #[Test]
    public function a_missing_route_resolves_to_an_empty_string(): void
    {
        // No route named "definitely.not.a.route" exists, so the resolver
        // must degrade to an empty string instead of throwing.
        $this->assertSame('', SitemapService::frontRoute('en', 'definitely.not.a.route'));
    }

    #[Test]
    public function the_misc_sitemap_only_lists_the_indexable_pages(): void
    {
        $sitemap = Sitemap::create();

        $service = new SitemapService;
        $method  = new \ReflectionMethod($service, 'addMisc');
        $method->invoke($service, $sitemap, 'en');

        $urls = [];
        foreach ($sitemap->getTags() as $tag) {
            $urls[] = $tag->url;
        }

        $this->assertNotEmpty($urls, 'the misc sitemap should not be empty');

        foreach ($urls as $url) {
            $this->assertStringNotContainsString('/login', $url);
            $this->assertStringNotContainsString('/register', $url);
        }
    }

    #[Test]
    public function the_misc_sitemap_lists_the_articles_index(): void
    {
        $sitemap = Sitemap::create();

        $service = new SitemapService;
        $method  = new \ReflectionMethod($service, 'addMisc');
        $method->invoke($service, $sitemap, 'en');

        $urls = [];
        foreach ($sitemap->getTags() as $tag) {
            $urls[] = $tag->url;
        }

        $this->assertNotEmpty(
            array_filter($urls, fn (string $url) => str_contains($url, '/articles')),
            'the article list page is indexable and must be listed in the sitemap'
        );
    }

    #[Test]
    public function media_urls_are_percent_encoded(): void
    {
        $url = SitemapService::imageUrl('https://example.test/花菇/天白花菇.png');

        $this->assertNotSame('', $url);
        $this->assertDoesNotMatchRegularExpression(
            '/[^\x20-\x7E]/',
            $url,
            'the image location must not contain raw non-ASCII characters'
        );
        $this->assertStringContainsString('%E8%8A%B1%E8%8F%87', $url);
        $this->assertStringContainsString('%E5%A4%A9%E7%99%BD%E8%8A%B1%E8%8F%87.png', $url);
    }

    #[Test]
    public function relative_media_paths_are_percent_encoded(): void
    {
        // image_origin() only resolves a relative path when the file exists,
        // otherwise it falls back to the placeholder image.
        $relative = 'static/media/花菇/天白花菇.png';
        $path     = public_path($relative);
        $created  = ! is_file($path);

        if ($created) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }
            file_put_contents($path, 'fixture');
        }

        try {
            $url = SitemapService::imageUrl($relative);

            $this->assertStringContainsString('/static/media/', $url);
            $this->assertDoesNotMatchRegularExpression(
                '/[^\x20-\x7E]/',
                $url,
                'the image location must not contain raw non-ASCII characters'
            );
            $this->assertStringContainsString('%E8%8A%B1%E8%8F%87', $url);
        } finally {
            if ($created) {
                unlink($path);
            }
        }
    }

    #[Test]
    public function an_empty_media_path_resolves_to_an_empty_string(): void
    {
        $this->assertSame('', SitemapService::imageUrl(''));
        $this->assertSame('', SitemapService::imageUrl(null));
    }

    #[Test]
    public function entity_urls_use_the_slug_route_for_every_locale(): void
    {
        $item       = new Category;
        $item->slug = 'mushroom-feet';

        $en = SitemapService::entityUrl('en', 'categories', $item);
        $cn = SitemapService::entityUrl('zh-cn', 'categories', $item);

        $this->assertStringContainsString('/en/', $en);
        $this->assertStringContainsString('mushroom-feet', $en);
        $this->assertStringContainsString('/zh-cn/', $cn);
        $this->assertStringContainsString('mushroom-feet', $cn);
    }

    #[Test]
    public function alternates_cover_every_enabled_locale_plus_x_default(): void
    {
        $service = new SitemapService;
        $method  = new \ReflectionMethod($service, 'alternates');
        $method->setAccessible(true);

        $alternates = $method->invoke(
            $service,
            fn (string $locale) => 'https://example.test/'.$locale.'/product-demo'
        );

        $locales = array_column($alternates, 'locale');

        foreach (enabled_locale_codes() as $code) {
            $this->assertContains($code, $locales, 'every enabled locale needs an alternate');
        }

        $this->assertContains('x-default', $locales, 'an x-default alternate is required');
    }
}
