<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Restapi\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InnoShop\Common\Models\MediaFile;
use InnoShop\Common\Services\MediaUrlResolver;
use InnoShop\Common\Services\StorageService;
use InnoShop\Common\Tests\TestCase;
use InnoShop\Restapi\Services\MediaService;
use InnoShop\Restapi\Services\UploadService;
use PHPUnit\Framework\Attributes\Test;

/**
 * Upload services must answer with the registered row's final storage key
 * (innoshop/factory #175).
 *
 * Both UploadService::uploadFile() and MediaService::uploadFile() used to
 * answer with the storage key computed *before* the media row was written.
 * A post-processor that relocates the row during registration (a plugin
 * optimizing the upload synchronously) could then never make the client
 * see the final key: the answer was stale before it left the server.
 *
 * The relocation is simulated with a container decorator on
 * MediaUrlResolver — the seam such a plugin would use.
 */
class UploadRegisteredKeyTest extends TestCase
{
    /**
     * Swap in a decorator that relocates the row to a ".webp" key right
     * after registration, the way an optimizing post-processor would.
     */
    protected function simulateRelocatingPostProcessor(): void
    {
        app()->extend(MediaUrlResolver::class, function ($inner) {
            return new class($inner) extends MediaUrlResolver
            {
                public function __construct(private readonly MediaUrlResolver $inner) {}

                public function registerFromUploadedFile($file, $storageKey, $disk, array $extra = []): MediaFile
                {
                    $row = $this->inner->registerFromUploadedFile($file, $storageKey, $disk, $extra);

                    $relative  = StorageService::stripPrefix($row->storage_key);
                    $converted = preg_replace('/\.\w+$/', '.webp', $relative);

                    Storage::disk('media')->put($converted, 'RIFFxxxxWEBP-fake-webp-payload');

                    $this->inner->relocate($row->id, StorageService::storageKey($converted));

                    return $row->fresh();
                }
            };
        });
    }

    #[Test]
    public function upload_service_returns_the_registered_rows_final_key(): void
    {
        Storage::fake('media');
        $this->simulateRelocatingPostProcessor();

        $file = UploadedFile::fake()->image('photo.jpg', 300, 200);

        $data = UploadService::getInstance()->uploadFile($file, 'test');

        $this->assertStringEndsWith('.webp', $data['value'], 'the answer must carry the row\'s final key');
        $this->assertNotNull(MediaFile::query()->where('storage_key', $data['value'])->first(), 'the answered key must be the live row');
        $this->assertSame(storage_url($data['value']), $data['url']);
        $this->assertSame(storage_url($data['value']), $data['origin_url']);
    }

    #[Test]
    public function media_service_returns_the_registered_rows_final_key(): void
    {
        Storage::fake('media');
        $this->simulateRelocatingPostProcessor();

        $file = UploadedFile::fake()->image('photo.jpg', 300, 200);

        $key = (new MediaService)->uploadFile($file, 'test', 'photo.jpg');

        $this->assertStringEndsWith('.webp', $key, 'the answer must carry the row\'s final key');
        $this->assertNotNull(MediaFile::query()->where('storage_key', $key)->first(), 'the answered key must be the live row');
    }

    #[Test]
    public function upload_service_returns_the_stored_key_without_post_processors(): void
    {
        Storage::fake('media');

        $file = UploadedFile::fake()->image('photo.jpg', 300, 200);

        $data = UploadService::getInstance()->uploadFile($file, 'test');

        $this->assertStringEndsWith('.jpg', $data['value']);
        $this->assertNotNull(MediaFile::query()->where('storage_key', $data['value'])->first());
        Storage::disk('media')->assertExists(StorageService::stripPrefix($data['value']));
    }

    #[Test]
    public function media_service_returns_the_stored_key_without_post_processors(): void
    {
        Storage::fake('media');

        $file = UploadedFile::fake()->image('photo.jpg', 300, 200);

        $key = (new MediaService)->uploadFile($file, 'test', 'photo.jpg');

        $this->assertStringEndsWith('.jpg', $key);
        $this->assertNotNull(MediaFile::query()->where('storage_key', $key)->first());
    }
}
