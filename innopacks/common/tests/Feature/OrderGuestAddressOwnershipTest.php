<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature;

use Database\Factories\AddressFactory;
use Database\Factories\CustomerFactory;
use InnoShop\Common\Models\Address;
use InnoShop\Common\Models\Country;
use InnoShop\Common\Models\State;
use InnoShop\Common\Repositories\OrderRepo;
use InnoShop\Common\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Covers two advisories:
 *  - Guest checkout address IDOR: the "session changed" fallback used to
 *    resolve ANY guest address by sequential ID with no ownership binding.
 *  - Predictable order numbers: date + rand(10000,99999) was the only
 *    credential on guest-facing order URLs.
 */
class OrderGuestAddressOwnershipTest extends TestCase
{
    /**
     * country_id / state_id are NOT NULL; the TestCase seeds both tables.
     */
    private function addressDefaults(): array
    {
        $country = Country::query()->firstOrFail();
        $state   = State::query()->where('country_id', $country->id)->firstOrFail();

        return [
            'guest_id'   => '',
            'address_2'  => '',
            'country_id' => $country->id,
            'state_id'   => $state->id,
        ];
    }

    /**
     * Create an address; explicit attributes win over the defaults.
     */
    private function createAddress(array $attributes = []): Address
    {
        return AddressFactory::new()->create(array_merge($this->addressDefaults(), $attributes));
    }

    #[Test]
    public function order_creation_does_not_leak_other_guests_addresses(): void
    {
        $victimAddress = $this->createAddress([
            'customer_id' => 0,
            'guest_id'    => 'victim-session-id',
            'name'        => 'Victim Name',
            'phone'       => '13800001111',
            'address_1'   => '1 Secret Street',
        ]);

        $attackerGuestId = 'attacker-session-id';

        $order = OrderRepo::getInstance()->create([
            'shipping_address_id' => $victimAddress->id,
            'billing_address_id'  => $victimAddress->id,
            'guest_id'            => $attackerGuestId,
            'total'               => 20.00,
        ]);

        // The address belongs to another guest: it must not be resolved into
        // the attacker's order.
        $this->assertNotSame('Victim Name', $order->shipping_customer_name);
        $this->assertSame('', (string) $order->shipping_customer_name);
        $this->assertSame('', (string) $order->shipping_address_1);
        $this->assertSame('', (string) $order->shipping_telephone);
    }

    #[Test]
    public function guest_order_still_resolves_own_session_address(): void
    {
        $ownAddress = $this->createAddress([
            'customer_id' => 0,
            'guest_id'    => 'current-session-id',
            'name'        => 'Guest Buyer',
            'address_1'   => '9 Own Avenue',
        ]);

        $order = OrderRepo::getInstance()->create([
            'shipping_address_id' => $ownAddress->id,
            'billing_address_id'  => $ownAddress->id,
            'guest_id'            => 'current-session-id',
            'total'               => 20.00,
        ]);

        $this->assertSame('Guest Buyer', $order->shipping_customer_name);
        $this->assertSame('9 Own Avenue', $order->shipping_address_1);
    }

    #[Test]
    public function logged_in_customer_resolves_only_own_address(): void
    {
        $customer     = CustomerFactory::new()->create();
        $ownAddress   = $this->createAddress(['customer_id' => $customer->id, 'name' => 'Owner']);
        $otherAddress = $this->createAddress(['customer_id' => 0, 'guest_id' => 'someone-else', 'name' => 'Stranger']);

        $order = OrderRepo::getInstance()->create([
            'customer_id'         => $customer->id,
            'shipping_address_id' => $otherAddress->id,
            'billing_address_id'  => $ownAddress->id,
            'total'               => 20.00,
        ]);

        $this->assertNotSame('Stranger', $order->shipping_customer_name);
        $this->assertSame('Owner', $order->billing_customer_name);
    }

    #[Test]
    public function order_numbers_are_not_enumerable(): void
    {
        $numbers = [];
        for ($i = 0; $i < 20; $i++) {
            $number    = OrderRepo::generateOrderNumber();
            $numbers[] = $number;

            // Date prefix for humans, CSPRNG hex suffix for entropy — far
            // beyond the old 90,000/day rand() space.
            $this->assertMatchesRegularExpression('/^\d{8}[0-9A-F]{8}$/', $number);
            $this->assertSame(16, strlen($number));
            $this->assertStringStartsWith(date('Ymd'), $number);
        }

        $this->assertCount(20, array_unique($numbers));
    }
}
