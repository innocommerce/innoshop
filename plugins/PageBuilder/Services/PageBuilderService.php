<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Services;

use Exception;
use InnoShop\Common\Models\Page;
use InnoShop\Common\Models\PageModule;
use InnoShop\Common\Repositories\PageRepo;
use InnoShop\Common\Repositories\SettingRepo;
use Plugin\PageBuilder\Repositories\DemoRepo;
use Plugin\PageBuilder\Repositories\ModuleRepo;
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;
use Throwable;

class PageBuilderService
{
    /**
     * Get page builder data
     *
     * @param  string|null  $page  Page identifier, 'home' for home page, others are page ID or slug, null means home page
     * @return array
     * @throws Exception
     */
    public function getPageData(?string $page = null): array
    {
        if ($page === null) {
            $page = 'home';
        }

        $isHomePage = ($page === 'home');

        if ($isHomePage) {
            $design_settings = $this->getHomePageSettings();
        } else {
            $design_settings = $this->getSinglePageSettings($page);
        }

        $themeCode     = $this->activeThemeCode();
        $orchestration = $this->isOrchestrationMode($page);

        // Single page orchestration: the theme declares its sections in
        // `setup/page-sections.php`; the designer edits that page's own layout.
        $pageSlug      = null;
        $pageSections  = [];
        $pageLayout    = [];
        if ($orchestration) {
            if ($isHomePage) {
                $pageSections = ThemeSectionRegistry::load($themeCode);
                $pageLayout   = ThemeLayoutStore::instances($themeCode);
            } else {
                $pageSlug     = trim((string) $this->findPage($page)?->slug);
                $pageSections = ThemeSectionRegistry::loadForPage($themeCode, $pageSlug);
                $pageLayout   = ThemeLayoutStore::pageInstances($themeCode, $pageSlug);
            }
        }

        $data = [
            'page'         => $page,
            'page_slug'    => $pageSlug,
            'is_home_page' => $isHomePage,
            'demo_data'    => DemoRepo::getHomeDemoData(),
            'pages'        => PageRepo::getInstance()->builder(['active' => true])->with('translation')->get(),
            'source'       => [
                'modules'        => $orchestration
                    ? self::dedupeModuleLibrary(ModuleRepo::getModules(), $pageSections)
                    : ModuleRepo::getModules(),
                'theme_sections' => $pageSections,
                'theme_code'     => $themeCode,
                'orchestration'  => $orchestration,
            ],
            'design_settings' => array_merge($design_settings, [
                'layout' => $pageLayout,
            ]),
        ];

        return fire_hook_filter('page_builder.index.data', $data);
    }

    /**
     * Code of the active theme.
     *
     * @return string
     */
    public function activeThemeCode(): string
    {
        return trim((string) system_setting('theme'));
    }

    /**
     * Remove module-library entries the theme declares as its own sections (#31).
     *
     * 成品区块（SectionPack）#31 起走通用模块库，主题仍可用 pb_pack_section()
     * 注册同 code 区块做覆写（改标题/图标/字段）。主题注册了 → 画板只在
     * 「主题区块」组出现（覆写生效）；没注册 → 在模块组出现。同一 code 绝不
     * 两处重复上架。去重按 code 等值，纯函数，注册表数据说话、不认主题名。
     *
     * @param  array  $modules        Module library entries (ModuleRepo::getModules())
     * @param  array  $themeSections  Theme registry declarations (ThemeSectionRegistry::load())
     * @return array
     */
    public static function dedupeModuleLibrary(array $modules, array $themeSections): array
    {
        $declared = [];
        foreach ($themeSections as $section) {
            $code = trim((string) ($section['code'] ?? ''));
            if ($code !== '') {
                $declared[$code] = true;
            }
        }

        return array_values(array_filter($modules, function ($module) use ($declared) {
            return ! isset($declared[trim((string) ($module['code'] ?? ''))]);
        }));
    }

    /**
     * Whether the page is edited in theme orchestration mode.
     *
     * Orchestration is the mode of an adapted theme: the theme owns the home
     * page design and the builder only arranges its sections. A single page
     * joins orchestration when the theme declares sections for its slug in
     * `setup/page-sections.php` — pages that are not declared keep the plain
     * module designer.
     *
     * @param  string|null  $page
     * @return bool
     */
    public function isOrchestrationMode(?string $page = null): bool
    {
        $themeCode = $this->activeThemeCode();
        if ($page === null || $page === 'home') {
            return ThemeSectionRegistry::exists($themeCode);
        }

        $slug = $this->resolvePageSlug($page);

        return $slug !== '' && ThemeSectionRegistry::pageExists($themeCode, $slug);
    }

    /**
     * Resolve the page identifier (ID or slug) to the page slug.
     *
     * @param  string  $page
     * @return string  Empty string when the page does not exist
     */
    public function resolvePageSlug(string $page): string
    {
        $pageModel = $this->findPage($page);

        return trim((string) ($pageModel?->slug ?? ''));
    }

