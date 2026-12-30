<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Repositories;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * @phpstan-consistent-constructor
 */
class RouteRepo
{
    const IGNORE_LIST = [
        'login.index', 'login.store', 'cli_login.index', 'cli_login.store', 'logout.index', 'dashboard.index', 'locale.switch', 'search.menus',
        // AI helpers: any authenticated admin may call them; tool ACL is enforced in aicore.
        // list_models additionally requires settings_update inside the controller
        // because it probes provider credentials/URLs (settings-level operation).
        'content_ai.generate', 'content_ai.generate_batch', 'content_ai.list_models', 'content_ai.chat',
    ];

    /**
     * Helper endpoints that should reuse an existing permission instead of
     * requiring a brand-new Spatie permission slug (roles only pick up new
     * slugs after re-saving the role in panel).
     *
     * Keys are panel route names without the `panel.` prefix.
     *
     * @var array<string, list<string>>
     */
    const PERMISSION_ALIASES = [
        // Lazy-loaded cascader for bulk category assignment on products index.
        'products.category_options' => ['products_index', 'products_edit', 'products_update', 'products_bulk_update'],
        // Platform review of a product: part of the product management
        // rights, no separate permission to hand out. The route itself is
        // registered by the pack that owns the feature (see the supplier
        // pack), the panel only maps it to the existing product rights.
        'products.audit' => ['products_index', 'products_edit'],
    ];

    private ?Role $adminRole;

    private array $systemModules = [];

    /**
     * @param  Role|null  $adminRole
     */
    public function __construct(?Role $adminRole = null)
    {
        $this->adminRole = $adminRole;
    }

    /**
     * @param  Role|null  $adminRole
     * @return static
     */
    public static function getInstance(?Role $adminRole = null): static
    {
        return new static($adminRole);
    }

    /**
     * @return array
     */
    public function getPanelPermissions(): array
    {
        $permissions = [];
        $panelRoutes = $this->getPanelRoutes();
        foreach ($panelRoutes as $module => $routes) {
            $isSystem = in_array($module, $this->systemModules);
            if ($isSystem) {
                $label = panel_trans("menu.$module");
            } else {
                $module = Str::studly(Str::singular($module));
                $label  = trans("$module::route.title");
            }
            $permissions[] = [
                'is_plugin'   => ! $isSystem,
                'module'      => $module,
                'label'       => $label,
                'permissions' => $this->getPermissionList($routes),
            ];
        }

        return $permissions;
    }

    /**
     * @return array
     */
    public function getPanelRoutes(): array
    {
        $routeList = [];
        $routes    = Route::getRoutes();
        foreach ($routes as $route) {
            $routeName   = $route->getName();
            $panelPrefix = 'panel.';
            if (! Str::startsWith($route->getName(), $panelPrefix)) {
                continue;
            }

            $routeName = substr($routeName, strlen($panelPrefix));
            if (in_array($routeName, self::IGNORE_LIST) || isset(self::PERMISSION_ALIASES[$routeName])) {
                continue;
            }

            $parseNames  = explode('.', $routeName);
            $routeModule = $parseNames[0];
            $controller  = $route->getControllerClass();
            $pluginSpace = $this->getPluginNamespace($controller);
            if (empty($pluginSpace)) {
                $this->systemModules[] = $routeModule;
            } else {
                $routeModule = $pluginSpace;
            }

            $routeList[$routeModule][] = [
                'route_name'   => $routeName,
                'action_name'  => $controller,
                'plugin_space' => $pluginSpace,
            ];
        }

        return $routeList;
    }

    /**
     * @param  $controller
     * @return string
     */
    private function getPluginNamespace($controller): string
    {
        if (Str::startsWith($controller, 'InnoShop\\Panel')
            || Str::startsWith($controller, 'InnoShop\\Plugin')) {
            return '';
        }
        $parts = explode('\\', $controller);

        return $parts[1] ?? '';
    }

    /**
     * Get permission list by module and route.
     *
     * @param  $routes
     * @return array
     */
    private function getPermissionList($routes): array
    {
        $items = [];
        foreach ($routes as $route) {
            $routeName   = $route['route_name'];
            $pluginSpace = $route['plugin_space'];

            $routeSlug = str_replace('.', '_', $routeName);
            if ($pluginSpace) {
                $label = trans("{$route['plugin_space']}::route.{$routeSlug}");
            } else {
                $label = panel_trans("route.{$routeSlug}");
            }

            $items[] = ['route_slug' => $routeSlug, 'label' => $label, 'selected' => $this->hasPermission($routeSlug)];
        }

        return $items;
    }

    /**
     * Detect current user or role has permission.
     *
     * @param  $permission
     * @return bool
     */
    private function hasPermission($permission): bool
    {
        if (! $this->adminRole) {
            return false;
        }

        try {
            return $this->adminRole->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist $e) {
            // A freshly deployed pack ships panel routes before the matching
            // Spatie permission rows exist. Create the row on the fly so the
            // roles page can offer it instead of logging one error per route.
            Permission::findOrCreate($permission, 'admin');

            try {
                return $this->adminRole->hasPermissionTo($permission);
            } catch (PermissionDoesNotExist) {
                return false;
            }
        }
    }

    /**
     * Collect every permission slug derived from the registered panel routes.
     *
     * @return array<int, string>
     */
    public function getPermissionSlugs(): array
    {
        $slugs = [];
        foreach ($this->getPanelRoutes() as $routes) {
            foreach ($routes as $route) {
                $slugs[] = str_replace('.', '_', $route['route_name']);
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Create the Spatie permission rows that the deployed panel routes need
     * but the database does not have yet.
     *
     * Without this a new pack makes every permission lookup for its routes
     * throw PermissionDoesNotExist until somebody saves a role by hand.
     *
     * @return int number of created permissions
     */
    public function syncMissingPermissions(): int
    {
        $created = 0;
        foreach ($this->getPermissionSlugs() as $slug) {
            try {
                Permission::findByName($slug, 'admin');

                continue;
            } catch (PermissionDoesNotExist) {
                // Not registered yet, create it below.
            }

            Permission::create([
                'name'       => $slug,
                'guard_name' => 'admin',
            ]);
            $created++;
        }

        if ($created > 0) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $created;
    }
}
