<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Services;

use InnoShop\Common\CommonServiceProvider;
use InnoShop\Common\Repositories\SettingRepo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The sender address of outgoing mail used to be forced to the SMTP username,
 * so a provider that only accepts one verified sender could not be used when
 * the login address differed from the sender address. It is configurable on
 * its own now, with a fallback to the previous behaviour.
 */
class MailSenderAddressTest extends TestCase
{
    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        SettingRepo::getInstance()->updateValues([
            'email_engine'    => 'smtp',
            'email'           => 'store@example.com',
            'smtp_username'   => 'login@example.com',
            'smtp_host'       => 'smtp.example.com',
            'smtp_port'       => 465,
            'smtp_password'   => 'secret',
            'smtp_encryption' => 'ssl',
        ]);
    }

    #[Test]
    public function test_the_configured_sender_address_wins(): void
    {
        SettingRepo::getInstance()->updateValues(['mail_from_address' => 'sender@example.com']);

        $this->refreshMailConfig();

        $this->assertSame('sender@example.com', config('mail.from.address'));
    }

    #[Test]
    public function test_it_falls_back_to_the_smtp_username(): void
    {
        SettingRepo::getInstance()->updateValues(['mail_from_address' => '']);

        $this->refreshMailConfig();

        $this->assertSame('login@example.com', config('mail.from.address'));
    }

    #[Test]
    public function test_it_falls_back_to_the_store_email_for_other_engines(): void
    {
        SettingRepo::getInstance()->updateValues([
            'email_engine'      => 'log',
            'mail_from_address' => '',
        ]);

        $this->refreshMailConfig();

        $this->assertSame('store@example.com', config('mail.from.address'));
    }


    #[Test]
    public function test_sender_name_uses_the_store_name(): void
    {
        config(['app.name' => 'InnoShop']);
        SettingRepo::getInstance()->updateValues([
            'front_locale' => 'en',
            'store_name'   => [
                'en'    => 'SC Selects',
                'zh-cn' => 'SC Selects',
            ],
        ]);

        $this->refreshMailConfig();

        $this->assertSame('SC Selects', config('mail.from.name'));
        $this->assertStringNotContainsString('InnoShop', (string) config('mail.from.name'));
    }

    #[Test]
    public function test_sender_name_falls_back_to_the_app_name_when_store_name_is_empty(): void
    {
        config(['app.name' => 'InnoShop']);
        SettingRepo::getInstance()->updateValues([
            'store_name' => [
                'en'    => '',
                'zh-cn' => '',
            ],
        ]);

        $this->refreshMailConfig();

        $this->assertSame('InnoShop', config('mail.from.name'));
    }

    /**
     * The mail configuration is built while the service provider boots, so it
     * has to be rebuilt after the settings changed.
     *
     * @return void
     */
    private function refreshMailConfig(): void
    {
        $provider = new CommonServiceProvider($this->app);
        $method   = new \ReflectionMethod($provider, 'loadMailSettings');
        $method->setAccessible(true);
        $method->invoke($provider);
    }
}
