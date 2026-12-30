<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

use Illuminate\Support\Facades\Route;
use Plugin\PageBuilder\Controllers\Front\HomeController;

/**
 * 裸 `/` 的唯一注册点（永远不带 locale 前缀）。
 *
 * 为什么不能只靠 Routes/front.php：框架给 front.php 的路由加 locale 前缀 ——
 * 多语言站点上 front.php 的 `/` 变成了 `/{locale}/`，裸 `/` 会落回核心控制器：
 *
 *   GET /    → InnoShop\Front\Controllers\HomeController@index  ← 核心接管
 *   GET /en  → Plugin\PageBuilder\...\HomeController@index      ← 插件接管
 *
 * 后果：首页接管开关对根 URL 完全失效；sitemap（`{locale}.front.home.index`）
 * 与根 URL 指向两个不同的首页；lindenhouse 这类主题用 `request()->getUri()`
 * 做 canonical → 两个各自 self-canonical 的重复首页，权重与收录信号被劈开。
 *
 * 单语种隐藏前缀时（hide_url_locale = true）front.php 也会注册裸 `/`，
 * 两条路由同名同槽位同 action，Laravel 的路由表按 method+URI 去重 → 只剩一条。
 */
Route::get('/', [HomeController::class, 'index'])->name('home.index');
