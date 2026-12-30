<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

use Illuminate\Support\Facades\Route;
use Plugin\PageBuilder\Controllers\Panel\PageBuilderController;

Route::get('/pbuilder', [PageBuilderController::class, 'index'])->name('pbuilder.index');
Route::get('/pbuilder/{page}', [PageBuilderController::class, 'index'])->name('pbuilder.page.index');

Route::put('/pbuilder/modules', [PageBuilderController::class, 'update'])->name('pbuilder.modules.update');
Route::put('/pbuilder/{page}/modules', [PageBuilderController::class, 'update'])->name('pbuilder.page.modules.update');
Route::post('/pbuilder/modules/preview', [PageBuilderController::class, 'previewModule'])->name('pbuilder.modules.preview');
Route::post('/pbuilder/{page}/modules/preview', [PageBuilderController::class, 'previewModule'])->name('pbuilder.page.modules.preview');
Route::post('/pbuilder/demo/import', [PageBuilderController::class, 'importDemo'])->name('pbuilder.demo.import');
Route::post('/pbuilder/{page}/demo/import', [PageBuilderController::class, 'importDemo'])->name('pbuilder.page.demo.import');

Route::put('/pbuilder/layout', [PageBuilderController::class, 'updateLayout'])->name('pbuilder.layout.update');
Route::post('/pbuilder/layout/preview', [PageBuilderController::class, 'previewLayoutInstance'])->name('pbuilder.layout.preview');

// 单页编排（C 方案）：主题在 setup/page-sections.php 声明页面的区块后，
// 该页的设计器使用按页布局端点，与首页布局互不覆盖。
Route::put('/pbuilder/{page}/layout', [PageBuilderController::class, 'updateLayout'])->name('pbuilder.page.layout.update');
Route::post('/pbuilder/{page}/layout/preview', [PageBuilderController::class, 'previewLayoutInstance'])->name('pbuilder.page.layout.preview');

// 字段词表 v4：entity 编辑器的回显端点（只读）+ picker 弹窗承载页（隐藏 iframe）
Route::get('/pbuilder/entity/names', [PageBuilderController::class, 'entityNames'])->name('pbuilder.entity.names');
Route::get('/pbuilder/entity/picker', [PageBuilderController::class, 'entityPicker'])->name('pbuilder.entity.picker');
