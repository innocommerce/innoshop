<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Services;

use Exception;
use Illuminate\Support\Facades\Route;
use InnoShop\Common\Repositories\ArticleRepo;
use InnoShop\Common\Repositories\CategoryRepo;
use InnoShop\Common\Repositories\PageRepo;
use InnoShop\Common\Repositories\ProductRepo;

/**
 * Resolves the SEO head data (canonical, hreflang, Open Graph, JSON-LD) for
 * the current request. The blade component <x-seo-head /> renders whatever
 * this returns, so themes get full head markup with a single tag and can
 * override the component blade if they need custom markup.
 *
 * The entity is resolved from the matched route instead of view data: head
 * generation then works regardless of which controller or theme rendered
 * the page, and stays correct for plugins that reuse the stock routes.
 */
class SeoHeadService extends BaseService
{
    /**
     * Route-name suffix (after the optional "{locale}.front." prefix) to the
     * entity type it shows.
     */
    private const ENTITY_ROUTES = [
        'products.show'        => 'products',
        'products.slug_show'   => 'products',
        'categories.show'      => 'categories',
        'categories.slug_show' => 'categories',
        'articles.show'        => 'articles',
        'articles.slug_show'   => 'articles',
        'pages.show'           => 'pages',
        'pages.slug_show'      => 'pages',
    ];

    /**
     * Detect everything the head component needs for the current route.
     *
     * @return array{
     *   type: string,
     *   canonical: string,
     *   alternates: array<int, array{locale: string, url: string}>,
     *   title: string,
     *   description: string,
     *   image: string,
     *   jsonld: array<int, array<string, mixed>>
     * }|null  null when the route carries no SEO data (login, account, ...).
     *
     * @throws Exception
     */
    public function detect(): ?array
    {
        $routeName = (string) Route::currentRouteName();
        if ($routeName === '') {
            return null;
        }

        if ($this->nameEndsWith($routeName, 'home.index')) {
            return $this->homeHead();
        }

        foreach (self::ENTITY_ROUTES as $suffix => $type) {
            if (! $this->nameEndsWith($routeName, $suffix)) {
                continue;
            }

            $locale = $this->currentLocaleCode();
            $entity = $this->resolveEntity($type, $suffix, $routeName);
            if ($entity === null) {
                return null;
            }

            return $this->entityHead($locale, $type, $entity);
        }

        // Locale-scoped listing pages (products / articles / brands) get a
        // canonical + alternates, but no entity JSON-LD.
        foreach (['products.index', 'articles.index', 'brands.index'] as $suffix) {
            if ($this->nameEndsWith($routeName, $suffix)) {
                return $this->listingHead($suffix);
            }
        }

        return null;
    }

