<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Support;

use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * 「主题区块的内容在哪维护」的跳转地址解析。
 *
 * 背景（2026-12-09）：设计器里点主题区块的铅笔，原来弹层写死一个链接
 * `panel_route('themes_settings.index')`，并断言「内容在后台『主题设置』页维护」。
 * 插件其实**不知道**主题把内容放在哪 —— 那个链接只是插件的假设。
 * 对没把内容放核心主题设置页的主题，这就是死链。
 *
 * 改法：主题在 `setup/sections.php` 的区块条目里可选声明 `settings_url`，
 * 插件按下面的规则解析；解析不出来就返回空串 → 弹层不给跳转按钮
 * （宁可说「不知道在哪」，也不给一个可能落空的链接）。
 *
 * 写法（`#` 锚点原样保留在末尾）：
 *   themes_settings.index          → panel 路由名（路由不存在则不给地址）
 *   themes_settings.index#anchor   → 同上 + 锚点
 *   /panel/themes/settings         → 站内相对路径，原样
 *   https://example.com/docs       → 绝对地址，原样
 */
class ThemeContentLocation
{
    /**
     * Resolve a declared content location into a usable URL.
     *
     * @param  string|null  $raw
     * @return string  empty string when the declaration cannot be resolved
     */
    public static function resolveUrl(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        $anchor  = '';
        $position = strpos($raw, '#');
        if ($position !== false) {
            $anchor = trim(substr($raw, $position + 1));
            $raw    = trim(substr($raw, 0, $position));
        }

        $url = self::resolveTarget($raw);
        if ($url === '') {
            return '';
        }

        return $anchor === '' ? $url : $url.'#'.$anchor;
    }

    /**
     * Resolve the target part (without the anchor).
     *
     * @param  string  $target
     * @return string
     */
    private static function resolveTarget(string $target): string
    {
        if ($target === '') {
            return '';
        }

        // Site-relative path — kept as is.
        if (str_starts_with($target, '/')) {
            return $target;
        }

        // Absolute http(s) URL — kept as is. Anything else (javascript:, data:)
        // falls through to the route lookup below and is rejected there.
        if (preg_match('#^https?://#i', $target)) {
            return $target;
        }

        // Everything else is a panel route name. An unknown route resolves to
        // nothing: a wrong link is worse than no link at all.
        if (! Route::has('panel.'.$target)) {
            return '';
        }

        try {
            return panel_route($target);
        } catch (Throwable) {
            return '';
        }
    }
}
