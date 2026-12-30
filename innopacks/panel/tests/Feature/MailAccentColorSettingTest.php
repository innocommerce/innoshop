<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Tests\Feature;

use InnoShop\Common\Repositories\SettingRepo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\CreatesAdmin;

class MailAccentColorSettingTest extends TestCase
{
    use CreatesAdmin;

    #[Test]
    public function the_email_settings_tab_exposes_the_mail_accent_color(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/panel/settings')
            ->assertOk()
            ->assertSee('name="mail_accent_color"', false)
            ->assertSee(__('panel/setting_email.mail_appearance'), false);
    }

    #[Test]
    public function it_saves_a_valid_mail_accent_color(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->put('/panel/settings', [
                'mail_accent_color' => '#1D5BFF',
                'tab'               => 'tab-setting-email',
            ])
            ->assertRedirect();

        $this->assertSame('#1D5BFF', system_setting('mail_accent_color'));
        $this->assertSame('#1D5BFF', mail_accent_color());
    }

    #[Test]
    public function it_rejects_an_invalid_mail_accent_color(): void
    {
        SettingRepo::getInstance()->updateSystemValue('mail_accent_color', '#1D5BFF');
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->from('/panel/settings')
            ->put('/panel/settings', [
                'mail_accent_color' => 'blue',
                'tab'               => 'tab-setting-email',
            ])
            ->assertRedirect('/panel/settings')
            ->assertSessionHasErrors('mail_accent_color');

        $this->assertSame('#1D5BFF', system_setting('mail_accent_color'));
    }
}
