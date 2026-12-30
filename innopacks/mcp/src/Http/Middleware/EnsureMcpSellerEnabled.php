<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Mcp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use InnoShop\Mcp\McpAccess;
use Symfony\Component\HttpFoundation\Response;

/**
 * MCP is opt-in: hidden (404) unless explicitly enabled in system settings.
 *
 * This variant guards the merchant-facing endpoints (/seller/mcp,
 * /supplier/mcp). They have their own switch so a store can expose the shop
 * owner's own data to an MCP client without opening the admin endpoint to
 * the same audience.
 */
class EnsureMcpSellerEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! McpAccess::sellerEnabled()) {
            abort(404);
        }

        return $next($request);
    }
}
