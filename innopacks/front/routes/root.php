<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

use Illuminate\Support\Facades\Route;
use InnoShop\Front\Controllers;
use InnoShop\Front\Controllers\Account;

Route::get('/', [Controllers\HomeController::class, 'index'])->name('home.index');

// Social
Route::get('/social/{provider}/redirect', [Account\SocialController::class, 'redirect'])->name('social.redirect');
Route::get('/social/{provider}/callback', [Account\SocialController::class, 'callback'])->name('social.callback');

// Upload — throttled: these are reachable without an account, so the
// disk/origin abuse surface stays bounded.
Route::post('/upload/images', [Controllers\UploadController::class, 'images'])->middleware('throttle:uploads')->name('upload.images');
Route::post('/upload/docs', [Controllers\UploadController::class, 'docs'])->middleware('throttle:uploads')->name('upload.docs');
Route::post('/upload/files', [Controllers\UploadController::class, 'files'])->middleware('throttle:uploads')->name('upload.files');

// Sitemap
Route::get('/sitemap.xml', [Controllers\SitemapController::class, 'index'])->name('sitemap.index');
