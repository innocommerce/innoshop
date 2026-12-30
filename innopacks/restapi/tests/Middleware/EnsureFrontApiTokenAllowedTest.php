<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Restapi\Tests\Middleware;

use Database\Factories\CustomerFactory;
use InnoShop\Common\Models\Customer;
use InnoShop\Restapi\Middleware\EnsureFrontApiTokenAllowed;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Laravel\Sanctum\TransientToken;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Dedicated MCP tokens (seller-mcp / supplier-mcp) are scoped credentials:
 * they must not work on the storefront API, where controllers never check
 * tokenCan() and would otherwise treat them as full account credentials.
 */
class EnsureFrontApiTokenAllowedTest extends TestCase
{
    private function createCustomer(): Customer
    {
        return CustomerFactory::new()->create();
    }

    /**
     * @param  array<int, string>  $abilities
     */
    private function bearerHeaders(Customer $customer, array $abilities): array
    {
        $plain = $customer->createToken('test-token', $abilities)->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$plain,
            'Accept'        => 'application/json',
        ];
    }

    /**
     * The host renders api/* HttpExceptions through json_fail(), which uses
     * HTTP 422 with {success: false, message} for backward compatibility.
     */
    private function assertTokenRejected($response): void
    {
        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', trans('restapi::route.token_not_allowed'));
    }

    #[Test]
    public function test_seller_mcp_token_cannot_call_core_storefront_api(): void
    {
        $customer = $this->createCustomer();

        $this->assertTokenRejected(
            $this->getJson('/api/account/me', $this->bearerHeaders($customer, ['seller-mcp']))
        );
    }

    #[Test]
    public function test_supplier_mcp_token_cannot_call_core_storefront_api(): void
    {
        $customer = $this->createCustomer();

        $this->assertTokenRejected(
            $this->getJson('/api/account/me', $this->bearerHeaders($customer, ['supplier-mcp']))
        );
    }

    #[Test]
    public function test_sanctum_acting_as_with_scoped_ability_is_rejected(): void
    {
        Sanctum::actingAs($this->createCustomer(), ['seller-mcp']);

        $this->assertTokenRejected($this->getJson('/api/account/me'));
    }

    #[Test]
    public function test_wildcard_customer_token_still_works(): void
    {
        $customer = $this->createCustomer();
        $headers  = $this->bearerHeaders($customer, ['*']);

        $this->getJson('/api/account/me', $headers)
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    #[Test]
    public function test_default_login_token_still_works(): void
    {
        // AuthController / MiniappController / GlobalFrontData mint tokens
        // without an explicit ability list, which Sanctum stores as ["*"].
        $customer = $this->createCustomer();
        $plain    = $customer->createToken('customer-token')->plainTextToken;

        $this->getJson('/api/account/me', [
            'Authorization' => 'Bearer '.$plain,
            'Accept'        => 'application/json',
        ])->assertOk()->assertJsonPath('success', true);
    }

    #[Test]
    public function test_session_authenticated_customer_is_not_blocked_by_the_guard(): void
    {
        // The core storefront API is token-based (the mobile app and the
        // SPA send "Authorization: Bearer <token>"), so a plain session
        // login is not resolved by auth:sanctum at all. What the guard must
        // never do is block a request that carries a session-backed identity:
        // such a request resolves to a TransientToken, not a
        // PersonalAccessToken, and has no ability list to check.
        $customer = $this->createCustomer();
        $customer->withAccessToken(new TransientToken);

        $this->assertTrue(EnsureFrontApiTokenAllowed::userAllowed($customer));
    }

    #[Test]
    public function test_first_party_tokens_with_wildcard_ability_are_allowed(): void
    {
        $customer = $this->createCustomer();
        $customer->withAccessToken(new PersonalAccessToken([
            'tokenable_id'   => $customer->id,
            'tokenable_type' => $customer->getMorphClass(),
            'name'           => 'customer-token',
            'abilities'      => ['*'],
        ]));

        $this->assertTrue(EnsureFrontApiTokenAllowed::userAllowed($customer));
    }

    #[Test]
    public function test_public_storefront_endpoints_stay_public(): void
    {
        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    #[Test]
    public function test_every_authenticated_restapi_controller_route_carries_the_guard(): void
    {
        $guarded = 0;

        foreach (app('router')->getRoutes() as $route) {
            $uses = $route->getAction('uses');
            if (! is_string($uses) || ! str_starts_with($uses, 'InnoShop\\Restapi\\FrontApiControllers\\')) {
                continue;
            }

            $middleware = $route->gatherMiddleware();
            if (! in_array('auth:sanctum', $middleware, true)) {
                continue;
            }

            $guarded++;
            $this->assertContains(
                EnsureFrontApiTokenAllowed::class,
                $middleware,
                'Route ['.$route->getName().'] must guard against single-purpose MCP tokens'
            );
        }

        $this->assertGreaterThan(30, $guarded, 'Expected to scan the authenticated core storefront routes');
    }

    #[Test]
    public function test_rejection_message_is_translated_in_every_restapi_locale(): void
    {
        $base = __DIR__.'/../../lang';
        $en   = require $base.'/en/route.php';

        $locales = array_values(array_filter(scandir($base), fn (string $dir) => is_dir($base.'/'.$dir) && ! str_starts_with($dir, '.')));
        $this->assertNotEmpty($locales);

        foreach ($locales as $locale) {
            $strings = require "{$base}/{$locale}/route.php";
            $this->assertArrayHasKey('token_not_allowed', $strings, "Locale [{$locale}] misses token_not_allowed");
            $this->assertNotSame('', trim($strings['token_not_allowed']));
            if ($locale !== 'en') {
                $this->assertNotSame($en['token_not_allowed'], $strings['token_not_allowed'], "Locale [{$locale}] must ship a real translation");
            }
        }
    }
}
