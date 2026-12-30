<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\SectionPack;
use Plugin\PageBuilder\Support\ThemeSectionRegistry;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

/**
 * 效果档位字段的「无」选项必须在注册表归一化后保留（v2 审查 P1-7 / issue #23）。
 *
 * 插件自己在成品区块里声明了空 value 的首项（SectionPack::effectOptions()），
 * 但注册表归一化把空 value 选项全丢了 —— 设计器下拉里永远看不到「无」，
 * 管理员只能靠 el-select 的 × 清空。
 *
 * 边界：只对效果档位字段（reveal / hover / countup / parallax）开这个口子，
 * 其它 select 字段沿用既有契约（空 value 选项丢弃，见 ThemeSelectFieldPresetsTest T24）。
 */
class EffectFieldNoneOptionTest extends BaseTestCase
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

    /**
     * T1 / T2 / T4（AC1）：效果档位字段的「无」选项必须留下。
     */
    public function test_effect_select_field_keeps_the_none_option(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'view'   => 'home.sections.hero',
                    'fields' => [
                        [
                            'name'    => 'reveal',
                            'type'    => 'select',
                            'label'   => 'Reveal',
                            'options' => [
                                ['value' => '',  'label' => 'None'],
                                ['value' => 'up', 'label' => 'Up'],
                            ],
                        ],
                        [
                            'name'    => 'hover',
                            'type'    => 'select',
                            'label'   => 'Hover',
                            'options' => [
                                ['value' => '',    'label' => 'None'],
                                ['value' => 'lift', 'label' => 'Lift'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);

        $reveal = $sections[0]['fields'][0];
        $this->assertSame('reveal', $reveal['name']);
        $this->assertCount(2, $reveal['options']);
        $this->assertSame('', $reveal['options'][0]['value'], '效果档位必须保留空 value 的「无」选项。');
        $this->assertSame('None', $reveal['options'][0]['label']);
        $this->assertSame('up', $reveal['options'][1]['value']);

        $hover = $sections[0]['fields'][1];
        $this->assertSame('hover', $hover['name']);
        $this->assertCount(2, $hover['options']);
        $this->assertSame('', $hover['options'][0]['value']);
        $this->assertSame('lift', $hover['options'][1]['value']);
    }

    /**
     * T3（AC2）：非效果字段的空 value 选项仍被丢弃（既有契约不变）。
     */
    public function test_plain_select_field_still_drops_the_none_option(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'hero',
                    'view'   => 'home.sections.hero',
                    'fields' => [
                        [
                            'name'    => 'layout',
                            'type'    => 'select',
                            'label'   => 'Layout',
                            'options' => [
                                ['value' => '',    'label' => 'no value'],
                                ['value' => 'full', 'label' => 'Full'],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);
        $this->assertCount(1, $sections[0]['fields'][0]['options']);
        $this->assertSame('full', $sections[0]['fields'][0]['options'][0]['value']);
    }

    /**
     * 列表行里的效果档位字段同样保留「无」选项。
     */
    public function test_effect_item_field_keeps_the_none_option(): void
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
                            'item_fields' => [
                                [
                                    'name'    => 'hover',
                                    'type'    => 'select',
                                    'options' => [
                                        ['value' => '',    'label' => 'None'],
                                        ['value' => 'zoom', 'label' => 'Zoom'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $items = $sections[0]['fields'][0]['item_fields'];
        $this->assertCount(1, $items);
        $this->assertCount(2, $items[0]['options']);
        $this->assertSame('', $items[0]['options'][0]['value']);
    }

    /**
     * T4（AC1 / AC3）：成品区块声明的效果档位字段归一化后含「无」选项 ——
     * 设计器下拉里第一项就是「无」，存回 '' 等价于不挂效果。
     */
    public function test_pack_section_effect_fields_keep_the_none_option(): void
    {
        $this->writeRegistry('lindenhouse', <<<'PHP'
            <?php

            return [
                [
                    'code'   => 'pb-stats-band',
                    'view'   => 'PageBuilder::front.sections.pb-stats-band',
                    'fields' => \Plugin\PageBuilder\Support\SectionPack::fields('pb-stats-band'),
                ],
            ];
            PHP);

        $sections = ThemeSectionRegistry::load('lindenhouse', $this->fixtureDir);

        $this->assertCount(1, $sections);

        $byName = [];
        foreach ($sections[0]['fields'] as $field) {
            $byName[$field['name']] = $field;
        }

        // reveal：白名单 8 档 + 「无」= 9 项
        $this->assertArrayHasKey('reveal', $byName);
        $this->assertSame('', $byName['reveal']['options'][0]['value']);
        $this->assertCount(9, $byName['reveal']['options']);

        // hover：白名单 3 档 + 「无」= 4 项
        $this->assertArrayHasKey('hover', $byName);
        $this->assertSame('', $byName['hover']['options'][0]['value']);
        $this->assertCount(4, $byName['hover']['options']);

        // countup：区块自带 on / off 两项，off（空 value）必须留下
        $this->assertArrayHasKey('countup', $byName);
        $values = array_column($byName['countup']['options'], 'value');
        $this->assertContains('on', $values);
        $this->assertContains('', $values, 'countup 的 off（空 value）必须保留。');
    }
}