    /**
     * Save the orchestration layout of the active theme (home page).
     *
     * Layouts are isolated per theme code, so switching themes never mixes
     * the arrangements of two themes.
     *
     * @param  array  $instances
     * @return array
     * @throws Exception
     */
    public function saveThemeLayout(array $instances, ?string $page = null): array
    {
        $themeCode = $this->activeThemeCode();
        if ($themeCode === '') {
            throw new Exception('No active theme');
        }

        if ($page !== null && $page !== 'home') {
            $slug = $this->resolvePageSlug($page);
            if ($slug === '') {
                throw new Exception('Page not found');
            }

            if (! ThemeSectionRegistry::pageExists($themeCode, $slug)) {
                throw new Exception('Page is not orchestrated by the active theme');
            }

            ThemeLayoutStore::savePage($themeCode, $slug, $instances);

            return [
                'theme_code' => $themeCode,
                'page_slug'  => $slug,
                'instances'  => ThemeLayoutStore::pageInstances($themeCode, $slug),
            ];
        }

        ThemeLayoutStore::save($themeCode, $instances);

        return [
            'theme_code' => $themeCode,
            'instances'  => ThemeLayoutStore::instances($themeCode),
        ];
    }

    /**
     * Get home page settings
     *
     * The demo data is only the initial preview of the editor — it must never
     * be written to the database here. Persisting it would silently turn the
     * site into "page builder home" mode just because somebody opened the
     * designer, and it would replace the theme design with demo content.
     *
     * @return array
     */
    private function getHomePageSettings(): array
    {
        $design_settings = plugin_setting('page_builder', 'modules');

        if (empty($design_settings) || empty($design_settings['modules'])) {
            $demo_data       = DemoRepo::getHomeDemoData();
            $design_settings = [
                'modules' => array_map(function ($demo) {
                    return [
                        'code'      => $demo['code'],
                        'content'   => $demo['content'],
                        'module_id' => $demo['module_id'] ?? uniqid(),
                        'name'      => $demo['title'],
                        'view_path' => '',
                    ];
                }, $demo_data),
            ];
        }

        return $design_settings;
    }

    /**
     * Get single page settings
     *
     * @param  string  $page  Page identifier
     * @return array
     * @throws Exception
     */
    private function getSinglePageSettings(string $page): array
    {
        $pageModel = $this->findPage($page);
        if (! $pageModel) {
            abort(404, 'Page not found');
        }

        $pageModule = PageModule::query()->where('page_id', $pageModel->id)->first();

        return [
            'modules' => $pageModule->module_data ?? [],
        ];
    }

    /**
     * Save page module data
     *
     * @param  array  $modules  Module data
     * @param  string|null  $page  Page identifier, null means home page
     * @return array
     * @throws Throwable
     */
    public function savePageModules(array $modules, ?string $page = null): array
    {
        if ($page === null) {
            $page = 'home';
        }

        $moduleData = DesignService::getInstance()->handleRequestModules(['modules' => $modules]);

        if ($page === 'home') {
            SettingRepo::getInstance()->updatePluginValue('page_builder', 'modules', $moduleData);
        } else {
            $pageModel = $this->findPage($page);
            if (! $pageModel) {
                throw new Exception('Page not found');
            }

            $pageModule = PageModule::query()->where('page_id', $pageModel->id)->first();
            if (empty($pageModule)) {
                $pageModule = new PageModule;
            }

            $pageModule->fill([
                'page_id'     => $pageModel->id,
                'module_data' => $moduleData['modules'] ?? [],
            ]);
            $pageModule->saveOrFail();
        }

        fire_hook_action('admin.design.update.after', $moduleData);

        return $moduleData;
    }

    /**
     * Import demo data
     *
     * @param  string|null  $page  Page identifier, null means home page
     * @return array
     * @throws Exception
     */
    public function importDemoData(?string $page = null): array
    {
        if ($page === null) {
            $page = 'home';
        }

        if ($page !== 'home') {
            throw new Exception('Demo data is only supported for home page');
        }

        $demo_data  = DemoRepo::getHomeDemoData();
        $moduleData = [
            'modules' => array_map(function ($demo) {
                return [
                    'code'      => $demo['code'],
                    'content'   => $demo['content'],
                    'module_id' => $demo['module_id'] ?? uniqid(),
                    'name'      => $demo['title'],
                    'view_path' => '',
                ];
            }, $demo_data),
        ];

        SettingRepo::getInstance()->updatePluginValue('page_builder', 'modules', $moduleData);

        fire_hook_action('admin.design.import_demo.after', $moduleData);

        return $moduleData;
    }

    /**
     * Find page - support ID or slug
     *
     * @param  string  $page  Page ID or slug
     * @return Page|null
     */
    public function findPage(string $page): ?Page
    {
        if (is_numeric($page)) {
            $pageModel = Page::query()->find($page);
            if ($pageModel) {
                return $pageModel;
            }
        }

        return Page::query()->where('slug', $page)->first();
    }
}
