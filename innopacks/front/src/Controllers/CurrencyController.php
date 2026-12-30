<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    /**
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function switch(Request $request): RedirectResponse
    {
        $currentCode = current_currency_code();
        $destCode    = (string) $request->code;

        // Only enabled currencies may be activated (case-insensitive match,
        // normalized to the stored code); anything else falls back to the
        // current one instead of entering the session verbatim.
        $matched = currencies()->firstWhere('code', strtolower($destCode))
            ?? currencies()->firstWhere('code', strtoupper($destCode));
        $destCode = $matched->code ?? $currentCode;

        session(['currency' => $destCode]);

        return redirect()->to($this->sameOriginTarget($request));
    }

    /**
     * Build the redirect target from the Referer's path only.
     *
     * The Referer header is client-controlled, so it must never be used as an
     * absolute URL — that turned this endpoint into an open redirect.
     */
    protected function sameOriginTarget(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');

        $path  = '/';
        $query = '';
        if ($referer !== '') {
            $path  = (string) (parse_url($referer, PHP_URL_PATH) ?: '/');
            $query = (string) (parse_url($referer, PHP_URL_QUERY) ?? '');
        }

        return $path.($query !== '' ? '?'.$query : '');
    }
}
