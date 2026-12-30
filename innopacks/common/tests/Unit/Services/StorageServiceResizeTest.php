<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Unit\Services;

use InnoShop\Common\Services\StorageService;
use ReflectionProperty;
use Tests\TestCase;

class StorageServiceResizeTest extends TestCase
{
    protected function makeService(string $driver, bool $isS3 = true): StorageService
    {
        $service = new StorageService;

        (new ReflectionProperty($service, 'config'))->setValue($service, [
            'driver'     => $driver,
            'is_s3'      => $isS3,
            'key'        => 'test-key',
            'secret'     => 'test-secret',
            'bucket'     => 'scselects-1251003462',
            'endpoint'   => 'https://cos.ap-guangzhou.myqcloud.com',
            'cdn_domain' => 'https://cdn.scs.innoshop.net',
        ]);

        return $service;
    }

    protected function setAppNotLocal(): void
    {
        $this->app['env'] = 'production';
    }

    public function test_cos_storage_path_uses_image_mogr2_cover_params(): void
    {
        $this->setAppNotLocal();
        $service = $this->makeService('cos');

        $url = $service->resize('static/media/suppliers/79/p.jpg', 400, 400);

        $this->assertSame(
            'https://cdn.scs.innoshop.net/suppliers/79/p.jpg?imageMogr2/thumbnail/!400x400r|imageMogr2/crop/400x400',
            $url
        );
        $this->assertStringNotContainsString('x-oss-process', $url);
    }

    public function test_cos_absolute_cdn_url_gets_image_mogr2_instead_of_oss_param(): void
    {
        $this->setAppNotLocal();
        $service = $this->makeService('cos');

        $url = $service->resize('https://cdn.scs.innoshop.net/media/articles/abc.jpg', 600, 400);

        $this->assertSame(
            'https://cdn.scs.innoshop.net/media/articles/abc.jpg?imageMogr2/thumbnail/!600x400r|imageMogr2/crop/600x400',
            $url
        );
    }

    public function test_cos_absolute_url_with_existing_query_uses_ampersand_separator(): void
    {
        $this->setAppNotLocal();
        $service = $this->makeService('cos');

        $url = $service->resize('https://cdn.scs.innoshop.net/suppliers/1/p.jpg?v=123', 100, 100, 'contain');

        $this->assertSame(
            'https://cdn.scs.innoshop.net/suppliers/1/p.jpg?v=123&imageMogr2/thumbnail/100x100',
            $url
        );
    }

    public function test_cos_bucket_endpoint_url_is_treated_as_own_storage(): void
    {
        $this->setAppNotLocal();
        $service = $this->makeService('cos');

        $url = $service->resize('https://scselects-1251003462.cos.ap-guangzhou.myqcloud.com/a.png', 200, 150);

        $this->assertStringContainsString('imageMogr2/', $url);
    }

    public function test_cos_external_absolute_url_is_returned_unchanged(): void
    {
        $this->setAppNotLocal();
        $service = $this->makeService('cos');

        $external = 'https://third-party.example.com/image.jpg';
        $this->assertSame($external, $service->resize($external, 200, 150));
    }

    public function test_cos_svg_url_is_returned_unchanged(): void
    {
        $this->setAppNotLocal();
        $service = $this->makeService('cos');

        $svg = 'https://cdn.scs.innoshop.net/logos/logo.svg';
        $this->assertSame($svg, $service->resize($svg, 100, 100));
    }

    public function test_cos_modes_contain_and_pad_map_to_cos_syntax(): void
    {
        $this->setAppNotLocal();
        $service = $this->makeService('cos');
        $base    = 'https://cdn.scs.innoshop.net/a.png';

        $this->assertSame($base.'?imageMogr2/thumbnail/100x80', $service->resize($base, 100, 80, 'contain'));
        $this->assertSame($base.'?imageMogr2/thumbnail/100x80/pad/1', $service->resize($base, 100, 80, 'pad'));
    }

    public function test_oss_driver_still_uses_x_oss_process(): void
    {
        $this->setAppNotLocal();
        $service = new StorageService;

        (new ReflectionProperty($service, 'config'))->setValue($service, [
            'driver'     => 'oss',
            'is_s3'      => true,
            'key'        => 'k',
            'secret'     => 's',
            'bucket'     => 'scselects-1251003462',
            'endpoint'   => 'https://oss-cn-hangzhou.aliyuncs.com',
            'cdn_domain' => 'https://cdn.scs.innoshop.net',
        ]);

        $url = $service->resize('https://cdn.scs.innoshop.net/a.jpg', 100, 100);
        $this->assertSame('https://cdn.scs.innoshop.net/a.jpg?x-oss-process=image/resize,m_fill,w_100,h_100', $url);

        $url2 = $service->resize('https://cdn.scs.innoshop.net/a.jpg', 100, 100, 'contain');
        $this->assertSame('https://cdn.scs.innoshop.net/a.jpg?x-oss-process=image/resize,m_pad,w_100,h_100', $url2);
    }

    public function test_local_driver_absolute_url_is_returned_unchanged(): void
    {
        $service = $this->makeService('local', false);

        $url = 'https://example.com/static/media/a.jpg';
        $this->assertSame($url, $service->resize($url, 100, 100));
    }
}
