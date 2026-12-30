<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

use Illuminate\Support\Facades\Route;
use InnoShop\Common\Http\Controllers\InboxController;

/*
 * Routes are registered in named portal groups (names `panel.inbox.*` and
 * `supplier.inbox.*`) with closure-free controller actions so `route:cache` works.
 */

// Platform admin inbox: any logged-in admin reads their own inbox (no per-route
// Spatie permission needed for personal badge/read endpoints).
if (! Route::has('panel.inbox.index')) {
    Route::prefix(panel_name().'/inbox')
        ->middleware(['panel', 'auth:admin'])
        ->name('panel.inbox.')
        ->group(function () {
            Route::get('/', [InboxController::class, 'index'])->name('index');
            Route::get('/unread-count', [InboxController::class, 'unreadCount'])->name('unread_count');
            Route::get('/latest', [InboxController::class, 'latest'])->name('latest');
            Route::post('/read-all', [InboxController::class, 'markAllRead'])->name('read_all');
            Route::get('/{id}/open', [InboxController::class, 'open'])->where('id', '[0-9a-fA-F-]+')->name('open');
            Route::post('/{id}/read', [InboxController::class, 'markRead'])->where('id', '[0-9a-fA-F-]+')->name('read');
        });
}

// Merchant workspace inbox: same middleware stack as supplier dashboard,
// recipient is current_supplier() (store-level shared read state).
if (! Route::has('supplier.inbox.index')) {
    Route::prefix('supplier/inbox')
        ->middleware(['front', 'customer_auth:customer', 'supplier_auth:customer'])
        ->name('supplier.inbox.')
        ->group(function () {
            Route::get('/', [InboxController::class, 'index'])->name('index');
            Route::get('/unread-count', [InboxController::class, 'unreadCount'])->name('unread_count');
            Route::get('/latest', [InboxController::class, 'latest'])->name('latest');
            Route::post('/read-all', [InboxController::class, 'markAllRead'])->name('read_all');
            Route::get('/{id}/open', [InboxController::class, 'open'])->where('id', '[0-9a-fA-F-]+')->name('open');
            Route::post('/{id}/read', [InboxController::class, 'markRead'])->where('id', '[0-9a-fA-F-]+')->name('read');
        });
}

// Customer front inbox API-ready endpoints (front bell UI lands in P2).
if (! Route::has('front.inbox.index')) {
    Route::prefix('account/inbox')
        ->middleware(['front', 'customer_auth:customer'])
        ->name('front.inbox.')
        ->group(function () {
            Route::get('/', [InboxController::class, 'index'])->name('index');
            Route::get('/unread-count', [InboxController::class, 'unreadCount'])->name('unread_count');
            Route::get('/latest', [InboxController::class, 'latest'])->name('latest');
            Route::post('/read-all', [InboxController::class, 'markAllRead'])->name('read_all');
            Route::get('/{id}/open', [InboxController::class, 'open'])->where('id', '[0-9a-fA-F-]+')->name('open');
            Route::post('/{id}/read', [InboxController::class, 'markRead'])->where('id', '[0-9a-fA-F-]+')->name('read');
        });
}
