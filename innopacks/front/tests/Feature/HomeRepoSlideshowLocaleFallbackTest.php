<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use Illuminate\Support\Facades\Config;
use InnoShop\Front\Repositories\HomeRepo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The slideshow images are stored per locale. A storefront that enables a new
 * language usually has no image for it yet, and the slide used to be dropped
 * completely, which left the homepage without any hero. The slide must now
 * fall back to the storefront default language.
 */
class HomeRepoSlideshowLocaleFallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('inno.system.front_locale', 'en');
    }

    #[Test]
    public function test_slide_falls_back_to_default_locale_image(): void
    {
        session(['locale' => 'es']);

        $result = HomeRepo::getInstance()->formatSlideShowForHomeView([
            ['image' => ['en' => '/static/media/hero/banner-1.jpg'], 'link' => '/en/products'],
        ]);

        $this->assertCount(1, $result);
        $this->assertSame('/static/media/hero/banner-1.jpg', $result[0]['image_path']);

        // The resolved path is written back into the per-locale map, so every
        // theme reading $slide['image'][$slide['locale']] keeps working.
        $this->assertSame('/static/media/hero/banner-1.jpg', $result[0]['image']['es']);
    }

    #[Test]
    public function test_slide_keeps_its_own_locale_image(): void
    {
        session(['locale' => 'es']);

        $result = HomeRepo::getInstance()->formatSlideShowForHomeView([
            ['image' => [
                'en' => '/static/media/hero/banner-1.jpg',
                'es' => '/static/media/hero/banner-2.jpg',
            ]],
        ]);

        $this->assertCount(1, $result);
        $this->assertSame('/static/media/hero/banner-2.jpg', $result[0]['image_path']);
        $this->assertSame('/static/media/hero/banner-2.jpg', $result[0]['image']['es']);
    }

    #[Test]
    public function test_slide_falls_back_to_any_language_that_has_an_image(): void
    {
        session(['locale' => 'de']);

        $result = HomeRepo::getInstance()->formatSlideShowForHomeView([
            ['image' => ['zh-cn' => '/static/media/hero/banner-3.jpg']],
        ]);

        $this->assertCount(1, $result);
        $this->assertSame('/static/media/hero/banner-3.jpg', $result[0]['image_path']);
    }

    #[Test]
    public function test_slide_without_any_image_is_dropped(): void
    {
        session(['locale' => 'es']);

        $result = HomeRepo::getInstance()->formatSlideShowForHomeView([
            ['image' => []],
            ['link' => '/en/products'],
        ]);

        $this->assertSame([], $result);
    }
}
