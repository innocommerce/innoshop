<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Plugin\Core;

use ArrayAccess;
use Exception;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InnoShop\Plugin\Repositories\PluginRepo;
use InnoShop\Plugin\Repositories\SettingRepo;

final class Plugin implements Arrayable, ArrayAccess
{
    public const TYPES = [
        // 核心交易
        'payment',        // 支付方式
        'shipping',       // 配送方式

        // 价格费用（核心协调类型）
        'price',          // 商品价格
        'orderfee',       // 订单费用

        // 扩展功能
        'marketing',      // 营销推广
        'service',        // 外部服务
        'feature',        // 功能扩展
    ];

    // 旧类型到新类型的映射（兼容旧插件）
    public const TYPE_MAPPING = [
        'fee'        => 'orderfee',
        'discount'   => 'orderfee',
        'translator' => 'service',
        'intelli'    => 'service',
        'social'     => 'feature',
        'language'   => 'feature',
    ];

    protected string $type;

    protected string $path;

    protected string $code;

    protected string $icon;

    protected string $author;

    protected array|string $name;

    protected array|string $description;

    protected array $packageInfo;

    protected string $dirName;

    protected bool $installed;

    protected bool $enabled;

    protected int $priority;

    protected string $version;

    protected array $fields = [];

    protected string $authorName = '';

    protected string $authorEmail = '';

    public function __construct(string $path, array $packageInfo)
    {
        $this->path        = $path;
        $this->packageInfo = $packageInfo;
        $this->validateConfig();
    }

    public function __get($name)
    {
        return $this->packageInfoAttribute(Str::snake($name, '-'));
    }

    public function packageInfoAttribute($name)
    {
        return Arr::get($this->packageInfo, $name);
    }

    /**
     * Set plugin Type
     *
     * @throws Exception
     */
    public function setType(string $type): self
    {
        // 兼容旧类型，自动映射到新类型
        if (isset(self::TYPE_MAPPING[$type])) {
            $type = self::TYPE_MAPPING[$type];
        }

        if (! in_array($type, self::TYPES)) {
            throw new Exception('Invalid plugin type, must be one of '.implode(',', self::TYPES));
        }
        $this->type = $type;

        return $this;
    }

    /**
     * @param  string  $dirName
     * @return $this
     */
    public function setDirname(string $dirName): self
    {
        $this->dirName = $dirName;

        return $this;
    }

    /**
     * @param  string  $code
     * @return $this
     */
    public function setCode(string $code): self
    {
        $this->code = $code;

        return $this;
    }

    /**
     * @param  string|array  $name
     * @return $this
     */
    public function setName(string|array $name): self
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @param  string|array  $description
     * @return $this
     */
    public function setDescription(string|array $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @param  string|null  $icon
     * @return $this
     */
    public function setIcon(?string $icon): self
    {
        $this->icon = $icon ?? '';

        return $this;
    }

    /**
     * Set author info
     *
     * @param  array  $author
     * @return $this
     */
    public function setAuthor($author): self
    {
        $this->authorName  = $author['name'];
        $this->authorEmail = $author['email'];
        $this->author      = $author['name'].' <'.$author['email'].'>';

        return $this;
    }

    /**
     * Get author name
     *
     * @return string
     */
    public function getAuthorName(): string
    {
        return $this->authorName;
    }

    /**
     * Get author email
     *
     * @return string
     */
    public function getAuthorEmail(): string
    {
        return $this->authorEmail;
    }

    /**
     * @param  bool  $installed
     * @return $this
     */
    public function setInstalled(bool $installed): self
    {
        $this->installed = $installed;

        return $this;
    }

    /**
     * @param  bool  $enabled
     * @return $this
     */
    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;

        return $this;
    }

    /**
     * @param  int  $priority
     * @return $this
     */
    public function setPriority(int $priority): self
    {
        $this->priority = $priority;

        return $this;
    }

    /**
     * @param  string  $version
     * @return $this
     */
    public function setVersion(string $version): self
    {
        $this->version = $version;

        return $this;
    }

