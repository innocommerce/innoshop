<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Tests\Feature;

use PHPUnit\Framework\TestCase;

class SettingGroupTabsPartialTest extends TestCase
{
    public function test_partial_uses_links_not_bootstrap_tab_panes_and_has_no_inline_styles(): void
    {
        $partial = file_get_contents(dirname(__DIR__, 2).'/resources/views/setting-group-tabs.blade.php');

        $this->assertStringContainsString('card-header-tabs', $partial);
        $this->assertStringContainsString("panel_route(\$tab['route'])", $partial);
        $this->assertStringNotContainsString('data-bs-toggle="tab"', $partial);
        $this->assertStringNotContainsString('style="', $partial);
    }
}
