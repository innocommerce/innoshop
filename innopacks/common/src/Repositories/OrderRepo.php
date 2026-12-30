<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Repositories;

use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use InnoShop\Common\Models\Address;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Models\Order;
use InnoShop\Common\Resources\AddressListItem;
use InnoShop\Common\Services\StateMachineService;
use InnoShop\Plugin\Repositories\PluginRepo;
use Throwable;

class OrderRepo extends BaseRepo
{
    /**
     * @return array[]
     * @throws Exception
     */
    public static function getCriteria(): array
    {
        $statuses = StateMachineService::getAllStatuses();

        $shippingMethods = PluginRepo::getInstance()->shippingMethodOptions();
        $billingMethods  = PluginRepo::getInstance()->billingMethodOptions();

        return [
            ['name' => 'number', 'type' => 'input', 'label' => trans('panel/order.number')],
            ['name' => 'customer_name', 'type' => 'input', 'label' => trans('panel/order.customer_name')],
            ['name' => 'email', 'type' => 'input', 'label' => trans('panel/order.email')],
            ['name' => 'telephone', 'type' => 'input', 'label' => trans('panel/order.telephone')],
            [
                'name'    => 'shipping_method_code', 'type' => 'select', 'label' => trans('panel/order.shipping_method_name'),
                'options' => $shippingMethods, 'options_key' => 'code', 'options_label' => 'name',
            ],
            [
                'name'    => 'billing_method_code', 'type' => 'select', 'label' => trans('panel/order.billing_method_name'),
                'options' => $billingMethods, 'options_key' => 'code', 'options_label' => 'name',
            ],
            [
                'name'        => 'status', 'type' => 'select', 'label' => trans('panel/order.status'), 'options' => $statuses,
                'options_key' => 'status', 'options_label' => 'name',
            ],
            ['name' => 'total', 'type' => 'range', 'label' => trans('panel/order.total')],
            ['name' => 'created_at', 'type' => 'date_range', 'label' => trans('panel/order.created_at')],
        ];
    }

    /**
     * Get search field options for data_search component
     *
     * @return array
     */
    public static function getSearchFieldOptions(): array
    {
        $options = [
            ['value' => '', 'label' => trans('panel/common.all_fields')],
            ['value' => 'number', 'label' => trans('panel/order.number')],
            ['value' => 'customer_name', 'label' => trans('panel/order.customer_name')],
            ['value' => 'email', 'label' => trans('panel/order.email')],
            ['value' => 'telephone', 'label' => trans('panel/order.telephone')],
        ];

        return fire_hook_filter('common.repo.order.search_field_options', $options);
    }

    /**
     * Get filter button options for data_search component
     *
     * @return array
     */
    public static function getFilterButtonOptions(): array
    {
        $statuses      = StateMachineService::getAllStatuses();
        $statusOptions = [
            ['value' => '', 'label' => trans('panel/common.all')],
        ];
        foreach ($statuses as $status) {
            $statusOptions[] = [
                'value' => $status['status'],
                'label' => $status['name'],
            ];
        }

        $filters = [
            [
                'name'    => 'status',
                'label'   => trans('panel/order.status'),
                'type'    => 'button',
                'options' => $statusOptions,
            ],
        ];

        return fire_hook_filter('common.repo.order.filter_button_options', $filters);
    }

    /**
     * @return array
     */
    public function getFilterStatuses(): array
    {
        $statuses = [
            StateMachineService::UNPAID,
            StateMachineService::PAID,
            StateMachineService::SHIPPED,
            StateMachineService::COMPLETED,
            StateMachineService::CANCELLED,
        ];

        return fire_hook_filter('common.repo.order.statuses', $statuses);
    }

    /**
     * @param  array  $filters
     * @return LengthAwarePaginator
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $builder = $this->builder($filters)->orderByDesc('id');

        return $builder->paginate();
    }

    /**
     * @return Builder
     */
    public function baseBuilder(): Builder
    {
        return Order::query();
    }

