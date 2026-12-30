<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 *
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 单页 slug 前台查找必须精确匹配（零依赖源码契约扫描，不启动 Laravel）。
 *
 * 背景（2026-12-14，fengruisic.com 运营清单第 1 条）：
 *   PageController::slugShow 原先走 PageRepo::builder(['slug' => $slug])，而 repo 的
 *   slug 过滤是 where('slug', 'like', "%$slug%")——前台 `/en/page-about` 会 LIKE 命中
 *   `about-sic` / `about-us-fr`，旧 slug 与任意子串 slug 都 200 渲染第一个命中页：
 *   新旧地址打架（canonical 让位新地址，权重留在旧地址）、无限子串地址都是软 404。
 *   Article / Catalog / Tag / Brand / Category / Product 六个实体的前台 slugShow
 *   早已全部精确匹配，pages 是唯一掉队的——本测试把 pages 钉回行业行为线
 *   （WordPress / Shopify 均为精确匹配 + 真 404）。
 *
 * 守住的契约：
 *   P1 slugShow 不再经过 builder 的 slug 过滤（LIKE 入口被拆除）
 *   P2 slugShow 用显式 where('slug', $slug) 精确查找（与 ArticleController 同款）
 *   P3 PageRepo::builder 的 LIKE 过滤保留——那是后台单页列表搜索的合法用途，
 *      不在本契约的禁用范围（全文件扫描不适用，必须只扫 slugShow 方法体）
 */

namespace InnoShop\Front\Tests\Controllers;

use InnoShop\Front\Controllers\PageController;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class PageSlugExactLookupTest extends TestCase
{
    private string $slugShowBody;

    protected function setUp(): void
    {
        parent::setUp();

        $source = (string) file_get_contents((new ReflectionClass(PageController::class))->getFileName());
        $start  = strpos($source, 'public function slugShow');
        $this->assertNotFalse($start, 'PageController 缺少 slugShow 方法');
        $this->slugShowBody = substr($source, $start, (int) strpos($source, 'private function', $start) - $start);
    }

    #[Test]
    public function slug_show_does_not_route_through_builder_slug_filter(): void
    {
        $this->assertStringNotContainsString(
            "builder(['slug'",
            $this->slugShowBody,
            'slugShow 仍把 slug 交给 builder 过滤 —— repo 的 slug 过滤是 LIKE 模糊匹配'
        );
    }

    #[Test]
    public function slug_show_uses_exact_where_lookup(): void
    {
        $this->assertStringContainsString(
            "->where('slug', \$slug)",
            $this->slugShowBody,
            'slugShow 没有对 slug 做精确 where 查找'
        );
        $this->assertStringNotContainsString(
            "'like'",
            $this->slugShowBody,
            'slugShow 方法体里不允许出现 LIKE 匹配'
        );
    }
}
