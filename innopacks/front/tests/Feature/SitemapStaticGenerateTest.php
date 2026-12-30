<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use DOMDocument;
use Illuminate\Support\Facades\Cache;
use InnoShop\Common\Models\Brand;
use InnoShop\Common\Models\MediaFile;
use InnoShop\Common\Models\Product;
use InnoShop\Front\Commands\GenerateSitemapCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SitemapStaticGenerateTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir().'/sitemap-static-test-'.uniqid('', true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $items = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($items as $item) {
                $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
            }
            @rmdir($this->tempDir);
        }

        parent::tearDown();
    }

    #[Test]
    public function command_writes_children_and_index_with_matching_gzip_and_prunes_orphans(): void
    {
        Cache::flush();

        $media = MediaFile::query()->create([
            'disk'        => 'public',
            'storage_key' => 'media/sitemap-test/static.jpg',
            'mime'        => 'image/jpeg',
            'source'      => 'upload',
        ]);
        $this->makeProduct('sitemap-static-prod-1', $media);

        // Pre-existing orphans and a non-XML file that must survive pruning.
        mkdir($this->tempDir.'/en', 0755, true);
        file_put_contents($this->tempDir.'/en/sitemap_products_999.xml', '<old/>');
        file_put_contents($this->tempDir.'/en/sitemap_products_999.xml.gz', 'old-gz');
        file_put_contents($this->tempDir.'/keep-me.txt', 'do not delete');

        $this->artisan('sitemap:generate', ['--dir' => $this->tempDir])
            ->assertExitCode(0);

        $indexPath = $this->tempDir.'/sitemap.xml';
        $this->assertFileExists($indexPath);
        $this->assertFileExists($indexPath.'.gz');

        $indexXml = (string) file_get_contents($indexPath);
        $this->assertSame($indexXml, gzdecode((string) file_get_contents($indexPath.'.gz')));

        $indexDom = new DOMDocument;
        $this->assertTrue(@$indexDom->loadXML($indexXml));
        $locs = $indexDom->getElementsByTagName('loc');
        $this->assertGreaterThan(0, $locs->length);

        $this->assertFalse(file_exists($this->tempDir.'/en/sitemap_products_999.xml'));
        $this->assertFalse(file_exists($this->tempDir.'/en/sitemap_products_999.xml.gz'));
        $this->assertFileExists($this->tempDir.'/keep-me.txt');

        // Every child URL advertised in the index must exist on disk with
        // valid XML and a byte-identical .gz sibling.
        $foundProduct = false;
        foreach ($locs as $loc) {
            $relative = ltrim((string) parse_url($loc->textContent, PHP_URL_PATH), '/');
            $xmlPath  = $this->tempDir.'/'.$relative;
            $this->assertFileExists($xmlPath);
            $this->assertFileExists($xmlPath.'.gz');

            $childXml = (string) file_get_contents($xmlPath);
            $this->assertSame($childXml, gzdecode((string) file_get_contents($xmlPath.'.gz')));

            $childDom = new DOMDocument;
            $this->assertTrue(@$childDom->loadXML($childXml));

            if (str_ends_with($relative, 'sitemap_products_1.xml')) {
                $this->assertStringContainsString('sitemap-static-prod-1', $childXml);
                $foundProduct = true;
            }
        }

        $this->assertTrue($foundProduct, 'index advertises at least one products child sitemap');

        // Command releases its lock after finishing so subsequent runs work.
        $this->assertTrue(Cache::lock(GenerateSitemapCommand::LOCK_NAME, 60)->get());
    }

    #[Test]
    public function command_skips_generation_and_releases_nothing_when_lock_is_held_elsewhere(): void
    {
        $lock = Cache::lock(GenerateSitemapCommand::LOCK_NAME, 60);
        $this->assertTrue($lock->get());

        try {
            $this->artisan('sitemap:generate', ['--dir' => $this->tempDir])
                ->assertExitCode(0);

            $this->assertFalse(file_exists($this->tempDir.'/sitemap.xml'));
            // The competing process's lock must remain held (not released by us).
            $this->assertFalse(Cache::lock(GenerateSitemapCommand::LOCK_NAME, 60)->get());
        } finally {
            $lock->release();
        }

        $this->assertTrue(Cache::lock(GenerateSitemapCommand::LOCK_NAME, 60)->get());
    }

    private function makeProduct(string $slug, MediaFile $media): Product
    {
        $brand = Brand::query()->create([
            'name'   => 'Static Sitemap Brand '.$slug,
            'slug'   => $slug.'-brand',
            'first'  => 'S',
            'logo'   => '',
            'active' => true,
        ]);

        $product = Product::query()->create([
            'slug'         => $slug,
            'spu_code'     => 'SPU-'.$slug,
            'brand_id'     => $brand->id,
            'images'       => ['media://'.$media->id],
            'active'       => true,
            'price'        => 10.0,
            'type'         => Product::TYPE_NORMAL,
            'is_virtual'   => false,
            'position'     => 0,
            'sales'        => 0,
            'viewed'       => 0,
            'minimum'      => 1,
            'published_at' => now(),
        ]);
        $product->translations()->create([
            'locale' => 'en',
            'name'   => 'Static '.$slug,
        ]);

        return $product->fresh();
    }
}
