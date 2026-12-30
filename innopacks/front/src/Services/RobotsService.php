<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Services;

use Illuminate\Support\Facades\Route;

class RobotsService extends BaseService
{
    /**
     * Generate robots.txt content.
     * If custom rules are set, use them as the complete file content.
     * Otherwise, generate the default with Sitemap declaration.
     *
     * @return string
     */
    public function generate(): string
    {
        $customRules = trim((string) system_setting('robots_custom_rules', ''));
        if ($customRules !== '') {
            return $customRules."\n";
        }

        return $this->generateDefault();
    }

    /**
     * Generate default robots.txt content (always, ignoring custom rules).
     *
     * @return string
     */
    public function generateDefault(): string
    {
        $lines   = [];
        $lines[] = 'User-agent: *';
        $lines[] = 'Allow: /';
        $lines[] = 'Disallow: /'.panel_name().'/';
        $lines[] = 'Disallow: /api/';
        $lines[] = '';
        $lines[] = 'Sitemap: '.$this->sitemapUrl();

        return implode("\n", $lines)."\n";
    }

    /**
     * Absolute URL of the sitemap index.
     *
     * Prefers the named route so the host always matches the one the sitemap
     * itself is served from; falls back to the plain path when the route is
     * unavailable (e.g. during early install).
     *
     * @return string
     */
    protected function sitemapUrl(): string
    {
        if (Route::has('front.sitemap.index')) {
            return route('front.sitemap.index');
        }

        return url('/sitemap.xml');
    }

    /**
     * Write robots.txt to public directory.
     *
     * No BOM: a UTF-8 BOM turns the first directive into "﻿User-agent"
     * for parsers that do not strip it, which voids the whole rule set.
     *
     * @return void
     */
    public function writeFile(): void
    {
        file_put_contents(public_path('robots.txt'), $this->generate());
    }
}
