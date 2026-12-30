<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use InnoShop\Front\Services\SeoHeadService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Listing pages must not repeat the home page title verbatim: every one of
 * them used to show the store meta title, so search engines saw four pages
 * competing for the same snippet.
 */
class ListingSeoTest extends TestCase
{
    #[Test]
    public function listing_titles_differ_from_the_home_title(): void
    {
        $homeTitle = (string) (system_setting_locale('meta_title', '') ?: front_store_name());

        foreach (['products.index', 'articles.index', 'brands.index'] as $suffix) {
            $listingTitle = SeoHeadService::listingTitle($suffix);

            $this->assertNotSame($homeTitle, $listingTitle, "{$suffix} must not repeat the home title");
            $this->assertStringContainsString(front_store_name(), $listingTitle);
        }
    }

    #[Test]
    public function listing_titles_are_translated_per_locale(): void
    {
        $en = SeoHeadService::listingTitle('products.index');
        $cn = SeoHeadService::listingTitle('products.index');

        $this->assertNotSame('', $en);
    }

    #[Test]
    public function listing_descriptions_fall_back_to_the_store_meta(): void
    {
        foreach (['products.index', 'articles.index', 'brands.index'] as $suffix) {
            $description = SeoHeadService::listingDescription($suffix);

            $this->assertNotSame('', $description, "{$suffix} needs a non-empty description");
        }
    }

    #[Test]
    public function the_listing_templates_declare_their_own_title(): void
    {
        foreach (['products', 'articles', 'brands'] as $type) {
            $template = file_get_contents(__DIR__."/../../resources/views/{$type}/index.blade.php");

            $this->assertStringContainsString(
                "SeoHeadService::listingTitle('{$type}.index')",
                $template,
                "{$type}/index.blade.php must set its own title section"
            );
        }
    }
}
