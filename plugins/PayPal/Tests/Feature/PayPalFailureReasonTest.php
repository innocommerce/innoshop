<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PayPal\Tests\Feature;

use Illuminate\Support\Facades\Route;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Models\Order;
use Plugin\PayPal\Controllers\PayPalController;
use Plugin\PayPal\Exceptions\PayPalGatewayException;
use Plugin\PayPal\Services\PayPalService;
use Plugin\PayPal\Tests\Fixtures\StubClientPayPalService;
use Srmklive\PayPal\Services\PayPal;
use Tests\TestCase;

/**
 * Front-end PayPal failure reporting:
 *  - gateway auth/config failures return the concrete cause (mode + PayPal code)
 *    instead of the generic "支付失败请稍后重试";
 *  - PayPal REST error payloads surface details/issue/debug_id;
 *  - unauthorized callers never reach the gateway.
 */
class PayPalFailureReasonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['translator']->addNamespace('PayPal', base_path('plugins/PayPal/Lang'));

        Route::post('/test-paypal/create', [PayPalController::class, 'create']);
    }

    public function test_missing_credentials_message_is_specific(): void
    {
        $this->app->setLocale('zh-cn');
        config(['inno.pay_pal' => [
            'sandbox_mode'      => 1,
            'sandbox_client_id' => '',
            'sandbox_secret'    => '',
        ]]);

        try {
            new PayPalService($this->createOrder());
            $this->fail('Expected PayPalGatewayException');
        } catch (PayPalGatewayException $e) {
            $this->assertSame('missing_credentials', $e->reasonCode);
            $this->assertStringContainsString('沙箱', $e->getMessage());
        }
    }

    public function test_real_oauth_error_payload_is_converted_to_readable_exception(): void
    {
        $this->app->setLocale('zh-cn');
        config(['inno.pay_pal' => [
            'sandbox_mode'      => 1,
            'sandbox_client_id' => 'BAAgyXKEZIvd-demo',
            'sandbox_secret'    => 'demo-secret',
        ]]);

        // Shape returned by srmklive getAccessToken() on HTTP 401 invalid_client.
        $tokenResponse = [
            'error' => [
                'error'             => 'invalid_client',
                'error_description' => 'Client Authentication failed',
            ],
        ];

        $paypalClient = new class($tokenResponse) extends PayPal
        {
            public function __construct(private array $stubTokenResponse) {}

            public function getAccessToken()
            {
                return $this->stubTokenResponse;
            }

            public function setAccessToken(array $response) {}
        };

        try {
            new StubClientPayPalService($this->createOrder(), $paypalClient);
            $this->fail('Expected PayPalGatewayException');
        } catch (PayPalGatewayException $e) {
            $this->assertSame('invalid_client', $e->reasonCode);
            $this->assertStringContainsString('invalid_client', $e->getMessage());
            $this->assertStringContainsString('Client Authentication failed', $e->getMessage());
            $this->assertStringContainsString('沙箱', $e->getMessage());
        }
    }

    public function test_oauth_failure_maps_to_422_json_with_reason(): void
    {
        $this->app->setLocale('zh-cn');
        $order = $this->createOrder();
        $this->app->bind(PayPalService::class, fn () => throw PayPalGatewayException::authFailed(true, 'invalid_client', 'Client Authentication failed'));

        $response = $this->postJson('/test-paypal/create', [
            'orderNumber' => $order->number,
            'token'       => $order->payment_token,
        ]);

        $response->assertStatus(422)->assertJsonPath('error.code', 'invalid_client');
        $message = (string) $response->json('error.message');
        $this->assertStringContainsString('invalid_client', $message);
        $this->assertStringContainsString('Client Authentication failed', $message);
        $this->assertStringContainsString('沙箱', $message);
    }

    public function test_create_order_api_error_surfaces_issue_description_and_debug_id(): void
    {
        $this->app->setLocale('en');
        $order = $this->createOrder();

        $paypalClient = new class extends PayPal
        {
            public function __construct() {}

            public function createOrder(array $data)
            {
                return [
                    'error' => [
                        'name'    => 'UNPROCESSABLE_ENTITY',
                        'message' => 'The requested action could not be performed.',
                        'details' => [
                            [
                                'issue'       => 'CURRENCY_NOT_SUPPORTED',
                                'description' => 'Currency is not supported for this merchant.',
                            ],
                        ],
                        'debug_id' => 'abc123debug',
                    ],
                ];
            }
        };

        $service               = \Mockery::mock(PayPalService::class);
        $service->paypalClient = $paypalClient;
        $this->app->bind(PayPalService::class, fn () => $service);

        $response = $this->postJson('/test-paypal/create', [
            'orderNumber' => $order->number,
            'token'       => $order->payment_token,
        ]);

        $response->assertStatus(422)->assertJsonPath('error.code', 'CURRENCY_NOT_SUPPORTED');
        $message = (string) $response->json('error.message');
        $this->assertStringContainsString('CURRENCY_NOT_SUPPORTED', $message);
        $this->assertStringContainsString('Currency is not supported', $message);
        $this->assertStringContainsString('abc123debug', $message);
    }

    public function test_unauthorized_caller_gets_403_before_touching_gateway(): void
    {
        $order = $this->createOrder();
        $this->app->bind(PayPalService::class, fn () => throw new \RuntimeException('gateway must not be called'));

        $response = $this->withSession(['guest_payment_order_numbers' => []])->postJson('/test-paypal/create', [
            'orderNumber' => $order->number,
        ]);

        $response->assertForbidden();
        $this->assertNotEmpty($response->json('error.message'));
    }

    private function createOrder(): Order
    {
        $customer           = new Customer;
        $customer->name     = 'Buyer';
        $customer->email    = 'buyer-'.uniqid().'@example.com';
        $customer->password = 'password';
        $customer->active   = true;
        $customer->save();

        return Order::query()->create([
            'customer_id'            => $customer->id,
            'customer_group_id'      => 1,
            'number'                 => '2026'.mt_rand(100000, 999999),
            'currency_code'          => 'USD',
            'currency_value'         => 1.0,
            'total'                  => 2.01,
            'status'                 => 'unpaid',
            'shipping_address_id'    => 0,
            'billing_address_id'     => 0,
            'customer_name'          => 'Buyer',
            'email'                  => $customer->email,
            'calling_code'           => '1',
            'telephone'              => '1234567890',
            'locale'                 => 'en',
            'ip'                     => '127.0.0.1',
            'user_agent'             => 'Test Agent',
            'shipping_method_code'   => 'fixed_shipping.0',
            'shipping_method_name'   => 'Fixed',
            'billing_method_code'    => 'pay_pal',
            'billing_method_name'    => 'PayPal',
            'shipping_customer_name' => 'Buyer',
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
            'billing_customer_name'  => 'Buyer',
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
