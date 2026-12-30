<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 编排链接解析（插件侧唯一权威）。
 *
 * 设计器的 link-selector 产出的链接对象是 `{type, value, new_window, text?}`：
 * **URL 存在 value 里**（`link` 键恒为空串）—— 插件模块管线（DesignService）
 * 会在服务端把 value 解析成最终地址塞进 `link` 键，但主题 section 管线
 * （ThemeContentResolver）不做这步解析。
 *
 * 所以主题区块（含插件自带的成品区块）要自己解析链接，规则与插件模块一致：
 * 实体型链接走核心 `Link` 服务，插件不自己拼 URL；解析不出就回落。
 *
 * 红线：插件认契约不认主题名 —— 解析只看链接对象的形态。
 */

namespace Plugin\PageBuilder\Support;

use InnoShop\Common\Libraries\Link;

class ThemeLinkResolver
{
    /**
     * 链接对象 → ['url' => 地址, 'new_window' => bool]。
     *
     * 支持三种输入：
     * - 设计器原始形态 `{type, value, new_window}`（URL 在 value）；
     * - 插件模块管线已解析形态 `{type, value, link}`（link 键是最终地址，优先）；
     * - 裸字符串（历史内容里直接存 URL 的情况）。
     *
     * @param  mixed   $link     链接字段值
     * @param  string  $fallback 解析不出地址时的回落（默认空串）
     * @return array{url: string, new_window: bool}
     */
    public static function resolve(mixed $link, string $fallback = ''): array
    {
        if (is_string($link)) {
            $url = trim($link);

            return [
                'url'        => $url !== '' ? $url : $fallback,
                'new_window' => false,
            ];
        }

        if (! is_array($link)) {
            return ['url' => $fallback, 'new_window' => false];
        }

        // 已解析形态：link 键已是最终地址。
        if (! empty($link['link']) && is_string($link['link'])) {
            return [
                'url'        => $link['link'],
                'new_window' => ! empty($link['new_window']),
            ];
        }

        $type  = trim((string) ($link['type'] ?? ''));
        $value = $link['value'] ?? '';

        if ($type === '' || $value === null || $value === '' || is_array($value)) {
            return ['url' => $fallback, 'new_window' => false];
        }

        try {
            $url = Link::getInstance()->link($type, $value);
        } catch (\Throwable $e) {
            $url = '';
        }

        return [
            'url'        => (is_string($url) && $url !== '') ? $url : $fallback,
            'new_window' => ! empty($link['new_window']),
        ];
    }
}
