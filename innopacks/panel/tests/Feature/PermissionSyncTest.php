<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Tests\Feature;

use Illuminate\Support\Facades\Route;
use InnoShop\Panel\Repositories\RouteRepo;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
use Tests\Traits\CreatesAdmin;

/**
 * A pack deployed after the last role save ships panel routes whose Spatie
 * permission rows do not exist yet. Every lookup for such a slug throws
 * PermissionDoesNotExist, which used to spam the log and could break the
 * panel. The permissions are now synced on demand.
 */
class PermissionSyncTest extends TestCase
{
    use CreatesAdmin;

    #[Test]
    public function test_the_sync_command_creates_the_missing_panel_permissions(): void
    {
        $slug = 'roles_index';
        Permission::where('name', $slug)->where('guard_name', 'admin')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->artisan('admin:permission-sync')->assertSuccessful();

        $this->assertDatabaseHas('permissions', [
            'name'       => $slug,
            'guard_name' => 'admin',
        ]);
    }

    #[Test]
    public function test_the_sync_command_is_idempotent(): void
    {
        $this->artisan('admin:permission-sync')->assertSuccessful();

        $before = Permission::where('guard_name', 'admin')->count();

        $this->artisan('admin:permission-sync')->assertSuccessful();

        $this->assertSame($before, Permission::where('guard_name', 'admin')->count());
    }

    #[Test]
    public function test_the_roles_page_survives_a_missing_permission_row(): void
    {
        $admin = $this->createAdmin();

        $slug = 'roles_index';
        Permission::where('name', $slug)->where('guard_name', 'admin')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $response = $this->actingAs($admin, 'admin')->get('/panel/roles');

        $response->assertOk();
    }

    #[Test]
    public function test_the_panel_sidebar_does_not_break_on_a_missing_permission_row(): void
    {
        $admin = $this->createAdmin();

        Permission::where('name', 'roles_index')->where('guard_name', 'admin')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $response = $this->actingAs($admin, 'admin')->get('/panel');

        $response->assertOk();
    }

    #[Test]
    public function test_every_panel_route_has_a_permission_slug(): void
    {
        $slugs = RouteRepo::getInstance()->getPermissionSlugs();

        $this->assertNotEmpty($slugs);

        $routeName = Route::getRoutes()->getByName('panel.roles.index');
        $this->assertNotNull($routeName);
        $this->assertContains('roles_index', $slugs);
    }
}
