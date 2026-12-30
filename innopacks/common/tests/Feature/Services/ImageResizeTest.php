<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Services;

use InnoShop\Common\Services\ImageService;
use InnoShop\Common\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Thumbnail generation must work for paths carrying non-ASCII characters
 * (innoshop/factory #174).
 *
 * Intervention Image v4's ImageManager::decode() sniffs its input: any
 * string containing non-ASCII bytes is treated as binary image data, so a
 * Chinese file path fed to decode() is decoded *as if it were image
 * content* and always throws. decodePath() is the path-based entry and
 * does no such sniffing.
 *
 * Before the fix every thumbnail for a Chinese-named image failed silently
 * (the catch logs "Image resize failed" and falls back to the original
 * URL), so the assertions below pin the cache file that a successful
 * resize must produce.
 */
class ImageResizeTest extends TestCase
{
    /**
     * Paint a JPEG with noisy blocks (a solid colour would not prove the
     * output decodes) and return its size.
     *
     * @return array{0: int, 1: int}
     */
    protected function paintJpeg(string $path, int $width = 200, int $height = 150): array
    {
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y += 5) {
            for ($x = 0; $x < $width; $x += 5) {
                $color = imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255));
                imagefilledrectangle($image, $x, $y, $x + 4, $y + 4, $color);
            }
        }

        imagejpeg($image, $path, 90);
        imagedestroy($image);

        return [$width, $height];
    }

    /**
     * Run one resize against a source under public/ and assert the cache
     * file is produced; the test files are removed again afterwards.
     */
    protected function assertResizeProducesCache(string $relativeImage, string $expectedCache): void
    {
        $sourcePath = public_path($relativeImage);
        $cachePath  = public_path($expectedCache);

        @mkdir(dirname($sourcePath), 0755, true);
        @mkdir(dirname($cachePath), 0755, true);
        $this->paintJpeg($sourcePath);

        try {
            $url = ImageService::getInstance($relativeImage)->resize(100, 100, 'cover');

            $this->assertFileExists($cachePath, 'the thumbnail cache file must be produced');
            $this->assertStringContainsString($expectedCache, $url, 'the answer must point at the cache file');
            $this->assertTrue(getimagesize($cachePath) !== false, 'the cache file must be a decodable image');
        } finally {
            @unlink($sourcePath);
            @unlink($cachePath);
        }
    }

    #[Test]
    public function it_resizes_an_image_with_a_chinese_filename(): void
    {
        $this->assertResizeProducesCache(
            'static/media/test/图片-9.jpg',
            'cache/static/media/test/图片-9-100x100-cover.jpg'
        );
    }

    #[Test]
    public function it_resizes_an_image_inside_a_chinese_directory(): void
    {
        $this->assertResizeProducesCache(
            'static/media/测试目录/photo.jpg',
            'cache/static/media/测试目录/photo-100x100-cover.jpg'
        );
    }

    #[Test]
    public function it_resizes_an_ascii_named_image(): void
    {
        $this->assertResizeProducesCache(
            'static/media/test/photo.jpg',
            'cache/static/media/test/photo-100x100-cover.jpg'
        );
    }
}
