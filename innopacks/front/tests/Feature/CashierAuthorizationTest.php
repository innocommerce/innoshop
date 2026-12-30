<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Models\Order;
use Tests\TestCase;

/**
 * Cashier page (/orders/{number}/pay) must enforce the same three-layer rule
 * as PayPalController / PaymentController:
 *   1. logged-in owning customer
 *   2. session whitelist `guest_payment_order_numbers`
 *   3. URL ?token= matching `payment_token`
 *
 * Previously guest orders (customer_id=0) rendered the cashier to anyone with
 * the order number, and catch(Exception) turned 403/404 into HTTP 200 plain text.
 */
class CashierAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('auth.providers.customer', [
            'driver' => 'eloquent',
            'model'  => Customer::class,
        ]);
        Config::set('auth.guards.customer', [
            'driver'   => 'session',
            'provider' => 'customer',
        ]);

        $stubDir = sys_get_temp_dir().'/innoshop_cashier_test_views_'.uniqid();
        @mkdir($stubDir.'/layouts', 0755, true);
        file_put_contents($stubDir.'/layouts/app.blade.php', "@yield('content')");
        View::getFinder()->prependLocation($stubDir);
        View::getFinder()->flush();
    }

    public function test_guest_order_cashier_rejects_anonymous_without_whitelist_or_token(): void
    {
        $order = $this->createOrder(null, 'ORD-CASHIER-GUEST-OPEN');

        $this->withSession(['guest_payment_order_numbers' => []])
            ->get($this->cashierUrl($order->number))
            ->assertForbidden();
    }

    public function test_guest_order_cashier_rejects_wrong_token(): void
    {
        $order = $this->createOrder(null, 'ORD-CASHIER-GUEST-BADTOKEN');

        $this->withSession(['guest_payment_order_numbers' => []])
            ->get($this->cashierUrl($order->number, ['token' => 'wrong-token']))
            ->assertForbidden();
    }

    public function test_guest_order_cashier_allows_session_whitelist(): void
    {
        $order = $this->createOrder(null, 'ORD-CASHIER-GUEST-SESSION');

        $this->withSession(['guest_payment_order_numbers' => [$order->number]])
            ->get($this->cashierUrl($order->number))
            ->assertOk()
            ->assertSee($order->number);
    }

    public function test_guest_order_cashier_allows_valid_url_token(): void
    {
        $order = $this->createOrder(null, 'ORD-CASHIER-GUEST-TOKEN');

        $this->withSession(['guest_payment_order_numbers' => []])
            ->get($this->cashierUrl($order->number, ['token' => $order->payment_token]))
            ->assertOk()
            ->assertSee($order->number);
    }

    public function test_logged_in_owner_allowed_and_other_customer_rejected_on_guest_order(): void
    {
        $order = $this->createOrder(null, 'ORD-CASHIER-GUEST-OTHER');

        $this->actingAs($this->createCustomer('other@example.com'), 'customer');
        $this->withSession(['guest_payment_order_numbers' => []])
            ->get($this->cashierUrl($order->number))
            ->assertForbidden();
    }

    public function test_nonexistent_order_returns_404_not_200_text(): void
    {
        $this->get($this->cashierUrl('ORD-DOES-NOT-EXIST'))->assertNotFound();
    }

    public function test_owner_and_non_owner_on_customer_order(): void
    {
        $owner = $this->createCustomer('owner-cashier@example.com');
        $order = $this->createOrder($owner, 'ORD-CASHIER-OWNER');

        $this->actingAs($owner, 'customer')
            ->get($this->cashierUrl($order->number))
            ->assertOk()
            ->assertSee($order->number);

        $this->actingAs($this->createCustomer('intruder@example.com'), 'customer')
            ->get($this->cashierUrl($order->number))
            ->assertForbidden();
    }

    private function cashierUrl(string $number, array $query = []): string
    {
        foreach (Route::getRoutes()->get('GET') as $route) {
            $name = $route->getName() ?? '';
            if (str_ends_with($name, 'front.orders.pay')) {
                $uri = str_replace('{number}', $number, $route->uri());

                return '/'.ltrim($uri, '/').($query ? '?'.http_build_query($query) : '');
            }
        }

        return '/orders/'.$number.'/pay'.($query ? '?'.http_build_query($query) : '');
    }

    private function createCustomer(string $email): Customer
    {
        $customer           = new Customer;
        $customer->name     = explode('@', $email)[0];
        $customer->email    = $email;
        $customer->password = Hash::make('password');
        $customer->active   = true;
        $customer->save();

        return $customer;
    }

    private function createOrder(?Customer $customer, string $number): Order
    {
        return Order::query()->create([
            'customer_id'            => $customer?->id ?? 0,
            'customer_group_id'      => 1,
            'number'                 => $number,
            'currency_code'          => 'USD',
            'currency_value'         => 1.0,
            'total'                  => 12.5,
            'status'                 => 'unpaid',
            'shipping_address_id'    => 0,
            'billing_address_id'     => 0,
            'customer_name'          => $customer?->name ?? 'Guest',
            'email'                  => $customer?->email ?? 'guest@example.com',
            'calling_code'           => '1',
            'telephone'              => '1234567890',
            'locale'                 => 'en',
            'ip'                     => '127.0.0.1',
            'user_agent'             => 'Test Agent',
            'shipping_method_code'   => 'flat',
            'shipping_method_name'   => 'Flat Rate',
            'billing_method_code'    => 'cod',
            'billing_method_name'    => 'Cash On Delivery',
            'shipping_customer_name' => $customer?->name ?? 'Guest',
            'shipping_calling_code'  => '1',
            'shipping_telephone'     => '1234567890',
            'shipping_country'       => 'US',
            'shipping_country_id'    => 1,
            'shipping_state_id'      => 1,
            'shipping_state'         => 'NY',
            'shipping_city'          => 'NY',
            'shipping_address_1'     => '1 St',
            'shipping_address_2'     => '',
            'shipping_zipcode'       => '10001',
            'billing_customer_name'  => $customer?->name ?? 'Guest',
            'billing_calling_code'   => '1',
            'billing_telephone'      => '1234567890',
            'billing_country'        => 'US',
            'billing_country_id'     => 1,
            'billing_state_id'       => 1,
            'billing_state'          => 'NY',
            'billing_city'           => 'NY',
            'billing_address_1'      => '1 St',
            'billing_address_2'      => '',
            'billing_zipcode'        => '10001',
        ]);
    }
}
