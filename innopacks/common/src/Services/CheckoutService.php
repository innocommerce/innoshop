<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Services;

use Exception;
use Illuminate\Support\Facades\DB;
use InnoShop\Common\Exceptions\Unauthorized;
use InnoShop\Common\Libraries\Weight;
use InnoShop\Common\Models\Checkout;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Repositories\AddressRepo;
use InnoShop\Common\Repositories\CheckoutRepo;
use InnoShop\Common\Repositories\Customer\WithdrawalRepo;
use InnoShop\Common\Repositories\Order\FeeRepo;
use InnoShop\Common\Repositories\Order\HistoryRepo;
use InnoShop\Common\Repositories\Order\ItemRepo;
use InnoShop\Common\Repositories\OrderRepo;
use InnoShop\Common\Resources\AddressListItem;
use InnoShop\Common\Resources\CheckoutSimple;
use InnoShop\Common\Services\Checkout\BillingService;
use InnoShop\Common\Services\Checkout\FeeService;
use InnoShop\Common\Services\Checkout\ShippingService;
use InnoShop\Common\Services\Fee\Shipping;
use InnoShop\Common\Services\Fee\Subtotal;
use Throwable;

/**
 * @phpstan-consistent-constructor
 */
class CheckoutService
{
    private static mixed $checkoutService = null;

    protected int $customerID;

    protected string $guestID;

    protected mixed $customer;

    protected array $cartList = [];

    private array $addressList = [];

    private array $feeList = [];

    private ?Checkout $checkout = null;

    private array $checkoutData = [];

    /**
     * @param  int  $customerID
     * @param  string  $guestID
     * @throws Throwable
     */
    public function __construct(int $customerID = 0, string $guestID = '')
    {
        if (system_setting('disable_online_order')) {
            throw new Exception('The online order is disabled.');
        }

        if ($customerID) {
            $this->customerID = $customerID;
        } else {
            $this->customerID = current_customer_id();
        }

        if (empty($this->customerID) && system_setting('login_checkout')) {
            throw new Unauthorized('Please login first');
        }

        $this->customer = Customer::query()->find($this->customerID);

        if ($guestID) {
            $this->guestID = $guestID;
        } else {
            $this->guestID = current_guest_id();
        }

        $this->clearGuestAddresses();
    }

    /**
     * @param  int  $customerID
     * @param  string  $guestID
     * @return static
     * @throws Throwable
     */
    public static function getSingleton(int $customerID = 0, string $guestID = ''): static
    {
        if (self::$checkoutService !== null) {
            return self::$checkoutService;
        }

        return self::$checkoutService = new static($customerID, $guestID);
    }

    /**
     * @param  int  $customerID
     * @param  string  $guestID
     * @return static
     * @throws Throwable
     */
    public static function getInstance(int $customerID = 0, string $guestID = ''): static
    {
        return new static($customerID, $guestID);
    }

    /**
     * Get current cart item list.
     *
     * @return array
     */
    public function getCartList(): array
    {
        if ($this->cartList) {
            return $this->cartList;
        }

        $filters = [
            'selected' => true,
        ];

        $cartService = CartService::getInstance($this->customerID, $this->guestID);

        return $this->cartList = $cartService->getCartList($filters);
    }

