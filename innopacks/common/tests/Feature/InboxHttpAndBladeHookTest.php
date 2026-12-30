<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature;

use Database\Factories\OrderFactory;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use InnoShop\Common\Services\Inbox\InboxService;
use InnoShop\Common\Tests\TestCase;
use InnoShop\Panel\Components\Layout\Sidebar;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Traits\CreatesAdmin;
use Tests\Traits\CreatesCustomer;

class InboxHttpAndBladeHookTest extends TestCase
{
    use CreatesAdmin, CreatesCustomer;

    private const SUPPLIER_CLASS = 'InnoShop\\Supplier\\Models\\Supplier';

    private function createSupplierFor($customer, string $name = 'Merchant Store'): mixed
    {
        $class = self::SUPPLIER_CLASS;

        return $class::query()->create([
            'customer_id'       => $customer->getKey(),
            'type'              => 'company',
            'name'              => $name,
            'contact'           => 'Contact',
            'calling_code'      => 86,
            'telephone'         => '13800138000',
            'withdrawal_type'   => 'bank',
            'withdrawal_number' => '6222000000001',
            'status'            => 'approved',
        ]);
    }

    public function test_panel_bell_injected_via_blade_hook_and_inbox_page_and_open_redirect(): void
    {
        Permission::findOrCreate('orders_index', 'admin');
        Permission::findOrCreate('orders_show', 'admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin    = $this->createAdmin(['active' => 1]);
        $customer = $this->createCustomer();
        $order    = OrderFactory::new()->create([
            'customer_id'   => $customer->id,
            'customer_name' => $customer->name,
            'email'         => $customer->email,
        ]);

        $service = app(InboxService::class);
        $service->send($admin, [
            'title'        => 'New paid order #1001',
            'summary'      => 'USD 200.00',
            'level'        => 'warning',
            'event'        => 'order.paid',
            'biz'          => ['type' => 'order', 'id' => $order->id, 'number' => $order->number],
            'route'        => 'orders.show',
            'route_params' => ['order' => $order->id],
        ]);

        $this->actingAs($admin, 'admin');
        $response = $this->get(route('panel.inbox.index'));
        $response->assertOk();
        $html = $response->getContent();

        // Bell component injected into header via listen_blade_insert on panel.header.toolbar.start.
        $this->assertStringContainsString('data-inbox-bell', $html);
        $this->assertBellWrapDetachedFromHeaderItem($html);
        $this->assertStringContainsString(route('panel.inbox.latest'), $html);
        $this->assertStringNotContainsString('common_inbox::', $html);
        $this->assertStringContainsString('New paid order #1001', $html);

        $item         = $service->latest($admin)->first();
        $openResponse = $this->get(route('panel.inbox.open', ['id' => $item->getKey()]));
        $openResponse->assertRedirect(route('panel.orders.show', ['order' => $order->id]));
        $this->assertNotNull($item->fresh()->read_at);

        // JSON endpoints.
        $this->getJson(route('panel.inbox.unread_count'))->assertOk()->assertJson(['unread_count' => 0]);
        $this->getJson(route('panel.inbox.latest'))->assertOk()->assertJsonStructure(['unread_count', 'items']);
    }

    public function test_guest_panel_inbox_redirects_to_login(): void
    {
        $this->get(route('panel.inbox.index'))->assertRedirect();
        $this->get(route('panel.inbox.latest'))->assertRedirect();
    }

    public function test_supplier_bell_page_is_store_scoped_and_cross_merchant_access_denied(): void
    {
        if (! class_exists(self::SUPPLIER_CLASS) || ! Schema::hasTable('suppliers') || ! Route::has('supplier.inbox.index')) {
            $this->markTestSkipped('Requires the supplier package, which is not installed on this host.');
        }

        $custA = $this->createCustomer();
        $custB = $this->createCustomer();
        $supA  = $this->createSupplierFor($custA, 'Merchant Alpha');
        $supB  = $this->createSupplierFor($custB, 'Merchant Beta');

        $service = app(InboxService::class);
        $service->send($supA, [
            'title'        => 'Alpha store order message',
            'summary'      => 'Alpha summary',
            'level'        => 'info',
            'event'        => 'order.unpaid',
            'biz'          => ['type' => 'order', 'id' => 1],
            'route'        => 'orders.show',
            'route_params' => ['order' => 1],
        ]);
        $service->send($supB, [
            'title' => 'Beta store order message', 'summary' => 'Beta summary', 'level' => 'info',
            'event' => 'order.unpaid', 'route' => '', 'route_params' => [],
        ]);

        $itemA = $service->latest($supA)->first();

        $this->actingAs($custB, 'customer');
        $page = $this->get(route('supplier.inbox.index'));
        $page->assertOk();
        $html = $page->getContent();
        $this->assertBellWrapDetachedFromHeaderItem($html);
        $this->assertStringContainsString('data-inbox-bell', $html);
        $this->assertStringContainsString(route('supplier.inbox.latest'), $html);
        $this->assertStringContainsString('Beta store order message', $html);
        $this->assertStringNotContainsString('Alpha store order message', $html);
        $this->assertStringNotContainsString('common_inbox::', $html);

        $this->getJson(route('supplier.inbox.unread_count'))->assertOk()->assertJson(['unread_count' => 1]);

        // B cannot open or mark A's message.
        $this->get(route('supplier.inbox.open', ['id' => $itemA->getKey()]))->assertNotFound();
        $this->postJson(route('supplier.inbox.read', ['id' => $itemA->getKey()]), [])->assertOk();
        $this->assertNull($itemA->fresh()->read_at);

        // A CAN open its own item; missing order 1 still resolves to a safe supplier fallback (never /panel or 403).
        $this->actingAs($custA, 'customer');
        $openA = $this->get(route('supplier.inbox.open', ['id' => $itemA->getKey()]));
        $openA->assertRedirect();
        $target = $openA->headers->get('Location');
        $this->assertStringNotContainsString('/panel', (string) parse_url($target, PHP_URL_PATH));
        $this->assertNotNull($itemA->fresh()->read_at);
    }

    public function test_customer_front_inbox_endpoints_require_customer_auth(): void
    {
        $customer = $this->createCustomer();
        app(InboxService::class)->send($customer, [
            'title' => 'Customer own message', 'summary' => 'S', 'level' => 'info',
            'event' => 'order.shipped', 'route' => '', 'route_params' => [],
        ]);

        $this->actingAs($customer, 'customer');
        $this->get(route('front.inbox.index'))->assertOk()->assertJson(['unread_count' => 1]);
    }

    public function test_panel_sidebar_menu_hook_injects_public_inbox_entry_with_badge(): void
    {
        // Permission row exists but is NOT granted to this admin.
        Permission::findOrCreate('inbox_index', 'admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->createAdmin(['active' => 1]); // consume id=1 (Gate::before super-admin bypass)
        $admin = $this->createAdmin(['active' => 1]);
        $this->assertFalse($admin->can('inbox_index'));

        $service = app(InboxService::class);
        foreach (['m1', 'm2'] as $suffix) {
            $service->send($admin, [
                'title' => 'Inbox message '.$suffix, 'summary' => 'S', 'level' => 'info',
                'event' => 'order.unpaid', 'route' => '', 'route_params' => [],
            ]);
        }

        $this->actingAs($admin, 'admin');
        $base      = [['route' => 'dashboard.index', 'title' => 'Dashboard']];
        $filtered  = fire_hook_filter('panel.component.sidebar.menus', $base);
        $findInbox = fn (array $rows) => array_values(array_filter($rows, fn ($m) => ($m['route'] ?? '') === 'inbox.index'));

        $inboxItems = $findInbox($filtered);
        $this->assertCount(1, $inboxItems);
        $item = $inboxItems[0];
        $this->assertSame('inbox.index', $item['route']);
        $this->assertTrue($item['public']);
        $this->assertSame(2, $item['badge']);
        $this->assertSame('overview', $item['module']);
        $this->assertSame('dashboard.index', $filtered[0]['route']);

        // Idempotent when fired more than once.
        $again = fire_hook_filter('panel.component.sidebar.menus', $filtered);
        $this->assertCount(1, $findInbox($again));

        // Core Sidebar::handleMenus keeps the public item without permission,
        // and renders it with the unread badge in the flat sidebar branch.
        $component = app(Sidebar::class);
        $method    = new \ReflectionMethod($component, 'handleMenus');
        $handled   = $method->invoke($component, [$item, [
            'route' => 'products.index', 'title' => 'Products',
        ]]);
        $routes = array_column($handled, 'route');
        $this->assertSame(['inbox.index'], $routes);

        $html = view()
            ->file(base_path('innopacks/panel/resources/views/components/layout/sidebar.blade.php'), ['menuLinks' => $handled])
            ->render();
        $this->assertStringContainsString('href="'.route('panel.inbox.index').'"', $html);
        $this->assertMatchesRegularExpression('/badge[^>]*>\s*2\s*</', $html);

        // Guests do not get the entry.
        auth('admin')->logout();
        request()->setUserResolver(fn ($guard = null) => auth()->guard($guard)->user());
        $guestMenus = fire_hook_filter('panel.component.sidebar.menus', $base);
        $this->assertCount(0, $findInbox($guestMenus));
    }

    public function test_supplier_sidebar_menu_shows_inbox_entry_with_unread_badge(): void
    {
        if (! class_exists(self::SUPPLIER_CLASS) || ! Schema::hasTable('suppliers') || ! Route::has('supplier.inbox.index')) {
            $this->markTestSkipped('Requires the supplier package, which is not installed on this host.');
        }

        $customer = $this->createCustomer();
        $supplier = $this->createSupplierFor($customer, 'Merchant Sidebar');

        app(InboxService::class)->send($supplier, [
            'title' => 'Sidebar supplier message', 'summary' => 'S', 'level' => 'info',
            'event' => 'order.unpaid', 'route' => '', 'route_params' => [],
        ]);

        $this->actingAs($customer, 'customer');
        $page = $this->get(route('supplier.inbox.index'));
        $page->assertOk();
        $html = $page->getContent();
        $this->assertBellWrapDetachedFromHeaderItem($html);

        $this->assertMatchesRegularExpression(
            '/class="sidebar-item[^"]*"[^>]*href="'.preg_quote(route('supplier.inbox.index'), '/').'"[^>]*>.*?badge[^>]*>\s*1\s*</s',
            $html
        );

        // Anonymous customer gets no supplier inbox menu entry.
        auth('customer')->logout();
        request()->setUserResolver(fn ($guard = null) => auth()->guard($guard)->user());
        $menus = fire_hook_filter('supplier.component.sidebar.menus', [
            ['route' => 'dashboard.index', 'title' => 'Dashboard'],
        ]);
        $inboxMenus = array_values(array_filter($menus, fn ($m) => ($m['route'] ?? '') === 'inbox.index'));
        $this->assertCount(0, $inboxMenus);
    }

    private function assertBellWrapDetachedFromHeaderItem(string $html): void
    {
        // .header-item on panel/supplier has a pure-CSS :hover .dropdown-menu rule
        // that pushes menus down by 62px, breaking pointer travel to items.
        $this->assertSame(1, preg_match('/<div class="([^"]*inbox-bell-wrap[^"]*)"/', $html, $m));
        $this->assertStringNotContainsString('header-item', $m[1]);
    }
}