    /**
     * Set plugin fields.
     *
     * @return $this
     */
    public function setFields(): self
    {
        $fieldsPath = $this->path.DIRECTORY_SEPARATOR.'fields.php';
        if (! file_exists($fieldsPath)) {
            return $this;
        }

        // A plugin's fields.php usually reads its own settings from the
        // database. During a filtered test run (`--filter=SomeTest`) the
        // application boots before RefreshDatabase has migrated anything, so
        // loading fields would abort the whole run. Fields are irrelevant
        // while booting under test — skip them.
        if (app()->runningUnitTests()) {
            return $this;
        }

        $fieldsData = require_once $fieldsPath;
        if (is_array($fieldsData) && $fieldsData) {
            $this->fields = $fieldsData;
        }

        return $this;
    }

    /**
     * Get name from config
     *
     * @return array|string
     */
    public function getName(): array|string
    {
        return $this->name;
    }

    /**
     * Get current locale name
     *
     * @return string
     * @throws Exception
     */
    public function getLocaleName(): string
    {
        $currentLocale = plugin_locale_code();

        if (is_array($this->name)) {
            if ($this->name[$currentLocale] ?? '') {
                return $this->name[$currentLocale];
            }

            return array_values($this->name)[0];
        }

        return (string) $this->name;
    }

    /**
     * Get description from config
     *
     * @return array|string
     */
    public function getDescription(): array|string
    {
        return $this->description;
    }

