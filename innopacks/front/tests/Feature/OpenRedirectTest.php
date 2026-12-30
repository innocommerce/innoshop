<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Tests\Feature;

use Illuminate\Http\Request;
use InnoShop\Front\Controllers\CurrencyController;
use InnoShop\Front\Controllers\LocaleController;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Covers the open redirect advisory: the locale/currency switch endpoints
 * used to redirect to the client-controlled Referer verbatim, so a crafted
 * header bounced visitors off the shop's own domain. The redirect target is
 * now the Referer's path only, and switch codes are validated against the
 * enabled lists.
 */
class OpenRedirectTest extends TestCase
{
    #[Test]
    public function locale_switch_redirects_to_the_referer_path_not_the_host(): void
    {
        $request = Request::create('/locales/switch/zh-cn', 'GET');
        $request->headers->set('referer', 'https://evil.example/phish?x=1');

        $response = (new LocaleController)->switch($request);

        $this->assertSame(302, $response->getStatusCode());
        $target = $response->getTargetUrl();
        $this->assertStringNotContainsString('evil.example', $target);
        $this->assertStringEndsWith('/phish?x=1', $target);
    }

    #[Test]
    public function locale_switch_without_referer_falls_back_to_root(): void
    {
        $request = Request::create('/locales/switch/zh-cn', 'GET');

        $response = (new LocaleController)->switch($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/', (string) (parse_url($response->getTargetUrl(), PHP_URL_PATH) ?: '/'));
    }

    #[Test]
    public function locale_switch_ignores_unknown_locale_codes(): void
    {
        $request = Request::create('/locales/switch/not-a-locale', 'GET');

        (new LocaleController)->switch($request);

        // The bogus code must not enter the session.
        $this->assertNotSame('not-a-locale', (string) session('locale'));
    }

    #[Test]
    public function locale_switch_activates_an_enabled_locale(): void
    {
        $enabled = enabled_locale_codes();
        $target  = $enabled[0] ?? 'en';

        $request = Request::create("/locales/switch/{$target}", 'GET');
        (new LocaleController)->switch($request);

        $this->assertSame($target, (string) session('locale'));
    }

    #[Test]
    public function currency_switch_redirects_to_the_referer_path_not_the_host(): void
    {
        $request = Request::create('/currencies/switch/usd', 'GET');
        $request->headers->set('referer', 'https://evil.example/phish?x=1');

        $response = (new CurrencyController)->switch($request);

        $this->assertSame(302, $response->getStatusCode());
        $target = $response->getTargetUrl();
        $this->assertStringNotContainsString('evil.example', $target);
        $this->assertStringEndsWith('/phish?x=1', $target);
    }

    #[Test]
    public function currency_switch_ignores_unknown_currency_codes(): void
    {
        $request = Request::create('/currencies/switch/xxx', 'GET');

        (new CurrencyController)->switch($request);

        $this->assertNotSame('xxx', (string) session('currency'));
    }

    #[Test]
    public function currency_switch_activates_an_enabled_currency(): void
    {
        $currency = currencies()->first();
        $this->assertNotNull($currency);

        $request = Request::create("/currencies/switch/{$currency->code}", 'GET');
        (new CurrencyController)->switch($request);

        $this->assertSame($currency->code, (string) session('currency'));
    }
}
