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

/**
 * 「主题区块内容在哪编辑」这条契约在视图 / 语言包上的落点。
 *
 * 背景（2026-12-09）：设计器里主题区块的铅笔弹层，原来写死一个链接并断言
 * 「内容在后台『主题设置』页维护」。插件其实不知道主题把内容放在哪 ——
 * 那只是插件的假设。改法是让主题在注册表里声明内容位置，弹层按声明渲染；
 * 没声明就不给跳转按钮。
 *
 * 这条链路跨 PHP（注册表 → 编排 item）→ 前台画布 DOM（data-* 属性）→
 * 设计器 JS（读 data-* 决定弹层），中间没有 JS 测试运行器，所以这里用
 * 标记契约把两端钉住：属性名和语言键一旦改名，测试立刻红。
 */
class ThemeContentLocationContractTest extends BaseTestCase
{
    private function pluginPath(string $relative): string
    {
        return dirname(__DIR__, 2).'/'.$relative;
    }

    private function read(string $relative): string
    {
        $path = $this->pluginPath($relative);
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }

    /**
     * 前台画布的「主题区块」铅笔必须把内容位置声明带出来，否则设计器拿不到。
     */
    public function test_theme_pencil_carries_the_content_location_attributes(): void
    {
        $markup = $this->read('Views/front/partials/layout-edit-buttons.blade.php');

        $this->assertStringContainsString(
            'data-content-note',
            $markup,
            '主题区块铅笔必须输出 data-content-note（内容位置说明）'
        );
        $this->assertStringContainsString(
            'data-settings-url',
            $markup,
            '主题区块铅笔必须输出 data-settings-url（内容编辑入口地址）'
        );
    }

    /**
     * 弹层按声明渲染：没有地址就没有跳转按钮（不给可能落空的死链）。
     */
    public function test_designer_modal_follows_the_declared_settings_url(): void
    {
        $script = $this->read('Views/design/scripts/iframe-events.blade.php');

        $this->assertStringContainsString(
            'data-settings-url',
            $script,
            '弹层必须读 data-settings-url 决定要不要给跳转按钮'
        );
        $this->assertStringContainsString(
            'go_edit_content',
            $script,
            '弹层的跳转按钮文案改用 go_edit_content（目的地由主题声明，不一定是主题设置页）'
        );
        $this->assertStringNotContainsString(
            'btn: [lang.go_theme_settings, lang.cancel]',
            $script,
            '跳转按钮不能写死 —— 没有声明地址时必须只剩「取消」'
        );
    }

    /**
     * 弹层用到的语言键必须中英两份都有，且都在设计器的 lang 对象里挂上。
     */
    public function test_content_location_lang_keys_exist_in_both_locales(): void
    {
        $keys = [
            'theme_content_managed_by_theme',
            'theme_content_location_unknown',
            'go_edit_content',
        ];

        foreach (['zh-cn', 'en'] as $locale) {
            $lang = require $this->pluginPath('Lang/'.$locale.'/modules.php');

            foreach ($keys as $key) {
                $this->assertArrayHasKey(
                    $key,
                    $lang,
                    "Lang/{$locale}/modules.php 缺少语言键 {$key}"
                );
                $this->assertNotSame('', trim((string) $lang[$key]));
            }
        }

        $appScript = $this->read('Views/design/scripts/app.blade.php');

        foreach ($keys as $key) {
            $this->assertStringContainsString(
                $key,
                $appScript,
                "设计器 lang 对象缺少 {$key}（前端读不到就是空串）"
            );
        }
    }
}
