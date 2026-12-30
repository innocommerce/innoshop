<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Tests\Feature;

use InnoShop\Mcp\McpAccess;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\CreatesAdmin;

/**
 * The tools settings page gives MCP its own tab: the MCP card used to sit
 * inside the AI tab, so it was only visible when the AI pack was installed.
 */
class McpSettingsTabTest extends TestCase
{
    use CreatesAdmin;

    #[Test]
    public function test_the_settings_page_offers_a_dedicated_mcp_tab(): void
    {
        // The pack providers register their view namespaces only on the
        // first boot of the process (a static guard), so a test running
        // after another one can lose them. The enterprise pack injects a
        // settings tab, so its views must be available here.
        if (! view()->exists('enterprise::panel.settings.branding_nav')) {
            view()->addNamespace('enterprise', base_path('innopacks/enterprise/resources/views'));
        }

        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get('/panel/settings');

        $response->assertOk();
        $response->assertSee('id="mcp-tools-tab"', false);
        $response->assertSee('data-target="#mcp-tools"', false);
        $response->assertSee('id="mcp-tools"', false);
        $response->assertSee('name="mcp_enabled"', false);
        $response->assertSee('name="mcp_seller_enabled"', false);
        $response->assertSee(url('/mcp'), false);
        $response->assertSee(url(McpAccess::sellerEndpointPath()), false);

        $content = $response->getContent();

        // One tab pane, and one switch per setting: the switch component
        // renders a checkbox plus a hidden field of the same name.
        $this->assertSame(1, substr_count($content, 'id="mcp-tools"'));
        $this->assertSame(2, substr_count($content, 'name="mcp_enabled"'));
        $this->assertSame(2, substr_count($content, 'name="mcp_seller_enabled"'));
    }
}