    /**
     * @return bool
     */
    public function checkIsVirtual(): bool
    {
        $cartList = $this->getCartList();
        foreach ($cartList as $product) {
            if (! $product['is_virtual']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return mixed
     */
    public function getCartWeight(): mixed
    {
        $weightTotal = 0;
        $cartList    = $this->getCartList();
        foreach ($cartList as $product) {
            $weight = $this->normalizeCartWeight($product);
            $weightTotal += $weight * $product['quantity'];
        }

        return $weightTotal;
    }

    /**
     * Convert a cart item's weight to the system base unit when a weight class
     * is present, falling back to the raw value otherwise.
     *
     * @param  array  $product
     * @return float
     */
    private function normalizeCartWeight(array $product): float
    {
        $weight      = (float) ($product['weight'] ?? 0);
        $weightClass = $product['weight_class'] ?? '';

        if ($weight <= 0 || $weightClass === '') {
            return $weight;
        }

        try {
            return Weight::getInstance()->toDefault($weight, $weightClass);
        } catch (Exception) {
            return $weight;
        }
    }

    /**
     * Get current address list.
     *
     * @return array
     */
    public function getAddressList(): array
    {
        if ($this->addressList) {
            return $this->addressList;
        }

        // For logged-in users, only query by customer_id
        // For guest users, query by guest_id
        $filters = [];
        if ($this->customerID > 0) {
            $filters['customer_id'] = $this->customerID;
        } else {
            $filters['guest_id'] = $this->guestID;
        }

        $addresses = AddressRepo::getInstance()->builder($filters)->get();

        return $this->addressList = (AddressListItem::collection($addresses))->jsonSerialize();
    }

    /**
     * @return mixed
     */
    public function getDefaultAddress(): array
    {
        $addressList = $this->getAddressList();
        if (empty($addressList)) {
            return [];
        }

        $defaultAddress = collect($addressList)->where('default', 1)->first();

        return $defaultAddress ?: $addressList[0];
    }

    /**
     * @return array
     * @throws Throwable
     */
    public function getShippingAddress(): array
    {
        $filters = [
            'customer_id' => $this->customerID,
            'guest_id'    => $this->guestID,
        ];
        $checkout = CheckoutRepo::getInstance()->builder($filters)->first();
        $address  = $checkout->shippingAddress ?? null;
        if (empty($address)) {
            return $this->getDefaultAddress();
        }

        return $address->toArray();
    }

    /**
     * @return float
     */
    public function getSubTotal(): float
    {
        return (new Subtotal($this))->getSubtotal();
    }

    /**
     * Get fee list.
     *
     * @return array
     * @throws Exception
     */
    public function getFeeList(): array
    {
        if ($this->feeList) {
            return $this->feeList;
        }

        FeeService::getInstance($this)->calculate();
        if (empty($this->feeList)) {
            throw new Exception('Empty checkout fee list !');
        }

        return $this->feeList;
    }

    /**
     * @param  array  $fee
     * @return $this
     */
    public function addFeeList(array $fee): static
    {
        $this->feeList[] = $fee;

        return $this;
    }

    /**
     * Sum fees already accumulated during FeeService::calculate().
     * Unlike getFeeList(), this never triggers recalculation (safe for BalanceService).
     */
    public function getAccumulatedFeeTotal(): float
    {
        return round(collect($this->feeList)->sum('total'), currency_decimal_place());
    }

    /**
     * @return float
     * @throws Exception
     */
    public function getAmount(): float
    {
        $feeList = $this->getFeeList();
        $decimal = currency_decimal_place();

        return round(collect($feeList)->sum('total'), $decimal);
    }

    /**
     * @return int
     * @throws Exception
     */
    public function getTotalNumber(): int
    {
        $cartList = $this->getCartList();

        return collect($cartList)->sum('quantity');
    }

    /**
     * @return array
     * @throws Throwable
     */
    public function getCheckoutData(): array
    {
        if ($this->checkoutData) {
            $this->validateCheckoutData();

            return $this->checkoutData;
        }

        return $this->checkoutData = $this->freshCheckoutData();
    }

    /**
     * @return array
     * @throws Throwable
     */
    public function freshCheckoutData(): array
    {
        $checkout     = $this->getCheckout();
        $checkoutData = (new CheckoutSimple($checkout))->jsonSerialize();

        $checkoutData['shipping_quote_name'] = Shipping::getInstance($this)->getShippingQuoteName($checkout->shipping_method_code);

        return $checkoutData;
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function validateCheckoutData(): void
    {
        $checkout              = $this->getCheckout();
        $skipAddressValidation = ($checkout->reference['skip_address_validation'] ?? false) && $this->checkIsVirtual();

        // Skip address validation for virtual product quick checkout
        if ($skipAddressValidation) {
            $billingMethods = BillingService::getInstance()->getMethods();
            $billingCodes   = collect($billingMethods)->pluck('code')->toArray();
            if (! in_array($this->checkoutData['billing_method_code'], $billingCodes)) {
                $this->updateValues(['billing_method_code' => $billingMethods[0]['code'] ?? '']);
            }
            $this->checkoutData = $this->freshCheckoutData();

            return;
        }

        $shippingService    = ShippingService::getInstance()->setCheckoutService($this);
        $shippingMethods    = $shippingService->getMethods();
        $shippingQuoteCodes = $shippingService->getQuoteCodes();
        $defaultAddress     = $this->getDefaultAddress();

        if (! in_array($this->checkoutData['shipping_method_code'], $shippingQuoteCodes) && $defaultAddress) {
            $defaultShippingCode = $shippingMethods[0]['quotes'][0]['code'] ?? '';
            $this->updateValues(['shipping_method_code' => $defaultShippingCode]);
        }

        $billingMethods = BillingService::getInstance()->getMethods();
        $billingCodes   = collect($billingMethods)->pluck('code')->toArray();
        if (! in_array($this->checkoutData['billing_method_code'], $billingCodes)) {
            $this->updateValues(['billing_method_code' => $billingMethods[0]['code'] ?? '']);
        }

        $addressList = $this->getAddressList();
        if (! collect($addressList)->contains('id', $this->checkoutData['shipping_address_id'])) {
            $this->updateValues(['shipping_address_id' => 0]);
        }

        if (! collect($addressList)->contains('id', $this->checkoutData['billing_address_id'])) {
            $this->updateValues(['billing_address_id' => 0]);
        }

        $this->checkoutData = $this->freshCheckoutData();
    }

    /**
     * @return Checkout|null
     * @throws Throwable
     */
    public function getCheckout(): ?Checkout
    {
        if ($this->checkout) {
            return $this->checkout;
        }

        $data = [
            'customer_id' => $this->customerID,
            'guest_id'    => $this->guestID,
        ];
        $checkout = CheckoutRepo::getInstance()->builder($data)->first();

        if ($checkout && $this->customerID !== (int) $checkout->customer_id) {
            // Identity mismatch (e.g. user logged out but session ID unchanged),
            // reset checkout to match current identity and clear stale address references.
            $checkout->update([
                'customer_id'         => $this->customerID,
                'shipping_address_id' => 0,
                'billing_address_id'  => 0,
            ]);
            $checkout->refresh();
        }

        if (empty($checkout)) {
            $checkout = $this->createCheckout($data);
        }

        return $this->checkout = $checkout;
    }

    /**
     * @param  $data
     * @return mixed
     * @throws Throwable
     */
    public function createCheckout($data): mixed
    {
        $shippingMethods = $billingMethods = [];

        $defaultAddress   = $this->getDefaultAddress();
        $defaultAddressID = $defaultAddress['id'] ?? 0;

        if ($defaultAddressID) {
            $shippingMethods = ShippingService::getInstance()->setCheckoutService($this)->getMethods();
            $billingMethods  = BillingService::getInstance()->getMethods();
        }

        $data['shipping_address_id']  = $defaultAddressID;
        $data['shipping_method_code'] = $shippingMethods[0]['quotes'][0]['code'] ?? '';
        $data['billing_address_id']   = $defaultAddressID;
        $data['billing_method_code']  = $billingMethods[0]['code'] ?? '';

        return CheckoutRepo::getInstance()->create($data);
    }

    /**
     * Get checkout result.
     *
     * @return array
     * @throws Exception|Throwable
     */
    public function getCheckoutResult(): array
    {
        $this->checkCartStockEnough();

        $cartAmount    = $this->getAmount();
        $balanceAmount = $this->getBalanceAmount();

        $result = [
            'cart_list'             => $this->getCartList(),
            'address_list'          => $this->getAddressList(),
            'shipping_methods'      => ShippingService::getInstance()->setCheckoutService($this)->getMethods(),
            'billing_methods'       => BillingService::getInstance()->getMethods(),
            'checkout'              => $this->getCheckoutData(),
            'fee_list'              => $this->getFeeList(),
            'amount'                => $cartAmount,
            'amount_format'         => currency_format($cartAmount),
            'total_number'          => $this->getTotalNumber(),
            'is_virtual'            => $this->checkIsVirtual(),
            'balance_amount'        => $this->getBalanceAmount(),
            'balance_amount_format' => currency_format($balanceAmount, setting_currency_code()),
        ];

        return fire_hook_filter('service.checkout.checkout.result', $result);
    }

    /**
     * @return float
     */
    public function getBalanceAmount(): float
    {
        if (empty($this->customer)) {
            return 0.0;
        }

        $balance = (float) ($this->customer->balance ?? 0);
        $frozen  = WithdrawalRepo::getInstance()->getFrozenAmount((int) $this->customer->id);

        return max(0.0, round($balance - $frozen, currency_decimal_place()));
    }

    /**
     * @return void
     */
    private function clearGuestAddresses(): void
    {
        AddressRepo::getInstance()->clearExpiredAddresses();
    }

    /**
     * @param  $values
     * @return mixed
     * @throws Throwable
     */
    public function updateValues($values): mixed
    {
        $checkout = $this->getCheckout();

        // If skip address validation flag is set, save it to checkout's reference
        if (isset($values['skip_address_validation']) && $values['skip_address_validation']) {
            $reference                            = $checkout->reference ?? [];
            $reference['skip_address_validation'] = true;
            $values['reference']                  = $reference;
        }

        return CheckoutRepo::getInstance()->update($checkout, $values);
    }

    /**
     * Check if all cart items have enough stock
     *
     * @throws Exception
     */
    protected function checkCartStockEnough(): void
    {
        $cartList = $this->getCartList();
        foreach ($cartList as $item) {
            if (isset($item['is_stock_enough']) && ! $item['is_stock_enough']) {
                throw new Exception(trans('front/common.stock_not_enough'));
            }
        }
    }

    /**
     * Reject stale or forged quote codes before an order can be created with
     * a zero shipping fee.
     *
     * @throws Throwable
     */
    protected function assertShippingMethodAvailable(): void
    {
        if ($this->checkIsVirtual()) {
            return;
        }

        $shippingMethodCode = (string) ($this->getCheckout()?->shipping_method_code ?? '');
        $quoteCodes         = ShippingService::getInstance()->setCheckoutService($this)->getQuoteCodes();

        if ($shippingMethodCode === '' || ! in_array($shippingMethodCode, $quoteCodes, true)) {
            throw new Exception(front_trans('checkout.shipping_method_invalid'));
        }
    }

    /**
     * Quick confirm checkout for virtual products (skip address validation)
     * This is the core method for virtual product quick checkout
     *
     * @param  array  $checkoutData
     * @return mixed
     * @throws Exception|Throwable
     */
    public function quickConfirmVirtualProduct(array $checkoutData = []): mixed
    {
        // Verify that all products in cart are virtual products
        if (! $this->checkIsVirtual()) {
            throw new Exception('Only virtual products support quick checkout');
        }

        // Update checkout data (skip address validation)
        if (! empty($checkoutData)) {
            $checkoutData['skip_address_validation'] = true;
            $this->updateValues($checkoutData);
        }

        // Confirm order
        return $this->confirm();
    }

    /**
     * Confirm checkout and place order.
     *
     * @return mixed
     * @throws Exception|Throwable
     */
    public function confirm(): mixed
    {
        $this->checkCartStockEnough();
        $this->assertShippingMethodAvailable();

        DB::beginTransaction();

        try {
            $checkoutData = $this->getCheckoutData();

            $checkoutData['total'] = $this->getAmount();

            $order = OrderRepo::getInstance()->create($checkoutData);

            ItemRepo::getInstance()->createItems($order, $this->cartList);
            FeeRepo::getInstance()->createItems($order, $this->feeList);
            HistoryRepo::getInstance()->initItem($order);

            DB::commit();

            // Track order placed event
            $eventService = new EventTrackingService;
            $eventService->trackOrderPlaced(
                $order->id,
                $order->number,
                (float) $order->total,
                request()
            );

            $data = [
                'cart_list' => $this->getCartList(),
                'checkout'  => $checkoutData,
                'order'     => $order,
            ];
            fire_hook_action('service.checkout.confirm.after', $data);

            $this->checkout->delete();
            CartService::getInstance($this->customerID)->getCartBuilder(['selected' => true])->delete();

            return $order;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