    /**
     * Head data for the storefront home page.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    protected function homeHead(): array
    {
        $locale      = $this->currentLocaleCode();
        $canonical   = SitemapService::frontRoute($locale, 'home.index');
        $storeName   = front_store_name();
        $title       = (string) (system_setting_locale('meta_title', '') ?: $storeName);
        $description = trim(strip_tags((string) system_setting_locale('meta_description', '')));

        return [
            'type'        => 'home',
            'canonical'   => $canonical,
            'alternates'  => $this->listingAlternates('home.index'),
            'title'       => $title,
            'description' => $description,
            'image'       => SitemapService::imageUrl(system_setting('front_logo', '')),
            'jsonld'      => array_values(array_filter([
                $this->organizationJsonLd($storeName, $canonical),
                $this->webSiteJsonLd($storeName, $canonical),
            ], fn ($item) => $item !== null)),
        ];
    }

    /**
     * Head data for a page showing one entity (product, category, article, page).
     *
     * @param  string  $locale
     * @param  string  $type
     * @param  mixed  $entity
     * @return array<string, mixed>
     * @throws Exception
     */
    protected function entityHead(string $locale, string $type, $entity): array
    {
        $canonical   = SitemapService::entityUrl($locale, $type, $entity);
        $title       = $this->entityTitle($type, $entity);
        $description = $this->entityDescription($type, $entity);
        $image       = SitemapService::imageUrl($entity->image ?? '');

        $jsonld = match ($type) {
            'products' => array_values(array_filter([
                $this->productJsonLd($entity, $canonical, $title, $description, $image),
                $this->breadcrumbJsonLd($this->productBreadcrumbs($entity, $locale)),
            ], fn ($item) => $item !== null)),
            'articles' => array_values(array_filter([
                $this->articleJsonLd($entity, $canonical, $title, $description, $image),
                $this->breadcrumbJsonLd($this->simpleBreadcrumbs($canonical, $title)),
            ], fn ($item) => $item !== null)),
            'categories' => array_values(array_filter([
                $this->breadcrumbJsonLd($this->categoryBreadcrumbs($entity, $canonical, $title)),
            ], fn ($item) => $item !== null)),
            default => array_values(array_filter([
                $this->webPageJsonLd($canonical, $title, $description),
            ], fn ($item) => $item !== null)),
        };

        return [
            'type'       => $type,
            'canonical'  => $canonical,
            'alternates' => SitemapService::alternates(
                fn (string $code) => SitemapService::entityUrl($code, $type, $entity)
            ),
            'title'       => $title,
            'description' => $description,
            'image'       => $image,
            'jsonld'      => $jsonld,
        ];
    }

    /**
     * Head data for locale-scoped listing pages (products, articles, brands).
     *
     * @param  string  $suffix
     * @return array<string, mixed>
     * @throws Exception
     */
    protected function listingHead(string $suffix): array
    {
        $locale      = $this->currentLocaleCode();
        $canonical   = $this->listingUrl($suffix, $locale);
        $title       = self::listingTitle($suffix);
        $description = self::listingDescription($suffix);

        return [
            'type'        => 'listing',
            'canonical'   => $canonical,
            'alternates'  => $this->listingAlternates($suffix),
            'title'       => $title,
            'description' => $description,
            'image'       => SitemapService::imageUrl(system_setting('front_logo', '')),
            'jsonld'      => [],
        ];
    }

    /**
     * Resolve the entity the current route shows.
     *
     * @param  string  $type
     * @param  string  $suffix
     * @param  string  $routeName
     * @return mixed
     */
    protected function resolveEntity(string $type, string $suffix, string $routeName): mixed
    {
        $parameters = Route::current()->parameters();

        // Model-bound routes (xxx.show) hand over the model directly.
        foreach ($parameters as $parameter) {
            if (is_object($parameter) && ! $parameter instanceof \Illuminate\Routing\Route) {
                return $parameter;
            }
        }

        // Slug routes (xxx.slug_show) carry the slug as a string parameter.
        $slug = '';
        foreach ($parameters as $parameter) {
            if (is_string($parameter) && $parameter !== '') {
                $slug = $parameter;
                break;
            }
        }

        if (str_contains($suffix, 'pages')) {
            // page-{slug} route may also match a registered per-page route name.
            return $slug !== ''
                ? PageRepo::getInstance()->builder(['active' => true])->where('slug', $slug)->first()
                : null;
        }

        $repo = match ($type) {
            'products'   => ProductRepo::getInstance(),
            'categories' => CategoryRepo::getInstance(),
            'articles'   => ArticleRepo::getInstance(),
            default      => null,
        };

        if ($repo === null || $slug === '') {
            return null;
        }

        return $repo->withActive()->builder(['slug' => $slug])->first();
    }

    /**
     * The page title: meta title, falling back to the entity name.
     *
     * @param  string  $type
     * @param  mixed  $entity
     * @return string
     */
    protected function entityTitle(string $type, mixed $entity): string
    {
        $metaTitle = trim((string) $entity->translate(locale_code(), 'meta_title'));
        if ($metaTitle !== '') {
            return $metaTitle;
        }

        $name = match ($type) {
            'articles' => $entity->fallbackName('title'),
            'pages'    => $entity->fallbackName('title'),
            default    => $entity->fallbackName('name'),
        };

        return trim(strip_tags((string) $name));
    }