    /**
     * Get current local description
     *
     * @return string
     * @throws Exception
     */
    public function getLocaleDescription(): string
    {
        $currentLocale = plugin_locale_code();

        if (is_array($this->description)) {
            if ($this->description[$currentLocale] ?? '') {
                return $this->description[$currentLocale];
            }

            return array_values($this->description)[0];
        }

        return (string) $this->description;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTypeFormat(): string
    {
        return trans("panel/plugin.{$this->type}");
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDirname(): string
    {
        return $this->dirName;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function getIconUrl(): string
    {
        return plugin_resize($this->code, $this->icon);
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function getFirstLetter(): string
    {
        return strtoupper(substr($this->getCode(), 0, 1));
    }

    public function getEditUrl(): string
    {
        try {
            return panel_route('plugins.edit', ['plugin' => $this->code]);
        } catch (Exception $e) {
            return '';
        }
    }

    /**
     * Get plugin menu URL from config.json
     *
     * @return string
     */
    public function getMenuUrl(): string
    {
        if (! $this->checkInstalled() || ! $this->getEnabled()) {
            return '';
        }

        return $this->getPanelRouteFromConfig();
    }

    /**
     * Get panel route from already-parsed packageInfo.
     * Avoids re-opening config.json on every PluginResource serialization.
     *
     * @return string
     */
    protected function getPanelRouteFromConfig(): string
    {
        $route = $this->packageInfo['panel_route'] ?? '';
        if (empty($route)) {
            return '';
        }

        try {
            return panel_route($route);
        } catch (Exception $e) {
            return '';
        }
    }

    public function checkActive(): bool
    {
        return PluginRepo::getInstance()->checkActive($this->code);
    }

    public function checkInstalled(): bool
    {
        return PluginRepo::getInstance()->installed($this->code);
    }

    public function checkPriority(): int
    {
        return PluginRepo::getInstance()->getPriority($this->code);
    }

    public function getEnabled(): bool
    {
        return $this->enabled;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    /**
     * @param  string  $key
     * @return mixed
     */
    public function getSetting(string $key = ''): mixed
    {
        if ($key) {
            return plugin_setting($this->code, $key);
        }

        return plugin_setting($this->code);
    }

    /**
     * Retrieve the corresponding setting fields of the plugin,
     * and obtain the field values that have been stored in the database.
     *
     * @return array
     */
    public function getFields(): array
    {
        if ($this->getType() == 'payment') {
            $this->fields[] = SettingRepo::getInstance()->getPluginAvailableField();
        }

        $this->fields[] = SettingRepo::getInstance()->getPluginActiveField();
        $existValues    = SettingRepo::getInstance()->getPluginFields($this->code);
        foreach ($this->fields as $index => $field) {
            $dbField = $existValues[$field['name']] ?? null;
            $value   = $dbField ? $dbField->value : null;

            // Use default value if value is null and default is set
            if ($value === null && isset($field['default'])) {
                $value = $field['default'];
            }

            if ($field['name'] == 'active') {
                $value = (int) $value;
            }
            $this->fields[$index]['value'] = $value;

            $this->fields[$index]['view_path'] = $this->getFieldViewPath($field['type'] ?? 'string');
        }

        return $this->fields;
    }

    /**
     * Handle the multilingual settings of plugin backend fields with the priority: label > label_key.
     * If there is a label field, return it directly; if there is no label field, then use label_key for translation.
     */
    public function handleLabel(): void
    {
        $this->fields = collect($this->fields)->map(function ($item) {
            $item = $this->transLabel($item);
            if (isset($item['options'])) {
                $item['options'] = collect($item['options'])->map(function ($option) {
                    return $this->transLabel($option);
                })->toArray();
            }

            return $item;
        })->toArray();
    }

    /**
     * Retrieve the custom editing template of the plugin.
     *
     * @return string
     */
    public function getFieldView(): string
    {
        $viewFile = $this->getPath().'/Views/panel/config.blade.php';
        if (file_exists($viewFile)) {
            return "{$this->dirName}::panel.config";
        }

        return '';
    }

    /**
     * Get the view path for a field type.
     * Priority: plugin custom view > system default view
     *
     * @param  string  $fieldType
     * @return string
     */
    public function getFieldViewPath(string $fieldType): string
    {
        $pluginCode = $this->dirName ?? '';

        if (empty($pluginCode)) {
            return "plugin::plugins.fields.{$fieldType}";
        }

        $customView  = "{$pluginCode}::plugins.fields.{$fieldType}";
        $defaultView = "plugin::plugins.fields.{$fieldType}";

        if (view()->exists($customView)) {
            return $customView;
        }

        return $defaultView;
    }

    /**
     * Get plugin boot class file path.
     *
     * @return string
     */
    public function getBootFile(): string
    {
        return $this->getPath().'/Boot.php';
    }

    /**
     * Check if plugin has seeders.
     *
     * @return bool
     */
    public function hasSeeders(): bool
    {
        return is_dir($this->path.'/Database/Seeders');
    }

    /**
     * Field validation
     */
    public function validateConfig(): void
    {
        Validator::validate($this->packageInfo, [
            'type'        => 'required',
            'name'        => 'required',
            'description' => 'required',
            'code'        => 'required|string|min:3|max:64',
            'version'     => 'required|string',
        ]);
    }

    /**
     * Field validation
     *
     * @param  $requestData
     * @return \Illuminate\Validation\Validator
     */
    public function validateFields($requestData): \Illuminate\Validation\Validator
    {
        $rules = array_column($this->getFields(), 'rules', 'name');

        return Validator::make($requestData, $rules);
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return array_merge([
            'name'    => $this->name,
            'version' => $this->getVersion(),
            'path'    => $this->path,
        ], $this->packageInfo);
    }

    /**
     * Translate label
     * @param  $item
     * @return mixed
     */
    private function transLabel($item): mixed
    {
        $labelKey = $item['label_key'] ?? '';
        $label    = $item['label'] ?? '';

        // If label is empty and label_key exists, use label_key for translation
        if (empty($label) && $labelKey) {
            $languageKey   = "$this->dirName::$labelKey";
            $item['label'] = trans($languageKey);
        }
        // If label looks like a translation key (contains ::), try to translate it
        elseif (! empty($label) && strpos($label, '::') !== false) {
            // Check if it's already a valid translation key format
            $translated = trans($label);
            // If translation returns something different from the key, use it
            if ($translated !== $label) {
                $item['label'] = $translated;
            }
        }

        $descriptionKey = $item['description_key'] ?? '';
        $description    = $item['description'] ?? '';
        if (empty($description) && $descriptionKey) {
            $languageKey         = "$this->dirName::$descriptionKey";
            $item['description'] = trans($languageKey);
        }
        // If description looks like a translation key, try to translate it
        elseif (! empty($description) && strpos($description, '::') !== false) {
            $translated = trans($description);
            if ($translated !== $description) {
                $item['description'] = $translated;
            }
        }

        return $item;
    }

    /**
     * @param  $offset
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        return Arr::has($this->packageInfo, $offset);
    }

    /**
     * @param  $offset
     * @return mixed
     */
    public function offsetGet($offset): mixed
    {
        return $this->packageInfoAttribute($offset);
    }

    /**
     * @param  $offset
     * @param  $value
     * @return void
     */
    public function offsetSet($offset, $value): void
    {
        Arr::set($this->packageInfo, $offset, $value);
    }

    /**
     * @param  $offset
     * @return void
     */
    public function offsetUnset($offset): void
    {
        unset($this->packageInfo[$offset]);
    }

    /**
     * Get plugin README.md file path
     *
     * @return string
     */
    public function getReadmePath(): string
    {
        // Get current locale code
        $localeCode = plugin_locale_code();

        // Try to get README file for current locale
        if ($localeCode) {
            $localizedReadme = $this->resolveDocFile('README.'.$localeCode.'.md');
            if (file_exists($localizedReadme)) {
                return $localizedReadme;
            }
        }

        // Fallback to default README.md
        return $this->resolveDocFile('README.md');
    }

    /**
     * Get plugin README.md content
     *
     * @return string
     */
    public function getReadme(): string
    {
        $readmePath = $this->getReadmePath();
        if (file_exists($readmePath)) {
            return file_get_contents($readmePath);
        }

        return '';
    }

    /**
     * Resolve the developer documentation path (dev.md with locale fallback).
     * Plugins ship README.*.md for end users; dev.md / dev.zh-cn.md is the
     * optional developer reference shown on a second panel tab.
     *
     * @return string
     */
    public function getDeveloperDocPath(): string
    {
        $localeCode = plugin_locale_code();

        if ($localeCode) {
            $localized = $this->resolveDocFile('dev.'.$localeCode.'.md');
            if (file_exists($localized)) {
                return $localized;
            }
        }

        return $this->resolveDocFile('dev.md');
    }

    /**
     * Resolve a documentation file inside the plugin directory, tolerating
     * filename case differences. Linux filesystems are case-sensitive, so a
     * plugin shipping readme.md is invisible to an exact README.md lookup
     * (macOS APFS masks this locally). The exact-case match wins; otherwise
     * a single case-insensitive directory scan keeps the doc discoverable.
     *
     * @param  string  $fileName  Expected file name, e.g. "README.md" or "dev.md"
     * @return string Absolute path (returned unchanged when no match exists)
     */
    private function resolveDocFile(string $fileName): string
    {
        $dir  = $this->getPath();
        $path = $dir.DIRECTORY_SEPARATOR.$fileName;

        if (file_exists($path)) {
            return $path;
        }

        foreach (scandir($dir) ?: [] as $entry) {
            if (strcasecmp($entry, $fileName) === 0) {
                return $dir.DIRECTORY_SEPARATOR.$entry;
            }
        }

        return $path;
    }

    /**
     * Read the developer documentation markdown for this plugin.
     *
     * @return string
     */
    public function getDeveloperDoc(): string
    {
        $path = $this->getDeveloperDocPath();
        if (file_exists($path)) {
            return file_get_contents($path);
        }

        return '';
    }

    /**
     * Render the developer documentation as HTML for the panel second tab.
     * Returns an empty string when the plugin has no dev.md.
     *
     * @return string
     */
    public function getDeveloperDocHtml(): string
    {
        $doc = $this->getDeveloperDoc();

        if (empty($doc)) {
            return '';
        }

        return parsedown($doc, false);
    }

    /**
     * Get plugin README.md content
     *
     * @return string
     */
    public function getReadmeHtml(): string
    {
        $readme = $this->getReadme();

        if (empty($readme)) {
            return '';
        }

        return parsedown($readme, false);
    }
}