    /**
     * @param  array  $filters
     * @return Builder
     */
    public function builder(array $filters = []): Builder
    {
        $relations = [
            'customer',
            'items',
            'items.productSku',
            'items.product',
            'children',
        ];

        $relations = array_merge($this->relations, $relations);
        $builder   = $this->baseBuilder()->with($relations);

        $filters = array_merge($this->filters, $filters);

        $customerID = $filters['customer_id'] ?? 0;
        if ($customerID) {
            $builder->where('customer_id', $customerID);
        }

        $number = $filters['number'] ?? '';
        if ($number) {
            $builder->where('number', $number);
        }

        $customerName = $filters['customer_name'] ?? '';
        if ($customerName) {
            $builder->where('customer_name', 'like', "%$customerName%");
        }

        $email = $filters['email'] ?? '';
        if ($email) {
            $builder->where('email', $email);
        }

        $telephone = $filters['telephone'] ?? '';
        if ($telephone) {
            $builder->where('telephone', $telephone);
        }

        $shippingCode = $filters['shipping_method_code'] ?? '';
        if ($shippingCode) {
            $builder->where('shipping_method_code', 'like', $shippingCode.'%');
        }

        $billingCode = $filters['billing_method_code'] ?? '';
        if ($billingCode) {
            $builder->where('billing_method_code', $billingCode);
        }

        $status = $filters['status'] ?? '';
        if ($status && in_array($status, StateMachineService::ORDER_STATUS)) {
            $builder->where('status', $status);
        }

        $statuses = $filters['statuses'] ?? [];
        if ($statuses) {
            $builder->whereIn('status', $statuses);
        }

        $createdStart = $filters['created_at_start'] ?? '';
        if ($createdStart) {
            $builder->where('created_at', '>=', $createdStart);
        }

        $createdEnd = $filters['created_at_end'] ?? '';
        if ($createdEnd) {
            $builder->where('created_at', '<=', $createdEnd);
        }

        $totalStart = $filters['total_start'] ?? '';
        if ($totalStart) {
            $builder->where('total', '>', $totalStart);
        }

        $totalEnd = $filters['total_end'] ?? '';
        if ($totalEnd) {
            $builder->where('total', '<', $totalEnd);
        }

        // Handle new search filters (keyword + search_field)
        $keyword     = $filters['keyword'] ?? '';
        $searchField = $filters['search_field'] ?? '';
        if ($keyword && $searchField) {
            $builder->where($searchField, 'like', "%{$keyword}%");
        } elseif ($keyword) {
            // Search across all searchable fields
            $builder->where(function ($query) use ($keyword) {
                $query->where('number', 'like', "%{$keyword}%")
                    ->orWhere('customer_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('telephone', 'like', "%{$keyword}%");
            });
        }

        // Handle date range filter
        $dateFilter = $filters['date_filter'] ?? '';
        $startDate  = $filters['start_date'] ?? '';
        $endDate    = $filters['end_date'] ?? '';

        if ($dateFilter === 'today') {
            $builder->whereDate('created_at', today());
        } elseif ($dateFilter === 'this_week') {
            $builder->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($dateFilter === 'this_month') {
            $builder->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        } elseif ($dateFilter === 'custom' && $startDate && $endDate) {
            $builder->whereBetween('created_at', [$startDate.' 00:00:00', $endDate.' 23:59:59']);
        }

        return fire_hook_filter('repo.order.builder', $builder);
    }

    /**
     * @param  $data
     * @return mixed
     * @throws Throwable
     */
    public function create($data): Order
    {
        $data  = $this->handleData($data);
        $order = new Order($data);
        $order->saveOrFail();

        return $order;
    }

    /**
     * @param  $requestData
     * @return string[]
     */
    private function handleData($requestData): array
    {
        $number = $requestData['number'] ?? '';
        if (empty($number)) {
            $number = $this->generateOrderNumber();
        }

        $customer   = null;
        $customerID = $requestData['customer_id'] ?? 0;
        if ($customerID) {
            $customer = Customer::query()->find($customerID);
        }

        $guestID = $requestData['guest_id'] ?? '';

        $shippingAddressID = (int) $requestData['shipping_address_id'];
        $billingAddressID  = (int) $requestData['billing_address_id'];
        $shippingAddress   = $this->getValidatedAddress($shippingAddressID, $customerID, $guestID);
        $billingAddress    = $this->getValidatedAddress($billingAddressID, $customerID, $guestID);

        $saData = $shippingAddress ? (new AddressListItem($shippingAddress))->jsonSerialize() : [];
        $baData = $billingAddress ? (new AddressListItem($billingAddress))->jsonSerialize() : [];

        return [
            'number'                 => $number,
            'customer_id'            => $customer->id ?? 0,
            'customer_group_id'      => $customer->customer_group_id ?? 0,
            'shipping_address_id'    => $shippingAddressID,
            'billing_address_id'     => $billingAddressID,
            'customer_name'          => $customer->name ?? ($shippingAddress->name ?? ''),
            'email'                  => $customer->email ?? ($shippingAddress->email ?? ''),
            'calling_code'           => $customer->calling_code ?? 0,
            'telephone'              => $customer->telephone ?? ($shippingAddress->phone ?? ''),
            'total'                  => $requestData['total'] ?? 0,
            'locale'                 => $requestData['locale'] ?? front_locale_code(),
            'currency_code'          => $requestData['currency_code'] ?? current_currency_code(),
            'currency_value'         => $requestData['currency_value'] ?? current_currency()->value,
            'ip'                     => $requestData['ip'] ?? request()->ip(),
            'user_agent'             => $requestData['user_agent'] ?? request()->userAgent(),
            'status'                 => $requestData['status'] ?? 'created',
            'shipping_method_code'   => $requestData['shipping_method_code'] ?? '',
            'shipping_method_name'   => $requestData['shipping_quote_name'] ?? '',
            'shipping_customer_name' => $saData['name'] ?? '',
            'shipping_calling_code'  => $saData['calling_code'] ?? '',
            'shipping_telephone'     => $saData['phone'] ?? '',
            'shipping_country'       => $saData['country_name'] ?? '',
            'shipping_country_id'    => $saData['country_id'] ?? 0,
            'shipping_state_id'      => $saData['state_id'] ?? 0,
            'shipping_state'         => $saData['state_name'] ?? '',
            'shipping_city'          => $saData['city'] ?? '',
            'shipping_address_1'     => $saData['address_1'] ?? '',
            'shipping_address_2'     => $saData['address_2'] ?? '',
            'shipping_zipcode'       => $saData['zipcode'] ?? '',
            'billing_method_code'    => $requestData['billing_method_code'] ?? '',
            'billing_method_name'    => $requestData['billing_method_name'] ?? '',
            'billing_customer_name'  => $baData['name'] ?? '',
            'billing_calling_code'   => $baData['calling_code'] ?? '',
            'billing_telephone'      => $baData['phone'] ?? '',
            'billing_country'        => $baData['country_name'] ?? '',
            'billing_country_id'     => $baData['country_id'] ?? 0,
            'billing_state_id'       => $baData['state_id'] ?? 0,
            'billing_state'          => $baData['state_name'] ?? '',
            'billing_city'           => $baData['city'] ?? '',
            'billing_address_1'      => $baData['address_1'] ?? '',
            'billing_address_2'      => $baData['address_2'] ?? '',
            'billing_zipcode'        => $baData['zipcode'] ?? '',
            'comment'                => $requestData['comment'] ?? '',
        ];
    }

    /**
     * @param  $orderNumber
     * @param  bool  $force
     * @return mixed
     */
    public function getOrderByNumber($orderNumber, bool $force = false): mixed
    {
        if ($force) {
            return $this->builder(['number' => $orderNumber])->firstOrFail();
        }

        return $this->builder(['number' => $orderNumber])->first();
    }

    /**
     * Get validated address by ID and customer/guest ownership
     *
     * @param  int  $addressID
     * @param  int  $customerID
     * @param  string  $guestID
     * @return Address|null
     */
    private function getValidatedAddress(int $addressID, int $customerID, string $guestID = ''): ?Address
    {
        if (! $addressID) {
            return null;
        }

        // 1. Logged-in user: match by customer_id
        if ($customerID) {
            $address = Address::query()->where('id', $addressID)
                ->where('customer_id', $customerID)
                ->first();
            if ($address) {
                return $address;
            }

            // Fallback: address may have been created as guest before login
            if ($guestID) {
                return Address::query()->where('id', $addressID)
                    ->where('customer_id', 0)
                    ->where('guest_id', $guestID)
                    ->first();
            }

            return null;
        }

        // 2. Guest: match by guest_id
        if ($guestID) {
            $address = Address::query()->where('id', $addressID)
                ->where('customer_id', 0)
                ->where('guest_id', $guestID)
                ->first();
            if ($address) {
                return $address;
            }
        }

        // 3. No bound lookup: without a customer or guest_id match there is
        // no ownership proof, so the address is never resolved. An unbound
        // fallback here would let any caller pull arbitrary guest addresses
        // by sequential ID (CWE-639).
        return null;
    }

    /**
     * Generate order number.
     *
     * @return string
     */
    public static function generateOrderNumber(): string
    {
        // The number appears in guest-facing URLs, so it must not be
        // enumerable: a CSPRNG suffix gives ~4.3 billion values per day
        // instead of rand()'s 90,000 (CWE-330).
        $number = date('Ymd').strtoupper(bin2hex(random_bytes(4)));
        if (! Order::query()->where(['number' => $number])->exists()) {
            return $number;
        }

        return self::generateOrderNumber();
    }
}
