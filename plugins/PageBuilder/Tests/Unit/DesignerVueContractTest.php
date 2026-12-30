<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PageBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * T43–T45: 设计器 Vue 组件/方法契约扫查（回归线）。
 *
 * bug 类背景：设计器是纯 Vue 2 单页（app.blade.php 引导 + vue-app 实例 +
 * components/*.blade.php 全局组件 + editors/*.blade.php 模块编辑器）。
 * 「单测看不见、真机才炸」的三种形态：
 *
 * - 模板用了没注册的组件标签：Vue 2 把未知元素当普通 HTML 渲染，属性/事件
 *   全部静默丢失，控制台只有一条不显眼的 warn
 * - ModuleRepo 新增模块 code 但没写对应 module-editor-<code> 编辑器：
 *   侧栏走 `'module-editor-' + code.replace('_','-')` 动态 :is，缺组件同样静默
 * - computed/data 键在 JS 里被当函数调（`this.xxx()`）：xxx 不是方法，
 *   返回 undefined 再往下传就是 TypeError——filteredModules 存量 bug 即此类
 *   （批六已修），本测试保证它永不复发
 *
 * 静态扫查的已知边界（写明，避免误判）：
 * - 动态 :is 绑定只能按 ModuleRepo code 字面量核对（主题区块走通用的
 *   layout-section-editor，其 code 来自各主题注册表，插件测不到）
 * - `el-*` 标签是 ElementPlus 外部组件库，按前缀放行
 * - JS 块提取按花括号计数 + 行首缩进；解析器自带覆盖自检——声明了
 *   computed/data 的文件却提取不到键时直接报错，防止解析器腐化造成假绿
 * - 反方向（注册了但没人用的死组件，如 text-i18n / multi-image-selector）
 *   是清理项不是缺陷，不在断言范围
 */
class DesignerVueContractTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = dirname(__DIR__, 2);
    }

    /** Views/design 下全部 blade 文件：相对路径 => 源码 */
    private function designFiles(): array
    {
        $files = [];
        $iter = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->base.'/Views/design', \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iter as $f) {
            if ($f->isFile() && preg_match('/\.blade\.php$/', $f->getFilename())) {
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($this->base) + 1));
                $files[$rel] = (string) file_get_contents($f->getPathname());
            }
        }
        ksort($files);
        return $files;
    }

    /** 全设计器视图里 Vue.component() 注册的全局组件名集合。 */
    private function registeredComponents(): array
    {
        $registered = [];
        foreach ($this->designFiles() as $src) {
            if (preg_match_all("/Vue\.component\(\s*['\"]([a-z0-9\-_]+)['\"]/i", $src, $m)) {
                foreach ($m[1] as $name) {
                    $registered[$name] = true;
                }
            }
        }
        return $registered;
    }

    /** T43: 模板里的 kebab-case 自定义标签必须已注册（或属 ElementPlus el-*）。 */
    public function test_every_template_component_tag_is_registered(): void
    {
        $registered = $this->registeredComponents();
        $this->assertGreaterThan(15, count($registered), '设计器应有 20+ 全局组件');

        $unknown = [];
        foreach ($this->designFiles() as $rel => $src) {
            // 去 script 块（JS 字符串里的假 HTML 不算模板标签）与 blade 注释
            $tpl = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $src);
            $tpl = preg_replace('/\{\{--.*?--\}\}/s', '', $tpl);
            if (preg_match_all('/<([a-z][a-z0-9]*-[a-z0-9\-]+)[\s>]/', $tpl, $m)) {
                foreach ($m[1] as $tag) {
                    if (isset($registered[$tag]) || strpos($tag, 'el-') === 0) {
                        continue;
                    }
                    $unknown[$tag] = $rel;
                }
            }
        }
        $this->assertSame([], $unknown, '模板使用了未注册的组件标签（Vue 2 静默丢属性）:'
            ."\n".implode("\n", array_map(fn ($t, $f) => "<$t>  <- $f", array_keys($unknown), $unknown)));
    }

    /** T44: ModuleRepo 每个模块 code 都必须有对应的 module-editor-<code> 编辑器。 */
    public function test_every_module_code_has_a_registered_editor(): void
    {
        $repoSrc = (string) file_get_contents($this->base.'/Repositories/ModuleRepo.php');
        if (!preg_match_all("/'code'\s*=>\s*'([a-z0-9\-_]+)'/", $repoSrc, $m)) {
            $this->fail('ModuleRepo.php 里解析不到任何模块 code（登记格式变了？）');
        }
        $codes = array_values(array_unique($m[1]));
        $this->assertGreaterThan(10, count($codes), '插件应有 10+ 个模块');

        $registered = $this->registeredComponents();
        $missing = [];
        foreach ($codes as $code) {
            // 与 vue-app 侧动态命名保持同语义：code.replace('_', '-') 只换首个下划线
            $component = 'module-editor-'.preg_replace('/_/', '-', $code, 1);
            if (!isset($registered[$component])) {
                $missing[] = "$code  ->  $component（侧栏 :is 动态解析将静默失败）";
            }
        }
        $this->assertSame([], $missing, "以下模块 code 缺编辑器组件:\n".implode("\n", $missing));
    }

    /**
     * 块提取：从 marker（如 'computed:'）起按花括号计数取整块，返回块内顶层键。
     * data: function() { return {...} } 形式递归取 return 对象的键。
     */
    private function extractBlockKeys(string $src, string $marker, int $after = 0): array
    {
        if (!preg_match_all('/^([ \t]*)'.preg_quote($marker).'/m', $src, $mm, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $indent = null;
        $pos = null;
        foreach ($mm[0] as $i => $m) {
            if ($m[1] < $after) {
                continue;
            }
            $indent = strlen($mm[1][$i][0]);
            $pos = $m[1];
            break;
        }
        if ($pos === null) {
            return [];
        }
        $braceStart = strpos($src, '{', $pos);
        if ($braceStart === false) {
            return [];
        }
        $span = $this->braceSpan($src, $braceStart);
        $block = substr($src, $braceStart + 1, $span - $braceStart - 1);
        $keys = [];
        if (preg_match_all('/^[ \t]{'.($indent + 2).'}([a-zA-Z0-9_]+)\s*[:(]/m', $block, $m)) {
            foreach ($m[1] as $k) {
                $keys[$k] = true;
            }
        }
        // data: function() { return {...} } —— 键在 return 对象里（缩进更深）
        if (!count($keys) && preg_match_all('/^([ \t]*)return[ \t]*\{/m', $block, $rm, PREG_OFFSET_CAPTURE)) {
            foreach ($rm[0] as $ri => $rmh) {
                $rIndent = strlen($rm[1][$ri][0]);
                $rBrace = strpos($block, '{', $rmh[1]);
                if ($rBrace === false) {
                    continue;
                }
                $rEnd = $this->braceSpan($block, $rBrace);
                $inner = substr($block, $rBrace + 1, $rEnd - $rBrace - 1);
                if (preg_match_all('/^[ \t]{'.($rIndent + 2).'}([a-zA-Z0-9_]+)\s*[:(]/m', $inner, $im)) {
                    foreach ($im[1] as $k) {
                        $keys[$k] = true;
                    }
                }
            }
        }
        return $keys;
    }

    /** braceStart 处 '{' 的配对 '}' 偏移。 */
    private function braceSpan(string $src, int $braceStart): int
    {
        $depth = 0;
        $len = strlen($src);
        for ($i = $braceStart; $i < $len; $i++) {
            $ch = $src[$i];
            if ($ch === '{') {
                $depth++;
            } elseif ($ch === '}') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }
        return $braceStart;
    }

    /** T45: computed/data 键不得被当函数调（this.xxx()）——filteredModules bug 类。 */
    public function test_no_computed_or_data_key_called_as_function(): void
    {
        $miscalls = [];
        $coverageFails = [];
        foreach ($this->designFiles() as $rel => $src) {
            $computedKeys = $this->extractBlockKeys($src, 'computed:');
            $dataKeys = $this->extractBlockKeys($src, 'data:');
            if (!count($dataKeys) && preg_match('/data\(\)[ \t]*\{/', $src, $dm, PREG_OFFSET_CAPTURE)) {
                $dataKeys = $this->extractBlockKeys($src, 'return {', $dm[0][1]);
            }

            // 覆盖自检：声明了 computed/data 但提取不到键 = 解析器失效（防假绿）。
            // 例外：内联空块（`computed: {}`，允许尾逗号）；`data:` 后跟非声明值
            // （如 lang 对象里的翻译键 data: '{{ ... }}'）不算声明
            $computedDecl = preg_match('/^([ \t]*)computed:[ \t]*(\{|function|\(\))/m', $src) === 1;
            $computedEmpty = preg_match('/^([ \t]*)computed:[ \t]*\{\s*\}[ \t]*,?[ \t]*\r?$/m', $src) === 1;
            if ($computedDecl && !$computedEmpty && !count($computedKeys)) {
                $coverageFails[] = "$rel(computed)";
            }
            $dataDecl = preg_match('/^([ \t]*)data:[ \t]*(\{|function|\(\))/m', $src) === 1
                || preg_match('/data\(\)[ \t]*\{/', $src) === 1;
            $dataEmpty = preg_match('/^([ \t]*)data:[ \t]*\{\s*\}[ \t]*,?[ \t]*\r?$/m', $src) === 1;
            if ($dataDecl && !$dataEmpty && !count($dataKeys)) {
                $coverageFails[] = "$rel(data)";
            }

            $nonFn = array_merge(array_keys($computedKeys), array_keys($dataKeys));
            foreach ($nonFn as $key) {
                if (preg_match("/this\.$key\s*\(/", $src)) {
                    $type = isset($computedKeys[$key]) ? 'computed' : 'data';
                    $miscalls[] = "$rel  $type '$key' 被当函数调 this.$key()";
                }
            }
        }

        $this->assertSame([], $coverageFails, 'Vue 块解析器覆盖失败（解析器腐化会造成假绿，必须先修解析器）:'
            ."\n".implode("\n", $coverageFails));
        $this->assertSame([], $miscalls, "computed/data 键被当函数调（运行时 TypeError / undefined 链）:\n"
            .implode("\n", $miscalls));
    }
}