    /**
     * The meta description: entity meta description, then summary, then a
     * clipped content excerpt — anything beats an empty description, and a
     * title-shaped one beats all three.
     *
     * @param  string  $type
     * @param  mixed  $entity
     * @return string
     */
    protected function entityDescription(string $type, mixed $entity): string
    {
        $metaDescription = trim((string) $entity->translate(locale_code(), 'meta_description'));
        if ($metaDescription !== '') {
            return $metaDescription;
        }

        $summary = trim(strip_tags((string) ($entity->translate(locale_code(), 'summary') ?: $entity->translate(locale_code(), 'content'))));
        if ($summary === '') {
            // Last resort: the name, so og/twitter never show an empty snippet.
            return $this->entityTitle($type, $entity);
        }

        return mb_substr($summary, 0, 160);
    }

    /**
     * Absolute URL of a listing route for one locale.
     *
     * @param  string  $suffix
     * @param  string  $locale
     * @return string
     * @throws Exception
     */
    protected function listingUrl(string $suffix, string $locale): string
    {
        return $suffix === 'home.index'
            ? SitemapService::frontRoute($locale, 'home.index')
            : SitemapService::frontRoute($locale, $suffix);
    }

    /**
     * Title for a listing page: "<Page> | <Store>", falling back to the
     * store meta title. Distinct from the home page title, which listing
     * pages would otherwise duplicate verbatim.
     *
     * Also used by the listing templates (@section('title')) so the <title>
     * tag and the head component always agree.
     *
     * @param  string  $suffix  Route suffix like "products.index".
     * @return string
     * @throws Exception
     */
    public static function listingTitle(string $suffix): string
    {
        $storeName = front_store_name();
        $label     = self::listingLabel($suffix);
        if ($label === '') {
            return (string) (system_setting_locale('meta_title', '') ?: $storeName);
        }

        return $storeName !== '' ? $label.' | '.$storeName : $label;
    }

    /**
     * Description for a listing page: the store meta description carries the
     * category keywords the merchant actually wrote, so it wins; the
     * localized listing blurb and then the listing title are the fallbacks.
     *
     * @param  string  $suffix
     * @return string
     */
    public static function listingDescription(string $suffix): string
    {
        $meta = trim(strip_tags((string) system_setting_locale('meta_description', '')));
        if ($meta !== '') {
            return $meta;
        }

        $key = self::listingDescriptionKey($suffix);
        if ($key !== '') {
            $blurb = trim((string) trans($key));
            if ($blurb !== '' && $blurb !== $key) {
                return $blurb;
            }
        }

        return self::listingTitle($suffix);
    }

    /**
     * Translated page label of a listing route ("All Products", "News", ...).
     *
     * @param  string  $suffix
     * @return string
     */
    protected static function listingLabel(string $suffix): string
    {
        $key = self::listingLabelKey($suffix);

        return $key === '' ? '' : trim((string) trans($key));
    }

    /**
     * Translation key of the listing page label per route suffix.
     *
     * @param  string  $suffix
     * @return string
     */
    protected static function listingLabelKey(string $suffix): string
    {
        return match ($suffix) {
            'products.index' => 'front/product.products',
            'articles.index' => 'front/article.articles',
            'brands.index'   => 'front/brand.all_brands',
            default          => '',
        };
    }

    /**
     * Translation key of the listing page description per route suffix.
     *
     * @param  string  $suffix
     * @return string
     */
    protected static function listingDescriptionKey(string $suffix): string
    {
        return match ($suffix) {
            'products.index' => 'front/common.listing_products_description',
            'articles.index' => 'front/article.listing_articles_description',
            'brands.index'   => 'front/brand.listing_brands_description',
            default          => '',
        };
    }

