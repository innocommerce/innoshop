<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

/**
 * 插件设置项。
 *
 * 「首页渲染方式」是三态开关（auto / 1 / 0），不是布尔开关：
 *
 *   auto —— 站点已有首页数据时由页面编辑器渲染，否则由主题渲染（推荐）
 *   1    —— 始终由页面编辑器接管首页
 *   0    —— 始终由主题渲染首页（已保存的首页模块数据仍保留，只是不再展示）
 *
 * 之前这里是一个布尔开关，default 取「按站点数据算出来的当前状态」。
 * 布尔表单提交非 0 即假：站长在还没搭首页时打开过一次设置并保存，
 * default=false 就被当成「显式关掉接管」写进库 —— 之后他搭好的首页
 * 再也展示不出来（访客看到的是主题首页）。改成三态后，表单保存的
 * 永远是站长的显式选择，「自动」本身可被存下来。
 *
 * 已适配主题编排的主题（含 setup/sections.php）始终由主题自身渲染首页，
 * 此开关不生效。
 */

return [
    [
        'name'            => 'home_enabled',
        'type'            => 'select',
        'label_key'       => 'common.home_mode',
        'description_key' => 'common.home_mode_help',
        'options'         => [
            ['value' => 'auto', 'label_key' => 'common.home_mode_auto'],
            ['value' => '1', 'label_key' => 'common.home_mode_builder'],
            ['value' => '0', 'label_key' => 'common.home_mode_theme'],
        ],
        'default'         => 'auto',
        'emptyOption'     => false,
        'rules'           => ['required', 'in:auto,0,1'],
    ],
];
