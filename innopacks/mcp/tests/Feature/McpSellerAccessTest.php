<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Mcp\Tests\Feature;

use InnoShop\Mcp\McpAccess;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The merchant MCP endpoints (/seller/mcp, /supplier/mcp) have their own
 * switch, separate from the admin endpoint /mcp.
 */
class McpSellerAccessTest extends TestCase
{
    #[Test]
    public function test_merchant_switch_is_off_when_nothing_is_configured(): void
    {
        config(['inno.system.mcp_enabled' => false]);
        config(['inno.system.mcp_seller_enabled' => null]);

        $this->assertFalse(McpAccess::sellerEnabled());
    }

    #[Test]
    public function test_merchant_switch_follows_the_admin_switch_until_it_is_configured(): void
    {
        config(['inno.system.mcp_enabled' => true]);
        config(['inno.system.mcp_seller_enabled' => null]);

        $this->assertTrue(McpAccess::sellerEnabled());

        config(['inno.system.mcp_enabled' => false]);

        $this->assertFalse(McpAccess::sellerEnabled());
    }

    #[Test]
    public function test_merchant_switch_can_be_closed_while_the_admin_endpoint_stays_open(): void
    {
        config(['inno.system.mcp_enabled' => true]);
        config(['inno.system.mcp_seller_enabled' => false]);

        $this->assertTrue(McpAccess::enabled());
        $this->assertFalse(McpAccess::sellerEnabled());
    }

    #[Test]
    public function test_merchant_switch_can_be_opened_while_the_admin_endpoint_stays_closed(): void
    {
        config(['inno.system.mcp_enabled' => false]);
        config(['inno.system.mcp_seller_enabled' => true]);

        $this->assertFalse(McpAccess::enabled());
        $this->assertTrue(McpAccess::sellerEnabled());
    }

    #[Test]
    public function test_the_settings_card_carries_both_switches_and_both_endpoints(): void
    {
        $expectedPath = class_exists('InnoShop\\Seller\\Server\\SellerMcpServer') ? '/seller/mcp' : '/supplier/mcp';

        $this->assertSame($expectedPath, McpAccess::sellerEndpointPath());

        $html = view('mcp::settings._tools')->render();

        $this->assertStringContainsString('name="mcp_enabled"', $html);
        $this->assertStringContainsString('name="mcp_seller_enabled"', $html);
        $this->assertStringContainsString(url('/mcp'), $html);
        $this->assertStringContainsString(url($expectedPath), $html);
    }

    #[Test]
    public function test_every_locale_ships_the_merchant_switch_strings(): void
    {
        $base = __DIR__.'/../../lang';
        $en   = require $base.'/en/setting.php';

        $locales = array_values(array_filter(scandir($base), fn (string $dir) => is_dir($base.'/'.$dir) && ! str_starts_with($dir, '.')));
        $this->assertNotEmpty($locales);

        foreach ($locales as $locale) {
            $strings = require "{$base}/{$locale}/setting.php";

            foreach (['enable_mcp_seller', 'enable_mcp_seller_hint', 'admin_endpoint_url', 'seller_endpoint_url'] as $key) {
                $this->assertArrayHasKey($key, $strings, "Locale [{$locale}] misses [{$key}]");
                $this->assertNotSame('', trim($strings[$key]));
            }

            $this->assertSame(
                array_keys($en),
                array_keys($strings),
                "Locale [{$locale}] must carry the same keys as en"
            );
        }
    }
}