    /**
     * Alternates for the home / listing routes.
     *
     * @param  string  $suffix
     * @return array<int, array{locale: string, url: string}>
     * @throws Exception
     */
    protected function listingAlternates(string $suffix): array
    {
        return SitemapService::alternates(fn (string $code) => $this->listingUrl($suffix, $code));
    }

    /**
     * Whether a route name (which may carry a "{locale}.front." prefix)
     * ends with the given plain-name suffix.
     *
     * @param  string  $routeName
     * @param  string  $suffix
     * @return bool
     */
    protected function nameEndsWith(string $routeName, string $suffix): bool
    {
        return str_ends_with($routeName, '.'.$suffix) || $routeName === $suffix;
    }

    /**
     * Locale code the current front request is served under.
     *
     * @return string
     */
    protected function currentLocaleCode(): string
    {
        $segment = request()->segment(1);
        if ($segment !== null && in_array($segment, enabled_locale_codes(), true)) {
            return $segment;
        }

        return setting_locale_code();
    }

    /**
     * JSON-LD: WebSite + Organization for the storefront.
     *
     * @param  string  $storeName
     * @param  string  $url
     * @return array<string, mixed>|null
     */
    protected function webSiteJsonLd(string $storeName, string $url): ?array
    {
        if ($storeName === '' || $url === '') {
            return null;
        }

        return [
            '@type' => 'WebSite',
            'name'  => $storeName,
            'url'   => $url,
        ];
    }

    /**
     * JSON-LD: Organization from the store contact settings.
     *
     * @param  string  $storeName
     * @param  string  $url
     * @return array<string, mixed>|null
     */
    protected function organizationJsonLd(string $storeName, string $url): ?array
    {
        if ($storeName === '' || $url === '') {
            return null;
        }

        $logo = SitemapService::imageUrl(system_setting('front_logo', ''));
        $data = [
            '@type' => 'Organization',
            'name'  => $storeName,
            'url'   => $url,
        ];

        if ($logo !== '') {
            $data['logo'] = $logo;
        }

        $email     = system_setting('email', '');
        $telephone = system_setting('telephone', '');
        if ($email || $telephone) {
            $data['contactPoint'] = array_filter([
                '@type'       => 'ContactPoint',
                'contactType' => 'customer service',
                'email'       => $email,
                'telephone'   => $telephone,
            ], fn ($value) => $value !== '');
        }

        return $data;
    }

    /**
     * JSON-LD: Product with an Offer built from the master SKU.
     *
     * @param  mixed  $product
     * @param  string  $url
     * @param  string  $name
     * @param  string  $description
     * @param  string  $image
     * @return array<string, mixed>|null
     */
    protected function productJsonLd(mixed $product, string $url, string $name, string $description, string $image): ?array
    {
        if ($url === '' || $name === '') {
            return null;
        }

        $data = [
            '@type'       => 'Product',
            'name'        => $name,
            'url'         => $url,
            'description' => $description,
        ];

        if ($image !== '') {
            $data['image'] = $image;
        }

        $sku = $product->masterSku;
        if ($sku !== null) {
            if (! empty($sku->code)) {
                $data['sku'] = $sku->code;
            }

            $price          = (float) ($sku->price ?? 0);
            $data['offers'] = [
                '@type'         => 'Offer',
                'url'           => $url,
                'price'         => number_format($price, 2, '.', ''),
                'priceCurrency' => current_currency_code(),
                'availability'  => $product->active && (int) ($sku->quantity ?? 0) !== 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ];
        }

        return $data;
    }

    /**
     * JSON-LD: Article from an article row.
     *
     * @param  mixed  $article
     * @param  string  $url
     * @param  string  $headline
     * @param  string  $description
     * @param  string  $image
     * @return array<string, mixed>|null
     */
    protected function articleJsonLd(mixed $article, string $url, string $headline, string $description, string $image): ?array
    {
        if ($url === '' || $headline === '') {
            return null;
        }

        $storeName = front_store_name();
        $data      = [
            '@type'         => 'Article',
            'headline'      => mb_substr($headline, 0, 110),
            'url'           => $url,
            'description'   => $description,
            'author'        => ['@type' => 'Organization', 'name' => $storeName],
            'publisher'     => ['@type' => 'Organization', 'name' => $storeName],
            'datePublished' => optional($article->published_at ?? $article->created_at)->toIso8601String(),
        ];

        if ($image !== '') {
            $data['image'] = $image;
        }

        return array_filter($data, fn ($value) => $value !== null);
    }

