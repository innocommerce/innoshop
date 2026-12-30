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

use Illuminate\Http\UploadedFile;
use InnoShop\Common\Models\Admin;
use InnoShop\Common\Tests\TestCase;
use InnoShop\Restapi\Middleware\EnsureUserIsAdmin;
use InnoShop\Restapi\PanelApiControllers\MediaController;
use PHPUnit\Framework\Attributes\Test;

/**
 * The media browser can be jailed into one folder with ?scope=... — the
 * supplier panel opens it that way for the factory album, so the operator
 * browses (and uploads into) the supplier's own folder instead of the whole
 * library. Paths outside the jail must never be reachable, and the unscoped
 * browser must keep working exactly as before.
 */
class MediaScopeTest extends TestCase
{
    private const SCOPE = 'suppliers/42/factory';

    private Admin $admin;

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

        $this->admin = Admin::query()->create([
            'name'     => 'Scope Admin',
            'email'    => 'scope-admin-'.uniqid().'@test.local',
            'password' => 'password',
            'active'   => 1,
        ]);

        // Panel API routes are gated on installed(), whose static memo is
        // already false by the time phpunit migrations exist — register the
        // two endpoints under test with the real middleware stack instead.
        app('router')->middleware(['panel_api', 'auth:sanctum', EnsureUserIsAdmin::class])
            ->get('/api/panel/media/files', [MediaController::class, 'getFiles'])
            ->name('api.panel.media.files');

        app('router')->middleware(['panel_api', 'auth:sanctum', EnsureUserIsAdmin::class])
            ->post('/api/panel/media/upload', [MediaController::class, 'uploadFiles'])
            ->name('api.panel.media.upload');
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                unlink($file);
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
    public function scoped_listing_only_returns_files_inside_the_scope(): void
    {
        $this->createMediaFile(self::SCOPE.'/inside.jpg');
        $this->createMediaFile('loose/outside.jpg');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/panel/media/files?scope='.self::SCOPE);

        $response->assertOk()->assertJsonPath('success', true);

        $paths = array_column($response->json('items'), 'path');
        $this->assertSame(['static/media/'.self::SCOPE.'/inside.jpg'], $paths);
    }

    #[Test]
    public function unscoped_listing_still_sees_the_whole_library(): void
    {
        $this->createMediaFile(self::SCOPE.'/inside.jpg');
        $this->createMediaFile('loose/outside.jpg');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/panel/media/files?base_folder=loose');

        $response->assertOk()->assertJsonPath('success', true);

        $paths = array_column($response->json('items'), 'path');
        $this->assertSame(['static/media/loose/outside.jpg'], $paths);
    }

    #[Test]
    public function scoped_upload_lands_inside_the_scope(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->post('/api/panel/media/upload?scope='.self::SCOPE, [
                'file' => UploadedFile::fake()->image('factory.jpg'),
                'path' => '/',
                'type' => 'image',
            ]);

        $response->assertOk()->assertJsonPath('success', true);

        $storageKey = (string) $response->json('data.path');
        $this->assertStringStartsWith('static/media/'.self::SCOPE.'/', $storageKey);

        $absolute = public_path($storageKey);
        $this->assertFileExists($absolute, 'upload must land inside the scoped folder');
        $this->cleanupFiles[] = $absolute;
    }

    #[Test]
    public function scoped_upload_cannot_escape_the_jail(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->post('/api/panel/media/upload?scope='.self::SCOPE, [
                'file' => UploadedFile::fake()->image('escape.jpg'),
                'path' => '../../escaped',
                'type' => 'image',
            ]);

        $response->assertJsonPath('success', false);
        $this->assertDirectoryDoesNotExist(public_path('static/media/escaped'));
    }

    #[Test]
    public function invalid_scope_is_rejected(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/panel/media/files?scope=../..');

        $response->assertJsonPath('success', false);
    }

    private function createMediaFile(string $relativePath): string
    {
        $absolute = public_path('static/media/'.$relativePath);
        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
            $this->cleanupDirs[] = dirname($absolute);
        }
        file_put_contents($absolute, 'fake-image-bytes');

        $this->cleanupFiles[] = $absolute;

        return $absolute;
    }
}
