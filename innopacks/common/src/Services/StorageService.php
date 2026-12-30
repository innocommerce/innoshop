<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Services;

use InnoShop\Common\Models\MediaFile;

class StorageService
{
    /**
     * Path prefix that identifies a storage file in the database.
     * Database values starting with this prefix are treated as uploaded storage files;
     * everything else is treated as a local asset (images/, static/themes/, etc.).
     */
    public const STORAGE_PREFIX = 'static/media/';

    protected array $config;

    public function __construct()
    {
        $this->config = $this->loadConfig();
    }

    /**
     * Get the singleton instance (cached per request via app singleton).
     */
    public static function getInstance(): static
    {
        return app(static::class);
    }

    /**
     * Whether the current driver is an S3-family cloud storage (COS/OSS/S3/...).
     * In that mode the bucket/CDN is the source of truth and local copies of
     * uploaded files are optional.
     */
    public function isCloudDriver(): bool
    {
        return (bool) ($this->config['is_s3'] ?? false);
    }

    /**
     * Prepend the storage prefix to a bare storage key.
     */
    public static function storageKey(string $key): string
    {
        return self::STORAGE_PREFIX.ltrim($key, '/');
    }

    /**
     * Strip the storage prefix from a path, returning the bare key.
     */
    public static function stripPrefix(string $path): string
    {
        $clean = ltrim($path, '/');

        return str_starts_with($clean, self::STORAGE_PREFIX)
            ? substr($clean, strlen(self::STORAGE_PREFIX))
            : $clean;
    }

    /**
     * Check if a path is a storage file (has the prefix).
     */
    public static function isStoragePath(string $path): bool
    {
        return str_starts_with(ltrim($path, '/'), self::STORAGE_PREFIX);
    }

    /**
     * Generate the full URL for a storage path.
     */
    public function url(?string $path): string
    {
        $baseUrl = $this->getBaseUrl();

        if (empty($path)) {
            return $baseUrl;
        }

        // "media://{id}" reference — resolve via MediaUrlResolver.
        if (MediaUrlResolver::isMediaReference($path)) {
            return MediaUrlResolver::getInstance()->resolve($path);
        }

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');

        if (! str_starts_with($cleanPath, self::STORAGE_PREFIX)) {
            return asset($cleanPath);
        }

        $key = substr($cleanPath, strlen(self::STORAGE_PREFIX));

        if (! $this->config['is_s3']) {
            return asset(self::STORAGE_PREFIX.$key);
        }

        // Dev-only fallback: when CDN is configured but the file is only
        // on local disk (CDN sync not yet run in this dev env), serve it
        // directly. In production (APP_ENV != local), local files are
        // expected to be transient and the CDN is the source of truth.
        if (app()->environment('local') && is_file(public_path(self::STORAGE_PREFIX.$key))) {
            return asset(self::STORAGE_PREFIX.$key);
        }

        return $this->signUrl($baseUrl.'/'.$key);
    }

    /**
     * Get the base URL for the current storage driver.
     */
    public function getBaseUrl(): string
    {
        if (! $this->config['is_s3']) {
            return asset(rtrim(self::STORAGE_PREFIX, '/'));
        }

        if ($this->config['cdn_domain']) {
            return rtrim($this->config['cdn_domain'], '/');
        }

        $endpoint = preg_replace('#^https?://#', '', $this->config['endpoint']);

        return sprintf('https://%s.%s', $this->config['bucket'], $endpoint);
    }

    /**
     * Resize an image path, returning a URL.
     */
    public function resize(?string $image, int $width = 100, int $height = 100, ?string $mode = null): string
    {
        if (empty($image)) {
            // Pass empty string so ImageService falls back to its own
            // placeholderImage (driven by system_setting('placeholder')).
            // Hardcoding 'images/placeholder.png' here would bypass the
            // backend-configured placeholder.
            return (new ImageService(''))->resize($width, $height, $mode);
        }

        // "media://{id}" reference — resolve to storage_key first, then resize normally.
        if (MediaUrlResolver::isMediaReference($image)) {
            $resolved = $this->resolveMediaReferenceToKey($image);
            if ($resolved === null) {
                return (new ImageService(''))->resize($width, $height, $mode);
            }
            $image = $resolved;
        }

        if (str_starts_with($image, 'http')) {
            return $this->resizeAbsoluteUrl($image, $width, $height, $mode);
        }

        $cleanPath = ltrim($image, '/');

        if (! str_starts_with($cleanPath, self::STORAGE_PREFIX)) {
            return (new ImageService($image))->resize($width, $height, $mode);
        }

        $key = substr($cleanPath, strlen(self::STORAGE_PREFIX));

        if (! $this->config['is_s3']) {
            return (new ImageService(self::STORAGE_PREFIX.$key))->resize($width, $height, $mode);
        }

        // Dev-only fallback (see url() above): when CDN is configured but
        // the file is only on local disk, resize locally through the
        // ImageService. Production uses the CDN URL unchanged.
        if (app()->environment('local') && is_file(public_path(self::STORAGE_PREFIX.$key))) {
            return (new ImageService(self::STORAGE_PREFIX.$key))->resize($width, $height, $mode);
        }

        return $this->appendCloudResizeParams($this->url($image), $width, $height, $mode);
    }

