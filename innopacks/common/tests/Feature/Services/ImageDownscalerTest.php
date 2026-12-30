<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Services;

use InnoShop\Common\Services\ImageDownscaler;
use InnoShop\Common\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * ImageDownscaler::shrink() must handle paths carrying non-ASCII
 * characters (innoshop/factory #174, AC3: every path-input decode() call
 * site gets the same treatment).
 *
 * ImageManager::decode() sniffs non-ASCII strings as binary image data,
 * so a Chinese path used to fail inside shrink()'s try block and the
 * method reported false — the upload/downscale silently did nothing.
 */
class ImageDownscalerTest extends TestCase
{
    /**
     * Paint a JPEG with noisy blocks.
     */
    protected function paintJpeg(string $path, int $width, int $height): void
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
    }

    /**
     * A unique temp path with the given (possibly Chinese) file name.
     */
    protected function tempFile(string $filename): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.bin2hex(random_bytes(6)).DIRECTORY_SEPARATOR.$filename;
        @mkdir(dirname($path), 0755, true);

        return $path;
    }

    #[Test]
    public function it_shrinks_an_image_with_a_chinese_filename(): void
    {
        $path = $this->tempFile('图片-9.jpg');
        $this->paintJpeg($path, 3000, 2000);

        try {
            $this->assertTrue(ImageDownscaler::shrink($path), 'the downscale must succeed for a Chinese path');

            [$width] = getimagesize($path);
            $this->assertLessThanOrEqual(2000, $width, 'the long edge must be shrunk');
        } finally {
            @unlink($path);
            @rmdir(dirname($path));
        }
    }

    #[Test]
    public function it_shrinks_an_ascii_named_image(): void
    {
        $path = $this->tempFile('photo.jpg');
        $this->paintJpeg($path, 3000, 2000);

        try {
            $this->assertTrue(ImageDownscaler::shrink($path), 'the downscale must keep working for ASCII paths');

            [$width] = getimagesize($path);
            $this->assertLessThanOrEqual(2000, $width);
        } finally {
            @unlink($path);
            @rmdir(dirname($path));
        }
    }
}
