<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature;

use Illuminate\Support\Facades\Hash;
use InnoShop\Common\Models\VerifyCode;
use InnoShop\Common\Services\SmsService;
use InnoShop\Common\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Covers the SMS OTP brute force reported in the security advisories: codes
 * used to be stored in plaintext and wrong guesses never counted, so the
 * 10-minute window could be brute-forced at request speed.
 */
class SmsCodeHardeningTest extends TestCase
{
    private const PHONE = '+86013800001234';

    #[Test]
    public function sent_codes_are_stored_hashed(): void
    {
        app(SmsService::class)->sendVerificationCode('+86', '013800001234', 'login');

        $row = VerifyCode::query()->where('account', self::PHONE)->where('type', 'login')->firstOrFail();
        $this->assertDoesNotMatchRegularExpression('/^\d{6}$/', $row->code);
        $this->assertGreaterThan(20, strlen($row->code));
    }

    #[Test]
    public function correct_code_verifies_and_wrong_guesses_are_counted(): void
    {
        $this->createLegacyCode('654321');

        $service = app(SmsService::class);
        $this->assertTrue($service->verifyCode('+86', '013800001234', '654321', 'login'));

        // Five wrong guesses burn the code, mirroring the reset flow.
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->assertFalse($service->verifyCode('+86', '013800001234', '000000', 'login'));

            $row = VerifyCode::query()->where('account', self::PHONE)->where('type', 'login')->first();
            if ($attempt < 5) {
                $this->assertSame($attempt, $row->attempts);
            } else {
                $this->assertNull($row);
            }
        }

        // The correct code no longer works after the burn.
        $this->assertFalse($service->verifyCode('+86', '013800001234', '654321', 'login'));
    }

    #[Test]
    public function hashed_new_code_verifies(): void
    {
        app(SmsService::class)->sendVerificationCode('+86', '013800001234', 'register');
        $row = VerifyCode::query()->where('account', self::PHONE)->where('type', 'register')->firstOrFail();

        // Recover the plain code is impossible; instead re-issue and check
        // that a Hash::check round-trip works through verifyCode() by
        // planting a known hash directly.
        $row->update(['code' => Hash::make('246810')]);

        $this->assertTrue(app(SmsService::class)->verifyCode('+86', '013800001234', '246810', 'register'));
        $this->assertFalse(app(SmsService::class)->verifyCode('+86', '013800001234', '246811', 'register'));
    }

    #[Test]
    public function expired_codes_are_rejected(): void
    {
        $this->createLegacyCode('111111');
        VerifyCode::query()->where('account', self::PHONE)->update(['created_at' => now()->subMinutes(30)]);

        $this->assertFalse(app(SmsService::class)->verifyCode('+86', '013800001234', '111111', 'login'));
        $this->assertNull(VerifyCode::query()->where('account', self::PHONE)->first());
    }

    #[Test]
    public function wrong_type_is_isolated(): void
    {
        $this->createLegacyCode('222222', 'register');

        $this->assertFalse(app(SmsService::class)->verifyCode('+86', '013800001234', '222222', 'login'));
        $this->assertTrue(app(SmsService::class)->verifyCode('+86', '013800001234', '222222', 'register'));
    }

    /**
     * Plant a legacy plaintext row (pre-hardening data must keep verifying).
     */
    private function createLegacyCode(string $code, string $type = 'login'): void
    {
        VerifyCode::query()->create([
            'account' => self::PHONE,
            'code'    => $code,
            'type'    => $type,
        ]);
    }
}
