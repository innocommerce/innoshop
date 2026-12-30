<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;
use Plugin\PageBuilder\Services\PageBuilderService;

class PageBuilderServiceTest extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * AC6: opening the designer must not write the demo data to the database.
     * The demo data is only the initial preview of the editor.
     */
    public function test_opening_the_designer_does_not_persist_demo_data(): void
    {
        $data = (new PageBuilderService())->getPageData('home');

        $this->assertDatabaseMissing('settings', [
            'space' => 'page_builder',
            'name'  => 'modules',
        ]);

        // The editor still starts with the demo modules as preview.
        $this->assertNotEmpty($data['design_settings']['modules']);
    }

    /**
     * The explicit "import demo" action still stores the modules.
     */
    public function test_import_demo_action_persists_modules(): void
    {
        (new PageBuilderService())->importDemoData('home');

        $this->assertDatabaseHas('settings', [
            'space' => 'page_builder',
            'name'  => 'modules',
        ]);
    }

    /**
     * Saving the design still stores the modules.
     */
    public function test_saving_the_design_persists_modules(): void
    {
        (new PageBuilderService())->savePageModules([
            ['code' => 'custom_block', 'content' => ['title' => 'Hello'], 'module_id' => 'module-1'],
        ], 'home');

        $this->assertDatabaseHas('settings', [
            'space' => 'page_builder',
            'name'  => 'modules',
        ]);
    }
}
