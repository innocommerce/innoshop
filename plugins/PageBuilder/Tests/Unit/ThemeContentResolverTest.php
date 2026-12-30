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
use Plugin\PageBuilder\Support\ThemeContentResolver;
use Plugin\PageBuilder\Support\ThemeLayoutResolver;
use Plugin\PageBuilder\Support\ThemeLayoutStore;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;

class ThemeContentResolverTest extends BaseTestCase
{
    use RefreshDatabase;

    private string $fixtureDir = '';

    /**
     * A section declaration covering the whole field vocabulary v1.
     *
     * @var array
     */
    private array $section = [
        'code'  => 'hero',
        'title' => 'Hero',
        'view'  => 'home.sections.hero',
        'first' => false,
        'preset' => [],
        'fields' => [
            ['name' => 'title', 'type' => 'locale-text', 'label' => 'Title', 'label_key' => '', 'description' => '', 'default' => null, 'options' => []],
            ['name' => 'subtitle', 'type' => 'locale-textarea', 'label' => 'Subtitle', 'label_key' => '', 'description' => '', 'default' => null, 'options' => []],
            ['name' => 'image', 'type' => 'image', 'label' => 'Image', 'label_key' => '', 'description' => '', 'default' => null, 'options' => []],
            ['name' => 'cta', 'type' => 'link', 'label' => 'CTA', 'label_key' => '', 'description' => '', 'default' => null, 'options' => []],
            ['name' => 'visible', 'type' => 'switch', 'label' => 'Visible', 'label_key' => '', 'description' => '', 'default' => true, 'options' => []],
            ['name' => 'columns', 'type' => 'number', 'label' => 'Columns', 'label_key' => '', 'description' => '', 'default' => 3, 'options' => []],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        ThemeSectionRegistry::flush();
        $this->fixtureDir = sys_get_temp_dir().'/pb-content-'.uniqid();

        // The plugin is not booted inside the test process (installed() = false),
        // so its helper functions have to be registered manually.
        require_once base_path('plugins/PageBuilder/helpers.php');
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

    /**
     * @param  array  $instances
     */
    private function storeLayout(string $themeCode, array $instances): void
    {
        ThemeLayoutStore::save($themeCode, $instances);
    }

    /** T11: a locale-text field resolves to the value of the current locale. */
    public function test_locale_text_resolves_to_the_current_locale(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'title' => ['zh_cn' => '中文标题', 'en' => 'English title'],
        ], 'zh_cn', 'en');

        $this->assertSame('中文标题', $resolved['title']);
    }

