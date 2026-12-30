<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Services;

use Carbon\Carbon;
use Closure;
use Exception;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use InnoShop\Common\Models\MediaFile;
use InnoShop\Common\Repositories\ArticleRepo;
use InnoShop\Common\Repositories\CategoryRepo;
use InnoShop\Common\Repositories\PageRepo;
use InnoShop\Common\Repositories\ProductRepo;
use InnoShop\Common\Services\MediaUrlResolver;
use InnoShop\Common\Services\StorageService;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Sitemap as SitemapTag;
use Spatie\Sitemap\Tags\Url;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shopify-style split sitemap: /sitemap.xml is a sitemap index pointing to
 * per-locale, per-type child files like /{locale}/sitemap_products_1.xml.
 */
class SitemapService extends BaseService
{
    /**
     * Maximum URLs per child sitemap file (protocol hard limit is 50,000).
     */
    private const CHUNK_SIZE = 5000;

    /**
     * Rows fetched per query when building a child file. Hydrating a full
     * 5,000-row chunk of products exhausts the 128M memory limit, so each
     * file is assembled from smaller batches.
     */
    private const BATCH_SIZE = 500;

    /**
     * Child sitemap types, rendered as sitemap_{type}_{page}.xml.
     */
    public const TYPES = ['products', 'categories', 'articles', 'pages', 'misc'];

    /**
     * Cache key of the rendered sitemap index.
     */
    public const INDEX_CACHE_KEY = 'sitemap_index';

    private const INDEX_CACHE_TTL = 3600;

    private const CHILD_CACHE_TTL = 21600;

    /**
     * Lock TTL (seconds) guarding single-flight sitemap XML builds.
     */
    private const LOCK_TTL = 120;

    /**
     * Max seconds a concurrent request waits for another worker to finish
     * building the same sitemap before returning 503 + Retry-After.
     */
    /**
     * Max seconds a concurrent request waits for another worker to finish
     * building the same sitemap before returning 503 + Retry-After.
     */
    protected int $lockWaitSeconds = 30;

    /**
     * Per-application-instance memo of whether locale URL prefixes apply.
     * frontRoute() is called ~13 times per sitemap row; recomputing
     * hide_url_locale() / locales() each time costs seconds per child file.
     *
     * @var array<int, bool>
     */
    private static array $localePrefixEnabled = [];

    /**
     * Pre-resolved image URLs for the current batch, keyed by media ID.
     * Missing media IDs map to the same storage placeholder URL that
     * MediaUrlResolver::resolve() returns for broken media:// references.
     *
     * @var array<int, string>
     */
    private array $batchMediaUrls = [];

    /**
     * Render sitemap.xml as a sitemap index.
     *
     * @param  $request
     * @return Response
     * @throws Exception
     */
    public function response($request): Response
    {
        $xml = $this->rememberXml(
            self::INDEX_CACHE_KEY,
            self::INDEX_CACHE_TTL,
            fn () => $this->buildIndex()->render()
        );

        return $this->xmlResponse($xml);
    }

    /**
     * Render a child sitemap for the given type and page.
     *
     * @param  $request
     * @param  string  $type
     * @param  int  $page
     * @return Response
     * @throws Exception
     */
    public function typeResponse($request, string $type, int $page): Response
    {
        $locale = $this->requestLocale();
        $key    = "sitemap_child_{$locale}_{$type}_{$page}";

        $xml = $this->rememberXml($key, self::CHILD_CACHE_TTL, function () use ($locale, $type, $page) {
            $xml = $this->buildType($locale, $type, $page)->render();

            // A rebuilt child may carry a newer lastmod than the cached
            // index advertises. Drop the index so the next request
            // rebuilds it from current content and the parent's lastmod
            // never lags behind its children. Only done on actual rebuilds,
            // not on cache hits.
            $this->xmlCacheStore()->forget(self::INDEX_CACHE_KEY.':gz');

            return $xml;
        });

        return $this->xmlResponse($xml);
    }

