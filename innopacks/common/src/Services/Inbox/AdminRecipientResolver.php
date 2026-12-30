<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Services\Inbox;

use Illuminate\Support\Collection;
use InnoShop\Common\Models\Admin;
use Throwable;

/**
 * Resolves `panel_admins` recipients by permission, role or all active admins.
 *
 * Always checks permissions through $admin->canAny() (Laravel Gate): super admin
 * id=1 is allowed via Gate::before in app/Providers/AuthServiceProvider, whereas
 * Spatie's hasPermissionTo() returns false for an id=1 admin without a role.
 */
class AdminRecipientResolver
{
    public const ORDER_PERMISSIONS = ['orders_index', 'orders_show'];

    public const INQUIRY_PERMISSIONS = ['inquiries_index', 'inquiries_show'];

    public const MODE_BY_PERMISSION = 'by_permission';

    public const MODE_BY_ROLE = 'by_role';

    public const MODE_ALL_ACTIVE = 'all_active';

    /**
     * Default permission slugs for an event (matches AdminAuthenticate format).
     *
     * @return array<int, string>
     */
    public static function defaultPermissionSlugs(string $eventKey): array
    {
        if (str_starts_with($eventKey, 'order.')) {
            return self::ORDER_PERMISSIONS;
        }
        if (str_starts_with($eventKey, 'inquiry.')) {
            return self::INQUIRY_PERMISSIONS;
        }

        return ['settings_index'];
    }

    /**
     * Normalize a string audience key or audience object into canonical form.
     *
     * @param  array<string, mixed>|string  $entry
     * @return array{key: string, mode: string, roles: array<int, string>}
     */
    public static function normalizeAudience(array|string $entry): array
    {
        if (is_string($entry)) {
            $key   = $entry;
            $mode  = self::MODE_BY_PERMISSION;
            $roles = [];
        } else {
            $key   = is_string($entry['key'] ?? null) ? $entry['key'] : '';
            $mode  = is_string($entry['mode'] ?? null) ? $entry['mode'] : self::MODE_BY_PERMISSION;
            $roles = [];
            if (isset($entry['roles']) && is_array($entry['roles'])) {
                foreach ($entry['roles'] as $role) {
                    if (is_string($role) && trim($role) !== '') {
                        $roles[] = trim($role);
                    }
                }
                $roles = array_values(array_unique($roles));
            }
        }

        if (! in_array($mode, [self::MODE_BY_PERMISSION, self::MODE_BY_ROLE, self::MODE_ALL_ACTIVE], true)) {
            $mode = self::MODE_BY_PERMISSION;
        }

        return ['key' => $key, 'mode' => $mode, 'roles' => $roles];
    }

    /**
     * @param  array<string, mixed>|string  $audience
     * @param  array<int, string>|null  $permissionSlugs  Override default event slugs
     * @return Collection<int, Admin>
     */
    public function resolvePanelAdmins(array|string $audience, string $eventKey = '', ?array $permissionSlugs = null): Collection
    {
        $normalized   = self::normalizeAudience($audience);
        $activeAdmins = Admin::query()->where('active', 1)->get();

        return match ($normalized['mode']) {
            self::MODE_ALL_ACTIVE => $activeAdmins,
            self::MODE_BY_ROLE    => $activeAdmins->filter(function (Admin $admin) use ($normalized) {
                return (int) $admin->getKey() === 1
                    || $admin->getRoleNames()->intersect($normalized['roles'])->isNotEmpty();
            })->values(),
            default => $activeAdmins->filter(
                fn (Admin $admin) => $this->canAnyPermission($admin, $permissionSlugs ?? self::defaultPermissionSlugs($eventKey))
            )->values(),
        };
    }

    /**
     * @param  array<int, string>  $slugs
     */
    public function canAnyPermission(Admin $admin, array $slugs): bool
    {
        if ($slugs === []) {
            return false;
        }

        try {
            return $admin->canAny($slugs);
        } catch (Throwable) {
            // PermissionDoesNotExist before `admin:permission-sync` ran, or guard misconfig.
            return false;
        }
    }
}
