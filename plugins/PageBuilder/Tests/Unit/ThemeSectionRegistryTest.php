<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Log;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class ThemeSectionRegistryTest extends BaseTestCase
{
    private string $fixtureDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        $this->fixtureDir = sys_get_temp_dir().'/pb-registry-'.uniqid();
    }

    protected function tearDown(): void
    {
        ThemeSectionRegistry::flush();

        if ($this->fixtureDir !== '' && is_dir($this->fixtureDir)) {
            $this->deleteDir($this->fixtureDir);
        }

        parent::tearDown();
    }

    private function deleteDir(string $dir): void
    {
        foreach (glob($dir.'/*') ?: [] as $item) {
            is_dir($item) ? $this->deleteDir($item) : unlink($item);
        }
        rmdir($dir);
    }

    private function writeRegistry(string $themeCode, string $content): void
    {
        $dir = $this->fixtureDir.'/'.$themeCode.'/setup';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($dir.'/sections.php', $content);
    }

    /** A theme without a registry file declares no sections at all. */
    public function test_missing_registry_file_returns_empty_array(): void
    {
        $this->assertSame([], ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir));
        $this->assertFalse(ThemeSectionRegistry::exists('lindenhouse', $this->fixtureDir));
    }

    /** A valid registry is normalized into the section contract. */
    public function test_valid_registry_is_normalized(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'title'  => 'Hero',
                    'icon'   => 'bi bi-star',
                    'view'   => 'home.sections.hero',
                    'first'  => true,
                    'fields' => [
                        ['name' => 'heading', 'type' => 'locale-text', 'label' => 'Heading'],
                    ],
                    'preset' => ['heading' => ['en' => 'Hello']],
                ],
                [
                    'code'  => 'trust',
                    'title' => 'Trust',
                    'view'  => 'home.sections.trust',
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(2, $sections);

        $this->assertSame('hero', $sections[0]['code']);
        $this->assertSame('Hero', $sections[0]['title']);
        $this->assertSame('bi bi-star', $sections[0]['icon']);
        $this->assertSame('home.sections.hero', $sections[0]['view']);
        $this->assertTrue($sections[0]['first']);
        $this->assertSame('locale-text', $sections[0]['fields'][0]['type']);
        $this->assertSame(['heading' => ['en' => 'Hello']], $sections[0]['preset']);

        $this->assertSame('trust', $sections[1]['code']);
        $this->assertFalse($sections[1]['first']);
        $this->assertSame([], $sections[1]['fields']);
    }

    /** E1: broken entries are skipped and logged instead of breaking the page. */
    public function test_broken_entries_are_skipped_and_logged(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                ['code' => 'hero', 'view' => 'home.sections.hero'],
                'not-an-array',
                ['view' => 'home.sections.missing-code'],
                ['code' => 'missing-view'],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertSame('hero', $sections[0]['code']);
        Log::shouldHaveReceived('warning')->times(3);
    }

    /** A registry that does not return an array must not blow up. */
    public function test_registry_returning_non_array_is_ignored(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', "<?php\n\nreturn 'oops';");

        $this->assertSame([], ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir));
        Log::shouldHaveReceived('warning')->once();
    }

    /** Fields with an unknown type are dropped, the section itself survives. */
    public function test_unknown_field_type_is_skipped(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'view'   => 'home.sections.hero',
                    'fields' => [
                        ['name' => 'heading', 'type' => 'locale-text'],
                        ['name' => 'color', 'type' => 'not-a-known-type'],
                        ['type' => 'switch'],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertCount(1, $sections[0]['fields']);
        $this->assertSame('heading', $sections[0]['fields'][0]['name']);
    }

    /** T12: a `text` field is a plain single line string (icon classes, ...). */
    public function test_text_field_is_accepted(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'trust',
                    'view'   => 'home.sections.trust',
                    'fields' => [
                        ['name' => 'icon', 'type' => 'text', 'label' => 'Icon'],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertCount(1, $sections[0]['fields']);
        $this->assertSame('text', $sections[0]['fields'][0]['type']);
        $this->assertSame('icon', $sections[0]['fields'][0]['name']);
    }

    /** T13: a list field keeps its item fields and its bounds. */
    public function test_list_field_normalizes_its_item_fields(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'trust',
                    'view'   => 'home.sections.trust',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'label'       => 'Trust items',
                            'item_fields' => [
                                ['name' => 'icon', 'type' => 'text'],
                                ['name' => 'label', 'type' => 'locale-text'],
                            ],
                            'min'         => 1,
                            'max'         => 12,
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);

        $field = $sections[0]['fields'][0];
        $this->assertSame('list', $field['type']);
        $this->assertSame('items', $field['name']);
        $this->assertCount(2, $field['item_fields']);
        $this->assertSame('icon', $field['item_fields'][0]['name']);
        $this->assertSame('text', $field['item_fields'][0]['type']);
        $this->assertSame('label', $field['item_fields'][1]['name']);
        $this->assertSame('locale-text', $field['item_fields'][1]['type']);
        $this->assertSame(1, $field['min']);
        $this->assertSame(12, $field['max']);
    }

    /** A list field may declare reference rows (the current effective values). */
    public function test_list_field_keeps_reference_rows(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'trust',
                    'view'   => 'home.sections.trust',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'label'       => 'Trust items',
                            'reference'   => [
                                ['icon' => 'bi-flower1', 'label' => ['zh-cn' => '天然大豆与油菜蜡', 'en' => 'Natural soy & rapeseed wax']],
                            ],
                            'item_fields' => [
                                ['name' => 'icon', 'type' => 'text'],
                                ['name' => 'label', 'type' => 'locale-text'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);

        $field = $sections[0]['fields'][0];
        $this->assertSame('list', $field['type']);
        $this->assertIsArray($field['reference']);
        $this->assertCount(1, $field['reference']);
        $this->assertSame('bi-flower1', $field['reference'][0]['icon']);
        $this->assertSame('Natural soy & rapeseed wax', $field['reference'][0]['label']['en']);
    }

    /** T13: an item field with an unusable type is skipped, the list survives. */
    public function test_list_field_skips_invalid_item_fields(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'trust',
                    'view'   => 'home.sections.trust',
                    'fields' => [
                        [
                            'name'        => 'items',
                            'type'        => 'list',
                            'item_fields' => [
                                ['name' => 'icon', 'type' => 'text'],
                                ['name' => 'nested', 'type' => 'list'],
                                ['name' => 'weird', 'type' => 'not-a-known-type'],
                                ['type' => 'switch'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertCount(1, $sections[0]['fields']);
        $this->assertCount(1, $sections[0]['fields'][0]['item_fields']);
        $this->assertSame('icon', $sections[0]['fields'][0]['item_fields'][0]['name']);
        Log::shouldHaveReceived('warning')->times(3);
    }

    /** A list field without a usable item field is dropped (it renders nothing). */
    public function test_list_field_without_item_fields_is_skipped(): void
    {
        Log::spy();

        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'trust',
                    'view'   => 'home.sections.trust',
                    'fields' => [
                        ['name' => 'items', 'type' => 'list'],
                        ['name' => 'title', 'type' => 'locale-text'],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertCount(1, $sections[0]['fields']);
        $this->assertSame('title', $sections[0]['fields'][0]['name']);
        Log::shouldHaveReceived('warning')->once();
    }

    /**
     * A section may declare where its content is maintained (`content_note`)
     * and where that place lives (`settings_url`). The registry keeps both.
     */
    public function test_content_location_declarations_are_kept(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'         => 'trust',
                    'title'        => 'Trust',
                    'view'         => 'home.sections.trust',
                    'content_note' => 'Managed on the theme settings page.',
                    'settings_url' => 'themes_settings.index#tab-setting-home',
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertSame('Managed on the theme settings page.', $sections[0]['content_note']);
        $this->assertStringContainsString('themes/settings', $sections[0]['settings_url']);
        $this->assertStringEndsWith('#tab-setting-home', $sections[0]['settings_url']);
    }

    /** A section that declares nothing about its content location still loads. */
    public function test_sections_without_content_location_declarations_are_unaffected(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                ['code' => 'hero', 'title' => 'Hero', 'view' => 'home.sections.hero'],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertSame('', $sections[0]['content_note']);
        $this->assertSame('', $sections[0]['settings_url']);
    }

    /** The registry of a theme can be detected without loading it. */
    public function test_registry_existence_can_be_detected(): void
    {
        $this->writeRegistry('lindenhouse', "<?php\n\nreturn [];");

        $this->assertTrue(ThemeSectionRegistry::exists('lindenhouse', $this->fixtureDir));
        $this->assertFalse(ThemeSectionRegistry::exists('vortex', $this->fixtureDir));
    }
}
