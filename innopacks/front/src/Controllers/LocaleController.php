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
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    /**
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function switch(Request $request): RedirectResponse
    {
        $currentCode = App::getLocale();
        $destCode    = (string) $request->code;

        // Only enabled locales may be activated; anything else falls back to
        // the current one instead of entering the session verbatim.
        if (! in_array($destCode, enabled_locale_codes(), true)) {
            $destCode = $currentCode;
        }

        App::setLocale($destCode);
        session(['locale' => $destCode]);

        return redirect()->to($this->sameOriginTarget($request, $destCode, $currentCode));
    }

    /**
     * Build the redirect target from the Referer's path only.
     *
     * The Referer header is client-controlled, so it must never be used as an
     * absolute URL — that turned this endpoint into an open redirect. Taking
     * just the path (and query) keeps the user on this site; the locale
     * prefix is swapped for the newly selected one.
     */
    protected function sameOriginTarget(Request $request, string $destCode, string $currentCode): string
    {
        $referer = (string) $request->headers->get('referer', '');

        $path  = '/';
        $query = '';
        if ($referer !== '') {
            $path  = (string) (parse_url($referer, PHP_URL_PATH) ?: '/');
            $query = (string) (parse_url($referer, PHP_URL_QUERY) ?? '');
        }

        if (! hide_url_locale() && $currentCode !== $destCode && $currentCode !== '') {
            $newPath = preg_replace('#^/'.preg_quote($currentCode, '#').'(/|$)#', '/'.$destCode.'$1', $path);
            if ($newPath !== null) {
                $path = $newPath;
            }
        }

        return $path.($query !== '' ? '?'.$query : '');
    }
}
