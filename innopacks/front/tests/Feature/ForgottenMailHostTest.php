<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use InnoShop\Front\Mail\ForgottenMail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Covers the Host-header reset-mail advisory: the reset button (which carries
 * the one-time code) used to be built with front_route(), whose domain comes
 * from the request — a forged Host header pointed the victim's reset link at
 * an attacker's domain. The link is now rooted at the configured APP_URL.
 */
class ForgottenMailHostTest extends TestCase
{
    #[Test]
    public function reset_link_uses_the_configured_app_url_not_the_request_host(): void
    {
        config(['app.url' => 'https://shop.example.com']);

        // Forge the Host the way an attacker would.
        request()->headers->set('Host', 'evil.example');
        app()->instance('request', request());

        $html = (new ForgottenMail('654321', 'customer@example.com'))->render();

        // The reset anchor must point at the configured domain, and it must
        // still carry the code (that part of the design is unchanged).
        $this->assertMatchesRegularExpression(
            '#href="https://shop\.example\.com[^"]*forgotten[^"]*code=654321#',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '#href="[^"]*evil\.example[^"]*forgotten#',
            $html
        );
    }

    #[Test]
    public function reset_link_keeps_working_when_app_url_has_a_trailing_slash(): void
    {
        config(['app.url' => 'https://shop.example.com/']);

        request()->headers->set('Host', 'evil.example');
        app()->instance('request', request());

        $html = (new ForgottenMail('111222', 'customer@example.com'))->render();

        $this->assertMatchesRegularExpression(
            '#href="https://shop\.example\.com[^"]*forgotten\?code=111222#',
            $html
        );
    }
}
