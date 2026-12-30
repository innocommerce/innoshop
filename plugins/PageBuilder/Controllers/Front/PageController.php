<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Controllers\Front;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\Request;
use InnoShop\Common\Models\Page;
use InnoShop\Common\Models\PageModule;
use InnoShop\Common\Repositories\PageRepo;
use Plugin\PageBuilder\Services\DesignService;
use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Support\ThemeLayoutResolver;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class PageController extends Controller
{
    /**
     * Page list (if needed in the future)
     *
     * @return mixed
     */
    public function index(): mixed
    {
        // Redirect to home or implement page list if needed
        return redirect()->route('front.home.index');
    }

    /**
     * Show page by ID
     *
     * @param  Page  $page
     * @return mixed
     * @throws Exception
     */
    public function show(Page $page): mixed
    {
        if (! $page->active) {
            abort(404);
        }

        return $this->renderPage($page);
    }

    /**
     * Show page by slug (consistent with product-{slug}, category-{slug}, article-{slug})
     *
     * Slug must be matched exactly: PageRepo::builder()'s slug filter is a LIKE
     * lookup (meant for the panel list search), so routing the front slugShow
     * through it would let any substring URL render the first fuzzy hit — old
     * slugs would keep returning 200 and compete with the new URL (soft 404s
     * in GSC). Exact match + 404 lets the URL-redirect layer own old slugs.
     *
     * @param  Request  $request
     * @return mixed
     * @throws Exception
     */
    public function slugShow(Request $request): mixed
    {
        $slug = $request->slug;
        $page = PageRepo::getInstance()
            ->builder(['active' => true])
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->renderPage($page);
    }

    /**
     * Render page.
     *
     * Pages carrying builder module data are rendered by the builder, every
     * other page is handed back to the core rendering chain (theme
     * pages/{slug}.blade.php -> backend template -> pages.show), so pages
     * that were never designed with the builder keep their theme design.
     *
     * Designer preview requests (?design=1) always stay with the builder —
     * the module library can only be dropped onto the builder canvas.
     *
     * @param  Page  $page
     * @return mixed
     * @throws Exception
     */
    private function renderPage(Page $page): mixed
    {
        // 单页编排（C 方案）：主题在 setup/page-sections.php 声明了该页区块时，
        // 由主题 driver（pages/{slug}.blade.php）按编排布局渲染；插件只解析
        // items 并登记资产，视图仍走核心渲染链（保留主题壳层与 body class）。
        $slug = trim((string) $page->slug);
        if ($slug !== '' && ThemeSectionRegistry::pageExists(null, $slug)) {
            $items = ThemeLayoutResolver::pageItems($slug, null, null, pb_is_design_mode());
            FrontEffectsAssets::registerPageLayoutItems($items);

            return $this->renderByCore($page);
        }

        $modules = $this->loadBuilderModules($page);

        if (! pb_is_design_mode() && ! $this->hasBuilderContent($modules)) {
            return $this->renderByCore($page);
        }

        return $this->renderByBuilder($page, $this->processModules($modules));
    }

    /**
     * Load the raw module data stored for the page.
     *
     * @param  Page  $page
     * @return array
     */
    protected function loadBuilderModules(Page $page): array
    {
        $pageModule = PageModule::query()->where('page_id', $page->id)->first();

        return $pageModule->module_data ?? [];
    }

    /**
     * Whether the page holds at least one renderable builder module.
     *
     * @param  array|null  $modules
     * @return bool
     */
    protected function hasBuilderContent(?array $modules): bool
    {
        foreach ((array) $modules as $module) {
            if (! is_array($module)) {
                continue;
            }

            $code    = $module['code'] ?? '';
            $content = $module['content'] ?? [];

            if (! empty($code) && ! empty($content)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Process raw module data through the design service.
     *
     * @param  array  $modules
     * @return array
     */
    protected function processModules(array $modules): array
    {
        $processedModules = [];

        foreach ($modules as $module) {
            if (! is_array($module)) {
                continue;
            }

            $moduleCode = $module['code'] ?? '';
            $content    = $module['content'] ?? [];

            if ($moduleCode && $content) {
                $processedModules[] = [
                    'code'      => $moduleCode,
                    'content'   => DesignService::getInstance()->handleModuleContent($moduleCode, $content),
                    'module_id' => $module['module_id'] ?? 'module-'.uniqid(),
                    'name'      => $module['name'] ?? '',
                    'view_path' => $module['view_path'] ?? '',
                ];
            }
        }

        return $processedModules;
    }

    /**
     * Hand the page back to the core rendering chain.
     *
     * @param  Page  $page
     * @return mixed
     * @throws Exception
     */
    protected function renderByCore(Page $page): mixed
    {
        return (new \InnoShop\Front\Controllers\PageController())->show($page);
    }

    /**
     * Render the page through the builder.
     *
     * @param  Page  $page
     * @param  array  $processedModules
     * @return mixed
     */
    protected function renderByBuilder(Page $page, array $processedModules): mixed
    {
        $page->increment('viewed');

        // 单页渲染路径的 pack/效果资产判定（#31）：head 钩子在视图渲染期触发，
        // 这里先登记，pack 区块的 sections.css/js 与效果值对应的 effects 资产
        // 才会出现在页头；页面不含 pack/效果内容时依旧零注入。
        FrontEffectsAssets::registerModuleItems($processedModules);

        return view('PageBuilder::front.page', [
            'page'    => $page,
            'modules' => $processedModules,
        ]);
    }
}
