<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use InnoShop\Common\Models\Customer;
use InnoShop\Common\Repositories\SettingRepo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Customer mail used to print APP_NAME. On this site that value is InnoShop,
 * while the storefront brand is the localized store name.
 */
class MailBrandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.name' => 'InnoShop']);
        SettingRepo::getInstance()->updateValues([
            'store_name' => [
                'en'    => 'SC Selects',
                'zh-cn' => 'SC Selects',
            ],
        ]);
    }

    #[Test]
    public function forgotten_mail_uses_the_store_name(): void
    {
        $html = view('mails.forgotten', [
            'code'     => '694247',
            'is_admin' => false,
            'email'    => 'buyer@example.com',
        ])->render();

        $this->assertStringContainsString('SC Selects', $html);
        $this->assertStringNotContainsString('InnoShop', $html);
        $this->assertStringContainsString('694247', $html);
    }

    #[Test]
    public function registration_mail_uses_the_store_name(): void
    {
        $customer = new Customer(['name' => 'Buyer', 'email' => 'buyer@example.com']);

        $html = view('mails.registration', [
            'customer' => $customer,
        ])->render();

        $this->assertStringContainsString('SC Selects', $html);
        $this->assertStringNotContainsString('InnoShop', $html);
    }

    #[Test]
    public function forgotten_mail_uses_the_configured_accent_color(): void
    {
        SettingRepo::getInstance()->updateSystemValue('mail_accent_color', '#1D5BFF');

        $html = view('mails.forgotten', [
            'code'     => '694247',
            'is_admin' => false,
            'email'    => 'buyer@example.com',
        ])->render();

        $this->assertStringContainsString('#1D5BFF', $html);
        $this->assertStringNotContainsString('#944FE8', $html);
    }
}
