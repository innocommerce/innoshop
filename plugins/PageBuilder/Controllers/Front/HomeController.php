<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Controllers\Front;

use Exception;
use InnoShop\Front\Controllers\BaseController;
use Plugin\PageBuilder\Repositories\DemoRepo;
use Plugin\PageBuilder\Services\DesignService;
use Plugin\PageBuilder\Support\FrontEffectsAssets;
use Plugin\PageBuilder\Support\HomeModeResolver;
use Plugin\PageBuilder\Support\ThemeLayoutResolver;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class HomeController extends BaseController
{
    /**
     * Theme coexistence: when the active theme is adapted (declares
     * setup/sections.php) or the takeover toggle is off, delegate to the
     * core home controller so the theme renders its own design.
     *
     * Designer preview requests (?design=1) always stay with the builder —
     * the module library can only be dropped onto the builder canvas.
     *
     * @return mixed
     * @throws Exception
     */
    public function index(): mixed
    {
        if (! pb_is_design_mode() && ! HomeModeResolver::shouldRenderBuilderHome()) {
            return (new \InnoShop\Front\Controllers\HomeController)->index();
        }

        return $this->renderBuilderHome();
    }

    /**
     * @return mixed
     * @throws Exception
     */
    private function renderBuilderHome(): mixed
    {
        // An adapted theme owns the home page design: the builder canvas shows
        // the theme sections of the orchestration layout instead of its own
        // module list. Only the designer preview reaches this branch — a
        // visitor always gets the theme rendered home page.
        if (pb_is_design_mode() && ThemeSectionRegistry::exists()) {
            return $this->renderOrchestrationCanvas();
        }

        $modules = plugin_setting('page_builder', 'modules');
        $device  = request()->get('device', 'pc');

        if (empty($modules) || empty($modules['modules'])) {
            $demoData         = DemoRepo::getHomeDemoData();
            $processedModules = [];
            foreach ($demoData as $demo) {
                $moduleCode = $demo['code'] ?? '';
                $content    = $demo['content'] ?? [];

                if ($moduleCode && $content) {
                    $processedContent = DesignService::getInstance()->handleModuleContent($moduleCode, $content);

                    $processedModules[] = [
                        'code'      => $moduleCode,
                        'content'   => $processedContent,
                        'module_id' => $demo['module_id'] ?? uniqid('module-'),
                        'name'      => $demo['title'] ?? '',
                        'view_path' => '',
                    ];
                }
            }
        } else {
            $processedModules = [];
            foreach ($modules['modules'] as $module) {
                $moduleCode = $module['code'] ?? '';
                $content    = $module['content'] ?? [];

                if ($moduleCode && $content) {
                    $processedContent = DesignService::getInstance()->handleModuleContent($moduleCode, $content);

                    $processedModules[] = [
                        'code'      => $moduleCode,
                        'content'   => $processedContent,
                        'module_id' => $module['module_id'] ?? 'module-'.uniqid(),
                        'name'      => $module['name'] ?? '',
                        'view_path' => $module['view_path'] ?? '',
                    ];
                }
            }
        }

        $data = [
            'modules' => $processedModules,
            'device'  => $device,
        ];

        // 老主题首页构建器渲染路径的 pack/效果资产判定（#31）：同单页路径，
        // head 钩子在视图渲染期触发，先登记再渲染；无 pack/效果内容零注入。
        FrontEffectsAssets::registerModuleItems($processedModules);

        return view('PageBuilder::front.home', $data);
    }

    /**
     * Render the designer canvas of an adapted theme.
     *
     * The canvas shows the theme sections of the orchestration layout — the
     * very same data the visitor gets from the theme driver file, plus the
     * editing chrome of the builder.
     *
     * @return mixed
     */
    private function renderOrchestrationCanvas(): mixed
    {
        return view('PageBuilder::front.home', [
            'items'         => ThemeLayoutResolver::items(null, null, true),
            'modules'       => [],
            'device'        => request()->get('device', 'pc'),
            'orchestration' => true,
        ]);
    }
}
