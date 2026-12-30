<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Plugin\Tests\Core;

use InnoShop\Plugin\Core\Plugin;
use InnoShop\Plugin\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class PluginTest extends TestCase
{
    #[Test]
    public function test_plugin_class_exists(): void
    {
        $this->assertTrue(class_exists(Plugin::class));
    }

    #[Test]
    public function test_has_types_constant(): void
    {
        $this->assertTrue(defined(Plugin::class.'::TYPES'));
        $this->assertIsArray(Plugin::TYPES);
        $this->assertContains('feature', Plugin::TYPES);
        $this->assertContains('payment', Plugin::TYPES);
        $this->assertContains('shipping', Plugin::TYPES);
        $this->assertContains('price', Plugin::TYPES);
        $this->assertContains('orderfee', Plugin::TYPES);
        $this->assertContains('marketing', Plugin::TYPES);
        $this->assertContains('service', Plugin::TYPES);
    }

    #[Test]
    public function test_has_type_mapping_constant(): void
    {
        $this->assertTrue(defined(Plugin::class.'::TYPE_MAPPING'));
        $this->assertIsArray(Plugin::TYPE_MAPPING);
        $this->assertArrayHasKey('fee', Plugin::TYPE_MAPPING);
        $this->assertEquals('orderfee', Plugin::TYPE_MAPPING['fee']);
        $this->assertEquals('orderfee', Plugin::TYPE_MAPPING['discount']);
        $this->assertEquals('service', Plugin::TYPE_MAPPING['translator']);
        $this->assertEquals('service', Plugin::TYPE_MAPPING['intelli']);
        $this->assertEquals('feature', Plugin::TYPE_MAPPING['social']);
        $this->assertEquals('feature', Plugin::TYPE_MAPPING['language']);
    }

    #[Test]
    public function test_has_set_type_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setType'));
    }

    #[Test]
    public function test_has_get_type_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getType'));
    }

    #[Test]
    public function test_has_set_code_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setCode'));
    }

    #[Test]
    public function test_has_get_code_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getCode'));
    }

    #[Test]
    public function test_has_set_name_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setName'));
    }

    #[Test]
    public function test_has_get_name_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getName'));
    }

    #[Test]
    public function test_has_set_description_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setDescription'));
    }

    #[Test]
    public function test_has_get_description_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getDescription'));
    }

    #[Test]
    public function test_has_set_author_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setAuthor'));
    }

    #[Test]
    public function test_has_get_author_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getAuthor'));
    }

    #[Test]
    public function test_has_get_author_name_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getAuthorName'));
    }

    #[Test]
    public function test_has_get_author_email_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getAuthorEmail'));
    }

    #[Test]
    public function test_has_set_icon_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setIcon'));
    }

    #[Test]
    public function test_has_get_icon_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getIcon'));
    }

    #[Test]
    public function test_has_set_version_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setVersion'));
    }

    #[Test]
    public function test_has_get_version_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getVersion'));
    }

    #[Test]
    public function test_has_set_dirname_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setDirname'));
    }

    #[Test]
    public function test_has_get_dirname_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getDirname'));
    }

    #[Test]
    public function test_has_get_path_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getPath'));
    }

    #[Test]
    public function test_has_set_installed_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setInstalled'));
    }

    #[Test]
    public function test_has_set_enabled_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setEnabled'));
    }

    #[Test]
    public function test_has_get_enabled_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getEnabled'));
    }

    #[Test]
    public function test_has_set_priority_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setPriority'));
    }

    #[Test]
    public function test_has_get_priority_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getPriority'));
    }

    #[Test]
    public function test_has_set_fields_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'setFields'));
    }

    #[Test]
    public function test_has_get_fields_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getFields'));
    }

    #[Test]
    public function test_has_get_boot_file_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getBootFile'));
    }

    #[Test]
    public function test_has_get_field_view_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getFieldView'));
    }

    #[Test]
    public function test_has_get_field_view_path_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getFieldViewPath'));
    }

    #[Test]
    public function test_has_validate_config_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'validateConfig'));
    }

    #[Test]
    public function test_has_validate_fields_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'validateFields'));
    }

    #[Test]
    public function test_has_to_array_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'toArray'));
    }

    #[Test]
    public function test_has_handle_label_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'handleLabel'));
    }

    #[Test]
    public function test_has_get_readme_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getReadme'));
    }

    #[Test]
    public function test_has_get_readme_path_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getReadmePath'));
    }

    #[Test]
    public function test_has_get_readme_html_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getReadmeHtml'));
    }

    #[Test]
    public function test_has_get_developer_doc_html_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getDeveloperDocHtml'));
        $this->assertTrue(method_exists(Plugin::class, 'getDeveloperDoc'));
        $this->assertTrue(method_exists(Plugin::class, 'getDeveloperDocPath'));
    }

    #[Test]
    public function test_resolve_doc_file_matches_exact_case(): void
    {
        $plugin = $this->pluginAtDir(['README.md' => '# exact']);

        $resolved = $this->resolveDocFile($plugin, 'README.md');

        $this->assertSame('README.md', basename($resolved));
        $this->assertFileExists($resolved);
    }

    #[Test]
    public function test_resolve_doc_file_finds_lowercase_readme(): void
    {
        // Linux regression (ext4 is case-sensitive): plugin ships readme.md
        // while the panel looks up README.md. macOS APFS masks this locally
        // by letting the exact-case file_exists hit already, so assert the
        // contract (resolvable + right content + case-insensitive match)
        // rather than a specific on-disk spelling.
        $plugin = $this->pluginAtDir(['readme.md' => '# lowercase']);

        $resolved = $this->resolveDocFile($plugin, 'README.md');

        $this->assertFileExists($resolved);
        $this->assertSame('# lowercase', file_get_contents($resolved));
        $this->assertSame(0, strcasecmp(basename($resolved), 'README.md'));
    }

    #[Test]
    public function test_resolve_doc_file_finds_mixed_case_dev_doc(): void
    {
        $plugin = $this->pluginAtDir(['Dev.MD' => '# dev']);

        $resolved = $this->resolveDocFile($plugin, 'dev.md');

        $this->assertFileExists($resolved);
        $this->assertSame('# dev', file_get_contents($resolved));
        $this->assertSame(0, strcasecmp(basename($resolved), 'dev.md'));
    }

    #[Test]
    public function test_resolve_doc_file_returns_default_path_when_missing(): void
    {
        $plugin = $this->pluginAtDir(['config.json' => '{}']);

        $resolved = $this->resolveDocFile($plugin, 'README.md');

        $this->assertStringEndsWith('README.md', $resolved);
        $this->assertFileDoesNotExist($resolved);
    }

    /**
     * Build a Core\Plugin instance pointed at a temporary fixture directory,
     * bypassing the constructor (its Validator facade needs a booted app; the
     * path-resolution logic under test only reads the path property).
     *
     * @param  array<string, string>  $files  name => content
     */
    private function pluginAtDir(array $files): Plugin
    {
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'innoshop-plugin-doc-'.uniqid();
        mkdir($dir, 0777, true);
        foreach ($files as $name => $content) {
            file_put_contents($dir.DIRECTORY_SEPARATOR.$name, $content);
        }

        /** @var Plugin $plugin */
        $plugin = (new \ReflectionClass(Plugin::class))->newInstanceWithoutConstructor();

        $pathProp = new \ReflectionProperty(Plugin::class, 'path');
        $pathProp->setValue($plugin, $dir);

        return $plugin;
    }

    /**
     * Invoke the private case-insensitive doc resolver.
     */
    private function resolveDocFile(Plugin $plugin, string $fileName): string
    {
        $method = new \ReflectionMethod(Plugin::class, 'resolveDocFile');

        return $method->invoke($plugin, $fileName);
    }

    #[Test]
    public function test_has_get_menu_url_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getMenuUrl'));
    }

    #[Test]
    public function test_has_get_edit_url_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getEditUrl'));
    }

    #[Test]
    public function test_has_get_first_letter_method(): void
    {
        $this->assertTrue(method_exists(Plugin::class, 'getFirstLetter'));
    }

    #[Test]
    public function test_implements_arrayable(): void
    {
        $interfaces = class_implements(Plugin::class);
        $this->assertContains('Illuminate\Contracts\Support\Arrayable', $interfaces);
    }

    #[Test]
    public function test_implements_array_access(): void
    {
        $interfaces = class_implements(Plugin::class);
        $this->assertContains('ArrayAccess', $interfaces);
    }
}
