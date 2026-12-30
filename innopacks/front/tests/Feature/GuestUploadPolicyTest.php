<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use Database\Factories\CustomerFactory;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Models\MediaFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Covers the unauthenticated storefront upload advisory: anonymous visitors
 * may upload images only; documents/archives/video on the storefront require
 * an account (or a panel admin, via the panel endpoints).
 */
class GuestUploadPolicyTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    private array $cleanupFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('auth.providers.customer', [
            'driver' => 'eloquent',
            'model'  => Customer::class,
        ]);

        Config::set('auth.guards.customer', [
            'driver'   => 'session',
            'provider' => 'customer',
        ]);

        File::ensureDirectoryExists(public_path('static/media'));
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->cleanupFiles) as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    #[Test]
    public function guest_can_upload_an_image(): void
    {
        $response = $this->withoutMiddleware(PreventRequestForgery::class)
            ->post('/upload/images', [
                'image' => UploadedFile::fake()->image('photo.png'),
                'type'  => 'common',
            ]);

        $response->assertOk()->assertJsonPath('success', true);

        $url = (string) $response->json('data.url');
        if ($url !== '') {
            $path = public_path(str_replace(str_replace('\\', '/', base_path()).'/public/', '', parse_url($url, PHP_URL_PATH) ?? ''));
            if (is_file($path)) {
                $this->cleanupFiles[] = $path;
            }
        }
    }

    #[Test]
    public function guest_cannot_upload_documents(): void
    {
        $before = $this->mediaFileCount();

        $response = $this->withoutMiddleware(PreventRequestForgery::class)
            ->post('/upload/files', [
                'file' => UploadedFile::fake()->create('invoice.pdf', 10, 'application/pdf'),
                'type' => 'common',
            ]);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame($before, $this->mediaFileCount());
    }

    #[Test]
    public function logged_in_customer_can_upload_documents(): void
    {
        $customer = CustomerFactory::new()->create();
        $this->actingAs($customer, 'customer');

        $response = $this->withoutMiddleware(PreventRequestForgery::class)
            ->post('/upload/files', [
                'file' => UploadedFile::fake()->create('invoice.pdf', 10, 'application/pdf'),
                'type' => 'common',
            ]);

        $response->assertOk()->assertJsonPath('success', true);

        $url = (string) $response->json('data.url');
        if ($url !== '') {
            $path = public_path(str_replace(str_replace('\\', '/', base_path()).'/public/', '', parse_url($url, PHP_URL_PATH) ?? ''));
            if (is_file($path)) {
                $this->cleanupFiles[] = $path;
            }
        }
    }

    private function mediaFileCount(): int
    {
        return MediaFile::query()->count();
    }
}
