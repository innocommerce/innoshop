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
 * the WhatsApp QR image ride alongside address / telephone / email.
 */
class ContactInfoSettingsFieldsTest extends TestCase
{
    use CreatesAdmin;

    #[Test]
    public function test_the_contact_info_card_exposes_landline_and_whatsapp_qr_fields(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get('/panel/settings');

        $response->assertOk();
        // Both fields live inside the Contact Info card, each rendering exactly
        // one input (the image component's hidden input for whatsapp_qr).
        $response->assertSee('name="contact_landline"', false);
        $response->assertSee('name="whatsapp_qr"', false);

        $content = $response->getContent();
        $this->assertSame(1, substr_count($content, 'name="contact_landline"'));
        $this->assertSame(1, substr_count($content, 'name="whatsapp_qr"'));
    }
}
