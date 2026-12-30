<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder;

use InnoShop\Plugin\Core\BaseBoot;

class Boot extends BaseBoot
{
    /**
     * Flag to prevent duplicate initialization
     *
     * @var bool
     */
    private static bool $initialized = false;

    /**
     * @return void
     */
    public function init(): void
    {
        // Prevent duplicate initialization
        if (self::$initialized) {
            return;
        }

        self::$initialized = true;

        $this->addPanelMenus();
        $this->addPageDesignButton();
        $this->addFrontEffectsAssets();
    }

    /**
     * 前台效果资产注入（效果档位约定，批次 1）。
     *
     * 走主题 layout 自带的 `@hookinsert('front.layout.app.head.bottom')`
     * 通道，主题零 enqueue 负担；注入与否由 FrontEffectsAssets 判定 ——
     * 只有当前页面存在合法效果值（或处于设计模式）才输出标签，
     * 不声明效果字段的主题前台一个多余字节都不加。
     *
     * @return void
     */
    private function addFrontEffectsAssets(): void
    {
        // hook 系统以命名参数 $data 调用回调（Hook.php call_user_func_array），
        // 闭包必须接收它，否则 500（Unknown named parameter $data）。
        listen_blade_insert('front.layout.app.head.bottom', function ($data) {
            return \Plugin\PageBuilder\Support\FrontEffectsAssets::headHtml();
        });
    }

    /**
     * @return void
     */
    private function addPanelMenus(): void
    {
        listen_hook_filter('panel.component.sidebar.design.routes', function ($data) {
            $data[] = [
                'route' => 'pbuilder.index',
                'title' => trans('PageBuilder::route.title'),
                'blank' => true,
            ];

            return $data;
        });
    }

    /**
     * Add design button to page list
     *
     * @return void
     */
    private function addPageDesignButton(): void
    {
        listen_blade_insert('panel.page.list.table.row.actions.before', function ($data) {
            $item = $data['item'] ?? null;
            if ($item) {
                return view('PageBuilder::panel.pages.design-button', ['item' => $item])->render();
            }

            return null;
        });
    }
}
