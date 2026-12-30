<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 *
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Restapi\Tests\Feature;

use Exception;
use Illuminate\Support\Facades\File;
use InnoShop\Restapi\Services\MediaService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Covers the media path traversal reported by the security audit:
 * MediaService::getFullPath() returned the raw path when realpath() failed
 * or resolved outside the media root, and deleteFiles()/moveDirectory()
 * never rejected `..` segments. A panel admin with media permission could
 * therefore unlink() or rename() files outside the media directory.
 */
class MediaPathTraversalTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    private array $cleanupFiles = [];

    /**
     * @var array<int, string>
     */
    private array $cleanupDirs = [];

    protected function setUp(): void
    {
        parent::setUp();

        File::ensureDirectoryExists(public_path('static/media'));
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->cleanupFiles) as $file) {
            if (is_link($file) || is_file($file)) {
                @unlink($file);
            }
        }
        foreach (array_reverse($this->cleanupDirs) as $dir) {
            if (is_dir($dir)) {
                @rmdir($dir);
            }
        }

        parent::tearDown();
    }

    #[Test]
    public function delete_files_rejects_traversal_in_base_path(): void
    {
        [$relative, $absolute] = $this->outsideSentinel('base');

        try {
            (new MediaService)->deleteFiles('../../..', [$relative]);
            $this->fail('Expected path traversal to be rejected');
        } catch (Exception $e) {
            $this->assertStringContainsString('Path traversal', $e->getMessage());
        }

        $this->assertFileExists($absolute);
    }

    #[Test]
    public function delete_files_rejects_traversal_in_file_name(): void
    {
        [$relative, $absolute] = $this->outsideSentinel('file');

        try {
            (new MediaService)->deleteFiles('/', ['../../../'.$relative]);
            $this->fail('Expected path traversal to be rejected');
        } catch (Exception $e) {
            $this->assertStringContainsString('Path traversal', $e->getMessage());
        }

        $this->assertFileExists($absolute);
    }

    #[Test]
    public function move_directory_rejects_traversal_paths(): void
    {
        $service = new MediaService;

        foreach ([['../../..', '/'], ['/', '../../..']] as [$source, $dest]) {
            try {
                $service->moveDirectory($source, $dest);
                $this->fail('Expected path traversal to be rejected');
            } catch (Exception $e) {
                $this->assertStringContainsString('Path traversal', $e->getMessage());
            }
        }
    }

    #[Test]
    public function delete_files_rejects_paths_through_symlink_escaping_media_root(): void
    {
        $outsideDir = base_path('storage/app/media-traversal-outside-'.uniqid());
        $victim     = $outsideDir.'/victim.txt';
        File::ensureDirectoryExists($outsideDir);
        file_put_contents($victim, 'sentinel');
        $this->cleanupFiles[] = $victim;
        $this->cleanupDirs[]  = $outsideDir;

        $link = public_path('static/media/media-traversal-link-'.uniqid());
        if (! @symlink($outsideDir, $link)) {
            $this->markTestSkipped('Symlinks are not available in this environment');
        }
        $this->cleanupFiles[] = $link;

        try {
            (new MediaService)->deleteFiles('/'.basename($link), ['victim.txt']);
            $this->fail('Expected symlink escape to be rejected');
        } catch (Exception $e) {
            $this->assertStringContainsString('Path traversal', $e->getMessage());
        }

        $this->assertFileExists($victim);
    }

    #[Test]
    public function delete_files_still_deletes_regular_media_files(): void
    {
        $name = 'traversal-safe-'.uniqid().'.txt';
        $path = public_path('static/media/'.$name);
        file_put_contents($path, 'media');
        $this->cleanupFiles[] = $path;

        $result = (new MediaService)->deleteFiles('/', [$name]);

        $this->assertTrue($result);
        $this->assertFileDoesNotExist($path);
    }

    /**
     * Create a file outside the media root and return [relative-to-project-root path, absolute path].
     *
     * @return array{0: string, 1: string}
     */
    private function outsideSentinel(string $suffix): array
    {
        $relative = 'storage/app/media-traversal-'.$suffix.'-'.uniqid().'.txt';
        $absolute = base_path($relative);
        File::ensureDirectoryExists(dirname($absolute));
        file_put_contents($absolute, 'sentinel');
        $this->cleanupFiles[] = $absolute;

        return [$relative, $absolute];
    }
}
