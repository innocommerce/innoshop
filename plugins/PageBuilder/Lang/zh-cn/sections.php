<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    // 成品区块包（插件侧唯一权威：Support/SectionPack）
    // 主题用 pb_pack_section('<code>') 一行注册即可，字段语义归插件。

    'blocks' => [
        'pb-logo-marquee'     => 'Logo 跑马灯',
        'pb-stats-band'       => '统计数字带',
        'pb-timeline'         => '时间轴',
        'pb-compare-slider'   => '前后对比滑块',
        'pb-expanding-panels' => '横向手风琴',
        'pb-trust-badges'     => '信任徽章条',
        'pb-testimonials'     => '客户之声',
        'pb-cta-band'         => '询盘转化横幅',
        'pb-origin-map'        => '产地航线地图',
    ],

    'fields' => [
        'title'        => '标题',
        'subtitle'     => '副标题',
        'logos'        => 'Logo 列表',
        'stats'        => '统计项',
        'items'        => '条目',
        'panels'       => '面板',
        'badges'       => '徽章',
        'quotes'       => '评价',
        'countup'      => '数字滚动',
        'before_image' => '对比前图片',
        'after_image'  => '对比后图片',
        'before_label' => '对比前标签',
        'after_label'  => '对比后标签',
        'button_text'  => '按钮文字',
        'button_link'  => '按钮链接',
        'background'   => '背景图',
        'overlay'      => '深色遮罩',
        'reveal'       => '进场动效',
        'hover'        => '悬停效果',
        'routes'       => '航线',
    ],

    'items' => [
        'image'    => '图片',
        'name'     => '名称',
        'value'    => '数值',
        'suffix'   => '后缀',
        'label'    => '说明',
        'year'     => '年份',
        'text'     => '文案',
        'icon'     => '图标类名',
        'title'    => '标题',
        'quote'    => '评价内容',
        'role'     => '职位 / 公司',
        'avatar'   => '头像',
        'href'     => '链接',
        'origin'   => '起运城市',
        'destination' => '目的城市',
        'route_label' => '航线标签',
    ],

    'options' => [
        'none'      => '无',
        'on'        => '开启',
        'off'       => '关闭',
        'up'        => '上浮',
        'down'      => '下浮',
        'left'      => '左移',
        'right'     => '右移',
        'zoom'      => '放大',
        'fade'      => '淡入',
        'mask'      => '遮罩',
        'wipe'      => '擦除',
        'lift'      => '上浮',
        'color'     => '变色',
    ],

    'presets' => [
        'pb-logo-marquee'     => 'Logo 墙',
        'pb-stats-band'       => '统计数字带',
        'pb-timeline'         => '旅程时间轴',
        'pb-compare-slider'   => '前后对比',
        'pb-expanding-panels' => '横向手风琴',
        'pb-trust-badges'     => '信任徽章',
        'pb-testimonials'     => '客户之声',
        'pb-cta-band'         => '询盘转化',
        'pb-origin-map'        => '产地航线图',
    ],
];
