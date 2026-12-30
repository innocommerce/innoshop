<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Services;

use Exception;
use Illuminate\Support\Str;
use InnoShop\Common\Models\Order;
use InnoShop\Common\Services\StateMachineService;

/**
 * @phpstan-consistent-constructor
 */
class PaymentService
{
    protected ?Order $order;

    protected string $billingMethodCode;

    /**
     * @param  Order  $order
     */
    public function __construct(Order $order)
    {
        $this->order = $order;

        $this->billingMethodCode = $order->billing_method_code;
    }

    /**
     * @param  Order  $order
     * @return static
     */
    public static function getInstance(Order $order): static
    {
        return new static($order);
    }

    /**
     * @return mixed
     * @throws Exception
     */
    public function pay(): mixed
    {
        // Terminal orders no longer accept payment — route to the themed
        // result pages instead of dumping the raw exception text.
        if ($this->order->status != 'unpaid') {
            return redirect($this->statusReturnUrl());
        }

        try {
            $originCode  = $this->billingMethodCode;
            $paymentCode = Str::studly($originCode);
            $viewPath    = fire_hook_filter("service.payment.pay.$originCode.view", "$paymentCode::payment");

            if (! view()->exists($viewPath)) {
                throw new Exception("Cannot find {$paymentCode} view {$viewPath}");
            }

            $paymentData = [
                'order'           => $this->order,
                'payment_setting' => plugin_setting($paymentCode),
            ];

            $paymentData = fire_hook_filter("service.payment.pay.$originCode.data", $paymentData);

            return view('orders.pay', [
                'order'     => $this->order,
                'view_path' => $viewPath,
                'view_data' => $paymentData,
            ]);
        } catch (Exception $e) {
            return view('orders.pay', ['order' => $this->order, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Landing URL for a non-unpaid order: owners go to their account order
     * page, other paid orders to the themed success page (payment_token
     * authorizes guest access), cancelled/voided orders to the fail page.
     */
    private function statusReturnUrl(): string
    {
        $paidLike = in_array($this->order->status, [
            StateMachineService::PAID,
            StateMachineService::SHIPPED,
            StateMachineService::COMPLETED,
        ], true);

        if (! $paidLike) {
            return front_route('payment.fail', [
                'order_number' => $this->order->number,
                'token'        => $this->order->payment_token,
            ]);
        }

        $customerId = current_customer_id();
        if ($customerId > 0 && (int) $this->order->customer_id === $customerId) {
            return account_route('orders.number_show', $this->order->number);
        }

        return front_route('payment.success', [
            'order_number' => $this->order->number,
            'token'        => $this->order->payment_token,
        ]);
    }

    /**
     * Pay for API.
     * @return array
     * @throws Exception
     */
    public function apiPay(): array
    {
        $order = $this->order;

        $orderPaymentCode = $this->billingMethodCode;
        $paymentData      = [
            'order'           => $order,
            'payment_setting' => plugin_setting($orderPaymentCode),
            'params'          => null,
        ];

        $hookName    = "service.payment.api.$orderPaymentCode.data";
        $paymentData = fire_hook_filter($hookName, $paymentData);

        // Some plugins (PayPal/Stripe) only register service.payment.mobile_pay.data
        $params = $paymentData['params'] ?? [];
        if (empty($params)) {
            $paymentData = fire_hook_filter('service.payment.mobile_pay.data', $paymentData);
        }

        $paramError = $paymentData['error'] ?? '';
        if ($paramError) {
            throw new Exception($paramError);
        }

        $params = $paymentData['params'] ?? [];
        if (empty($params)) {
            throw new Exception("Empty payment params for {$orderPaymentCode}, please add filter hook: $hookName");
        }

        return [
            'order_id'            => $order->id,
            'order_number'        => $order->number,
            'billing_method_code' => $order->billing_method_code,
            'billing_method_name' => $order->billing_method_name,
            'billing_params'      => $params,
        ];
    }
}
