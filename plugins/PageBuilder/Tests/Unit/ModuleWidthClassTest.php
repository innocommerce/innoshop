<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 模块宽度 → 前台容器类。
 *
 * 「主题宽度」让模块用主题自己声明的内容容器类（宽度 + 左右留白与主题区块一致），
 * 主题没声明时回落框架默认的 .container。
 */
class ModuleWidthClassTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('pb_get_width_class')) {
            require_once dirname(__DIR__, 2).'/helpers.php';
        }
    }

    public function test_known_widths_map_to_container_classes(): void
    {
        $this->assertSame('container', pb_get_width_class('narrow'));
        $this->assertSame('container-fluid', pb_get_width_class('wide'));
        $this->assertSame('swiper-fullscreen', pb_get_width_class('full'));
    }

    public function test_unknown_width_falls_back_to_container(): void
    {
        $this->assertSame('container', pb_get_width_class('whatever'));
        $this->assertSame('container', pb_get_width_class(null));
    }

    public function test_theme_width_falls_back_to_container_when_the_theme_declares_nothing(): void
    {
        $this->assertSame('container', pb_get_width_class('theme'));
    }

    public function test_theme_width_uses_the_class_declared_by_the_theme(): void
    {
        listen_hook_filter('page_builder.content_width_class', function ($class) {
            return 'lh-container';
        }, 20);

        $this->assertSame('lh-container', pb_get_width_class('theme'));
        // 其它宽度不受主题声明影响
        $this->assertSame('container-fluid', pb_get_width_class('wide'));
    }

    public function test_theme_width_ignores_a_non_string_declaration(): void
    {
        listen_hook_filter('page_builder.content_width_class', function ($class) {
            return ['not', 'a', 'string'];
        }, 20);

        $this->assertSame('container', pb_get_width_class('theme'));
    }

    public function test_theme_width_ignores_a_blank_declaration(): void
    {
        listen_hook_filter('page_builder.content_width_class', function ($class) {
            return '   ';
        }, 20);

        $this->assertSame('container', pb_get_width_class('theme'));
    }
}
