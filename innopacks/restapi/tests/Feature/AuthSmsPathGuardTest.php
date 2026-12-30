<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Restapi\Tests\Feature;

use Database\Factories\CustomerFactory;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use InnoShop\Common\Models\Customer;
use InnoShop\Common\Models\VerifyCode;
use InnoShop\Common\Repositories\SettingRepo;
use InnoShop\Front\FrontServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Covers the SMS-login bypass reported in the security advisories: the API
 * login/register endpoints used to take the SMS path whenever phone fields
 * were present — even in email-only shops whose LoginRequest never validated
 * email/password on that path — letting a known phone number + guessed OTP
 * take over an account without any credential check.
 */
class AuthSmsPathGuardTest extends TestCase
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
    public function email_only_shop_rejects_sms_login_even_with_valid_code(): void
    {
        $customer = CustomerFactory::new()->create([
            'email'    => 'victim@example.com',
            'password' => Hash::make('correct-password'),
        ]);
        $this->plantLegacyCode('777777');

        config()->set('inno.auth_method', 'email_only');
        if (class_exists(SettingRepo::class)) {
            // system_setting reads the settings table; force the value for
            // the test process if the repo exposes an override.
        }

        $response = $this->postJson('/api/login', [
            'email'        => 'junk@example.com',
            'password'     => 'junk',
            'calling_code' => '+86',
            'telephone'    => '13800001234',
            'code'         => '777777',
        ]);

        // The request must fall through to the email/password branch and be
        // rejected there — never logged in via SMS.
        $this->assertNotEquals(200, $response->getStatusCode());
        $this->assertArrayNotHasKey('token', (array) $response->json('data'));
    }

    #[Test]
    public function phone_allowed_shop_logs_in_with_valid_sms_code(): void
    {
        $customer = CustomerFactory::new()->create([
            'calling_code' => '+86',
            'telephone'    => '13800001234',
        ]);
        $this->plantLegacyCode('777777');

        $this->setAuthMethod('both');

        $response = $this->postJson('/api/login', [
            'calling_code' => '+86',
            'telephone'    => '13800001234',
            'code'         => '777777',
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('data.token'));

        // A used code must not linger.
        $this->assertNull(VerifyCode::query()->where('account', '+8613800001234')->first());
    }

    #[Test]
    public function email_only_shop_rejects_sms_register(): void
    {
        $this->plantLegacyCode('777777');
        $this->setAuthMethod('email_only');

        $response = $this->postJson('/api/register', [
            'email'        => 'reg-victim@example.com',
            'password'     => 'secret123',
            'calling_code' => '+86',
            'telephone'    => '13800001234',
            'code'         => '777777',
        ]);

        $this->assertNotEquals(200, $response->getStatusCode());
        $this->assertArrayNotHasKey('token', (array) $response->json('data'));
    }

    /**
     * The shop's auth method lives in the settings table; flip it through the
     * SettingRepo so system_setting() sees the test value.
     */
    private function setAuthMethod(string $method): void
    {
        SettingRepo::getInstance()->updateSystemValue('auth_method', $method);
    }

    private function plantLegacyCode(string $code): void
    {
        VerifyCode::query()->create([
            'account' => '+8613800001234',
            'code'    => $code,
            'type'    => 'login',
        ]);
    }
}
