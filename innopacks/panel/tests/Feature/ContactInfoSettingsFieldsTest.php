<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\CreatesAdmin;

/**
 * The basic settings "Contact Information" card owns the platform-wide
 * contact details shown on the storefront contact card: the landline and
 * the WhatsApp account ride alongside address / telephone / email.
 */
class ContactInfoSettingsFieldsTest extends TestCase
{
    use CreatesAdmin;

    #[Test]
    public function test_the_contact_info_card_exposes_landline_and_whatsapp_fields(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get('/panel/settings');

        $response->assertOk();
        // Both fields live inside the Contact Info card, each rendering exactly one input.
        $response->assertSee('name="contact_landline"', false);
        $response->assertSee('name="whatsapp"', false);
        $response->assertDontSee('name="whatsapp_qr"', false);

        $content = $response->getContent();
        $this->assertSame(1, substr_count($content, 'name="contact_landline"'));
        $this->assertSame(1, substr_count($content, 'name="whatsapp"'));
    }

    #[Test]
    public function test_platform_whatsapp_setting_can_be_saved_and_cleared(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->put(route('panel.settings.update'), ['whatsapp' => '+86 138-0013-8000'])
            ->assertRedirect();

        $this->assertSame('+86 138-0013-8000', system_setting('whatsapp'));

        $this->actingAs($admin, 'admin')
            ->put(route('panel.settings.update'), ['whatsapp' => ''])
            ->assertRedirect();

        $this->assertSame('', (string) system_setting('whatsapp'));
    }
}
