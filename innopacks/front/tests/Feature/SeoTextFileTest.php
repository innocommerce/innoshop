<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use InnoShop\Common\Repositories\SettingRepo;
use InnoShop\Front\Services\LlmsService;
use InnoShop\Front\Services\RobotsService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * robots.txt and llms.txt are written to the public directory. Both used to
 * be prefixed with a UTF-8 BOM, which turns the first line into
 * "﻿User-agent: *" / "﻿# Title" for every parser that does not strip it.
 * For robots.txt that voids the whole rule set, because the parser no longer
 * recognises the group and discards the file.
 */
class SeoTextFileTest extends TestCase
{
    /**
     * @var array<string, string|null> Original file contents, keyed by path.
     */
    private array $originals = [];

    protected function tearDown(): void
    {
        foreach ($this->originals as $path => $contents) {
            if ($contents === null) {
                if (is_file($path)) {
                    unlink($path);
                }

                continue;
            }

            file_put_contents($path, $contents);
        }

        $this->originals = [];

        parent::tearDown();
    }

    /**
     * Write the file through the service and return what landed on disk.
     *
     * @param  callable  $writer
     * @param  string  $filename
     * @return string
     */
    private function capture(callable $writer, string $filename): string
    {
        $path = public_path($filename);

        $this->originals[$path] = is_file($path) ? file_get_contents($path) : null;

        $writer();

        $contents = file_get_contents($path);

        return $contents === false ? '' : $contents;
    }

    #[Test]
    public function robots_txt_is_written_without_a_bom(): void
    {
        $service = new RobotsService;

        $contents = $this->capture(fn () => $service->writeFile(), 'robots.txt');

        $this->assertStringStartsNotWith("\xEF\xBB\xBF", $contents);
        $this->assertStringStartsWith('User-agent:', $contents);
        $this->assertStringContainsString('Sitemap:', $contents);
    }

    #[Test]
    public function llms_txt_is_written_without_a_bom(): void
    {
        $service = new LlmsService;

        $contents = $this->capture(fn () => $service->writeFile(), 'llms.txt');

        $this->assertStringStartsNotWith("\xEF\xBB\xBF", $contents);
        $this->assertStringStartsWith('# ', $contents);
    }

    #[Test]
    public function the_llms_heading_is_not_the_framework_name(): void
    {
        // The heading falls back to the app name when no store name is set,
        // so pin the name this assertion is about: a fresh install ships
        // APP_NAME=InnoShop, which is the framework name, not a shop name.
        config(['app.name' => 'InnoShop']);

        $service = new LlmsService;

        $contents = $this->capture(fn () => $service->writeFile(), 'llms.txt');

        $this->assertStringNotContainsString('# InnoShop', $contents);
    }

    #[Test]
    public function the_llms_heading_uses_the_configured_store_name(): void
    {
        config(['app.name' => 'InnoShop']);

        // store_name is stored per locale.
        SettingRepo::getInstance()
            ->updateValues(['store_name' => [front_locale_code() => 'Demo Shop']], 'system');

        $service = new LlmsService;

        $contents = $this->capture(fn () => $service->writeFile(), 'llms.txt');

        $this->assertStringStartsWith('# Demo Shop', $contents);
    }

    #[Test]
    public function the_llms_file_links_to_the_sitemap_index(): void
    {
        $service = new LlmsService;

        $contents = $this->capture(fn () => $service->writeFile(), 'llms.txt');

        $this->assertStringContainsString('/sitemap.xml', $contents);
    }
}
