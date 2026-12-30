<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 单页 slug 前台查找必须精确匹配（行为级测试，内存 sqlite 沙箱）。
 *
 * 背景（2026-12-14，fengruisic.com 运营清单第 1 条）：
 *   slugShow 原先走 PageRepo::builder(['slug' => $slug])，而 repo 的 slug 过滤是
 *   where('slug', 'like', "%$slug%") —— /en/page-about 会 LIKE 命中 about-sic /
 *   about-us-fr，任意子串 slug 都 200 渲染第一个命中页（新旧地址打架 + 软 404）。
 *   行业做法（WordPress `_wp_old_slug` / Shopify handle 重定向）都是精确匹配 +
 *   真 404，交给 URL 重定向层去接旧地址。
 *
 * 守住的契约：
 *   E1 子串 slug 不再模糊命中（精确查找下 firstOrFail 抛 ModelNotFoundException）
 *   E2 精确 slug 照常渲染（回落核心渲染链 pages.show）
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFacade;
use InnoShop\Common\Models\Page;
use Plugin\PageBuilder\Controllers\Front\PageController;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class PageSlugExactLookupTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The plugin is not booted inside the test process (installed() = false),
        // so its view namespace and helper functions have to be registered manually.
        ViewFacade::addNamespace('PageBuilder', base_path('plugins/PageBuilder/Views'));
        require_once base_path('plugins/PageBuilder/helpers.php');
    }

    /**
     * E1: a substring of an existing slug ("about" ⊂ "about-us-fr") must not
     * fuzzy-match anymore — exact lookup misses and firstOrFail 404s.
     */
    public function test_substring_slug_is_not_fuzzy_matched(): void
    {
        $this->createPage('about-us-fr');
        $this->createPage('about-sic');

        $this->expectException(ModelNotFoundException::class);

        $request = Request::create('/en/page-about', 'GET', ['slug' => 'about']);
        (new PageController())->slugShow($request);
    }

    /**
     * E2: the exact slug still renders, falling back to the core chain.
     */
    public function test_exact_slug_still_renders(): void
    {
        $this->createPage('about-us-fr');

        $request = Request::create('/en/page-about-us-fr', 'GET', ['slug' => 'about-us-fr']);
        $result  = (new PageController())->slugShow($request);

        $this->assertInstanceOf(View::class, $result);
        $this->assertSame('pages.show', $result->getName());
    }

    private function createPage(string $slug): Page
    {
        return Page::query()->create([
            'slug'   => $slug,
            'active' => true,
            'viewed' => 0,
        ]);
    }
}