    /**
     * Cache XML in a store that deployment `cache:clear` (default Redis store)
     * does not wipe, and guard cold-cache generation with a single-flight
     * lock so concurrent crawler requests never duplicate expensive builds.
     *
     * Returns null when the lock could not be acquired within the wait budget.
     */
    private function rememberXml(string $key, int $ttl, Closure $builder): ?string
    {
        $gzKey = $key.':gz';
        $store = $this->xmlCacheStore();
        $gz    = $store->get($gzKey);
        if (is_string($gz)) {
            return $gz;
        }

        try {
            return Cache::lock('sitemap_build_lock:'.$key, self::LOCK_TTL)
                ->block($this->lockWaitSeconds, function () use ($store, $gzKey, $ttl, $builder) {
                    $cached = $store->get($gzKey);
                    if (is_string($cached)) {
                        return $cached;
                    }

                    // Store pre-compressed gzip once (~550KB vs ~9MB raw XML) so
                    // warm requests never allocate a 9MB string or re-compress,
                    // and browsers only download ~6% of the uncompressed bytes.
                    $gz = gzencode((string) $builder(), 5);
                    $store->put($gzKey, $gz, $ttl);

                    return $gz;
                });
        } catch (LockTimeoutException $e) {
            Log::warning('Sitemap build lock timeout', ['cache_key' => $key]);

            return null;
        }
    }

    /**
     * File cache store on real deployments (survives `cache:clear`); array
     * store when running tests so no cross-test files leak on disk.
     */
    private function xmlCacheStore(): CacheRepository
    {
        return Cache::store(config('cache.default') === 'array' ? 'array' : 'file');
    }

    /**
     * Serve pre-compressed cached XML (Content-Encoding: gzip when accepted,
     * transparent gzdecode fallback otherwise) or return 503 + Retry-After
     * on lock timeout. Timeout is handled here because SitemapController
     * catches exceptions and would turn them into a 200 text response.
     */
    private function xmlResponse(?string $gz): Response
    {
        if ($gz === null) {
            return response('Sitemap is being generated, please retry shortly.', 503, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Retry-After'  => '10',
            ]);
        }

        $headers = [
            'Content-Type'  => 'text/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
            'Vary'          => 'Accept-Encoding',
        ];

        if (str_contains((string) request()->header('Accept-Encoding'), 'gzip')) {
            $headers['Content-Encoding'] = 'gzip';

            return response($gz, 200, $headers);
        }

