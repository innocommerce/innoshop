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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InnoShop\Common\Models\Admin;
use InnoShop\Common\Models\Order;
use InnoShop\Common\Notifications\InboxNotification;
use InnoShop\Common\Services\Inbox\DefaultInboxRules;
use InnoShop\Common\Services\Inbox\InboxService;
use InnoShop\Common\Services\StateMachineService;
use InnoShop\Common\Tests\TestCase;
use InnoShop\Panel\Repositories\RouteRepo;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Traits\CreatesAdmin;
use Tests\Traits\CreatesCustomer;

class DefaultInboxRulesTest extends TestCase
{
    use CreatesAdmin, CreatesCustomer;

    private const SUPPLIER_CLASS = 'InnoShop\\Supplier\\Models\\Supplier';

    private const INQUIRY_CLASS = 'InnoShop\\Supplier\\Models\\ProductInquiry';

    private const MESSAGE_CLASS = 'InnoShop\\Supplier\\Models\\InquiryMessage';

    protected function setUp(): void
    {
        parent::setUp();

        // `notify` may be installed in the full scselects suite: clear any persisted
        // matrix so defaults (aligned with common) govern, except in explicit
        // pure-CE simulation tests that remove the filter listeners.
        config()->offsetUnset('inno.system.notify_settings');

        Permission::findOrCreate('orders_index', 'admin');
        Permission::findOrCreate('inquiries_index', 'admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function makeSupplier(?int $customerId = null): mixed
    {
        $customer = $customerId ?: $this->createCustomer()->getKey();
        $class    = self::SUPPLIER_CLASS;

        return $class::query()->create([
            'customer_id'       => $customer,
            'type'              => 'company',
            'name'              => 'Supplier '.uniqid(),
            'contact'           => 'Contact',
            'calling_code'      => 86,
            'telephone'         => '13800138000',
            'withdrawal_type'   => 'bank',
            'withdrawal_number' => '6222000000001',
            'status'            => 'approved',
        ]);
    }

    private function requireSupplierPackage(): void
    {
        if (! class_exists(self::SUPPLIER_CLASS) || ! Schema::hasTable('suppliers') || ! Schema::hasColumn('orders', 'supplier_id')) {
            $this->markTestSkipped('Requires the supplier package, which is not installed on this host.');
        }
    }

    private function makeOrder(array $attrs = []): Order
    {
        $customer = $this->createCustomer();
        $merged   = array_merge([
            'customer_id'          => $customer->id,
            'customer_name'        => $customer->name,
            'email'                => $customer->email,
            'supplier_id'          => null,
            'shipping_method_code' => 'flat_rate',
        ], $attrs);

        if (! Schema::hasColumn('orders', 'supplier_id')) {
            unset($merged['supplier_id']);
        }

        return OrderFactory::new()->create($merged);
    }

    private function fireOrderStatus(Order $order, string $status): void
    {
        fire_hook_action('service.state_machine.change_status.after', [
            'order'   => $order,
            'status'  => $status,
            'comment' => '',
            'notify'  => false,
        ]);
    }

    private function clearNotifyBridgeFilters(): void
    {
        // Simulate pure CE where `notify` is not installed: no listeners on `inbox.rule.*`.
        foreach (DefaultInboxRules::bridgedEventKeys() as $key) {
            app('eventy')->getFilter()->removeAll('inbox.rule.'.$key);
        }
    }

    public function test_common_defaults_work_even_with_no_filter_listener_pure_ce(): void
    {
        $this->requireSupplierPackage();
        $this->clearNotifyBridgeFilters();

        $admin = Admin::query()->forceCreate([
            'name' => 'Super', 'email' => 'super-ce@example.test', 'password' => bcrypt('x'), 'active' => 1, 'id' => 1,
        ]);
        $supplierCust = $this->createCustomer();
        $supplier     = $this->makeSupplier($supplierCust->id);
        $buyer        = $this->createCustomer();

        // Order created in `created` status: no inbox row yet.
        $order   = $this->makeOrder(['supplier_id' => $supplier->id, 'customer_id' => $buyer->id, 'status' => 'created']);
        $service = app(InboxService::class);
        $this->assertSame(0, $service->unreadCount($admin));
        $this->assertSame(0, $service->unreadCount($supplier));

        // Entering `unpaid` once sends one message to merchant + super admin, none to buyer.
        $this->fireOrderStatus($order, 'unpaid');
        $this->assertSame(1, $service->unreadCount($admin));
        $this->assertSame(1, $service->unreadCount($supplier));
        $this->assertSame(0, $service->unreadCount($buyer));

        // Unmapped status (`created`) sends nothing.
        $this->fireOrderStatus($order, 'created');
        $this->assertSame(1, $service->unreadCount($admin));

        // Customer-facing events default OFF (P1 anti ghost unread).
        $this->fireOrderStatus($order, 'shipped');
        $this->fireOrderStatus($order, 'completed');
        $this->assertSame(0, $service->unreadCount($buyer));

        // Verify payload event key and clean structure.
        $latest = $service->latest($admin, 5)->first();
        $this->assertSame('order.unpaid', $latest->data['event']);
    }

    public function test_paid_without_shipping_method_skips_merchant_but_not_admin(): void
    {
        $this->requireSupplierPackage();
        $this->clearNotifyBridgeFilters();

        $admin    = Admin::query()->forceCreate(['name' => 'S', 'email' => 's@example.test', 'password' => bcrypt('x'), 'active' => 1, 'id' => 1]);
        $supplier = $this->makeSupplier();
        $service  = app(InboxService::class);

        $digitalOrder = $this->makeOrder(['supplier_id' => $supplier->id, 'shipping_method_code' => '']);
        $this->fireOrderStatus($digitalOrder, 'paid');
        $this->assertSame(0, $service->unreadCount($supplier), 'No-shipping orders must not tell merchant to ship');
        $this->assertSame(1, $service->unreadCount($admin));

        $physicalOrder = $this->makeOrder(['supplier_id' => $supplier->id, 'shipping_method_code' => 'express']);
        $this->fireOrderStatus($physicalOrder, 'paid');
        $this->assertSame(1, $service->unreadCount($supplier));
        $this->assertSame(2, $service->unreadCount($admin));
    }

    public function test_cancelled_and_refunded_orders_notify_owner_supplier_and_admins(): void
    {
        $this->requireSupplierPackage();
        $this->clearNotifyBridgeFilters();

        $admin    = Admin::query()->forceCreate(['name' => 'S', 'email' => 's-cancel@example.test', 'password' => bcrypt('x'), 'active' => 1, 'id' => 1]);
        $supplier = $this->makeSupplier();
        $service  = app(InboxService::class);

        $order = $this->makeOrder(['supplier_id' => $supplier->id]);
        $this->fireOrderStatus($order, 'cancelled');

        $this->assertSame(1, $service->unreadCount($supplier), 'Merchant must be told the order was cancelled');
        $this->assertSame(1, $service->unreadCount($admin));
        $this->assertSame('order.cancelled', $service->latest($supplier, 1)->first()->data['event']);

        $this->fireOrderStatus($order, 'refunded');
        $this->assertSame(2, $service->unreadCount($supplier));
        $this->assertSame(2, $service->unreadCount($admin));
        $events = $service->latest($supplier, 5)->pluck('data')->pluck('event')->all();
        $this->assertContains('order.cancelled', $events);
        $this->assertContains('order.refunded', $events);
    }

    public function test_order_supplier_null_and_missing_routes_never_throw(): void
    {
        $this->clearNotifyBridgeFilters();

        $admin = Admin::query()->forceCreate(['name' => 'S', 'email' => 's2@example.test', 'password' => bcrypt('x'), 'active' => 1, 'id' => 1]);
        $order = $this->makeOrder(['supplier_id' => null]);

        $this->fireOrderStatus($order, 'unpaid');
        $this->assertSame(1, app(InboxService::class)->unreadCount($admin));

        // CE without `inquiries.*` routes simulated by unregistered route name resolution.
        $url = app(InboxService::class)->urlFor(['route' => 'nonexistent.inquiry', 'biz' => ['type' => 'inquiry', 'id' => 99]], 'panel');
        $this->assertStringStartsWith('http', $url);
    }

    public function test_inquiry_submitted_hook_and_message_eloquent_events(): void
    {
        $this->requireSupplierPackage();
        $this->clearNotifyBridgeFilters();

        $admin        = Admin::query()->forceCreate(['name' => 'S', 'email' => 's3@example.test', 'password' => bcrypt('x'), 'active' => 1, 'id' => 1]);
        $merchantCust = $this->createCustomer();
        $supplier     = $this->makeSupplier($merchantCust->id);
        $buyer        = $this->createCustomer();
        $service      = app(InboxService::class);

        $inquiryClass = self::INQUIRY_CLASS;
        $inquiry      = $inquiryClass::query()->create([
            'product_id'  => null,
            'supplier_id' => $supplier->id,
            'customer_id' => $buyer->id,
            'name'        => 'Buyer',
            'email'       => $buyer->email,
            'quantity'    => 100,
            'unit'        => 'pcs',
            'message'     => 'Need a quotation for 100 units',
        ]);

        // Creating ProductInquiry alone must NOT write inbox (only the submitted hook does).
        $this->assertSame(0, $service->unreadCount($admin));

        fire_hook_action('supplier.product.inquiry.submitted', $inquiry);
        $this->assertSame(1, $service->unreadCount($admin));
        $this->assertSame(1, $service->unreadCount($supplier));

        // #89 buyer follow-up via InquiryMessage created event (sender_type=customer).
        $messageClass = self::MESSAGE_CLASS;
        $messageClass::query()->create([
            'inquiry_id'  => $inquiry->id,
            'sender_type' => 'customer',
            'sender_id'   => $buyer->id,
            'message'     => 'Can you lower MOQ to 50?',
        ]);

        $this->assertSame(2, $service->unreadCount($admin));
        $this->assertSame(2, $service->unreadCount($supplier));
        $events = $service->latest($supplier, 2)->pluck('data')->pluck('event')->all();
        $this->assertContains('inquiry.buyer_replied', $events);

        // Merchant/admin reply defaults OFF for customer inbox (existing front bell + email cover it).
        $messageClass::query()->create([
            'inquiry_id'  => $inquiry->id,
            'sender_type' => 'supplier',
            'sender_id'   => $merchantCust->id,
            'message'     => 'Yes we can.',
        ]);
        $this->assertSame(0, $service->unreadCount($buyer));
    }

    public function test_inbox_rule_filter_can_override_recipients_payload_or_disable(): void
    {
        $this->clearNotifyBridgeFilters();

        $admin   = Admin::query()->forceCreate(['name' => 'S', 'email' => 's4@example.test', 'password' => bcrypt('x'), 'active' => 1, 'id' => 1]);
        $service = app(InboxService::class);

        // Replace recipients from context + verify $rule['context'] arrives through 2-arg filter.
        listen_hook_filter('inbox.rule.order.cancelled', static function ($rule) {
            $ok                         = isset($rule['context']['order']) && $rule['context']['order'] instanceof Order;
            $rule['payload']['summary'] = $ok ? 'ctx-ok' : 'ctx-missing';

            return $rule;
        }, 10);

        $order = $this->makeOrder();
        $this->fireOrderStatus($order, 'cancelled');
        $item = $service->latest($admin, 1)->first();
        $this->assertSame('ctx-ok', $item->data['summary']);

        // Disable via filter.
        listen_hook_filter('inbox.rule.order.refunded', static fn ($rule) => ['enabled' => false], 5);
        $this->fireOrderStatus($order, 'refunded');
        $this->assertSame(1, $service->unreadCount($admin));
    }

    public function test_real_state_machine_transition_delivers_after_commit_once(): void
    {
        $this->requireSupplierPackage();
        $this->clearNotifyBridgeFilters();

        $supplier = $this->makeSupplier();
        $order    = $this->makeOrder(['supplier_id' => $supplier->id, 'status' => 'unpaid', 'shipping_method_code' => 'flat_rate']);

        StateMachineService::getInstance($order)->changeStatus('paid', 'test', false);

        $service = app(InboxService::class);
        $this->assertSame(1, $service->unreadCount($supplier));
        $this->assertSame('order.paid', $service->latest($supplier, 1)->first()->data['event']);
    }

    public function test_ce_without_supplier_package_order_rules_work_and_inquiry_rules_skip_silently(): void
    {
        $this->clearNotifyBridgeFilters();

        $admin   = Admin::query()->forceCreate(['name' => 'S', 'email' => 's-nosup@example.test', 'password' => bcrypt('x'), 'active' => 1, 'id' => 1]);
        $order   = $this->makeOrder(['supplier_id' => 99999, 'shipping_method_code' => 'express']);
        $service = app(InboxService::class);

        $rules = new class extends DefaultInboxRules
        {
            protected function supplierAvailable(): bool
            {
                return false;
            }
        };

        // Order default notifications still deliver to panel_admins; owner_supplier resolves empty safely.
        $rules->handleOrderStatus(['order' => $order, 'status' => 'paid']);
        $this->assertSame(1, $service->unreadCount($admin));
        $this->assertTrue($rules->resolveAudience('owner_supplier', 'order.paid', ['order' => $order])->isEmpty());

        // Inquiry handlers silently skip without supplier package: zero extra messages, zero exceptions.
        $inquiry              = new \stdClass;
        $inquiry->id          = 12345;
        $inquiry->supplier_id = 99999;
        $inquiry->name        = 'No Supplier Buyer';
        $rules->handleInquiryCreated($inquiry);
        $rules->handleInquiryMessage((object) ['sender_type' => 'customer', 'inquiry_id' => 12345, 'message' => 'hello']);

        $this->assertSame(1, $service->unreadCount($admin));
        $this->assertSame(1, DB::table('notifications')->where('type', InboxNotification::class)->count());
    }

    public function test_inbox_route_permission_labels_have_common_translations(): void
    {
        $groups      = app(RouteRepo::class)->getPanelPermissions();
        $commonGroup = collect($groups)->firstWhere('module', 'Common');
        $this->assertNotNull($commonGroup);

        $inboxPerms = collect($commonGroup['permissions'])->filter(fn ($p) => str_starts_with($p['route_slug'], 'inbox_'));
        $this->assertCount(6, $inboxPerms);
        foreach ($inboxPerms as $perm) {
            $this->assertStringNotContainsString('::route.', $perm['label']);
        }
    }

    public function test_common_inbox_code_has_no_notify_or_supplier_use_statements(): void
    {
        $base  = dirname(__DIR__, 2);
        $paths = array_merge(
            glob($base.'/src/Services/Inbox/*.php') ?: [],
            [
                $base.'/src/Notifications/InboxNotification.php',
                $base.'/src/Http/Controllers/InboxController.php',
                $base.'/routes/inbox.php',
            ]
        );

        $this->assertNotEmpty($paths);
        foreach ($paths as $path) {
            $code = file_get_contents($path);
            $this->assertStringNotContainsString('InnoShop\\Notify', $code, "Forbidden notify reference in $path");
            $this->assertStringNotContainsString('use InnoShop\\Supplier', $code, "Forbidden supplier import in $path");
        }
    }
}
