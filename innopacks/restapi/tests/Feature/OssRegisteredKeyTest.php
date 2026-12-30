<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Restapi\Tests\Feature;

use Aws\MockHandler;
use Aws\Result;
use Aws\S3\S3Client;
use Illuminate\Http\UploadedFile;
use InnoShop\Common\Models\MediaFile;
use InnoShop\Common\Services\MediaUrlResolver;
use InnoShop\Common\Tests\TestCase;
use InnoShop\Restapi\Services\OSSService;
use PHPUnit\Framework\Attributes\Test;

/**
 * OSSService must answer with the registered row's final storage key
 * (innoshop/factory #176 — the third occurrence of the #175 defect).
 *
 * The OSS upload stores the object under a key computed *before* the media
 * row is written, then answers with that same local variable. A
 * post-processor that relocates the row during registration (a plugin
 * optimizing the upload synchronously) could then never make the client
 * see the final key — and on the cloud driver the plugin also deletes the
 * old object, so the stale answer points at a file that no longer exists.
 *
 * The relocation is simulated with a container decorator on
 * MediaUrlResolver — exactly the seam the plugin uses. The S3 client is
 * faked with a MockHandler and the CDN invalidation is skipped by leaving
 * the cdn domain empty, so no network is touched.
 */
class OssRegisteredKeyTest extends TestCase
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

                    $converted = preg_replace('/\.\w+$/', '.webp', $row->storage_key);

                    $this->inner->relocate($row->id, $converted);

                    return $row->fresh();
                }
            };
        });
    }

    /**
     * An OSSService whose S3 client never touches the network and whose
     * CDN invalidation is skipped (empty cdn domain).
     */
    protected function makeOssService(): OSSService
    {
        config([
            'inno.system.media_driver'           => 'oss',
            'inno.system.storage_oss_key'        => 'test-key',
            'inno.system.storage_oss_secret'     => 'test-secret',
            'inno.system.storage_oss_endpoint'   => 'https://oss.example.com',
            'inno.system.storage_oss_bucket'     => 'test-bucket',
            'inno.system.storage_oss_region'     => 'us-east-1',
            'inno.system.storage_oss_cdn_domain' => '',
        ]);

        return new class extends OSSService
        {
            protected function initializeS3Client(): void
            {
                $mock = new MockHandler([new Result]);

                $this->s3Client = new S3Client([
                    'version'     => 'latest',
                    'region'      => 'us-east-1',
                    'credentials' => ['key' => 'k', 'secret' => 's'],
                    'handler'     => $mock,
                ]);
            }
        };
    }

    #[Test]
    public function upload_answers_with_the_registered_rows_final_key(): void
    {
        $this->simulateRelocatingPostProcessor();

        $file = UploadedFile::fake()->image('photo.jpg', 300, 200);

        $key = $this->makeOssService()->uploadFile($file, 'test', 'photo.jpg');

        $this->assertStringEndsWith('.webp', $key, 'the answer must carry the row\'s final key');
        $this->assertNotNull(MediaFile::query()->where('storage_key', $key)->first(), 'the answered key must be the live row');
    }

    #[Test]
    public function upload_answers_with_the_stored_key_without_post_processors(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 300, 200);

        $key = $this->makeOssService()->uploadFile($file, 'test', 'photo.jpg');

        $this->assertSame('static/media/test/photo.jpg', $key);
        $this->assertNotNull(MediaFile::query()->where('storage_key', $key)->first());
    }

    #[Test]
    public function upload_survives_a_failing_post_processor(): void
    {
        app()->extend(MediaUrlResolver::class, function ($inner) {
            return new class($inner) extends MediaUrlResolver
            {
                public function __construct(private readonly MediaUrlResolver $inner) {}

                public function registerFromUploadedFile($file, $storageKey, $disk, array $extra = []): MediaFile
                {
                    $this->inner->registerFromUploadedFile($file, $storageKey, $disk, $extra);

                    throw new \RuntimeException('post-processor exploded');
                }
            };
        });

        $file = UploadedFile::fake()->image('photo.jpg', 300, 200);

        $key = $this->makeOssService()->uploadFile($file, 'test', 'photo.jpg');

        $this->assertSame('static/media/test/photo.jpg', $key, 'a failed post-processor must fall back to the stored key');
        $this->assertNotNull(MediaFile::query()->where('storage_key', $key)->first(), 'the upload itself must survive');
    }
}