        return response((string) gzdecode($gz), 200, $headers);
    }

    /**
     * Build the sitemap index over types x locales. Child entries carry the
     * type's latest updated_at so crawlers can skip unchanged files.
     *
     * @return SitemapIndex
     * @throws Exception
     */
    private function buildIndex(): SitemapIndex
    {
        $index = SitemapIndex::create();

        foreach ($this->childIndexEntries() as $entry) {
            $tag = SitemapTag::create($entry['url']);
            if ($entry['last_modified'] !== null) {
                $tag->setLastModificationDate($entry['last_modified']);
            }
            $index->add($tag);
        }

        return $index;
    }

    /**
     * Shared child file plan used by both the dynamic index and the static
     * XML page cache generator so advertised URLs and generated files match.
     *
     * @return array<int, array{locale: string, type: string, page: int, url: string, last_modified: Carbon|null}>
     * @throws Exception
     */
    public function childIndexEntries(): array
    {
        // Packs may append their own types (e.g. suppliers) via this filter.
        $types = fire_hook_filter('sitemap.types', self::TYPES);

        // Collect stats first so the misc sitemap (home / listing pages, which
        // have no content rows of their own) can inherit the newest content
        // change on the site instead of the moment the index was rendered.
        $stats            = [];
        $siteLastModified = null;
        foreach ($types as $type) {
            // The misc sitemap (home / listing pages) has no content table of
            // its own; it always holds one file per locale.
            [$total, $lastModified] = $type === 'misc'
                ? [1, null]
                : $this->typeStats($type);
            if ($total < 1) {
                continue;
            }

            $stats[$type] = [$total, $lastModified];
            if ($lastModified !== null && ($siteLastModified === null || $lastModified->gt($siteLastModified))) {
                $siteLastModified = $lastModified;
            }
        }

        $entries = [];
        foreach ($stats as $type => [$total, $lastModified]) {
            if ($type === 'misc') {
                $lastModified = $siteLastModified;
            }

            $pages = (int) ceil($total / self::CHUNK_SIZE);
            foreach (enabled_locale_codes() as $locale) {
                for ($page = 1; $page <= $pages; $page++) {
                    $childUrl = static::frontRoute($locale, 'sitemap.type', ['type' => $type, 'page' => $page]);
                    if ($childUrl === '') {
                        continue;
                    }

                    $entries[] = [
                        'locale'        => (string) $locale,
                        'type'          => (string) $type,
                        'page'          => $page,
                        'url'           => $childUrl,
                        'last_modified' => $lastModified,
                    ];
                }
            }
        }

        return $entries;
    }

    /**
     * Render fresh index XML (sitemapindex) for static file generation.
     */
    public function buildIndexXml(): string
    {
        return $this->buildIndex()->render();
    }

    /**
     * Render fresh child XML without touching the dynamic cache (used by
     * `sitemap:generate` to pre-build static XML page cache files).
     */
    public function renderChildXml(string $locale, string $type, int $page): string
    {
        return $this->buildType($locale, $type, $page)->render();
    }

    /**
     * Record count and latest updated_at for a content type (locale independent).
     *
     * @param  string  $type
     * @return array{0: int, 1: Carbon|null}
     * @throws Exception
     */
    private function typeStats(string $type): array
    {
        $query = match ($type) {
            'products'   => ProductRepo::getInstance()->builder(['active' => true]),
            'categories' => CategoryRepo::getInstance()->builder(['active' => true]),
            'articles'   => ArticleRepo::getInstance()->builder(['active' => true]),
            'pages'      => PageRepo::getInstance()->builder(['active' => true]),
            default      => null,
        };

        if ($query === null) {
            // Hooked types (e.g. suppliers) report their own count and lastmod.
            $stats        = fire_hook_filter('sitemap.type.stats', ['type' => $type, 'total' => 0, 'last_modified' => null]);
            $lastModified = $stats['last_modified'];

            return [(int) $stats['total'], $lastModified ? new Carbon($lastModified) : null];
        }

        $lastModified = $query->max('updated_at');

        return [$query->count(), $lastModified ? new Carbon($lastModified) : null];
    }

    /**
     * Build one child sitemap.
     *
     * @param  string  $locale
     * @param  string  $type
     * @param  int  $page
     * @return Sitemap
     * @throws Exception
     */
    private function buildType(string $locale, string $type, int $page): Sitemap
    {
        $this->batchMediaUrls = [];
        $sitemap              = FastSitemap::create();
        $offset               = ($page - 1) * self::CHUNK_SIZE;

        match ($type) {
            'products'   => $this->addProducts($sitemap, $locale, $offset),
            'categories' => $this->addCategories($sitemap, $locale, $offset),
            'articles'   => $this->addArticles($sitemap, $locale, $offset),
            'pages'      => $this->addPages($sitemap, $locale, $offset),
            'misc'       => $this->addMisc($sitemap, $locale),
            default      => $this->addHookedUrls($sitemap, $locale, $type, $offset),
        };

        return $sitemap;
    }

    /**
     * Iterate over a content type in bounded batches.
     *
     * Hydrating a full CHUNK_SIZE slice exhausts the 128M memory limit on
     * large catalogs, so every type is fetched in BATCH_SIZE slices.
     *
     * @param  callable(int): Collection  $fetch
     * @param  callable(mixed): void  $handle
     * @param  callable(Collection): void|null  $afterFetch  Per-batch preloader (e.g. batch image URLs)
     * @return void
     */
    protected function eachBatched(callable $fetch, callable $handle, ?callable $afterFetch = null): void
    {
        for ($i = 0; $i < self::CHUNK_SIZE; $i += self::BATCH_SIZE) {
            $rows = $fetch($i);
            if ($rows->isEmpty()) {
                break;
            }

            if ($afterFetch !== null) {
                $afterFetch($rows);
            }

            foreach ($rows as $row) {
                $handle($row);
            }
        }
    }

    /**
     * Only hydrate translation columns needed by sitemap output (name/title,
     * plus article image fallback), skipping long content/meta text columns.
     * All locales stay loaded so Translatable::fallbackName() keeps its exact
     * three-step fallback semantics.
     *
     * @param  string[]  $fields
     */
    private static function translationSelect(array $fields): Closure
    {
        return fn (HasMany $query) => $query->select(
            array_merge(['id', $query->getForeignKeyName(), 'locale'], $fields)
        );
    }

    /**
     * Batch-resolve every media:// reference in the current batch with a
     * single WHERE IN query instead of one MediaFile::find() per product.
     */
    private function preloadBatchImages(iterable $rows): void
    {
        $ids = [];
        foreach ($rows as $item) {
            $image   = $item->image;
            $mediaId = is_string($image) ? MediaUrlResolver::extractMediaId($image) : null;
            if ($mediaId !== null && ! array_key_exists($mediaId, $this->batchMediaUrls)) {
                $ids[$mediaId] = true;
            }
        }

        if ($ids === []) {
            return;
        }

        $found = MediaFile::query()->whereIn('id', array_keys($ids))->get(['id', 'storage_key']);
        foreach ($found as $media) {
            $this->batchMediaUrls[(int) $media->id] = StorageService::getInstance()->url($media->storage_key);
        }

        foreach (array_keys($ids) as $id) {
            if (! array_key_exists($id, $this->batchMediaUrls)) {
                $this->batchMediaUrls[$id] = StorageService::getInstance()->url('');
            }
        }
    }

    /**
     * Same URL output as imageUrl() for media:// references, reading from the
     * batch preloaded map so resolve() never runs a per-row find() query.
     */
    private function imageUrlFromBatch(mixed $image): string
    {
        if (empty($image) || ! is_string($image)) {
            return '';
        }

        $mediaId = MediaUrlResolver::extractMediaId($image);
        if ($mediaId !== null && array_key_exists($mediaId, $this->batchMediaUrls)) {
            return self::encodeUrlPath($this->batchMediaUrls[$mediaId]);
        }

        return self::imageUrl($image);
    }

    /**
     * @param  Sitemap  $sitemap
     * @param  string  $locale
     * @param  int  $offset
     * @return void
     * @throws Exception
     */
    private function addProducts(Sitemap $sitemap, string $locale, int $offset): void
    {
        $this->eachBatched(
            fn (int $batch) => ProductRepo::getInstance()->builder(['active' => true])
                ->with(['translations' => self::translationSelect(['name'])])
                ->orderBy('id')
                ->offset($offset + $batch)
                ->limit(self::BATCH_SIZE)
                ->get(),
            function ($item) use ($sitemap, $locale) {
                $url = self::entityUrl($locale, 'products', $item);
                $this->addUrl(
                    $sitemap,
                    $url,
                    $item->updated_at,
                    $this->imageUrlFromBatch($item->image),
                    $item->fallbackName('name'),
                    self::alternates(fn (string $code) => self::entityUrl($code, 'products', $item))
                );
            },
            fn (Collection $rows) => $this->preloadBatchImages($rows)
        );
    }

    /**
     * @param  Sitemap  $sitemap
     * @param  string  $locale
     * @param  int  $offset
     * @return void
     * @throws Exception
     */
    private function addCategories(Sitemap $sitemap, string $locale, int $offset): void
    {
        $this->eachBatched(
            fn (int $batch) => CategoryRepo::getInstance()->builder(['active' => true])
                ->with(['translations' => self::translationSelect(['name'])])
                ->orderBy('id')
                ->offset($offset + $batch)
                ->limit(self::BATCH_SIZE)
                ->get(),
            function ($item) use ($sitemap, $locale) {
                $url = self::entityUrl($locale, 'categories', $item);
                $this->addUrl(
                    $sitemap,
                    $url,
                    $item->updated_at,
                    $this->imageUrlFromBatch($item->image),
                    $item->fallbackName('name'),
                    self::alternates(fn (string $code) => self::entityUrl($code, 'categories', $item))
                );
            },
            fn (Collection $rows) => $this->preloadBatchImages($rows)
        );
    }

    /**
     * @param  Sitemap  $sitemap
     * @param  string  $locale
     * @param  int  $offset
     * @return void
     * @throws Exception
     */
    private function addArticles(Sitemap $sitemap, string $locale, int $offset): void
    {
        $this->eachBatched(
            fn (int $batch) => ArticleRepo::getInstance()->builder(['active' => true])
                ->with(['translations' => self::translationSelect(['title', 'image'])])
                ->orderBy('id')
                ->offset($offset + $batch)
                ->limit(self::BATCH_SIZE)
                ->get(),
            function ($item) use ($sitemap, $locale) {
                $url = self::entityUrl($locale, 'articles', $item);
                $this->addUrl(
                    $sitemap,
                    $url,
                    $item->updated_at,
                    $this->imageUrlFromBatch($item->image),
                    $item->fallbackName('title'),
                    self::alternates(fn (string $code) => self::entityUrl($code, 'articles', $item))
                );
            },
            fn (Collection $rows) => $this->preloadBatchImages($rows)
        );
    }

    /**
     * @param  Sitemap  $sitemap
     * @param  string  $locale
     * @param  int  $offset
     * @return void
     * @throws Exception
     */
    private function addPages(Sitemap $sitemap, string $locale, int $offset): void
    {
        $this->eachBatched(
            fn (int $batch) => PageRepo::getInstance()->builder(['active' => true])
                ->orderBy('id')
                ->offset($offset + $batch)
                ->limit(self::BATCH_SIZE)
                ->get(),
            function ($item) use ($sitemap, $locale) {
                // Dynamic per-page routes (e.g. PageBuilder plugin) take precedence,
                // then fall back to the standard page-{slug} route.
                $url = self::entityUrl($locale, 'pages', $item);
                $this->addUrl(
                    $sitemap,
                    $url,
                    $item->updated_at,
                    '',
                    '',
                    self::alternates(fn (string $code) => self::entityUrl($code, 'pages', $item))
                );
            }
        );
    }

    /**
     * Site-level URLs that do not map to a content table.
     *
     * @param  Sitemap  $sitemap
     * @param  string  $locale
     * @return void
     * @throws Exception
     */
    private function addMisc(Sitemap $sitemap, string $locale): void
    {
        // Default omits login/register (thin, locale-duplicated). Packs may
        // drop ecommerce leftovers via sitemap.misc.routes.
        $names = fire_hook_filter('sitemap.misc.routes', [
            'home.index', 'products.index', 'articles.index', 'brands.index',
        ]);

        foreach ($names as $name) {
            $url = $this->frontRoute($locale, $name);
            $this->addUrl(
                $sitemap,
                $url,
                null,
                '',
                '',
                self::alternates(fn (string $code) => $this->frontRoute($code, $name))
            );
        }
    }

    /**
     * URLs for types contributed by packs through the sitemap.types hook.
     * Each row carries url plus optional updated_at, image and title; the
     * querying and route assembly stay inside the registering pack.
     *
     * @param  Sitemap  $sitemap
     * @param  string  $locale
     * @param  string  $type
     * @param  int  $offset
     * @return void
     * @throws Exception
     */
    private function addHookedUrls(Sitemap $sitemap, string $locale, string $type, int $offset): void
    {
        $payload = fire_hook_filter('sitemap.type.rows', [
            'type'   => $type,
            'locale' => $locale,
            'offset' => $offset,
            'limit'  => self::CHUNK_SIZE,
            'rows'   => [],
        ]);

        foreach ($payload['rows'] ?? [] as $row) {
            $this->addUrl(
                $sitemap,
                $row['url'] ?? '',
                $row['updated_at'] ?? null,
                $row['image'] ?? '',
                $row['title'] ?? '',
                $row['alternates'] ?? []
            );
        }
    }

    /**
     * Resolve the locale for a child sitemap request from the URL segment,
     * falling back to the system default. Session or browser detection must
     * not influence sitemap output.
     *
     * @return string
     */
    private function requestLocale(): string
    {
        $segment = request()->segment(1);
        if ($segment !== null && in_array($segment, enabled_locale_codes(), true)) {
            return $segment;
        }

        return setting_locale_code();
    }

    /**
     * Resolve a locale-prefixed front route, '' when the route does not exist.
     * Public static so hooked packs can assemble their sitemap URLs the same way.
     *
     * @param  $locale
     * @param  $name
     * @param  mixed  $parameters
     * @return string
     * @throws Exception
     */
    public static function frontRoute($locale, $name, mixed $parameters = []): string
    {
        $appId              = spl_object_id(app());
        $localePrefixActive = self::$localePrefixEnabled[$appId]
            ??= ! (hide_url_locale() || locales()->isEmpty());

        $prefix   = $localePrefixActive ? $locale.'.front.' : 'front.';
        $fullName = $prefix.$name;
        if (! Route::has($fullName)) {
            return '';
        }

        try {
            return route($fullName, $parameters);
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return '';
        }
    }

    /**
     * Resolve a media path to an absolute URL, or '' when empty. The
     * placeholder fallback of image_origin() must never leak into the sitemap.
     *
     * The result is percent-encoded: media file names are often non-ASCII
     * (Chinese), and the sitemap protocol requires URL-encoded locations.
     *
     * @param  mixed  $image
     * @return string
     */
    public static function imageUrl(mixed $image): string
    {
        if (empty($image) || ! is_string($image)) {
            return '';
        }

        return self::encodeUrlPath(image_origin($image));
    }

    /**
     * Percent-encode the path segments of an absolute URL, leaving the
     * scheme, host, query and fragment untouched.
     *
     * parse_url() is deliberately avoided: it replaces raw non-ASCII bytes
     * in the path with U+FFFD, which would corrupt the very file names this
     * method exists to encode.
     *
     * @param  string  $url
     * @return string
     */
    protected static function encodeUrlPath(string $url): string
    {
        // Split off the query and fragment, they are not part of the path.
        $suffix = '';
        $cut    = strcspn($url, '?#');
        if ($cut < strlen($url)) {
            $suffix = substr($url, $cut);
            $url    = substr($url, 0, $cut);
        }

        // Everything before the first slash after the authority is not path.
        $pathStart = 0;
        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url, $matches)) {
            $slash     = strpos($url, '/', strlen($matches[0]));
            $pathStart = $slash === false ? strlen($url) : $slash;
        } elseif (str_starts_with($url, '//')) {
            $slash     = strpos($url, '/', 2);
            $pathStart = $slash === false ? strlen($url) : $slash;
        }

        $authority = substr($url, 0, $pathStart);
        $path      = substr($url, $pathStart);
        if ($path === '') {
            return $url.$suffix;
        }

        $segments = [];
        foreach (explode('/', $path) as $segment) {
            $segments[] = strtr(rawurlencode(rawurldecode($segment)), [
                '%21' => '!', '%24' => '$', '%26' => '&', '%27' => "'",
                '%28' => '(', '%29' => ')', '%2A' => '*', '%2B' => '+',
                '%2C' => ',', '%3A' => ':', '%3B' => ';', '%3D' => '=',
                '%40' => '@',
            ]);
        }

        return $authority.implode('/', $segments).$suffix;
    }

    /**
     * Add a URL entry to the sitemap, with optional last modification date
     * and image (Google image sitemap extension, with localized title).
     *
     * @param  Sitemap  $sitemap
     * @param  string  $url
     * @param  mixed  $lastModified
     * @param  string  $imageUrl
     * @param  string  $imageTitle
     * @param  array<int, array{locale: string, url: string}>  $alternates
     * @return void
     */
    private function addUrl(
        Sitemap $sitemap,
        string $url,
        mixed $lastModified = null,
        string $imageUrl = '',
        string $imageTitle = '',
        array $alternates = []
    ): void {
        if (empty($url)) {
            return;
        }

        $tag = Url::create($url);
        if (! empty($lastModified)) {
            $tag->setLastModificationDate($lastModified);
        }
        if ($imageUrl !== '') {
            $tag->addImage($imageUrl, title: $imageTitle);
        }
        foreach ($alternates as $alternate) {
            if (! empty($alternate['url']) && ! empty($alternate['locale'])) {
                $tag->addAlternate($alternate['url'], $alternate['locale']);
            }
        }

        $sitemap->add($tag);
    }

    /**
     * Resolve the front URL of a content entity for one locale.
     *
     * Shared by the sitemap and llms.txt so both always advertise the same
     * URL for the same entity. When the two resolve differently, llms.txt
     * ends up pointing AI crawlers at id-based or redirecting URLs.
     *
     * @param  string  $locale
     * @param  string  $type  products|categories|articles|pages
     * @param  mixed  $item
     * @return string
     * @throws Exception
     */
    public static function entityUrl(string $locale, string $type, mixed $item): string
    {
        $slug = (string) ($item->slug ?? '');

        if ($type === 'pages') {
            // Dynamic per-page routes (e.g. PageBuilder plugin) take precedence,
            // then fall back to the standard page-{slug} route.
            $url = self::frontRoute($locale, 'pages.'.$slug);
            if ($url !== '') {
                return $url;
            }

            if ($slug === '') {
                return self::frontRoute($locale, 'pages.show', $item);
            }

            return self::frontRoute($locale, 'pages.slug_show', ['slug' => $slug]);
        }

        if ($slug !== '') {
            $url = self::frontRoute($locale, $type.'.slug_show', ['slug' => $slug]);
            if ($url !== '') {
                return $url;
            }
        }

        return self::frontRoute($locale, $type.'.show', $item);
    }

    /**
     * Build hreflang alternate entries for one entity across enabled locales.
     *
     * Emits one alternate per enabled locale plus an x-default pointing at
     * the system default locale. Returns an empty list for single-locale
     * stores, where alternates carry no information.
     *
     * @param  callable(string): string  $resolver  Resolves the URL for a locale.
     * @return array<int, array{locale: string, url: string}>
     */
    public static function alternates(callable $resolver): array
    {
        $localeCodes = enabled_locale_codes();
        if (count($localeCodes) < 2) {
            return [];
        }

        $alternates = [];
        $resolved   = [];
        foreach ($localeCodes as $code) {
            $url             = $resolver($code);
            $resolved[$code] = $url;
            if ($url === '') {
                continue;
            }
            $alternates[] = ['locale' => $code, 'url' => $url];
        }

        $defaultCode = setting_locale_code();
        $defaultUrl  = $resolved[$defaultCode] ?? $resolver($defaultCode);
        if ($defaultUrl !== '') {
            $alternates[] = ['locale' => 'x-default', 'url' => $defaultUrl];
        }

        return $alternates;
    }
}
