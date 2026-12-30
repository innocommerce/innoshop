<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\Request;
use InnoShop\Common\Models\Order;
use InnoShop\Common\Repositories\OrderRepo;
use InnoShop\Front\Services\PaymentService;

class OrderController extends Controller
{
    /**
     * @param  Request  $request
     * @return mixed
     * @throws Exception
     */
    public function pay(Request $request): mixed
    {
        $order = Order::query()->where('number', $request->number)->firstOrFail();

        // 与 PaymentController / PayPalController 保持同一套三层鉴权：
        // 本人已登录、当前会话白名单（同浏览器下单）、或 URL ?token= 匹配 payment_token。
        // 游客单（customer_id=0）不能只凭订单号打开收银台再让支付接口报 403。
        if (! $this->canPayOrder($order, $request)) {
            abort(403, 'Unauthorized access to order payment');
        }

        return PaymentService::getInstance($order)->pay();
    }

    private function canPayOrder(Order $order, Request $request): bool
    {
        $customerId = current_customer_id();
        if ($customerId > 0 && (int) $order->customer_id === $customerId) {
            return true;
        }

        $whitelist = (array) session()->get('guest_payment_order_numbers', []);
        if (in_array($order->number, $whitelist, true)) {
            return true;
        }

        $storedToken   = (string) ($order->payment_token ?? '');
        $suppliedToken = $request->query('token');

        return $storedToken !== '' && is_string($suppliedToken) && $suppliedToken !== ''
            && hash_equals($storedToken, $suppliedToken);
    }

    /**
     * Order detail
     *
     * @param  string  $number
     * @return mixed
     */
    public function numberShow(string $number): mixed
    {
        $order = OrderRepo::getInstance()->getOrderByNumber($number);

        if (! $order) {
            abort(404);
        }

        if ($order->customer_id !== current_customer_id()) {
            abort(403, 'Unauthorized access to order details');
        }

        $order->load(['items', 'fees']);
        $data = [
            'order' => $order,
        ];

        return inno_view('orders.show', $data);
    }
}
