<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Support;

class HomeModeResolver
{
    /**
     * Home rendering mode: the site decides by itself (based on its data).
     */
    public const MODE_AUTO = 'auto';

    /**
     * Home rendering mode: the builder always renders the home page.
     */
    public const MODE_BUILDER = 'builder';

    /**
     * Home rendering mode: the theme always renders the home page.
     */
    public const MODE_THEME = 'theme';

    /**
     * Whether the plugin should render the home page itself.
     *
     * Coexistence semantics (theme-orchestration mode):
     * - Adapted theme (setup/sections.php present): the theme always drives
     *   the home page, regardless of the toggle.
     * - Explicit toggle wins over defaults.
     * - Legacy default: sites with saved home modules keep the takeover
     *   (backward compatible); fresh sites fall back to the theme home.
     *
     * @param  string|null  $themeCode       Active theme code (defaults to system setting)
     * @param  string|null  $themesBasePath  Themes base dir (injectable for tests)
     * @return bool
     */
    public static function shouldRenderBuilderHome(?string $themeCode = null, ?string $themesBasePath = null): bool
    {
        return self::mode($themeCode, $themesBasePath) === self::MODE_BUILDER;
    }

    /**
     * Resolve how the home page is rendered.
     *
     * The switch is a three state setting (auto / builder / theme). "Auto"
     * is a value of its own: it must be storable, otherwise saving the
     * settings form once would pin the takeover to "off" on every site that
     * had no home data yet — and the home page the admin builds afterwards
     * would silently never show up again.
     *
     * @param  string|null  $themeCode       Active theme code (defaults to system setting)
     * @param  string|null  $themesBasePath  Themes base dir (injectable for tests)
     * @return string
     */
    public static function mode(?string $themeCode = null, ?string $themesBasePath = null): string
    {
        $themeCode = trim((string) ($themeCode ?? system_setting('theme')));

        // No active theme (abnormal state): let the core home controller
        // handle rendering — it has its own theme fallback chain.
        if ($themeCode === '') {
            return self::MODE_THEME;
        }

        // An adapted theme owns its home page — the switch does not apply.
        if (self::themeHasSections($themeCode, $themesBasePath)) {
            return self::MODE_THEME;
        }

        $switch = self::normalizeSwitch(plugin_setting('page_builder', 'home_enabled'));

        if ($switch === true) {
            return self::MODE_BUILDER;
        }

        if ($switch === false) {
            return self::MODE_THEME;
        }

        // Auto: sites that already have saved home modules keep the takeover
        // (backward compatible); fresh sites fall back to the theme home.
        $modules = plugin_setting('page_builder', 'modules');

        return ! empty($modules['modules']) ? self::MODE_BUILDER : self::MODE_THEME;
    }

    /**
     * Normalize the stored switch value.
     *
     * `null` means "auto" — the site has not made an explicit choice (yet).
     *
     * @param  mixed  $value
     * @return bool|null
     */
    public static function normalizeSwitch(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            $value = strtolower(trim($value));

            if ($value === '' || $value === self::MODE_AUTO) {
                return null;
            }

            if (in_array($value, ['1', 'on', 'yes', 'true'], true)) {
                return true;
            }

            if (in_array($value, ['0', 'off', 'no', 'false'], true)) {
                return false;
            }

            return null;
        }

        return (bool) $value;
    }

    /**
     * Whether the active theme declares the PageBuilder section registry.
     *
     * @param  string       $themeCode
     * @param  string|null  $themesBasePath  Themes base dir (injectable for tests)
     * @return bool
     */
    public static function themeHasSections(string $themeCode, ?string $themesBasePath = null): bool
    {
        return ThemeSectionRegistry::exists($themeCode, $themesBasePath);
    }
}
