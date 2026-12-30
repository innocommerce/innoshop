<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature;

use InnoShop\Common\Repositories\SettingRepo;
use InnoShop\Common\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class MailAccentColorTest extends TestCase
{
    #[Test]
    public function it_returns_the_configured_hex_color(): void
    {
        SettingRepo::getInstance()->updateSystemValue('mail_accent_color', '#1d5bff');

        $this->assertSame('#1D5BFF', mail_accent_color());
    }

    #[Test]
    public function it_expands_a_short_hex_color(): void
    {
        SettingRepo::getInstance()->updateSystemValue('mail_accent_color', '#0af');

        $this->assertSame('#00AAFF', mail_accent_color());
    }

    #[Test]
    public function it_falls_back_when_the_color_is_empty_or_invalid(): void
    {
        SettingRepo::getInstance()->updateSystemValue('mail_accent_color', '');
        $this->assertSame('#944FE8', mail_accent_color());

        SettingRepo::getInstance()->updateSystemValue('mail_accent_color', 'blue');
        $this->assertSame('#944FE8', mail_accent_color());

        SettingRepo::getInstance()->updateSystemValue('mail_accent_color', '#1D5BFF;background:red');
        $this->assertSame('#944FE8', mail_accent_color());
    }
}
