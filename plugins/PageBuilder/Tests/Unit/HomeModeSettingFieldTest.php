<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\HomeModeResolver;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 插件设置项（fields.php）里「首页接管」开关的契约。
 *
 * 背景 bug：开关原本是布尔项，fields.php 把「按站点数据算出来的当前状态」当作
 * default 写进表单。站长在还没搭首页时打开过一次插件设置并保存 → default=false
 * 被当成「站长显式关掉了接管」写进库 → 之后他用页面编辑器搭好首页，访客看到的
 * 却是主题首页，他搭的内容静默消失。
 *
 * 修法：开关改三态（auto / 1 / 0），表单保存的永远是站长的显式选择，
 * 「自动」这个状态本身可被存下来。
 */
class HomeModeSettingFieldTest extends BaseTestCase
{
    /**
     * 读取插件设置项定义。
     *
     * @return array
     */
    private function field(): array
    {
        $fields = require dirname(__DIR__, 2).'/fields.php';

        $this->assertNotEmpty($fields, 'fields.php 必须返回设置项定义');

        return $fields[0];
    }

    /**
     * 设置项必须是三态下拉：auto / 1 / 0。
     *
     * 布尔开关表达不了「自动」——表单提交非 0 即假，「自动」这个状态存不下来。
     */
    public function test_setting_is_a_tri_state_select(): void
    {
        $field = $this->field();

        $this->assertSame('select', $field['type']);
        $this->assertSame(
            ['auto', '1', '0'],
            array_column($field['options'], 'value'),
            '首页接管开关必须是 auto / 1 / 0 三态'
        );
    }

    /**
     * 默认值必须是 auto —— 保存表单时写入的值不得是 false。
     */
    public function test_default_is_auto(): void
    {
        $this->assertSame('auto', $this->field()['default']);
    }

    /**
     * 设置项引用的语言键必须在中英两份 Lang 文件里都存在。
     *
     * 少一个键，后台设置页就会直接把原始 key（PageBuilder::common.xxx）显示给站长。
     */
    public function test_referenced_lang_keys_exist_in_both_locales(): void
    {
        $field = $this->field();

        $keys = array_filter([
            $field['label_key'] ?? '',
            $field['description_key'] ?? '',
            ...array_column($field['options'], 'label_key'),
        ]);

        $this->assertNotEmpty($keys);

        $root = dirname(__DIR__, 2);

        foreach (['zh-cn', 'en'] as $locale) {
            $groups = [];

            foreach ($keys as $key) {
                // key 形如 common.home_mode —— common 是语言组，对应 Lang/{locale}/common.php
                [$group, $name] = array_pad(explode('.', $key, 2), 2, '');

                if (! isset($groups[$group])) {
                    $file = $root.'/Lang/'.$locale.'/'.$group.'.php';
                    $this->assertFileExists($file, "Lang/{$locale}/{$group}.php 不存在");
                    $groups[$group] = require $file;
                }

                $this->assertArrayHasKey(
                    $name,
                    $groups[$group],
                    "Lang/{$locale}/{$group}.php 缺少设置项引用的语言键 {$key}"
                );
            }
        }
    }

    /**
     * 端到端复现：站点还没搭首页时保存一次设置表单，之后搭的首页必须照常展示。
     */
    public function test_saved_default_does_not_pin_takeover_off(): void
    {
        config(['inno.system.theme' => 'unit-test-no-such-theme']);

        // 站长打开插件设置页并保存 —— 写进库的是这个默认值
        $default = $this->field()['default'];

        $this->assertSame(
            'auto',
            $default,
            '默认值不能是 false：布尔 false 会被当成「显式关掉接管」，'
            .'站长后来搭好的首页就再也展示不出来'
        );

        // 站长随后用页面编辑器搭了首页
        config([
            'inno.page_builder.home_enabled' => $default,
            'inno.page_builder.modules'      => ['modules' => [['code' => 'slideshow']]],
        ]);

        $this->assertTrue(
            HomeModeResolver::shouldRenderBuilderHome(),
            '自动模式下，站点已有首页数据 → 必须继续由页面编辑器渲染'
        );
    }
}
