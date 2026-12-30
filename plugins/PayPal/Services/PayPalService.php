<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PayPal\Services;

use Exception;
use InnoShop\Common\Libraries\Currency;
use InnoShop\Common\Models\Order;
use InnoShop\Front\Services\PaymentService;
use Plugin\PayPal\Exceptions\PayPalGatewayException;
use Srmklive\PayPal\Services\PayPal;
use Throwable;

class PayPalService extends PaymentService
{
    public PayPal $paypalClient;

    /**
     * @param  $order
     * @throws Exception
     * @throws Throwable
     */
    public function __construct($order)
    {
        parent::__construct($order);
        $this->initPayPal();
    }

    /**
     * @return void
     * @throws PayPalGatewayException
     */
    private function initPayPal(): void
    {
        $paypalSetting = (array) plugin_setting('pay_pal', '', []);
        $sandbox       = filter_var($paypalSetting['sandbox_mode'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $clientId      = trim((string) ($sandbox ? ($paypalSetting['sandbox_client_id'] ?? '') : ($paypalSetting['live_client_id'] ?? '')));
        $secret        = trim((string) ($sandbox ? ($paypalSetting['sandbox_secret'] ?? '') : ($paypalSetting['live_secret'] ?? '')));

        if ($clientId === '' || $secret === '') {
            throw PayPalGatewayException::missingCredentials($sandbox);
        }

        $config = [
            'mode'    => $sandbox ? 'sandbox' : 'live',
            'sandbox' => [
                'client_id'     => $clientId,
                'client_secret' => $secret,
            ],
            'live' => [
                'client_id'     => $clientId,
                'client_secret' => $secret,
            ],
            'payment_action' => 'Sale',
            'currency'       => strtoupper((string) ($this->order->currency_code ?: system_setting('currency'))),
            'notify_url'     => '',
            'locale'         => 'en_US',
            'validate_ssl'   => app()->environment('production'),
        ];
        config(['paypal' => null]);
        $this->paypalClient = $this->makePayPalClient($config);

        try {
            $tokenResponse = $this->paypalClient->getAccessToken();
        } catch (Throwable $e) {
            throw PayPalGatewayException::tokenRequestFailed($sandbox, $e->getMessage(), $e);
        }

        // srmklive 失败时不抛异常而返回 ['error' => <响应体>]，直接传给 setAccessToken
        // 会炸 Undefined array key "access_token"，把真实 401 invalid_client 掩盖成泛化 500。
        if (! is_array($tokenResponse) || empty($tokenResponse['access_token']) || ! is_string($tokenResponse['access_token'])) {
            [$errorCode, $detail] = self::parseTokenError(is_array($tokenResponse) ? $tokenResponse : []);
            throw PayPalGatewayException::authFailed($sandbox, $errorCode, $detail);
        }

        $this->paypalClient->setAccessToken($tokenResponse);
    }

    protected function makePayPalClient(array $config): PayPal
    {
        return new PayPal($config);
    }

    /**
     * @return array{0: string, 1: string} [错误码, 描述]
     */
    private static function parseTokenError(array $response): array
    {
        $raw = $response['error'] ?? $response;
        if (is_string($raw) && str_starts_with(trim($raw), '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        }

        if (is_string($raw)) {
            return [$raw !== '' ? 'gateway_error' : 'auth_failed', $raw];
        }

        if (is_array($raw)) {
            $code   = is_string($raw['error'] ?? null) ? $raw['error'] : (is_string($raw['name'] ?? null) ? $raw['name'] : '');
            $detail = $raw['error_description'] ?? $raw['message'] ?? ($raw['details'][0]['description'] ?? '');
            $detail = is_string($detail) ? $detail : '';

            return [$code !== '' ? $code : 'auth_failed', $detail];
        }

        return ['auth_failed', ''];
    }

    /**
     * Get mobile payment data for API.
     *
     * @return array
     * @throws Throwable
     */
    public function getMobilePaymentData(): array
    {
        $paypalSetting = plugin_setting('pay_pal');
        $mode          = $paypalSetting['sandbox_mode'] ? 'sandbox' : 'live';

        if ($mode == 'sandbox') {
            $clientId = $paypalSetting['sandbox_client_id'];
        } else {
            $clientId = $paypalSetting['live_client_id'];
        }

        $paypalOrder = $this->createOrder();

        return [
            'clientId'    => $clientId,
            'currency'    => $this->order->currency_code,
            'environment' => $mode,
            'orderId'     => $paypalOrder['id'],
            'userAction'  => 'paynow',  // paynow|continue
        ];
    }

    /**
     * @return mixed
     * @throws Throwable
     */
    public function createOrder(): mixed
    {
        $order  = $this->order;
        $amount = self::resolveOrderAmount($order);

        return $this->paypalClient->createOrder([
            'intent'         => 'CAPTURE',
            'purchase_units' => [
                [
                    'amount' => [
                        'currency_code' => $amount['currency'],
                        'value'         => $amount['value'],
                    ],
                    'custom_id'    => $order->number,
                    'reference_id' => $order->number,
                    'description'  => $order->number,
                ],
            ],
        ]);
    }

    /**
     * Resolve the amount PayPal must charge for an order.
     *
     * The order total is stored in the store's base currency while
     * currency_code/currency_value describe the currency the customer
     * picked. Charging the raw total under the order currency would bill
     * e.g. CNY 668 for an order the shop shows as CNY 4,809.60, so the
     * amount has to be converted with the order's rate first.
     *
     * @param  Order  $order
     * @return array{currency: string, value: string, float: float, decimals: int}
     */
    public static function resolveOrderAmount(Order $order): array
    {
        $currency = strtoupper((string) ($order->currency_code ?: system_setting('currency')));
        $rate     = (float) ($order->currency_value ?: 1);
        $amount   = (float) Currency::getInstance()->convertByRate((float) $order->total, $rate, $currency);
        $decimals = (int) currency_decimal_place($currency);

        return [
            'currency' => $currency,
            'value'    => number_format($amount, $decimals, '.', ''),
            'float'    => $amount,
            'decimals' => $decimals,
        ];
    }
}
