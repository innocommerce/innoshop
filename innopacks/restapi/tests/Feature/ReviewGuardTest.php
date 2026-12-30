<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Restapi\Tests\Feature;

use Database\Factories\ProductFactory;
use Illuminate\Cache\RateLimiter;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Models\Order;
use InnoShop\Common\Models\Order\Item;
use InnoShop\Front\FrontServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Covers the review-system abuse advisory: arbitrary rating values, reviews
 * attached to other customers' order items, and unbounded posting are all
 * rejected now.
 */
class ReviewGuardTest extends TestCase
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

        // Front API routes are only loaded when the app reports installed,
        // which never happens in the test environment — register by hand.
        Route::prefix('api')
            ->middleware([SubstituteBindings::class])
            ->name('api.')
            ->group(function () {
                require __DIR__.'/../../routes/front-api.php';
            });

        $this->refreshRateLimiters();
    }

    /**
     * Rate limiter counters persist in the boot-time file store, which the
     * per-worker cache isolation never touches — re-bind the limiter onto a
     * per-process array store and re-register the named limiters so throttle
     * middleware behaves deterministically inside this class.
     */
    private function refreshRateLimiters(): void
    {
        config(['cache.default' => 'array', 'cache.limiter' => 'array']);
        \Illuminate\Support\Facades\RateLimiter::clearResolvedInstance();
        $this->app->forgetInstance(RateLimiter::class);
        $provider = new FrontServiceProvider($this->app);
        \Closure::bind(fn () => $this->configureRateLimiting(), $provider, $provider)();
    }

    #[Test]
    public function out_of_range_rating_is_rejected(): void
    {
        $customer = $this->createCustomer('reviewer@example.com');

        $response = $this->withCustomerToken($customer)->postJson('/api/reviews', [
            'product_id' => 1,
            'rating'     => 999,
            'content'    => 'inflated',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function zero_rating_is_rejected(): void
    {
        $customer = $this->createCustomer('zero-rating@example.com');

        $response = $this->withCustomerToken($customer)->postJson('/api/reviews', [
            'product_id' => 1,
            'rating'     => 0,
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function another_customers_order_item_is_rejected(): void
    {
        $victim    = $this->createCustomer('victim@example.com');
        $orderItem = $this->createOrderItem($this->createOrder($victim, 'ORD-VICTIM01'), 1);

        $attacker = $this->createCustomer('attacker@example.com');

        $response = $this->withCustomerToken($attacker)->postJson('/api/reviews', [
            'order_item_id' => $orderItem->id,
            'product_id'    => 1,
            'rating'        => 1,
            'content'       => 'spam',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('reviews', 0);
    }

    #[Test]
    public function own_order_item_review_is_accepted_with_valid_rating(): void
    {
        $customer = $this->createCustomer('owner@example.com');
        $order    = $this->createOrder($customer, 'ORD-OWNER01');
        $item     = $this->createOrderItem($order, 7);

        $response = $this->withCustomerToken($customer)->postJson('/api/reviews', [
            'order_item_id' => $item->id,
            'rating'        => 5,
            'content'       => 'great',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('reviews', [
            'customer_id'   => $customer->id,
            'order_item_id' => $item->id,
            'rating'        => 5,
            'product_id'    => 7,
        ]);
    }

    #[Test]
    public function product_only_review_with_valid_rating_is_accepted(): void
    {
        $customer = $this->createCustomer('pure@example.com');
        $product  = ProductFactory::new()->create();

        $response = $this->withCustomerToken($customer)->postJson('/api/reviews', [
            'product_id' => $product->id,
            'rating'     => 4,
            'content'    => 'nice',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('reviews', [
            'customer_id' => $customer->id,
            'product_id'  => $product->id,
            'rating'      => 4,
        ]);
    }

    private function withCustomerToken(Customer $customer): static
    {
        $token = $customer->createToken('customer-token')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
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

    private function createOrder(Customer $customer, string $number): Order
    {
        return Order::query()->create([
            'customer_id'            => $customer->id,
            'customer_group_id'      => 1,
            'number'                 => $number,
            'currency_code'          => 'USD',
            'currency_value'         => 1.0,
            'total'                  => 10.00,
            'status'                 => 'completed',
            'customer_name'          => $customer->name,
            'email'                  => $customer->email,
            'calling_code'           => '1',
            'telephone'              => '1234567890',
            'locale'                 => 'en',
            'ip'                     => '127.0.0.1',
            'user_agent'             => 'Test Agent',
            'shipping_method_code'   => 'flat',
            'shipping_method_name'   => 'Flat Rate',
            'billing_method_code'    => 'cod',
            'billing_method_name'    => 'Cash On Delivery',
            'shipping_address_id'    => 0,
            'billing_address_id'     => 0,
            'shipping_customer_name' => $customer->name,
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
            'billing_customer_name'  => $customer->name,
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

    private function createOrderItem(Order $order, int $productId): Item
    {
        return Item::query()->create([
            'order_id'      => $order->id,
            'product_id'    => $productId,
            'order_number'  => $order->number,
            'product_sku'   => 'SKU-1',
            'variant_label' => '',
            'name'          => 'Test Product',
            'image'         => '',
            'quantity'      => 1,
            'price'         => 10.00,
        ]);
    }
}
