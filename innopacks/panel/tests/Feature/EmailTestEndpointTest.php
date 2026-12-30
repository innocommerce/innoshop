<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\CreatesAdmin;

/**
 * The email settings card can send a test mail with the SMTP values that are
 * currently on screen, so a fresh SMTP account can be tried before it is
 * saved. The endpoint must never persist anything and must surface the real
 * transport error (e.g. "526 Authentication failure") instead of a generic
 * failure message.
 */
class EmailTestEndpointTest extends TestCase
{
    use CreatesAdmin;

    #[Test]
    public function test_it_rejects_an_invalid_recipient(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->postJson('/panel/settings/test-email', ['email' => 'not-an-email'])
            ->assertStatus(422);
    }

    #[Test]
    public function test_it_sends_a_test_email_with_the_submitted_settings(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->postJson('/panel/settings/test-email', [
            'email'           => 'ops@example.com',
            'smtp_host'       => 'smtp.example.com',
            'smtp_port'       => 465,
            'smtp_username'   => 'sender@example.com',
            'smtp_password'   => 'secret',
            'smtp_encryption' => 'ssl',
        ]);

        $response->assertOk()->assertJson(['success' => true]);
    }

    #[Test]
    public function test_it_does_not_save_the_submitted_settings(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->postJson('/panel/settings/test-email', [
            'email'         => 'ops@example.com',
            'smtp_host'     => 'smtp.example.com',
            'smtp_port'     => 465,
            'smtp_username' => 'sender@example.com',
        ])->assertOk();

        $this->assertNull(system_setting('smtp_host'));
    }

    #[Test]
    public function test_it_reports_the_transport_error(): void
    {
        $admin = $this->createAdmin();

        // Nothing listens on port 1, so the SMTP connection is refused.
        $response = $this->actingAs($admin, 'admin')->postJson('/panel/settings/test-email', [
            'email'         => 'ops@example.com',
            'smtp_host'     => '127.0.0.1',
            'smtp_port'     => 1,
            'smtp_username' => 'sender@example.com',
            'smtp_password' => 'secret',
            'smtp_timeout'  => 1,
        ]);

        $response->assertStatus(400)->assertJson(['success' => false]);
    }

    #[Test]
    public function test_it_uses_the_submitted_sender_address(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->postJson('/panel/settings/test-email', [
            'email'             => 'ops@example.com',
            'smtp_host'         => 'smtp.example.com',
            'smtp_username'     => 'login@example.com',
            'mail_from_address' => 'sender@example.com',
        ])->assertOk();

        $this->assertSame('sender@example.com', config('mail.from.address'));
    }

    #[Test]
    public function test_it_uses_the_store_name_as_the_sender_name(): void
    {
        Mail::fake();
        config(['app.name' => 'InnoShop']);
        \InnoShop\Common\Repositories\SettingRepo::getInstance()->updateValues([
            'store_name' => [
                'en'    => 'SC Selects',
                'zh-cn' => 'SC Selects',
            ],
        ]);

        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->postJson('/panel/settings/test-email', [
            'email'         => 'ops@example.com',
            'smtp_host'     => 'smtp.example.com',
            'smtp_username' => 'sender@example.com',
        ])->assertOk();

        $this->assertSame('SC Selects', config('mail.from.name'));
    }

    #[Test]
    public function test_it_requires_a_mail_host(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->postJson('/panel/settings/test-email', [
            'email'     => 'ops@example.com',
            'smtp_host' => '',
        ]);

        $response->assertStatus(400)->assertJson(['success' => false]);
    }
}
