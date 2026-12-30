<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Restapi\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps single-purpose personal access tokens (such as seller-mcp or
 * supplier-mcp) off the general storefront API.
 *
 * First-party customer tokens (login, register, miniapp, GlobalFrontData)
 * are minted with the wildcard ability, and stateful SPA sessions resolve
 * to a TransientToken rather than a PersonalAccessToken; both keep working.
 * Dedicated tokens must only reach the endpoint their ability was issued
 * for — the storefront controllers never call tokenCan(), so without this
 * guard any valid customer token would act as a full account credential.
 */
class EnsureFrontApiTokenAllowed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof Authenticatable && ! self::userAllowed($user)) {
            abort(403, trans('restapi::route.token_not_allowed'));
        }

        return $next($request);
    }

    /**
     * Controllers that authenticate via auth('sanctum') inline (instead of
     * the auth:sanctum route middleware) can apply the same check directly.
     */
    public static function userAllowed(Authenticatable $user): bool
    {
        $token = $user->currentAccessToken();

        return ! $token instanceof PersonalAccessToken
            || in_array('*', $token->abilities ?? [], true);
    }
}
