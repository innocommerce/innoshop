<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Controllers\Panel;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InnoShop\Panel\Controllers\BaseController;
use Plugin\PageBuilder\Services\DesignService;
use Plugin\PageBuilder\Services\PageBuilderService;
use Plugin\PageBuilder\Support\ThemeEntityProvider;
use Plugin\PageBuilder\Support\ThemeLayoutResolver;
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class PageBuilderController extends BaseController
{
    protected PageBuilderService $pageBuilderService;

    public function __construct()
    {
        $this->pageBuilderService = new PageBuilderService;
    }

    /**
     * Page editor main page - unified handling for home page and single pages
     *
     * @param  string|null  $page  Page identifier, 'home' for home page, others are page ID or slug, null means home page
     * @return mixed
     * @throws Exception
     */
    public function index(?string $page = null): mixed
    {
        $data           = $this->pageBuilderService->getPageData($page);
        $data['plugin'] = plugin('PageBuilder');

        // Get page model for preview URL generation
        if ($page && $page !== 'home') {
            $data['pageModel'] = $this->pageBuilderService->findPage($page);
        } else {
            $data['pageModel'] = null;
        }

        return view('PageBuilder::design.index', $data);
    }

    /**
     * Preview module HTML
     *
     * @param  Request  $request
     * @param  string|null  $page  Page identifier, null means home page
     * @return string
     * @throws Exception
     */
    public function previewModule(Request $request, ?string $page = null): string
    {
        $module = json_decode($request->getContent(), true);
        $design = (bool) $request->get('design');

        $moduleId   = $module['module_id'] ?? '';
        $moduleCode = $module['code'] ?? '';
        $content    = $module['content'] ?? '';
        $viewPath   = $module['view_path'] ?? '';

        if (empty($viewPath)) {
            $viewPath = "PageBuilder::front.modules.{$moduleCode}";
        }

        $processedContent = DesignService::getInstance()->handleModuleContent($moduleCode, $content);

        $viewData = [
            'code'      => $moduleCode,
            'module_id' => $moduleId,
            'view_path' => $viewPath,
            'content'   => $processedContent,
            'design'    => $design,
        ];

        return view('PageBuilder::front.partials.module-section', [
            'module'    => $module,
            'content'   => $viewData['content'],
            'module_id' => $viewData['module_id'],
            'code'      => $viewData['code'],
        ])->render();
    }

    /**
     * Save page module data
     *
     * @param  Request  $request
     * @param  string|null  $page  Page identifier, null means home page
     * @return JsonResponse
     */
    public function update(Request $request, ?string $page = null): JsonResponse
    {
        try {
            $modules = $request->input('modules', []);
            $this->pageBuilderService->savePageModules($modules, $page);

            return json_success(trans('PageBuilder::common.saved_successfully'));
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * Save the orchestration layout of the active theme
     *
     * @param  Request      $request
     * @param  string|null  $page  Page identifier, null means home page
     * @return JsonResponse
     */
    public function updateLayout(Request $request, ?string $page = null): JsonResponse
    {
        try {
            $result = $this->pageBuilderService->saveThemeLayout($request->input('instances', []), $page);

            return json_success(trans('PageBuilder::common.saved_successfully'), $result);
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * Preview a single orchestration instance
     *
     * Renders the blade view of a theme section (or of a plugin module) the
     * same way the front page does, so the designer can drop the instance
     * into the canvas right away.
     *
     * @param  Request      $request
     * @param  string|null  $page  Page identifier, null means home page
     * @return string
     */
    public function previewLayoutInstance(Request $request, ?string $page = null): string
    {
        $code       = (string) $request->input('code', '');
        $origin     = (string) $request->input('origin', 'theme');
        $instanceId = (string) $request->input('instance_id', '');
        $content    = $request->input('content', []);
        $content    = is_array($content) ? $content : [];

        $pageSlug = null;
        if ($page !== null && $page !== 'home') {
            $pageSlug = $this->pageBuilderService->resolvePageSlug($page);
            if ($pageSlug === '') {
                abort(404, 'Page not found');
            }
        }

        $instance = [
            'id'        => $instanceId,
            'code'      => $code,
            'origin'    => $origin === 'plugin' ? 'plugin' : 'theme',
            'visible'   => true,
            'content'   => $content,
            'name'      => (string) $request->input('name', ''),
            // The view path is rendered with @include() — it may only point
            // into the plugin module library.
            'view_path' => ThemeLayoutStore::sanitizeViewPath($request->input('view_path', '')),
        ];

        // The designer previews what a visitor sees, so the content is
        // resolved with the front locale — not with the admin locale.
        $item = ThemeLayoutResolver::buildItem($instance, null, front_locale_code(), $pageSlug);
        if ($item === null) {
            abort(404, 'Section not found');
        }

        // AJAX fragment insertion bypasses the layout's @stack('header'): surface
        // assets pushed by the section view (e.g. external section-pack CSS) into
        // the returned fragment so the canvas gets them without a full reload.
        // Collected inside the render callback, before Laravel flushes view state.
        return view('PageBuilder::front.partials.layout-section', ['item' => $item])
            ->render(function ($view, $html) {
                $factory = app('view');
                $pushed  = (string) $factory->yieldPushContent('header')
                    . (string) $factory->yieldPushContent('footer');

                return (string) $html.($pushed !== '' ? "\n".$pushed : '');
            });
    }

    /**
     * Batch-resolve entity display info for the designer editors.
     *
     * The entity field stores plain ids; the editor needs name/image to show
     * what is selected. Ids are sanitized to positive ints, the type must be
     * one of the registry's entity types. Read-only — never writes.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function entityNames(Request $request): JsonResponse
    {
        $type = trim((string) $request->get('type', ''));
        if (! in_array($type, ThemeSectionRegistry::ENTITY_TYPES, true)) {
            return json_fail('Unknown entity type');
        }

        $rawIds = is_array($request->get('ids')) ? $request->get('ids') : explode(',', (string) $request->get('ids', ''));
        $ids    = [];
        foreach ($rawIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0 && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
            // 编辑器一次回显的条目有上限：超出直接截断，防滥用
            if (count($ids) >= 200) {
                break;
            }
        }

        $rows = ThemeEntityProvider::resolve($type, $ids, front_locale_code());

        return json_success('', ['data' => $rows]);
    }

    /**
     * The picker page loaded inside the designer's hidden iframe.
     *
     * Runs its own Vue 3 stack (local vendor builds + the panel bundle, the
     * theme-proven combination) so the official entity picker dialog works
     * next to the Vue 2 designer without polluting its globals. Selections
     * travel back via postMessage.
     *
     * @return mixed
     */
    public function entityPicker()
    {
        return view('PageBuilder::design.entity-picker');
    }

    /**
     * Import demo data
     *
     * @param  string|null  $page  Page identifier, null means home page
     * @return JsonResponse
     */
    public function importDemo(?string $page = null): JsonResponse
    {
        try {
            $moduleData = $this->pageBuilderService->importDemoData($page);

            return json_success(trans('PageBuilder::common.demo_imported_successfully'), $moduleData);
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