    /**
     * Resize an absolute http(s) URL. Only URLs served by our own storage
     * (CDN domain or bucket endpoint) get cloud resize parameters; external
     * URLs are returned unchanged so third-party links never get broken params.
     */
    protected function resizeAbsoluteUrl(string $url, int $width, int $height, ?string $mode): string
    {
        if (empty($this->config['is_s3'])) {
            return $url;
        }

        $bases    = [rtrim($this->getBaseUrl(), '/')];
        $endpoint = preg_replace('#^https?://#', '', rtrim((string) ($this->config['endpoint'] ?? ''), '/'));

        if ($endpoint !== '' && ! empty($this->config['bucket'])) {
            $bases[] = 'https://'.$this->config['bucket'].'.'.$endpoint;
        }

        $isOwnUrl = false;
        foreach ($bases as $base) {
            if ($base !== '' && (str_starts_with($url, $base.'/') || str_starts_with($url, $base.'?'))) {
                $isOwnUrl = true;
                break;
            }
        }

        if (! $isOwnUrl) {
            return $url;
        }

        return $this->appendCloudResizeParams($url, $width, $height, $mode);
    }

    /**
     * Append driver-specific cloud image resize parameters to a URL.
     */
    protected function appendCloudResizeParams(string $url, int $width, int $height, ?string $mode): string
    {
        // Cloud image services cannot raster-resize SVG vectors (and some
        // objects have no image extension at all, e.g. /media/... keys).
        $path = (string) parse_url($url, PHP_URL_PATH);
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === 'svg' || $width < 1 || $height < 1) {
            return $url;
        }

        $driver = $this->config['driver'] ?? '';
        $param  = match ($driver) {
            'oss'   => 'x-oss-process=image/resize,m_'.$this->mapResizeMode($mode).',w_'.$width.',h_'.$height,
            'cos'   => 'imageMogr2/'.$this->cosResizePath($width, $height, $mode),
            'qiniu' => 'imageView2/1/w/'.$width.'/h/'.$height,
            default => null,
        };

        if ($param === null) {
            return $url;
        }

        $sep = str_contains($url, '?') ? '&' : '?';

        return $url.$sep.$param;
    }

    /**
     * Build a Tencent COS (Cloud Infinite imageMogr2) thumbnail rule matching
     * local ImageService modes. Multiple directives are chained with "|".
     */
    protected function cosResizePath(int $width, int $height, ?string $mode): string
    {
        return match ($mode) {
            'contain', 'resize' => 'thumbnail/'.$width.'x'.$height,
            'pad'               => 'thumbnail/'.$width.'x'.$height.'/pad/1',
            default             => 'thumbnail/!'.$width.'x'.$height.'r|imageMogr2/crop/'.$width.'x'.$height,
        };
    }

    /**
     * Resolve a "media://{id}" reference back to a storage_key (legacy path),
     * so resize/url helpers can treat it like any other stored asset.
     * Returns null if the media record was deleted.
     */
    protected function resolveMediaReferenceToKey(string $mediaRef): ?string
    {
        $mediaId = MediaUrlResolver::extractMediaId($mediaRef);
        if ($mediaId === null) {
            return null;
        }

        $media = MediaFile::query()->find($mediaId);

        return $media?->storage_key;
    }

    protected function mapResizeMode(?string $mode): string
    {
        return match ($mode) {
            'contain', 'pad' => 'pad',
            default          => 'fill',
        };
    }

    protected function loadConfig(): array
    {
        $driver    = system_setting('media_driver', 'local');
        $s3Drivers = ['oss', 'cos', 'qiniu', 's3', 'obs', 'r2', 'minio'];

        if (in_array($driver, $s3Drivers)) {
            $prefix = "storage_{$driver}_";

            return [
                'driver'     => $driver,
                'is_s3'      => true,
                'key'        => system_setting($prefix.'key', system_setting('storage_key', '')),
                'secret'     => system_setting($prefix.'secret', system_setting('storage_secret', '')),
                'bucket'     => system_setting($prefix.'bucket', system_setting('storage_bucket', '')),
                'endpoint'   => system_setting($prefix.'endpoint', system_setting('storage_endpoint', '')),
                'cdn_domain' => system_setting($prefix.'cdn_domain', system_setting('storage_cdn_domain', '')),
            ];
        }

        return ['driver' => 'local', 'is_s3' => false];
    }

    protected function signUrl(string $url): string
    {
        if ($this->config['driver'] === 'qiniu' && $this->config['cdn_domain']) {
            $deadline    = time() + 3600;
            $urlToSign   = $url.'?e='.$deadline;
            $sign        = hash_hmac('sha1', $urlToSign, $this->config['secret'], true);
            $encodedSign = str_replace(['+', '/'], ['-', '_'], base64_encode($sign));
            $token       = $this->config['key'].':'.$encodedSign;

            return $urlToSign.'&token='.$token;
        }

        return $url;
    }
}
