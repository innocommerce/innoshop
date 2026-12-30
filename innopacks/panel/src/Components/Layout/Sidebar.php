<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Components\Layout;

use Illuminate\View\Component;
use InnoShop\Plugin\Repositories\PluginTypeRepo;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class Sidebar extends Component
{
    public mixed $adminUser;

    public array $menuLinks = [];

    private string $currentUri;

    private string $currentRoute;

    private string $currentPrefix;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->adminUser = current_admin();

        $route = request()->route();
        if (! $route) {
            $this->currentRoute  = '';
            $this->currentPrefix = '';
            $this->currentUri    = '';

            return;
        }

        $routeNameWithPrefix = $route->getName();
        $this->currentRoute  = (string) str_replace('panel.', '', $routeNameWithPrefix);

        $patterns            = explode('.', $this->currentRoute);
        $this->currentPrefix = $patterns[0];

        $routeUriWithPrefix = $route->uri();
        $this->currentUri   = (string) str_replace(panel_name().'/', '', $routeUriWithPrefix);
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return mixed
     */
    public function render(): mixed
    {
        $this->menuLinks = $this->handleMenus($this->getMenus());

        return view('panel::components.layout.sidebar');
    }

    /**
     * Get all menus
     */
    private function getMenus(): array
    {
        $menus = [
            [
                'route' => 'home.index',
                'title' => __('panel/menu.dashboard'),
                'icon'  => 'bi-speedometer2',
            ],

            // Core Business Divider
            [
                'type'  => 'divider',
                'title' => __('panel/menu.divider_core'),
            ],

            [
                'title'    => __('panel/menu.top_product'),
                'icon'     => 'bi-bag',
                'prefixes' => ['products', 'options', 'option_values', 'attribute_groups'],
                'children' => $this->getProductSubRoutes(),
            ],
            [
                'title'    => __('panel/menu.top_order'),
                'icon'     => 'bi-cart',
                'prefixes' => ['orders', 'rmas'],
                'children' => $this->getOrderSubRoutes(),
            ],
            [
                'title'    => __('panel/menu.top_customer'),
                'icon'     => 'bi-person',
                'prefixes' => ['customers', 'withdrawals'],
                'children' => $this->getCustomerSubRoutes(),
            ],

            // Operation Management Divider
            [
                'type'  => 'divider',
                'title' => __('panel/menu.divider_operation'),
            ],

            [
                'title'    => __('panel/menu.top_marketing'),
                'icon'     => 'bi-broadcast',
                'prefixes' => ['newsletter_subscribers', 'visits'],
                'children' => $this->getMarketingSubRoutes(),
            ],
            [
                'title'    => __('panel/menu.top_content'),
                'icon'     => 'bi-sticky',
                'prefixes' => ['articles', 'catalogs', 'tags', 'pages', 'media', 'announcements'],
                'children' => $this->getContentSubRoutes(),
            ],
            [
                'title'    => __('panel/menu.top_design'),
                'icon'     => 'bi-palette',
                'prefixes' => ['themes_settings', 'themes'],
                'children' => $this->getDesignSubRoutes(),
            ],
            [
                'title'    => __('panel/menu.top_analytic'),
                'icon'     => 'bi-bar-chart',
                'prefixes' => ['analytics', 'analytics_order', 'analytics_product', 'analytics_customer', 'analytics_visit', 'analytics_bot'],
                'children' => $this->getAnalyticSubRoutes(),
            ],

            // System Management Divider
            [
                'type'  => 'divider',
                'title' => __('panel/menu.divider_system'),
            ],

            [
                'title'    => __('panel/menu.top_plugin'),
                'icon'     => 'bi-puzzle',
                'prefixes' => ['plugins'],
                'children' => $this->getPluginSubRoutes(),
            ],
            [
                'title'    => __('panel/menu.top_setting'),
                'icon'     => 'bi-gear',
                'prefixes' => ['settings', 'notify', 'system_tasks', 'plugin_coordination', 'admins', 'roles', 'countries', 'states', 'regions', 'locales', 'currencies', 'tax_rates', 'tax_classes', 'weight_classes'],
                'children' => $this->getSettingSubRoutes(),
            ],
        ];

        return fire_hook_filter('panel.component.sidebar.menus', $menus);
    }

    /**
     * Handle menus like whether check or not.
     */
    private function handleMenus($links): array
    {
        $result      = [];
        $lastDivider = null;  // Store the last divider temporarily

        foreach ($links as $index => $link) {
            // If it's a divider, store it temporarily
            if (isset($link['type']) && $link['type'] == 'divider') {
                $lastDivider = $link;

                continue;
            }

            $topUrl   = $link['url'] ?? '';
            $topRoute = $link['route'] ?? '';
            if (empty($topUrl) && $topRoute) {
                $link['url'] = panel_route($topRoute);
            }

            $parentChecked = false;
            if (isset($link['active'])) {
                $parentChecked = $link['active'];
            } elseif ($this->checkChildActive($topRoute)) {
                $parentChecked = true;
            }

            $prefixes = $link['prefixes'] ?? [];
            $children = $link['children'] ?? [];

            $link['has_children'] = (bool) $children;
            $hasVisibleChild      = false;  // Track if there are visible child menus

            foreach ($children as $key => $item) {
                if (empty($item['public'])) {
                    $code = str_replace('.', '_', $item['route']);
                    if (! $this->hasPermission($code)) {
                        unset($link['children'][$key]);

                        continue;
                    }
                }

                $hasVisibleChild = true;

                $url = $item['url'] ?? '';
                if (empty($url)) {
                    $item['url'] = panel_route($item['route']);
                }

                if (isset($item['active'])) {
                    if ($item['active']) {
                        $parentChecked = true;
                    }
                } elseif ($this->checkChildActive($item['route'])) {
                    $item['active'] = true;
                    $parentChecked  = true;
                } else {
                    $item['active'] = false;
                }

                if (! isset($item['blank'])) {
                    $item['blank'] = false;
                }
                $link['children'][$key] = $item;
            }

            if (! $parentChecked && $this->checkParentActive($prefixes)) {
                $parentChecked = true;
            }

            // Check if this menu item should be kept
            if ($topRoute == 'home.index') {
                $shouldKeep = true;
            } elseif ($link['has_children']) {
                $shouldKeep = $hasVisibleChild;
            } else {
                $code       = str_replace('.', '_', $topRoute);
                $shouldKeep = ! empty($link['public']) || $this->hasPermission($code);
            }

            if ($shouldKeep) {
                // If there's a stored divider, add it first
                if ($lastDivider) {
                    $result[]    = $lastDivider;
                    $lastDivider = null;
                }

                if ($link['has_children']) {
                    $link['children'] = array_values($link['children']);
                }

                $result[] = $link;

                $result[count($result) - 1]['active'] = $parentChecked;
            }
        }

        return array_values($result);
    }

    /**
     * Check whether the current admin may use the given permission code.
     *
     * A pack deployed minutes ago ships panel routes whose Spatie permission
     * rows do not exist yet. Spatie throws PermissionDoesNotExist in that
     * case, which would take the whole panel down, so treat it as "no access".
     *
     * @param  string  $code
     * @return bool
     */
    private function hasPermission(string $code): bool
    {
        try {
            return (bool) $this->adminUser->can($code);
        } catch (PermissionDoesNotExist $e) {
            return false;
        }
    }

    /**
     * @param  $route
     * @return bool
     */
    private function checkChildActive($route): bool
    {
        if ($route == $this->currentRoute) {
            return true;
        }

        $routePart = substr($route, 0, strpos($route, '.'));
        if (empty($routePart)) {
            return false;
        }

        $currentPath = substr($this->currentRoute, 0, strpos($this->currentRoute, '.'));
        if ($routePart == $currentPath) {
            return true;
        }

        return false;
    }

    /**
     * @param  $prefixes
     * @return bool
     */
    private function checkParentActive($prefixes): bool
    {
        if ($prefixes && in_array($this->currentPrefix, $prefixes)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Get product sub routes.
     */
    public function getOrderSubRoutes(): array
    {
        $routes = [
            ['route' => 'orders.index', 'title' => __('panel/menu.orders')],
            ['route' => 'order_returns.index', 'title' => __('panel/menu.order_returns')],
        ];

        return fire_hook_filter('panel.component.sidebar.order.routes', $routes);
    }

    /**
     * Get product sub routes.
     */
    public function getProductSubRoutes(): array
    {
        $routes = [
            ['route' => 'products.index', 'title' => __('panel/menu.products')],
            ['route' => 'categories.index', 'title' => __('panel/menu.categories')],
            ['route' => 'brands.index', 'title' => __('panel/menu.brands')],
            ['route' => 'attributes.index', 'title' => __('panel/menu.attributes')],
            ['route' => 'options.index', 'title' => __('panel/menu.options')],
            ['route' => 'reviews.index', 'title' => __('panel/menu.reviews')],
        ];

        return fire_hook_filter('panel.component.sidebar.product.routes', $routes);
    }

    /**
     * Get article sub routes
     */
    public function getCustomerSubRoutes(): array
    {
        $routes = [
            ['route' => 'customers.index', 'title' => __('panel/menu.customers')],
            ['route' => 'customer_groups.index', 'title' => __('panel/menu.customer_groups')],
            ['route' => 'transactions.index', 'title' => __('panel/menu.transactions')],
            ['route' => 'withdrawals.index', 'title' => __('panel/menu.withdrawals')],
            ['route' => 'socials.index', 'title' => __('panel/menu.sns')],
        ];

        return fire_hook_filter('panel.component.sidebar.customer.routes', $routes);
    }

    /**
     * Get article sub routes
     */
    public function getAnalyticSubRoutes(): array
    {
        $routes = [
            ['route' => 'analytics.index', 'title' => __('panel/menu.analytics')],
            ['route' => 'analytics_order', 'title' => __('panel/menu.analytics_order')],
            ['route' => 'analytics_product', 'title' => __('panel/menu.analytics_product')],
            ['route' => 'analytics_customer', 'title' => __('panel/menu.analytics_customer')],
            ['route' => 'analytics_visit', 'title' => __('panel/menu.analytics_visit')],
            ['route' => 'analytics_bot', 'title' => __('panel/menu.analytics_bot')],
        ];

        return fire_hook_filter('panel.component.sidebar.analytic.routes', $routes);
    }

    /**
     * Get content sub routes
     */
    public function getContentSubRoutes(): array
    {
        $routes = [
            ['route' => 'articles.index', 'title' => __('panel/menu.articles')],
            ['route' => 'catalogs.index', 'title' => __('panel/menu.catalogs')],
            ['route' => 'tags.index', 'title' => __('panel/menu.tags')],
            ['route' => 'pages.index', 'title' => __('panel/menu.pages')],
            ['route' => 'announcements.index', 'title' => __('panel/menu.announcements')],
            ['route' => 'media.index', 'title' => __('panel/menu.media')],
        ];

        return fire_hook_filter('panel.component.sidebar.content.routes', $routes);
    }

    /**
     * Get design sub routes.
     */
    public function getDesignSubRoutes(): array
    {
        $routes = [
            ['route' => 'themes_settings.index', 'title' => __('panel/menu.themes_settings')],
            ['route' => 'themes.index', 'title' => __('panel/menu.themes')],
        ];

        return fire_hook_filter('panel.component.sidebar.design.routes', $routes);
    }

    /**
     * Get plugin sub routes.
     */
    public function getPluginSubRoutes(): array
    {
        $routes      = [];
        $currentType = $this->getCurrentPluginType();

        // Add "All Plugins" link
        $routes[] = [
            'route'  => 'plugins.index',
            'title'  => __('panel/plugin.all'),
            'url'    => panel_route('plugins.index'),
            'active' => $this->currentRoute === 'plugins.index' && ! request('type') && ! $currentType,
        ];

        // Add plugin type menus
        foreach (PluginTypeRepo::getInstance()->getTypeMenus() as $menu) {
            $type           = $menu['params']['type'] ?? null;
            $menu['active'] = ($this->currentRoute === 'plugins.index' && request('type') === $type) ||
                             ($currentType === $type);
            $routes[] = $menu;
        }

        return fire_hook_filter('panel.component.sidebar.plugin.routes', $routes);
    }

    /**
     * Get current plugin type from route.
     */
    private function getCurrentPluginType(): ?string
    {
        if (! in_array($this->currentRoute, ['plugins.edit', 'plugins.show'])) {
            return null;
        }

        $pluginCode = request()->route('plugin');
        if (! $pluginCode) {
            return null;
        }

        try {
            $plugin = app('plugin')->getPlugin($pluginCode);

            return $plugin ? $plugin->getType() : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get setting sub routes.
     */
    public function getSettingSubRoutes(): array
    {
        $routes = [
            ['route' => 'settings.index', 'title' => __('panel/menu.settings')],
            ['route' => 'admins.index', 'title' => __('panel/menu.admins')],
            ['route' => 'roles.index', 'title' => __('panel/menu.roles')],
            ['route' => 'locales.index', 'title' => __('panel/menu.locales')],
            ['route' => 'currencies.index', 'title' => __('panel/menu.currencies')],
            [
                'route'  => 'countries.index',
                'title'  => __('panel/menu.region_settings'),
                'active' => in_array($this->currentPrefix, ['countries', 'states', 'regions'], true),
            ],
            [
                'route'  => 'tax_rates.index',
                'title'  => __('panel/menu.tax_settings'),
                'active' => in_array($this->currentPrefix, ['tax_rates', 'tax_classes'], true),
            ],
            ['route' => 'weight_classes.index', 'title' => __('panel/menu.weight_classes')],
            ['route' => 'system_tasks.index', 'title' => __('panel/menu.system_tasks')],
            ['route' => 'plugin_coordination.index', 'title' => __('panel/menu.plugin_coordination')],
        ];

        return fire_hook_filter('panel.component.sidebar.setting.routes', $routes);
    }

    /**
     * Get marketing sub routes.
     */
    public function getMarketingSubRoutes(): array
    {
        $routes = [
            ['route' => 'newsletter_subscribers.index', 'title' => __('panel/menu.newsletter_subscribers')],
            ['route' => 'visits.index', 'title' => __('panel/menu.visits')],
        ];

        return fire_hook_filter('panel.component.sidebar.marketing.routes', $routes);
    }
}