    /**
     * JSON-LD: WebPage (fallback for plain content pages).
     *
     * @param  string  $url
     * @param  string  $name
     * @param  string  $description
     * @return array<string, mixed>|null
     */
    protected function webPageJsonLd(string $url, string $name, string $description): ?array
    {
        if ($url === '') {
            return null;
        }

        return [
            '@type'       => 'WebPage',
            'url'         => $url,
            'name'        => $name,
            'description' => $description,
        ];
    }

    /**
     * JSON-LD: BreadcrumbList.
     *
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>|null
     */
    protected function breadcrumbJsonLd(array $items): ?array
    {
        if (count($items) < 2) {
            return null;
        }

        $list = [];
        foreach (array_values($items) as $index => $item) {
            $list[] = [
                '@type'    => 'ListItem',
                'position' => $index + 1,
                'name'     => $item['name'],
                'item'     => $item['url'],
            ];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    /**
     * Breadcrumb trail for a product: Home > primary category > product.
     *
     * @param  mixed  $product
     * @param  string  $locale
     * @return array<int, array{name: string, url: string}>
     * @throws Exception
     */
    protected function productBreadcrumbs(mixed $product, string $locale): array
    {
        $home = $this->homeBreadcrumb();
        if ($home === null) {
            return [];
        }

        $items    = [$home];
        $category = $product->categories->firstWhere('active', true) ?? $product->categories->first();
        if ($category !== null) {
            $items[] = [
                'name' => trim(strip_tags((string) $category->fallbackName('name'))),
                'url'  => SitemapService::entityUrl($locale, 'categories', $category),
            ];
        }

        $items[] = [
            'name' => trim(strip_tags((string) $product->fallbackName('name'))),
            'url'  => SitemapService::entityUrl($locale, 'products', $product),
        ];

        return $items;
    }

    /**
     * Breadcrumb trail for a category: Home > parent > category.
     *
     * @param  mixed  $category
     * @param  string  $url
     * @param  string  $name
     * @return array<int, array{name: string, url: string}>
     * @throws Exception
     */
    protected function categoryBreadcrumbs(mixed $category, string $url, string $name): array
    {
        $home = $this->homeBreadcrumb();
        if ($home === null) {
            return [];
        }

        $items = [$home];
        if ($category->parent_id > 0 && $category->parent !== null) {
            $items[] = [
                'name' => trim(strip_tags((string) $category->parent->fallbackName('name'))),
                'url'  => SitemapService::entityUrl(setting_locale_code(), 'categories', $category->parent),
            ];
        }

        $items[] = ['name' => $name, 'url' => $url];

        return $items;
    }

    /**
     * Two-item trail (Home > page) for articles and plain pages.
     *
     * @param  string  $url
     * @param  string  $name
     * @return array<int, array{name: string, url: string}>
     * @throws Exception
     */
    protected function simpleBreadcrumbs(string $url, string $name): array
    {
        $home = $this->homeBreadcrumb();
        if ($home === null) {
            return [];
        }

        return [$home, ['name' => $name, 'url' => $url]];
    }

    /**
     * The shared Home breadcrumb item, or null when the home route is gone.
     *
     * @return array{name: string, url: string}|null
     * @throws Exception
     */
    protected function homeBreadcrumb(): ?array
    {
        $locale = setting_locale_code();
        $url    = SitemapService::frontRoute($locale, 'home.index');

        return $url === '' ? null : ['name' => front_store_name(), 'url' => $url];
    }
}
