<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Notifications\InboxNotification;
use InnoShop\Common\Services\Inbox\InboxService;
use InnoShop\Common\Tests\TestCase;
use Tests\Traits\CreatesAdmin;
use Tests\Traits\CreatesCustomer;

class InboxServiceTest extends TestCase
{
    use CreatesAdmin, CreatesCustomer;

    private const SUPPLIER_CLASS = 'InnoShop\\Supplier\\Models\\Supplier';

    private function requireSupplierPackage(): void
    {
        if (! class_exists(self::SUPPLIER_CLASS) || ! Schema::hasTable('suppliers')) {
            $this->markTestSkipped('Requires the supplier package, which is not installed on this host.');
        }
    }

    private function createSupplierFor(Customer $customer, string $name = 'Test Supplier'): mixed
    {
        $class = self::SUPPLIER_CLASS;

        return $class::query()->create([
            'customer_id'       => $customer->getKey(),
            'type'              => 'company',
            'name'              => $name,
            'contact'           => 'Contact Person',
            'calling_code'      => 86,
            'telephone'         => '13800138000',
            'withdrawal_type'   => 'bank',
            'withdrawal_number' => '6222000000001',
            'status'            => 'approved',
        ]);
    }

    private function payload(string $title, array $extra = []): array
    {
        return array_merge([
            'title'        => $title,
            'summary'      => 'Summary for '.$title,
            'level'        => 'info',
            'event'        => 'order.paid',
            'biz'          => ['type' => 'order', 'id' => 12],
            'route'        => 'orders.show',
            'route_params' => ['order' => 12],
        ], $extra);
    }

    public function test_three_portal_recipients_store_and_count_independently(): void
    {
        $this->requireSupplierPackage();

        $admin    = $this->createAdmin();
        $custA    = $this->createCustomer();
        $supplier = $this->createSupplierFor($custA);
        $custB    = $this->createCustomer();

        $service = app(InboxService::class);
        $service->send([$admin, $supplier, $custB], $this->payload('For staff and customer'));
        $service->send($supplier, $this->payload('Only merchant notice'));

        $this->assertSame(1, $service->unreadCount($admin));
        $this->assertSame(2, $service->unreadCount($supplier));
        $this->assertSame(1, $service->unreadCount($custB));
        $this->assertSame(0, $service->unreadCount($custA));

        // Deduplication of the same notifiable passed twice in one batch.
        $service->send([$admin, $admin], $this->payload('Dedup check'));
        $this->assertSame(2, $service->unreadCount($admin));
    }

    public function test_cross_recipient_and_cross_type_protection(): void
    {
        $this->requireSupplierPackage();

        $supplierA = $this->createSupplierFor($this->createCustomer(), 'Merchant A');
        $supplierB = $this->createSupplierFor($this->createCustomer(), 'Merchant B');
        $service   = app(InboxService::class);

        $service->send($supplierA, $this->payload('Only A'));
        $itemA = $service->latest($supplierA)->firstOrFail();

        // B cannot mark A's message read.
        $service->markRead($supplierB, (string) $itemA->getKey());
        $this->assertNull($itemA->fresh()->read_at);
        $this->assertNull($service->findOwned($supplierB, (string) $itemA->getKey()));

        // Legacy notification row on the same recipient is ignored and never marked read by inbox.
        $customer = $this->createCustomer();
        $legacyId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id'              => $legacyId,
            'type'            => 'InnoShop\\Common\\Notifications\\RegistrationNotification',
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id'   => $customer->getKey(),
            'data'            => json_encode(['legacy' => true]),
            'read_at'         => null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $service->send($customer, $this->payload('Customer inbox item'));
        $this->assertSame(1, $service->unreadCount($customer));
        $this->assertCount(1, $service->latest($customer));
        $this->assertSame(1, $service->paginate($customer)->total());

        $service->markAllRead($customer);
        $this->assertSame(0, $service->unreadCount($customer));
        $legacyRow = DB::table('notifications')->where('id', $legacyId)->first();
        $this->assertNotNull($legacyRow);
        $this->assertNull($legacyRow->read_at);
    }

    public function test_rolled_back_transaction_sends_no_inbox_and_commit_sends_once(): void
    {
        $admin   = $this->createAdmin();
        $service = app(InboxService::class);

        DB::beginTransaction();
        $service->send($admin, $this->payload('Rolled back'));
        $this->assertSame(0, $service->unreadCount($admin));
        DB::rollBack();

        $this->assertSame(0, $service->unreadCount($admin));

        DB::beginTransaction();
        $service->send($admin, $this->payload('Committed'));
        $this->assertSame(0, $service->unreadCount($admin));
        DB::commit();

        $this->assertSame(1, $service->unreadCount($admin));
        $this->assertInstanceOf(InboxNotification::class, new InboxNotification($this->payload('X')));
    }

    public function test_url_for_builds_portal_specific_urls_and_safe_fallbacks(): void
    {
        $service = app(InboxService::class);

        $orderData = $this->payload('Order');
        $panelUrl  = $service->urlFor($orderData, 'panel');
        $supUrl    = $service->urlFor($orderData, 'supplier');
        $frontUrl  = $service->urlFor($orderData, 'front');

        $this->assertStringContainsString('/orders/12', $panelUrl);
        $this->assertStringNotContainsString('/supplier/orders/', $panelUrl);
        if (Route::has('supplier.orders.show')) {
            $this->assertStringContainsString('/supplier/orders/12', $supUrl);
        } else {
            $this->assertSame(url('supplier'), $supUrl);
        }
        $this->assertStringNotContainsString('/panel/', $supUrl);
        $this->assertStringStartsWith('http', $frontUrl);

        $inquiryData = ['route' => 'inquiries.show', 'route_params' => ['id' => 7], 'biz' => ['type' => 'inquiry', 'id' => 7]];
        if (Route::has('panel.inquiries.show') || Route::has('panel.inquiries.index')) {
            $this->assertStringContainsString('7', $service->urlFor($inquiryData, 'panel'));
        } else {
            $this->assertStringStartsWith('http', $service->urlFor($inquiryData, 'panel'));
        }
        if (Route::has('supplier.inquiries.show') || Route::has('supplier.inquiries.index')) {
            $this->assertStringContainsString('7', $service->urlFor($inquiryData, 'supplier'));
        } else {
            $this->assertSame(url('supplier'), $service->urlFor($inquiryData, 'supplier'));
        }

        // Unknown logical route and external host fallback never produce an external redirect.
        $fallback = $service->urlFor(['route' => 'totally.missing.route', 'route_params' => []], 'panel');
        $this->assertStringStartsWith('http', $fallback);
        $this->assertStringStartsWith(url('/'), $service->urlFor(['route' => 'missing', 'route_params' => []], 'front'));
    }
}
