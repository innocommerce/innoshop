<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Services;

use DateTime;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * Sitemap variant that avoids Spatie's O(N^2) in_array() deduplication on
 * thousands of Url objects and renders XML directly from tag properties
 * without dispatching 5,000+ per-tag Blade subviews.
 *
 * Output matches vendor/spatie/laravel-sitemap/resources/views/url.blade.php
 * and image.blade.php element for element.
 */
class FastSitemap extends Sitemap
{
    /** @var array<string, true> */
    private array $seenUrls = [];

    public function add(string|Url|Sitemapable|iterable $tag): static
    {
        if (is_object($tag) && array_key_exists(Sitemapable::class, class_implements($tag))) {
            $tag = $tag->toSitemapTag();
        }

        if (is_iterable($tag)) {
            foreach ($tag as $item) {
                $this->add($item);
            }

            return $this;
        }

        if (is_string($tag)) {
            if (trim($tag) === '') {
                return $this;
            }
            $tag = Url::create($tag);
        }

        if (isset($this->seenUrls[$tag->url])) {
            return $this;
        }

        $this->seenUrls[$tag->url] = true;
        $this->tags[]              = $tag;

        return $this;
    }

    public function render(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">'."\n";

        foreach ($this->tags as $tag) {
            $xml .= '<url>'."\n";
            if (! empty($tag->url)) {
                $xml .= '<loc>'.e(url($tag->url)).'</loc>'."\n";
            }
            foreach ($tag->alternates as $alternate) {
                $xml .= '<xhtml:link rel="alternate" hreflang="'.e($alternate->locale).'" href="'.e(url($alternate->url)).'" />'."\n";
            }
            if (! is_null($tag->lastModificationDate)) {
                $xml .= '<lastmod>'.$tag->lastModificationDate->format(DateTime::ATOM).'</lastmod>'."\n";
            }
            if (! is_null($tag->changeFrequency)) {
                $xml .= '<changefreq>'.e($tag->changeFrequency).'</changefreq>'."\n";
            }
            if (! is_null($tag->priority)) {
                $xml .= '<priority>'.number_format($tag->priority, 1).'</priority>'."\n";
            }
            foreach ($tag->images as $image) {
                $xml .= '<image:image>'."\n";
                if (! empty($image->url)) {
                    $xml .= '<image:loc>'.e(url($image->url)).'</image:loc>'."\n";
                }
                if (! empty($image->caption)) {
                    $xml .= '<image:caption>'.e($image->caption).'</image:caption>'."\n";
                }
                if (! empty($image->geo_location)) {
                    $xml .= '<image:geo_location>'.e($image->geo_location).'</image:geo_location>'."\n";
                }
                if (! empty($image->title)) {
                    $xml .= '<image:title>'.e($image->title).'</image:title>'."\n";
                }
                if (! empty($image->license)) {
                    $xml .= '<image:license>'.e($image->license).'</image:license>'."\n";
                }
                $xml .= '</image:image>'."\n";
            }
            $xml .= '</url>'."\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }
}
