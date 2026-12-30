<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    // Module names
    'slideshow'             => '幻灯片模块',
    'custom_products'       => '自定义商品模块',
    'category_products'     => '分类商品模块',
    'latest_products'       => '最新商品模块',
    'rich_text'             => '富文本模块',
    'single_image'          => '单图片模块',
    'four_image'            => '四图横向布局',
    'left_image_right_text' => '图文左右布局',
    'brands'                => '品牌展示模块',
    'brand_products'        => '品牌商品模块',
    'card_slider'           => '卡片轮播模块',
    'multi_row_images'      => '多行图片布局',
    'image_text_list'       => '图文列表模块',
    'four_image_plus'       => '四图布局增强版',
    'article'               => '文章模块',
    'video'                 => '视频模块',

    // Module actions
    'move_up'   => '上移',
    'move_down' => '下移',
    'edit'      => '编辑',
    'delete'    => '删除',

    // Theme section actions
    'hide_section'       => '隐藏区块',
    'show_section'       => '显示区块',
    'invalid_section'    => '已失效区块（主题已移除该区块）',
    'edit_section'       => '编辑区块',
    'pinned_section'     => '主题置顶区块，固定显示在页面顶部',
    'pinned_order_tip'   => '主题置顶区块固定在页面顶部，不能移动',
    'theme_section_edit' => '内容由主题维护，点击查看说明',
    'theme_section_content' => '主题区块内容',
    'theme_content_managed_by_theme' => '该区块的内容由主题维护，不在页面编辑器里编辑；改动直接作用于前台页面。页面编辑器只负责区块的排列、显隐和插入插件模块。',
    'theme_content_location_unknown' => '该区块的内容由主题维护，但主题没有声明编辑入口。请查阅主题的使用说明。',
    'go_edit_content' => '前往编辑',
    'customized_flag'    => '已在页面编辑器自定义，填写的字段覆盖主题设置，未填写的继续跟随主题',
    'theme_fields_hint'  => '留空的字段保持「主题设置」页的当前值，只有填写的字段会在页面编辑器里接管。',
    'reset_to_theme'     => '恢复主题默认',
    'confirm_reset_to_theme' => '确定清空该区块的自定义内容，回落到「主题设置」页的当前值吗？',
    'no_editable_fields' => '该区块没有可编辑的字段，内容由主题设置面板管理',

    // 多语言字段（locale-field，产品编辑同款交互）
    'locale_btn'           => '多语言',
    'locale_translate_row' => '翻译',

    // 列表字段（list-field，字段词表 v2）
    'list_field_add'       => '添加一条',
    'list_field_item'      => '第',
    'list_field_empty'     => '还没有条目，点下面「添加一条」开始。',
    'list_field_remove'    => '删除这条',
    'list_field_move_up'   => '上移',
    'list_field_move_down' => '下移',

    // 实体字段（entity，字段词表 v4）：站点数据引用
    'entity_pick_button'    => '选择',
    'entity_empty_hint'     => '还没有选择，点下面「选择」添加。',
    'entity_picker_missing' => '实体选择组件未加载，无法打开选择弹窗。',
    // 「当前生效值」参考行（原生区块未接管时显示）
    'list_field_reference_hint' => '以下是当前生效的内容（来自「主题设置」页）。修改任意一条即接管整个列表；不修改则继续跟随「主题设置」页。',

    // Empty state messages
    'no_products'          => '暂无商品,请配置商品',
    'no_category_products' => '暂无商品,请配置分类',
    'no_brand_products'    => '暂无商品,请配置品牌',
    'no_latest_products'   => '暂无最新商品',
    'no_images'            => '暂无图片,请配置图片',
    'no_content'           => '暂无内容,请在后台上传富文本内容',
    'no_image'             => '暂无图片,请配置图片',
    'no_articles'          => '暂无文章,请配置文章',
    'no_brands'            => '请选择要展示的品牌',
    'no_image_text_items'  => '暂无图文项',
    'add_image_text_items' => '请在后台添加图文项',
    'add_video_content'    => '请添加视频内容',
    'no_modules_data'      => '暂无模块数据',

    // Video related
    'browser_not_support_video' => '您的浏览器不支持视频播放。',
    'youtube_url_invalid'       => 'YouTube视频链接格式不正确',
    'vimeo_url_invalid'         => 'Vimeo视频链接格式不正确',
    'video_cover'               => '视频封面',

    // Module categories
    'brands_module' => '品牌模块',
];
