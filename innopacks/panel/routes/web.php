<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

use Illuminate\Support\Facades\Route;
use InnoShop\Panel\Controllers;
use InnoShop\Restapi\PanelApiControllers\MediaController;

Route::get('login', [Controllers\LoginController::class, 'index'])->name('login.index');
Route::post('login', [Controllers\LoginController::class, 'store'])->name('login.store');

Route::get('cli-login', [Controllers\CliLoginController::class, 'index'])->name('cli_login.index');
Route::post('cli-login', [Controllers\CliLoginController::class, 'store'])->name('cli_login.store');

Route::middleware(['admin_auth:admin'])
    ->group(function () {
        Route::get('logout', [Controllers\LogoutController::class, 'index'])->name('logout.index');

        Route::get('/', [Controllers\DashboardController::class, 'index'])->name('dashboard.index');

        Route::get('/search/menus', [Controllers\SearchController::class, 'menus'])->name('search.menus');

        Route::get('/locale/{code}', [Controllers\LocaleController::class, 'switch'])->name('locale.switch');

        Route::post('/upload/images', [Controllers\UploadController::class, 'images'])->name('upload.images');
        Route::post('/upload/files', [Controllers\UploadController::class, 'files'])->name('upload.files');

        Route::post('/translations/translate-text', [Controllers\TranslationController::class, 'translateText'])->name('translations.trans_text');
        Route::post('/translations/translate-html', [Controllers\TranslationController::class, 'translateHtml'])->name('translations.trans_html');

        Route::get('/orders/export', [Controllers\OrderController::class, 'exportBatch'])->name('orders.export.batch');
        Route::resource('/orders', Controllers\OrderController::class)->except(['create', 'store', 'update']);
        Route::get('/orders/{order}/printing', [Controllers\OrderController::class, 'printing'])->name('orders.printing');
        Route::put('/orders/{order}/status', [Controllers\OrderController::class, 'changeStatus'])->name('orders.change_status');

        Route::resource('/order_returns', Controllers\OrderReturnController::class)->except(['show']);
        Route::put('/order_returns/{order_return}/status', [Controllers\OrderReturnController::class, 'changeStatus'])->name('order_returns.change_status');

        Route::put('/products/{product}/active', [Controllers\ProductController::class, 'active'])->name('products.active');
        Route::get('/products/{product}/copy', [Controllers\ProductController::class, 'copy'])->name('products.copy');
        Route::get('/products/category-options', [Controllers\ProductController::class, 'categoryOptions'])->name('products.category_options');
        Route::post('/products/bulk/update', [Controllers\ProductController::class, 'bulkUpdate'])->name('products.bulk.update');
        Route::post('/products/bulk/ai_generate', [Controllers\ProductController::class, 'bulkAIGenerate'])->name('products.bulk.ai_generate');
        Route::delete('/products/bulk/destroy', [Controllers\ProductController::class, 'bulkDestroy'])->name('products.destroy.batch');
        Route::get('/products/selector', [Controllers\ProductSelectorController::class, 'selectorPage'])->name('products.selector');
        Route::resource('/products', Controllers\ProductController::class)->except(['show']);

        Route::apiResource('/variant-templates', Controllers\VariantTemplateController::class)
            ->names([
                'index'   => 'variant_templates.index',
                'store'   => 'variant_templates.store',
                'show'    => 'variant_templates.show',
                'destroy' => 'variant_templates.destroy',
            ])
            ->except(['update']);

        Route::put('/payments/{payment}/active', [Controllers\PaymentController::class, 'active'])->name('payments.active');

        Route::resource('/categories', Controllers\CategoryController::class)->except(['show']);
        Route::put('/categories/{category}/active', [Controllers\CategoryController::class, 'active'])->name('categories.active');
        Route::post('/categories/reorder', [Controllers\CategoryController::class, 'reorder'])->name('categories.reorder');

        Route::resource('/attribute_groups', Controllers\AttributeGroupController::class)->except(['create', 'edit']);

        Route::resource('/attributes', Controllers\AttributeController::class)->except(['show']);

        Route::resource('/attribute_values', Controllers\AttributeValueController::class)->only(['store', 'update', 'destroy']);

        Route::get('/options/available', [Controllers\OptionController::class, 'available'])->name('options.available');
        Route::get('/options/{optionId}/values', [Controllers\OptionController::class, 'valuesByOptionId'])->name('options.values');
        Route::resource('/options', Controllers\OptionController::class);
        Route::put('/options/{option}/active', [Controllers\OptionController::class, 'active'])->name('options.active');

        Route::resource('/option_values', Controllers\OptionValueController::class)->except(['create', 'edit']);
        Route::post('/option_values/sort', [Controllers\OptionValueController::class, 'updateSort'])->name('option_values.sort');
        Route::put('/option_values/{option_value}/active', [Controllers\OptionValueController::class, 'active'])->name('option_values.active');

        Route::resource('/brands', Controllers\BrandController::class);
        Route::put('/brands/{currency}/active', [Controllers\BrandController::class, 'active'])->name('brands.active');

        Route::resource('/reviews', Controllers\ReviewController::class)->except(['show']);
        Route::put('/reviews/{review}/active', [Controllers\ReviewController::class, 'active'])->name('reviews.active');

        Route::resource('/articles', Controllers\ArticleController::class)->except(['show']);
        Route::put('/articles/{currency}/active', [Controllers\ArticleController::class, 'active'])->name('articles.active');

        Route::resource('/catalogs', Controllers\CatalogController::class)->except(['show']);
        Route::put('/catalogs/{catalog}/active', [Controllers\CatalogController::class, 'active'])->name('catalogs.active');
        Route::post('/catalogs/reorder', [Controllers\CatalogController::class, 'reorder'])->name('catalogs.reorder');

        Route::resource('/tags', Controllers\TagController::class)->except(['show']);
        Route::put('/tags/{tag}/active', [Controllers\TagController::class, 'active'])->name('tags.active');

        Route::resource('/announcements', Controllers\AnnouncementController::class)->except(['show']);
        Route::put('/announcements/{announcement}/active', [Controllers\AnnouncementController::class, 'active'])->name('announcements.active');

        Route::resource('/pages', Controllers\PageController::class)->except(['show']);
        Route::put('/pages/{page}/active', [Controllers\PageController::class, 'active'])->name('pages.active');

        Route::resource('/customers', Controllers\CustomerController::class)->except(['show']);
        Route::get('/customers/{customer}/login', [Controllers\CustomerController::class, 'loginFrontend'])->name('customers.login');
        Route::put('/customers/{customer}/active', [Controllers\CustomerController::class, 'active'])->name('customers.active');

        Route::get('/transactions', [Controllers\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/create', [Controllers\TransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [Controllers\TransactionController::class, 'store'])->name('transactions.store');
        Route::get('/transactions/{transaction}', [Controllers\TransactionController::class, 'show'])->name('transactions.show');

        Route::get('/withdrawals', [Controllers\CustomerWithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::get('/withdrawals/{withdrawal}', [Controllers\CustomerWithdrawalController::class, 'show'])->name('withdrawals.show');
        Route::put('/withdrawals/{withdrawal}/status', [Controllers\CustomerWithdrawalController::class, 'changeStatus'])->name('withdrawals.change_status');

        Route::resource('/customer_groups', Controllers\CustomerGroupController::class)->except(['show']);
        Route::get('/social', [Controllers\SocialController::class, 'index'])->name('socials.index');
        Route::post('/social', [Controllers\SocialController::class, 'store'])->name('socials.store');

        Route::get('/analytics', [Controllers\AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/order', [Controllers\AnalyticsController::class, 'order'])->name('analytics_order');
        Route::get('/analytics/product', [Controllers\AnalyticsController::class, 'product'])->name('analytics_product');
        Route::get('/analytics/customer', [Controllers\AnalyticsController::class, 'customer'])->name('analytics_customer');
        Route::get('/analytics/visit', [Controllers\AnalyticsController::class, 'visit'])->name('analytics_visit');
        Route::get('/analytics/visit/world-map', [Controllers\AnalyticsController::class, 'worldMap'])->name('analytics_visit_world_map');
        Route::get('/analytics/bot', [Controllers\AnalyticsController::class, 'bot'])->name('analytics_bot');
        Route::post('/analytics/reaggregate', [Controllers\AnalyticsController::class, 'reaggregate'])->name('analytics.reaggregate');

        Route::get('/system-tasks', [Controllers\SystemTaskController::class, 'index'])->name('system_tasks.index');
        Route::post('/system-tasks/aggregate', [Controllers\SystemTaskController::class, 'aggregate'])->name('system_tasks.aggregate');

        Route::resource('/visits', Controllers\VisitController::class)->only(['index', 'show']);
        Route::post('/visits/batch-locate', [Controllers\VisitController::class, 'batchLocate'])->name('visits.batch_locate');
        Route::post('/visits/{visit}/locate', [Controllers\VisitController::class, 'locate'])->name('visits.locate');
        Route::post('/visits/{visit}/parse-ua', [Controllers\VisitController::class, 'parseUA'])->name('visits.parse_ua');

        Route::get('/locales', [Controllers\LocaleController::class, 'index'])->name('locales.index');
        Route::post('/locales/install', [Controllers\LocaleController::class, 'install'])->name('locales.install');
        Route::get('/locales/{locale}/edit', [Controllers\LocaleController::class, 'edit'])->name('locales.edit');
        Route::put('/locales/{locale}', [Controllers\LocaleController::class, 'update'])->name('locales.update');
        Route::post('/locales/{code}/uninstall', [Controllers\LocaleController::class, 'uninstall'])->name('locales.uninstall');
        Route::put('/locales/{country}/active', [Controllers\LocaleController::class, 'active'])->name('locales.active');

        Route::get('/themes', [Controllers\ThemeController::class, 'index'])->name('themes.index');
        Route::put('/themes/{code}/active', [Controllers\ThemeController::class, 'enable'])->name('themes.active');
        Route::get('/themes/settings', [Controllers\ThemeController::class, 'settings'])->name('themes_settings.index');
        Route::put('/themes/settings', [Controllers\ThemeController::class, 'updateSettings'])->name('themes_settings.update');
        Route::post('/themes/{code}/import-demo', [Controllers\ThemeController::class, 'importDemo'])->name('themes.import_demo');

        Route::get('/account', [Controllers\AccountController::class, 'index'])->name('account.index');
        Route::put('/account', [Controllers\AccountController::class, 'update'])->name('account.update');
        Route::post('/account/regenerate-token', [Controllers\AccountController::class, 'regenerateToken'])->name('account.regenerate_token');

        Route::get('/settings', [Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [Controllers\SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-sms', [Controllers\SettingController::class, 'testSms'])->name('settings.test_sms');
        Route::post('/settings/test-email', [Controllers\SettingController::class, 'testEmail'])->name('settings.test_email');
        Route::post('/settings/download-geolite2', [Controllers\SettingController::class, 'downloadGeoLite2'])->name('settings.download_geolite2');
        Route::get('/settings/geolite2-info', [Controllers\SettingController::class, 'getGeoLite2Info'])->name('settings.geolite2_info');
        Route::get('/settings/generate-txt', [Controllers\SettingController::class, 'generateTxt'])->name('settings.generate_txt');

        Route::get('/plugin_coordination', [Controllers\PluginCoordinationController::class, 'index'])->name('plugin_coordination.index');
        Route::put('/plugin_coordination', [Controllers\PluginCoordinationController::class, 'update'])->name('plugin_coordination.update');

        Route::resource('/admins', Controllers\AdminController::class);
        Route::put('/admins/{currency}/active', [Controllers\AdminController::class, 'active'])->name('admins.active');

        Route::resource('/roles', Controllers\RoleController::class);

        Route::resource('/currencies', Controllers\CurrencyController::class)->except(['create', 'edit']);
        Route::put('/currencies/{currency}/active', [Controllers\CurrencyController::class, 'active'])->name('currencies.active');

        Route::resource('/countries', Controllers\CountryController::class);
        Route::put('/countries/{country}/active', [Controllers\CountryController::class, 'active'])->name('countries.active');

        Route::resource('/states', Controllers\StateController::class);
        Route::put('/states/{state}/active', [Controllers\StateController::class, 'active'])->name('states.active');

        Route::resource('/regions', Controllers\RegionController::class);
        Route::put('/regions/{state}/active', [Controllers\RegionController::class, 'active'])->name('regions.active');

        Route::resource('/tax_classes', Controllers\TaxClassController::class);
        Route::resource('/tax_rates', Controllers\TaxRateController::class);

        Route::resource('/weight_classes', Controllers\WeightClassController::class)->except(['show']);
        Route::put('/weight_classes/{id}/active', [Controllers\WeightClassController::class, 'active'])->name('weight_classes.active');

        Route::get('/newsletter-subscribers', [Controllers\NewsletterSubscriberController::class, 'index'])->name('newsletter_subscribers.index');
        Route::get('/newsletter-subscribers/{newsletter_subscriber}', [Controllers\NewsletterSubscriberController::class, 'show'])->name('newsletter_subscribers.show');
        Route::delete('/newsletter-subscribers/{newsletter_subscriber}', [Controllers\NewsletterSubscriberController::class, 'destroy'])->name('newsletter_subscribers.destroy');
        Route::put('/newsletter-subscribers/{newsletter_subscriber}/unsubscribe', [Controllers\NewsletterSubscriberController::class, 'unsubscribe'])->name('newsletter_subscribers.unsubscribe');
        Route::put('/newsletter-subscribers/{newsletter_subscriber}/resubscribe', [Controllers\NewsletterSubscriberController::class, 'resubscribe'])->name('newsletter_subscribers.resubscribe');

        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::get('/media/iframe', [MediaController::class, 'iframe'])->name('media.iframe');
    });
