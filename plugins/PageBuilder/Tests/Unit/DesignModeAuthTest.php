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
 * 设计模式（?design=1）的可见性契约。
 *
 * 背景（2026-12-09 审查 B6/B8）：`pb_is_design_mode()` 原本只判断
 * `request()->get('design')`，没有任何鉴权 → 任何访客/爬虫都能拿到设计器
 * 画布：内容页的正文被「暂无模块数据」占位顶掉，画布页 self-canonical
 * （`request()->getUri()` 把 query string 一起写进 canonical），全站零
 * noindex → 可索引的重复页。
 *
 * 契约：设计模式只对已登录的后台管理员开放。
 */
class DesignModeAuthTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        require_once base_path('plugins/PageBuilder/helpers.php');
    }

    /** 没有管理员会话时，?design=1 不进设计模式。 */
    public function test_design_mode_is_off_for_anonymous_visitors(): void
    {
        $this->app['request']->query->add(['design' => '1']);

        $this->assertFalse(pb_is_design_mode());
    }

    /** 管理员会话下设计器预览照常工作。 */
    public function test_design_mode_is_on_for_an_authenticated_admin(): void
    {
        $this->app['request']->query->add(['design' => '1']);
        $this->actingAsAdmin();

        $this->assertTrue(pb_is_design_mode());
    }

    /** 没有 design 参数时，任何人都不进设计模式。 */
    public function test_design_mode_is_off_without_the_query_parameter(): void
    {
        $this->actingAsAdmin();

        $this->assertFalse(pb_is_design_mode());
    }

    /** 只有设计模式页面才输出 noindex。 */
    public function test_robots_meta_is_emitted_only_in_design_mode(): void
    {
        $this->assertSame('', pb_design_robots_meta());

        $this->app['request']->query->add(['design' => '1']);
        $this->assertSame('', pb_design_robots_meta(), '访客不得拿到 noindex 之外的差异');

        $this->actingAsAdmin();
        $this->assertStringContainsString('noindex', pb_design_robots_meta());
    }
}