    /** T11: a missing current locale falls back to the front locale. */
    public function test_locale_text_falls_back_to_the_front_locale(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'title' => ['en' => 'English title'],
        ], 'fr', 'en');

        $this->assertSame('English title', $resolved['title']);
    }

    /** T11: an empty current locale falls back to the front locale as well. */
    public function test_empty_current_locale_falls_back_to_the_front_locale(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'title' => ['zh_cn' => '', 'en' => 'English title'],
        ], 'zh_cn', 'en');

        $this->assertSame('English title', $resolved['title']);
    }

    /** T11: when neither locale has a value, any non-empty value is used. */
    public function test_locale_text_falls_back_to_any_non_empty_value(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'title' => ['zh_cn' => '', 'de' => 'Deutsch'],
        ], 'zh_cn', 'en');

        $this->assertSame('Deutsch', $resolved['title']);
    }

    /** T11: a locale-textarea behaves like a locale-text but keeps line breaks. */
    public function test_locale_textarea_resolves_like_text(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'subtitle' => ['zh_cn' => "第一行\n第二行"],
        ], 'zh_cn', 'en');

        $this->assertSame("第一行\n第二行", $resolved['subtitle']);
    }

    /** T11: image / link / switch / number keep their value. */
    public function test_non_localized_fields_pass_through(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'image'   => 'images/banner.jpg',
            'cta'     => ['type' => 'custom', 'value' => 'https://example.com', 'text' => ['zh_cn' => '去看看'], 'new_window' => true],
            'visible' => 1,
            'columns' => '4',
        ], 'zh_cn', 'en');

        $this->assertSame('images/banner.jpg', $resolved['image']);
        $this->assertSame('custom', $resolved['cta']['type']);
        $this->assertSame('https://example.com', $resolved['cta']['value']);
        $this->assertSame('去看看', $resolved['cta']['text']);
        $this->assertTrue($resolved['visible']);
        $this->assertSame(4, $resolved['columns']);
    }

    /** T11: an empty content stays empty — the theme partial self-fetches then. */
    public function test_empty_content_stays_empty(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [], 'zh_cn', 'en');

        $this->assertSame([], $resolved);
    }

    /** T11: fields the instance does not carry fall back to the registry default. */
    public function test_missing_fields_fall_back_to_the_registry_default(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'title' => ['zh_cn' => '中文标题'],
        ], 'zh_cn', 'en');

        $this->assertSame('中文标题', $resolved['title']);
        $this->assertTrue($resolved['visible']);
        $this->assertSame(3, $resolved['columns']);
    }

    /** T11: content the registry does not declare is handed to the theme untouched. */
    public function test_undeclared_fields_are_preserved(): void
    {
        $resolved = ThemeContentResolver::resolve($this->section, [
            'custom_key' => 'keep me',
        ], 'zh_cn', 'en');

        $this->assertSame('keep me', $resolved['custom_key']);
    }

    /**
     * A section declaration with a list field (field vocabulary v2).
     *
     * @var array
     */
    private array $listSection = [
        'code'  => 'trust',
        'title' => 'Trust',
        'view'  => 'home.sections.trust',
        'first' => false,
        'preset' => [],
        'fields' => [
            [
                'name'        => 'items',
                'type'        => 'list',
                'label'       => 'Items',
                'label_key'   => '',
                'description' => '',
                'default'     => null,
                'options'     => [],
                'min'         => 0,
                'max'         => 12,
                'item_fields' => [
                    ['name' => 'icon', 'type' => 'text', 'label' => 'Icon', 'default' => null, 'options' => []],
                    ['name' => 'label', 'type' => 'locale-text', 'label' => 'Label', 'default' => null, 'options' => []],
                ],
            ],
        ],
    ];

    /** T14: every list item is resolved with its own field types. */
    public function test_list_field_resolves_every_item(): void
    {
        $resolved = ThemeContentResolver::resolve($this->listSection, [
            'items' => [
                ['icon' => 'bi-flower1', 'label' => ['zh_cn' => '中文', 'en' => 'English']],
                ['icon' => 'bi-truck', 'label' => ['en' => 'Truck']],
            ],
        ], 'zh_cn', 'en');

        $this->assertCount(2, $resolved['items']);
        $this->assertSame('bi-flower1', $resolved['items'][0]['icon']);
        $this->assertSame('中文', $resolved['items'][0]['label']);
        $this->assertSame('Truck', $resolved['items'][1]['label']);
    }

    /** T14: an empty list stays empty — the theme partial falls back then. */
    public function test_empty_list_stays_empty(): void
    {
        $resolved = ThemeContentResolver::resolve($this->listSection, [
            'items' => [],
        ], 'zh_cn', 'en');

        $this->assertSame([], $resolved['items']);
    }

    /** T15: a copy pre-fills the list with the registry default. */
    public function test_list_field_falls_back_to_the_registry_default_for_copies(): void
    {
        $section = $this->listSection;
        $section['fields'][0]['default'] = [
            ['icon' => 'bi-star', 'label' => 'Star'],
        ];

        $resolved = ThemeContentResolver::resolve($section, ['title' => 'kept'], 'zh_cn', 'en', true);

        $this->assertCount(1, $resolved['items']);
        $this->assertSame('bi-star', $resolved['items'][0]['icon']);
        $this->assertSame('Star', $resolved['items'][0]['label']);
    }

    /** T15: a native instance is not pre-filled — the theme panel stays authoritative. */
    public function test_list_field_is_not_prefilled_for_native_instances(): void
    {
        $section = $this->listSection;
        $section['fields'][0]['default'] = [
            ['icon' => 'bi-star', 'label' => 'Star'],
        ];

        $resolved = ThemeContentResolver::resolve($section, ['title' => 'kept'], 'zh_cn', 'en', false);

        $this->assertSame([], $resolved['items']);
    }

    /** A `text` field stays a plain string — no locale resolution. */
    public function test_text_field_stays_a_plain_string(): void
    {
        $section = $this->listSection;
        $section['fields'][] = [
            'name' => 'icon', 'type' => 'text', 'label' => 'Icon', 'default' => null, 'options' => [],
        ];

        $resolved = ThemeContentResolver::resolve($section, ['icon' => 'bi-shield-check'], 'zh_cn', 'en');

        $this->assertSame('bi-shield-check', $resolved['icon']);
    }

    /** T11: the layout items hand the resolved content to the theme partial. */
    public function test_layout_items_expose_the_resolved_content(): void
    {
        session(['locale' => 'zh_cn']);

        $dir = $this->fixtureDir.'/lindenhouse/setup';
        mkdir($dir, 0777, true);
        file_put_contents($dir.'/sections.php', "<?php\n\nreturn [\n"
            ."    ['code' => 'hero', 'view' => 'home.sections.hero', 'fields' => [\n"
            ."        ['name' => 'title', 'type' => 'locale-text'],\n"
            ."    ]],\n"
            ."];\n");

        $this->storeLayout('lindenhouse', [
            ['id' => 'sec_hero_1', 'code' => 'hero', 'origin' => 'theme', 'visible' => true, 'content' => ['title' => ['zh_cn' => '中文标题', 'en' => 'English']]],
        ]);

        $items = ThemeLayoutResolver::items('lindenhouse', $this->fixtureDir, false);

        $this->assertCount(1, $items);
        $this->assertSame('中文标题', $items[0]['data']['content']['title']);
        $this->assertSame(
            ['zh_cn' => '中文标题', 'en' => 'English'],
            $items[0]['data']['instance']['content']['title']
        );
    }
}
