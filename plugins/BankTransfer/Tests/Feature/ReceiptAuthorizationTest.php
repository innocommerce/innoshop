<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\BankTransfer\Tests\Feature;

use Database\Factories\CustomerFactory;
use Database\Factories\OrderFactory;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Models\Order;
use InnoShop\Common\Models\Order\Payment;
use InnoShop\Common\Services\StateMachineService;
use Plugin\BankTransfer\Controllers\ReceiptController;
use Tests\TestCase;

/**
 * Covers the unauthenticated receipt overwrite reported by the security
 * audit: upload() used to skip ownership checks whenever the caller was not
 * logged in, letting any anonymous request overwrite the payment receipt of
 * a registered customer's order.
 */
class ReceiptAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('upload');

        Config::set('auth.providers.customer', [
            'driver' => 'eloquent',
            'model'  => Customer::class,
        ]);

        Config::set('auth.guards.customer', [
            'driver'   => 'session',
            'provider' => 'customer',
        ]);
    }

    public function test_anonymous_request_cannot_overwrite_registered_customer_order(): void
    {
        $customer = CustomerFactory::new()->create();
        $order    = $this->order(['customer_id' => $customer->id]);

        $response = (new ReceiptController)->upload($this->uploadRequest($order), $order->number);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['success']);
        $this->assertSame(0, Payment::query()->where('order_id', $order->id)->count());
    }

    public function test_another_customer_cannot_upload_receipt_for_someone_elses_order(): void
    {
        $victim   = CustomerFactory::new()->create();
        $order    = $this->order(['customer_id' => $victim->id]);
        $attacker = CustomerFactory::new()->create();
        $this->actingAs($attacker, 'customer');

        $response = (new ReceiptController)->upload($this->uploadRequest($order), $order->number);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame(0, Payment::query()->where('order_id', $order->id)->count());
    }

    public function test_guest_order_without_session_or_token_is_rejected(): void
    {
        $order = $this->order(['customer_id' => 0]);

        $response = (new ReceiptController)->upload($this->uploadRequest($order), $order->number);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame(0, Payment::query()->where('order_id', $order->id)->count());
    }

    public function test_guest_order_with_session_whitelist_is_allowed(): void
    {
        $order = $this->order(['customer_id' => 0]);

        $request  = $this->uploadRequest($order, [$order->number]);
        $response = (new ReceiptController)->upload($request, $order->number);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertNotEmpty($payment->certificate);
    }

    public function test_guest_order_with_valid_payment_token_is_allowed(): void
    {
        $order = $this->order(['customer_id' => 0]);

        $response = (new ReceiptController)->upload(
            $this->uploadRequest($order, null, ['token' => $order->payment_token]),
            $order->number
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);
    }

    public function test_owner_can_upload_receipt_for_own_order(): void
    {
        $owner = CustomerFactory::new()->create();
        $order = $this->order(['customer_id' => $owner->id]);
        $this->actingAs($owner, 'customer');

        $response = (new ReceiptController)->upload($this->uploadRequest($order), $order->number);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);
        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->count());
    }

    private function order(array $attributes = []): Order
    {
        return OrderFactory::new()->create($attributes + [
            'total'               => 20.00,
            'currency_code'       => 'USD',
            'currency_value'      => 1.0,
            'status'              => StateMachineService::UNPAID,
            'billing_method_code' => 'bank_transfer',
        ]);
    }

    private function uploadRequest(Order $order, ?array $guestOrderNumbers = null, array $params = []): Request
    {
        $file    = UploadedFile::fake()->image('receipt.jpg');
        $request = Request::create(
            '/api/orders/'.$order->number.'/receipt',
            'POST',
            $params,
            [],
            ['receipt' => $file]
        );

        if ($guestOrderNumbers !== null) {
            $session = app('session')->driver();
            $session->put('guest_payment_order_numbers', $guestOrderNumbers);
            $request->setLaravelSession($session);
        }

        return $request;
    }
}
