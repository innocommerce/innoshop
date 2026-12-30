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
use InnoShop\Common\Repositories\ArticleRepo;
use InnoShop\Common\Repositories\CategoryRepo;
use InnoShop\Common\Repositories\PageRepo;
use InnoShop\Common\Repositories\ProductRepo;

class LlmsService extends BaseService
{
    /**
     * Generate llms.txt content.
     * If custom content is set, use it directly.
     * Otherwise, auto-generate from store data.
     *
     * @return string
     */
    public function generate(): string
    {
        $customContent = trim((string) system_setting('llms_custom_content', ''));
        if ($customContent !== '') {
            return $customContent;
        }

        return $this->generateDefault();
    }

    /**
     * Generate default llms.txt content (always, ignoring custom content).
     *
     * @return string
     */
    public function generateDefault(): string
    {
        $lines = [];

        // The file is written once per environment, so it must not depend on
        // the session locale: the default locale keeps it deterministic and
        // consistent with the sitemap, which is also generated per locale.
        $locale = setting_locale_code();

        $storeName       = $this->storeName();
        $metaDescription = system_setting_locale('meta_description', '');

        $lines[] = '# '.$storeName;
        if ($metaDescription) {
            $lines[] = '> '.$metaDescription;
        }
        $lines[] = '';

        $lines[] = '## Links';
        $lines[] = '';
        $lines[] = '- [Home]('.$this->routeUrl('home.index', $locale).')';
        $lines[] = '- [Products]('.$this->routeUrl('products.index', $locale).')';
        $lines[] = '- [Sitemap XML]('.$this->sitemapUrl().')';
        $lines[] = '';

        $categories = CategoryRepo::getInstance()->builder(['active' => true, 'parent_id' => 0])->limit(50)->get();
        if ($categories->count() > 0) {
            $lines[] = '## Categories';
            $lines[] = '';
            foreach ($categories as $category) {
                $lines[] = '- ['.$category->fallbackName().']('.SitemapService::entityUrl($locale, 'categories', $category).')';
            }
            $lines[] = '';
        }

        $products = ProductRepo::getInstance()->builder(['active' => true])->limit(100)->get();
        if ($products->count() > 0) {
            $lines[] = '## Products';
            $lines[] = '';
            foreach ($products as $product) {
                $lines[] = '- ['.$product->fallbackName('name').']('.SitemapService::entityUrl($locale, 'products', $product).')';
            }
            $lines[] = '';
        }

        $articles = ArticleRepo::getInstance()->builder(['active' => true])->limit(50)->get();
        if ($articles->count() > 0) {
            $lines[] = '## Articles';
            $lines[] = '';
            foreach ($articles as $article) {
                $lines[] = '- ['.$article->fallbackName('title').']('.SitemapService::entityUrl($locale, 'articles', $article).')';
            }
            $lines[] = '';
        }

        $pages = PageRepo::getInstance()->builder(['active' => true])->get();
        if ($pages->count() > 0) {
            $lines[] = '## Pages';
            $lines[] = '';
            foreach ($pages as $page) {
                $lines[] = '- ['.$page->fallbackName('title').']('.SitemapService::entityUrl($locale, 'pages', $page).')';
            }
            $lines[] = '';
        }

        $email     = system_setting('email', '');
        $telephone = system_setting('telephone', '');
        if ($email || $telephone) {
            $lines[] = '## Contact';
            $lines[] = '';
            if ($email) {
                $lines[] = '- Email: '.$email;
            }
            if ($telephone) {
                $lines[] = '- Phone: '.$telephone;
            }
            $lines[] = '';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Store name for the llms.txt heading.
     *
     * front_store_name() falls back to config('app.name') when the setting is
     * missing, which advertises the framework name instead of the shop name.
     *
     * @return string
     */
    protected function storeName(): string
    {
        foreach ([system_setting_locale('store_name', ''), system_setting('store_name', '')] as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }

            $name = trim(strip_tags($candidate));
            if ($name !== '') {
                return $name;
            }
        }

        // APP_NAME defaults to the framework name on a fresh install, so it
        // is only used when the merchant actually renamed the app. Otherwise
        // the heading would advertise "InnoShop" instead of the shop.
        $appName = trim(strip_tags((string) config('app.name', '')));
        if ($appName !== '' && strcasecmp($appName, 'InnoShop') !== 0) {
            return $appName;
        }

        $host = (string) parse_url((string) config('app.url', ''), PHP_URL_HOST);

        return $host !== '' ? $host : 'Online Store';
    }

    /**
     * Absolute URL of a front route for one locale.
     *
     * @param  string  $name
     * @param  string  $locale
     * @return string
     */
    protected function routeUrl(string $name, string $locale): string
    {
        return SitemapService::frontRoute($locale, $name);
    }

    /**
     * Absolute URL of the sitemap index.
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
     * Write llms.txt to public directory.
     *
     * No BOM: a UTF-8 BOM turns the first heading into "﻿# Title" for
     * parsers that do not strip it.
     *
     * @return void
     */
    public function writeFile(): void
    {
        file_put_contents(public_path('llms.txt'), $this->generate());
    }
}
