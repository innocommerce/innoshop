<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Unit;

use InnoShop\Common\Tests\TestCase;

class PureRouteNameNullSafetyTest extends TestCase
{
    /**
     * Error pages (errors.404/500 and router-level 404s) render the front
     * layout without a matched route, so request()->route() is null.
     * Theme headers (e.g. energix) call pure_route_name() from the layout,
     * which used to crash with "Call to a member function getName() on null"
     * and silently fell back to the bare Symfony error page.
     */
    public function test_pure_route_name_returns_empty_string_without_matched_route(): void
    {
        $this->assertNull(request()->route());

        $this->assertSame('', pure_route_name());
    }
}
