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
        'pb-logo-marquee'     => 'Logo Marquee',
        'pb-stats-band'       => 'Stats Band',
        'pb-timeline'         => 'Timeline',
        'pb-compare-slider'   => 'Before / After Slider',
        'pb-expanding-panels' => 'Expanding Panels',
        'pb-trust-badges'     => 'Trust Badges',
        'pb-testimonials'     => 'Testimonials',
        'pb-cta-band'         => 'CTA Band',
        'pb-origin-map'        => 'Origin Map',
    ],

    'fields' => [
        'title'        => 'Title',
        'subtitle'     => 'Subtitle',
        'logos'        => 'Logos',
        'stats'        => 'Stats',
        'items'        => 'Items',
        'panels'       => 'Panels',
        'badges'       => 'Badges',
        'quotes'       => 'Testimonials',
        'countup'      => 'Number Count-up',
        'before_image' => 'Before Image',
        'after_image'  => 'After Image',
        'before_label' => 'Before Label',
        'after_label'  => 'After Label',
        'button_text'  => 'Button Text',
        'button_link'  => 'Button Link',
        'background'   => 'Background Image',
        'overlay'      => 'Dark Overlay',
        'reveal'       => 'Reveal Effect',
        'hover'        => 'Hover Effect',
        'routes'       => 'Shipping Routes',
    ],

    'items' => [
        'image'    => 'Image',
        'name'     => 'Name',
        'value'    => 'Value',
        'suffix'   => 'Suffix',
        'label'    => 'Label',
        'year'     => 'Year',
        'text'     => 'Text',
        'icon'     => 'Icon Class',
        'title'    => 'Title',
        'quote'    => 'Quote',
        'role'     => 'Role / Company',
        'avatar'   => 'Avatar',
        'href'     => 'Link',
        'origin'   => 'Origin City',
        'destination' => 'Destination City',
        'route_label' => 'Route Label',
    ],

    'options' => [
        'none'      => 'None',
        'on'        => 'On',
        'off'       => 'Off',
        'up'        => 'Up',
        'down'      => 'Down',
        'left'      => 'Left',
        'right'     => 'Right',
        'zoom'      => 'Zoom',
        'fade'      => 'Fade',
        'mask'      => 'Mask',
        'wipe'      => 'Wipe',
        'lift'      => 'Lift',
        'color'     => 'Color',
    ],

    'presets' => [
        'pb-logo-marquee'     => 'Logo Wall',
        'pb-stats-band'       => 'Stats Band',
        'pb-timeline'         => 'Journey Timeline',
        'pb-compare-slider'   => 'Before / After',
        'pb-expanding-panels' => 'Expanding Panels',
        'pb-trust-badges'     => 'Trust Badges',
        'pb-testimonials'     => 'Customer Voices',
        'pb-cta-band'         => 'Inquiry CTA',
        'pb-origin-map'        => 'Shipping Routes',
    ],
];
