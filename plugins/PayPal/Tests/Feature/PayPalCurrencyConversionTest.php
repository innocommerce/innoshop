<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PayPal\Tests\Feature;

use Database\Factories\CustomerFactory;
use Database\Factories\OrderFactory;
use InnoShop\Common\Models\Currency;
use InnoShop\Common\Models\Order;
use InnoShop\Common\Repositories\CurrencyRepo;
use PHPUnit\Framework\Attributes\Test;
use Plugin\PayPal\Services\PayPalService;
use Tests\TestCase;

/**
 * The order total is stored in the store's base currency; currency_code and
 * currency_value describe the currency the customer picked. Charging the raw
 * total under the order currency bills e.g. CNY 668 for an order the shop
 * displays as CNY 4,809.60.
 */
class PayPalCurrencyConversionTest extends TestCase
{
    #[Test]
    public function base_currency_orders_are_charged_as_is(): void
    {
        $order = $this->order(['total' => 668.00, 'currency_code' => 'USD', 'currency_value' => 1.0]);

        $amount = PayPalService::resolveOrderAmount($order);

        $this->assertSame('USD', $amount['currency']);
        $this->assertSame('668.00', $amount['value']);
    }

    #[Test]
    public function converted_orders_are_charged_in_the_customer_currency(): void
    {
        // 668 USD at 7.2 CNY per USD is 4,809.60 CNY.
        $order = $this->order(['total' => 668.00, 'currency_code' => 'CNY', 'currency_value' => 7.2]);

        $amount = PayPalService::resolveOrderAmount($order);

        $this->assertSame('CNY', $amount['currency']);
        $this->assertSame('4809.60', $amount['value']);
        $this->assertEqualsWithDelta(4809.60, $amount['float'], 0.001);
    }

    #[Test]
    public function the_charged_amount_differs_from_the_raw_total_for_converted_orders(): void
    {
        $order = $this->order(['total' => 668.00, 'currency_code' => 'CNY', 'currency_value' => 7.2]);

        $amount = PayPalService::resolveOrderAmount($order);

        // The bug this guards: the base-currency total was sent under the
        // order currency, charging a fraction of the displayed price.
        $this->assertNotEquals((string) round($order->total, 2), $amount['value']);
    }

    #[Test]
    public function zero_decimal_currencies_are_not_scaled(): void
    {
        // The test database only ships USD and CNY, so register a zero-decimal
        // currency to cover the JPY/KRW-style case.
        Currency::query()->create([
            'name'          => 'Yen',
            'code'          => 'jpy',
            'symbol_left'   => '¥',
            'symbol_right'  => '',
            'decimal_place' => 0,
            'value'         => 1,
            'active'        => 1,
        ]);
        // The enabled currency list is memoized in a static property.
        $rp = new \ReflectionProperty(CurrencyRepo::class, 'enabledCurrencies');
        $rp->setValue(null, null);

        $order = $this->order(['total' => 500.00, 'currency_code' => 'JPY', 'currency_value' => 1.0]);

        $amount = PayPalService::resolveOrderAmount($order);

        $this->assertSame('JPY', $amount['currency']);
        $this->assertSame('500', $amount['value']);
    }

    private function order(array $attributes): Order
    {
        $customer = CustomerFactory::new()->create();

        return OrderFactory::new()->forCustomer($customer)->create($attributes + [
            'status'              => 'unpaid',
            'billing_method_code' => 'pay_pal',
        ]);
    }
}
