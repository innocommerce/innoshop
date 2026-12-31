<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Plugin;

use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use InnoShop\Panel\Middleware\SetPanelLocale;
use InnoShop\Plugin\Core\Plugin;
use InnoShop\Plugin\Core\PluginManager;
use InnoShop\Plugin\Hooks\MarketplaceSettingsHook;

class PluginServiceProvider extends ServiceProvider
{
    /**
     * config path.
     */
    private string $basePath = __DIR__.'/../';

    /**
     * Plugin base path.
     * @var string
     */
    private string $pluginBasePath = '';

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton('plugin', function () {
            return new PluginManager;
        });

        $this->loadViewsFrom(inno_path('plugin/resources/views'), 'plugin');

        $this->registerPluginTranslationsEarly();

        if ($this->app->runningInConsole()) {
            $this->registerPluginCommands();
        }
    }

    /**
     * Register plugin translation namespaces in the register phase.
     *
     * Plugin fields.php files may call trans() at file scope, and plugin
     * metadata is resolved on the first app('plugin')->getPlugins() call,
     * which any service provider boot() can trigger before this provider's
     * boot() runs. Registering here guarantees the namespaces exist before
     * those lookups, otherwise the translator caches the lines as missing.
     */
    private function registerPluginTranslationsEarly(): void
    {
        $pluginBasePath = base_path('plugins');
        if (! is_dir($pluginBasePath)) {
            return;
        }

        $pluginPaths = glob($pluginBasePath.'/*', GLOB_ONLYDIR) ?: [];
        foreach ($pluginPaths as $pluginPath) {
            if (is_dir($pluginPath.'/Lang')) {
                $this->loadTranslationsFrom($pluginPath.'/Lang', basename($pluginPath));
            }
        }
    }

    /**
     * Register plugin management artisan commands.
     *
     * @return void
     */
    private function registerPluginCommands(): void
    {
        $this->commands([
            Commands\PluginListCommand::class,
            Commands\PluginInstallCommand::class,
            Commands\PluginUninstallCommand::class,
            Commands\PluginEnableCommand::class,
            Commands\PluginDisableCommand::class,
            Commands\PluginToggleCommand::class,
            Commands\PluginInfoCommand::class,
            Commands\PluginSeedCommand::class,
        ]);
    }

    /**
     * App instance whose boot() already ran. Tracked by identity, not a bool:
     * `route:cache` boots a second application inside the same process, and a
     * bool guard would silently skip plugin route/view registration there,
     * dropping every plugin route from the cache. Same-instance duplicate
     * boots (Laravel Octane) are still deduplicated.
     *
     * @var Application|null
     */
    private static ?Application $bootedApp = null;

    /**
     * Boot Plugin Service Provider
     *
     * @throws Exception
     */
    public function boot(): void
    {
        if (self::$bootedApp === $this->app) {
            return;
        }
        self::$bootedApp = $this->app;

        $this->registerMigrations();

        if (! installed()) {
            return;
        }

        $this->registerBladeInsertDirectives();
        $this->registerBladeUpdateDirectives();

        if (! Schema::hasTable('plugins')) {
            return;
        }

        $this->registerPanelRoutes();
        $this->registerMarketplaceSettingsHook();

        $this->pluginBasePath = base_path('plugins');
        $this->bootAllPlugins();
        $this->bootEnabledPlugins();
    }

    /**
     * Register admin panel routes.
     *
     * @return void
     */
    private function registerPanelRoutes(): void
    {
        $adminName = panel_name();
        Route::prefix($adminName)
            ->middleware(['web', 'admin_auth:admin', SetPanelLocale::class])
            ->name('panel.')
            ->group(function () {
                $path = __DIR__.'/../routes/web.php';
                if (is_file($path)) {
                    $this->loadRoutesFrom($path);
                }
            });
    }

    /**
     * Register migrations.
     *
     * @return void
     */
    private function registerMigrations(): void
    {
        $this->loadMigrationsFrom($this->basePath.'database/migrations');
    }

    /**
     * Load all plugins and boot them.
     *
     * @return void
     */
    protected function bootAllPlugins(): void
    {
        $allPlugins = app('plugin')->getPlugins();
        $commands   = [];
        foreach ($allPlugins as $plugin) {
            $pluginCode = $plugin->getDirname();
            $this->loadPluginViews($pluginCode);
            $this->loadPluginTranslations($pluginCode);
            $this->loadPluginHelpers($pluginCode);
            $commands = array_merge($commands, $this->loadPluginCommands($pluginCode));
        }
        $this->runPluginCommands($commands);
    }

    /**
     * Load enabled plugins and boot them.
     *
     * @return void
     * @throws Exception
     */
    protected function bootEnabledPlugins(): void
    {
        $enabledPlugins = app('plugin')->getEnabledPlugins();
        foreach ($enabledPlugins as $plugin) {
            $pluginCode = $plugin->getDirname();
            $this->loadPluginRoutes($pluginCode);
            $this->loadPluginMiddlewares($pluginCode);
            $this->bootPlugin($plugin);
        }
    }

    /**
     * Call Plugin Boot::init()
     *
     * @param  Plugin  $plugin
     */
    private function bootPlugin(Plugin $plugin): void
    {
        $filePath   = $plugin->getBootFile();
        $pluginCode = $plugin->getDirname();
        if (file_exists($filePath)) {
            $className = "Plugin\\$pluginCode\\Boot";
            if (method_exists($className, 'init')) {
                try {
                    (new $className)->init();
                } catch (Exception $e) {
                    Log::error("Failed to boot plugin: {$pluginCode} - {$e->getMessage()}");
                }
            }
        }
    }

    /**
     * Register common commands.
     *
     * @param  $pluginCode
     * @return array
     */
    private function loadPluginCommands($pluginCode): array
    {
        $commandsPath = "$this->pluginBasePath/$pluginCode/Commands";
        if (! is_dir($commandsPath)) {
            return [];
        }

        return $this->getClassesFromPathRecursive($commandsPath);
    }

    /**
     * Get classes from path recursively (for commands in subdirectories).
     *
     * @param  string  $path
     * @return array
     */
    private function getClassesFromPathRecursive(string $path): array
    {
        if (! file_exists($path)) {
            return [];
        }

        $classes  = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filePath     = $file->getPathname();
                $relativePath = str_replace($this->pluginBasePath, '', $filePath);
                // Normalize separators before trimming and splitting: on
                // Windows getPathname() yields backslashes, which otherwise
                // never match the '/'-based trim and split.
                $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
                $parts        = explode('/', $relativePath);
                if (count($parts) >= 3 && $parts[1] === 'Commands') {
                    $pluginCode = $parts[0];
                    $subPath    = implode('/', array_slice($parts, 2, -1)); // Exclude filename
                    $baseName   = basename($filePath, '.php');

                    // Build namespace: Plugin\{PluginCode}\Commands\{SubPath}\{ClassName}
                    $namespacePath = "Plugin\\{$pluginCode}\\Commands";
                    if ($subPath) {
                        $namespacePath .= '\\'.str_replace('/', '\\', $subPath);
                    }
                    $className = $namespacePath.'\\'.$baseName;

                    if (class_exists($className)) {
                        $classes[] = $className;
                    }
                }
            }
        }

        return $classes;
    }

    /**
     * @param  $commands
     * @return void
     */
    private function runPluginCommands($commands): void
    {
        if (empty($commands)) {
            return;
        }

        if ($this->app->runningInConsole()) {
            $this->commands($commands);
        }
    }

    /**
     * Load and register routes for panel and shop
     *
     * @param  $pluginCode
     * @throws Exception
     */
    private function loadPluginRoutes($pluginCode): void
    {
        $this->loadPluginRootRoutes($pluginCode);
        $this->loadPluginMainRoutes($pluginCode);
        $this->loadPluginFrontRoutes($pluginCode);
        $this->loadPluginFrontApiRoutes($pluginCode);
        $this->loadPluginPanelRoutes($pluginCode);
        $this->loadPluginPanelApiRoutes($pluginCode);
    }

    /**
     * Register callback routes
     *
     * @param  $pluginCode
     */
    private function loadPluginRootRoutes($pluginCode): void
    {
        $pluginBasePath    = $this->pluginBasePath;
        $callbackRoutePath = "$pluginBasePath/$pluginCode/Routes/root.php";
        if (file_exists($callbackRoutePath)) {
            Route::middleware('front')
                ->name('front.')
                ->group(function () use ($callbackRoutePath) {
                    $this->loadRoutesFrom($callbackRoutePath);
                });
        }
    }

    /**
     * Register callback routes
     *
     * @param  $pluginCode
     */
    private function loadPluginMainRoutes($pluginCode): void
    {
        $pluginBasePath    = $this->pluginBasePath;
        $callbackRoutePath = "$pluginBasePath/$pluginCode/Routes/main.php";
        if (file_exists($callbackRoutePath)) {
            Route::middleware('front')
                ->group(function () use ($callbackRoutePath) {
                    $this->loadRoutesFrom($callbackRoutePath);
                });
        }
    }

    /**
     * Register frontend shop routes
     *
     * @param  $pluginCode
     * @throws Exception
     */
    private function loadPluginFrontRoutes($pluginCode): void
    {
        $pluginBasePath = $this->pluginBasePath;
        $frontRoutePath = "$pluginBasePath/$pluginCode/Routes/front.php";
        if (file_exists($frontRoutePath)) {
            $locales = locales();
            if (hide_url_locale() || $locales->isEmpty()) {
                Route::middleware('front')
                    ->name('front.')
                    ->group(function () use ($frontRoutePath) {
                        $this->loadRoutesFrom($frontRoutePath);
                    });
            } else {
                foreach ($locales as $locale) {
                    Route::middleware('front')
                        ->prefix($locale->code)
                        ->name($locale->code.'.front.')
                        ->group(function () use ($frontRoutePath) {
                            $this->loadRoutesFrom($frontRoutePath);
                        });
                }
            }
        }
    }

    /**
     * Register frontend api routes.
     *
     * @param  $pluginCode
     * @return void
     */
    protected function loadPluginFrontApiRoutes($pluginCode): void
    {
        $pluginBasePath    = $this->pluginBasePath;
        $frontApiRoutePath = "$pluginBasePath/$pluginCode/Routes/front-api.php";
        if (file_exists($frontApiRoutePath)) {
            // front_api keeps the request stateful (Sanctum), so auth('customer')
            // resolves the logged in customer. The stateless "api" group always
            // returned null here.
            Route::prefix('api')
                ->middleware('front_api')
                ->name('api.')
                ->group(function () use ($frontApiRoutePath) {
                    $this->loadRoutesFrom($frontApiRoutePath);
                });
        }
    }

    /**
     * Register panel routes
     *
     * @param  $pluginCode
     */
    private function loadPluginPanelRoutes($pluginCode): void
    {
        $pluginBasePath = $this->pluginBasePath;
        $adminRoutePath = "$pluginBasePath/$pluginCode/Routes/panel.php";
        if (file_exists($adminRoutePath)) {
            $adminName = panel_name();
            /** @var Router $router */
            $router     = $this->app['router'];
            $coreRoutes = $router->getRoutes()->getRoutes();
            Route::prefix($adminName)
                ->name('panel.')
                ->middleware(['panel', 'admin_auth:admin'])
                ->group(function () use ($adminRoutePath) {
                    $this->loadRoutesFrom($adminRoutePath);
                });
            $this->removeConflictingPluginRoutes($router, $coreRoutes, (string) $pluginCode);
        }
    }

    /**
     * Keep core panel routes ahead of plugin routes. A plugin defining a bare "/"
     * route inside Routes/panel.php would otherwise register panel.index with URI
     * panel and overwrite the dashboard route with the plugin's controller.
     *
     * @param  Router  $router
     * @param  array  $coreRoutes  Route objects registered before this plugin's panel routes.
     * @param  string  $pluginCode
     * @return void
     */
    protected function removeConflictingPluginRoutes(Router $router, array $coreRoutes, string $pluginCode): void
    {
        $coreIds     = [];
        $coreNames   = [];
        $coreUriKeys = [];

        foreach ($coreRoutes as $route) {
            $coreIds[spl_object_id($route)] = true;
            if ($name = $route->getName()) {
                $coreNames[$name] = true;
            }
            foreach ($route->methods() as $method) {
                $coreUriKeys[$method.'|'.$route->getDomain().$route->uri()] = true;
            }
        }

        $pluginRoutes = [];
        foreach ($router->getRoutes()->getRoutes() as $route) {
            if (! isset($coreIds[spl_object_id($route)])) {
                $pluginRoutes[] = $route;
            }
        }

        if (! $pluginRoutes) {
            return;
        }

        $blockedIds  = [];
        $blockedUris = [];
        $keptRoutes  = [];
        foreach ($pluginRoutes as $route) {
            $conflictName = ($name = $route->getName()) && isset($coreNames[$name]) ? $name : null;
            $conflictUri  = false;
            foreach ($route->methods() as $method) {
                if (isset($coreUriKeys[$method.'|'.$route->getDomain().$route->uri()])) {
                    $conflictUri = true;
                    break;
                }
            }

            if ($conflictName !== null || $conflictUri) {
                $blockedIds[spl_object_id($route)] = true;
                $blockedUris[]                     = $route->methods()[0].' '.$route->uri().($name ? " ({$name})" : '');
            } else {
                $keptRoutes[] = $route;
            }
        }

        if (! $blockedIds) {
            return;
        }

        $collection = new RouteCollection;
        foreach (array_merge($coreRoutes, $keptRoutes) as $route) {
            $collection->add($route);
        }
        $collection->refreshNameLookups();
        $collection->refreshActionLookups();
        $router->setRoutes($collection);

        Log::warning("Plugin '{$pluginCode}' panel routes conflict with existing routes and were skipped", [
            'plugin' => $pluginCode,
            'routes' => $blockedUris,
        ]);
    }

    /**
     * @param  $pluginCode
     * @return void
     */
    private function loadPluginPanelApiRoutes($pluginCode): void
    {
        $pluginBasePath    = $this->pluginBasePath;
        $panelApiRoutePath = "$pluginBasePath/$pluginCode/Routes/panel-api.php";
        if (! file_exists($panelApiRoutePath)) {
            return;
        }

        Route::prefix('api/panel')
            ->middleware('panel_api')
            ->name('api.panel.')
            ->group(function () use ($panelApiRoutePath) {
                $this->loadRoutesFrom($panelApiRoutePath);
            });
    }

    /**
     * Load plugin languages.
     *
     * @param  $pluginCode
     * @return void
     */
    private function loadPluginTranslations($pluginCode): void
    {
        $pluginBasePath = $this->pluginBasePath;
        $this->loadTranslationsFrom("$pluginBasePath/$pluginCode/Lang", $pluginCode);
    }

    /**
     * Load plugin view path
     *
     * @param  $pluginCode
     */
    private function loadPluginViews($pluginCode): void
    {
        $pluginViewPath = $this->pluginBasePath."/$pluginCode/Views";
        if (file_exists($pluginViewPath)) {
            $this->loadViewsFrom($pluginViewPath, $pluginCode);
        }
    }

    /**
     * Register plugin middlewares
     */
    private function loadPluginMiddlewares($pluginCode): void
    {
        $pluginBasePath = $this->pluginBasePath;
        $middlewarePath = "$pluginBasePath/$pluginCode/Middleware";

        $router           = $this->app['router'];
        $frontMiddlewares = $this->getClassesFromPath("$middlewarePath/Front");
        $panelMiddlewares = $this->getClassesFromPath("$middlewarePath/Panel");

        if ($frontMiddlewares) {
            foreach ($frontMiddlewares as $shopMiddleware) {
                $router->pushMiddlewareToGroup('front', $shopMiddleware);
            }
        }

        if ($panelMiddlewares) {
            foreach ($panelMiddlewares as $adminMiddleware) {
                $router->pushMiddlewareToGroup('panel', $adminMiddleware);
            }
        }
    }

    /**
     * Load plugin helpers.
     *
     * @param  $pluginCode
     * @return void
     */
    private function loadPluginHelpers($pluginCode): void
    {
        $pluginBasePath = $this->pluginBasePath;
        $helpersPath    = "$pluginBasePath/$pluginCode/helpers.php";
        if (file_exists($helpersPath)) {
            require_once $helpersPath;
        }
    }

    /**
     * Get middlewares from plugin path.
     *
     * @param  $path
     * @return array
     */
    private function getClassesFromPath($path): array
    {
        if (! file_exists($path)) {
            return [];
        }

        $middlewares = [];
        $files       = glob("$path/*");
        foreach ($files as $file) {
            $baseName      = basename($file, '.php');
            $namespacePath = 'Plugin'.dirname(str_replace($this->pluginBasePath, '', $file)).'/';
            $className     = str_replace('/', '\\', $namespacePath.$baseName);

            if (class_exists($className)) {
                $middlewares[] = $className;
            }
        }

        return $middlewares;
    }

    /**
     * Add a Blade hook tag without needing @endhook.
     * Use @hookinsert('example_hook_name') to directly output the hook content to the page.
     */
    private function registerBladeInsertDirectives(): void
    {
        Blade::directive('hookinsert', function ($parameter) {
            $parameter  = trim($parameter, '()');
            $parameters = explode(',', $parameter);

            $name        = trim($parameters[0], "'");
            $definedVars = $this->parseParameters($parameters);

            return ' <?php
                $__definedVars = (get_defined_vars()["__data"]);
                if (empty($__definedVars))
                {
                    $__definedVars = [];
                }
                '.$definedVars.'
                $output = \InnoShop\Plugin\Core\Blade\Hook::getSingleton()->getHook("'.$name.'",["data"=>$__definedVars],function($data) { return null; });
                if ($output)
                echo $output;
                ?>';
        });
    }

    /**
     * Add a Blade wrapper hook tag
     * Use @hookupdate('example_hook_name') to @endhookupdate, package a section of code and output it using a hook.
     */
    private function registerBladeUpdateDirectives(): void
    {
        Blade::directive('hookupdate', function ($parameter) {
            $parameter  = trim($parameter, '()');
            $parameters = explode(',', $parameter);
            $name       = trim($parameters[0], "'");

            return ' <?php
                    $__hook_name="'.$name.'";
                    ob_start();
                ?>';
        });

        Blade::directive('endhookupdate', function () {
            return ' <?php
                $__definedVars = (get_defined_vars()["__data"]);
                if (empty($__definedVars))
                {
                    $__definedVars = [];
                }
                $__hook_content = ob_get_clean();
                $output = \InnoShop\Plugin\Core\Blade\Hook::getSingleton()->getWrapper("$__hook_name",["data"=>$__definedVars],function($data) { return null; },$__hook_content);
                unset($__hook_name);
                unset($__hook_content);
                if ($output)
                echo $output;
                ?>';
        });
    }

    /**
     * Register marketplace settings hook
     *
     * @return void
     */
    private function registerMarketplaceSettingsHook(): void
    {
        $hook = new MarketplaceSettingsHook;
        $hook->init();
    }

    /**
     * Parse parameters from Blade
     *
     * @param  $parameters
     * @return string
     */
    protected function parseParameters($parameters): string
    {
        $definedVars = '';
        foreach ($parameters as $paraItem) {
            $paraItem = trim($paraItem);
            if (Str::startsWith($paraItem, '$')) {
                $paraKey = trim($paraItem, '$');
                $definedVars .= '$__definedVars["'.$paraKey.'"] = $'.$paraKey.';';
            }
        }

        return $definedVars;
    }
}
