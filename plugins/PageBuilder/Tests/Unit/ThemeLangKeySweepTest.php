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
 * T41–T42: 语言键契约扫查（回归线）。
 *
 * bug 类背景（历史实锤两起）：设计器文案有「两处同步」约定——新键只加
 * Lang/{locale}/modules.php 不够，还要补 Views/design/scripts/app.blade.php
 * 的 `const lang` 对象，否则前端 `{{ lang.xxx }}` 静默渲染空白（Vue 2 对
 * undefined 插值不报错，单测看不见、真机才看得见）。本测试双向锁定：
 *
 * - T41: 源码里每个 `__('PageBuilder::组.键')` / trans / @lang 引用都必须
 *   存在于 zh-cn 与 en 语言文件（Laravel 缺键回退 fallback_locale=en，
 *   其余 15 个语种允许部分翻译，故只锁两个完整源语种）
 * - T42: 设计器视图里每个 `lang.键` / `this.lang.键` 消费都必须在
 *   app.blade.php 的 `const lang` 对象里有对应条目
 *
 * T42 静态扫查的已知边界（排除项都是「lang 不是全局对象」的上下文，
 * 带真实性守卫防止排除项失效后漏扫）：
 * - components/i18n.blade.php / single-image-selector.blade.php：整个文件里
 *   `lang` 是 `v-for="lang in languages"` 的循环变量（守卫断言 v-for 在场）
 * - editors/rich-text.blade.php 的 code / name 两键：局部
 *   `const lang = this.languages.find(...)` 与模板字符串里的语言循环变量
 */
class ThemeLangKeySweepTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = dirname(__DIR__, 2);
    }

    /** 源码文件清单（Views / Controllers / Support / Services / Boot.php）。 */
    private function phpSourceFiles(): array
    {
        $files = [];
        foreach (['/Views', '/Controllers', '/Support', '/Services'] as $dir) {
            $path = $this->base.$dir;
            if (!is_dir($path)) {
                continue;
            }
            $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($iter as $f) {
                if ($f->isFile() && preg_match('/\.(php|blade\.php)$/', $f->getFilename())) {
                    $files[] = $f->getPathname();
                }
            }
        }
        $boot = $this->base.'/Boot.php';
        if (is_file($boot)) {
            $files[] = $boot;
        }
        return $files;
    }

    private function langHas(string $locale, string $key): bool
    {
        $parts = explode('.', $key);
        $group = array_shift($parts);
        $file = $this->base."/Lang/$locale/$group.php";
        if (!is_file($file)) {
            return false;
        }
        $cur = require $file;
        foreach ($parts as $seg) {
            if (!is_array($cur) || !array_key_exists($seg, $cur)) {
                return false;
            }
            $cur = $cur[$seg];
        }
        return true;
    }

    public function test_all_php_lang_keys_exist_in_source_locales(): void
    {
        $refs = [];
        foreach ($this->phpSourceFiles() as $path) {
            $src = (string) file_get_contents($path);
            if (preg_match_all("/(?:__|trans|@lang)\(\s*['\"]PageBuilder::([a-z0-9_\.\-]+)['\"]/i", $src, $m)) {
                foreach ($m[1] as $key) {
                    $refs[$key] = true;
                }
            }
        }
        $this->assertGreaterThan(100, count($refs), '源码应能扫出 PageBuilder:: 语言键引用');

        $missing = [];
        foreach (array_keys($refs) as $key) {
            foreach (['zh-cn', 'en'] as $locale) {
                if (!$this->langHas($locale, $key)) {
                    $missing[] = "$locale  PageBuilder::$key";
                }
            }
        }
        $this->assertSame([], $missing, "语言键在源语种文件缺失（Laravel 回退也救不了 zh-cn 显示）：\n".implode("\n", $missing));
    }

    public function test_designer_lang_object_backs_every_js_usage(): void
    {
        $appPath = $this->base.'/Views/design/scripts/app.blade.php';
        $appSrc = (string) file_get_contents($appPath);

        // 解析 const lang = { ... } 对象键
        $start = strpos($appSrc, 'const lang = {');
        $this->assertNotFalse($start, 'app.blade.php 必须有 const lang 对象（两处同步的固定端点）');
        $closing = strpos($appSrc, "\n  }", $start);
        $this->assertNotFalse($closing, 'lang 对象闭合解析失败');
        preg_match_all('/^\s+([a-z_0-9]+):/m', substr($appSrc, $start, $closing - $start), $km);
        $objectKeys = array_fill_keys($km[1], true);
        $this->assertGreaterThan(100, count($objectKeys), 'lang 对象键数量异常');

        // 「lang 是循环变量」的文件级排除（守卫：文件必须真的声明 v-for）
        $loopVarFiles = [
            'Views/design/components/i18n.blade.php',
            'Views/design/components/single-image-selector.blade.php',
        ];
        // rich-text 里 code/name 两键来自局部 const lang（languages.find）
        $localVarKeysByFile = [
            'Views/design/editors/rich-text.blade.php' => ['code', 'name'],
        ];

        $unbacked = [];
        $designDir = $this->base.'/Views/design';
        $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($designDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iter as $f) {
            if (!$f->isFile() || !preg_match('/\.blade\.php$/', $f->getFilename())) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($this->base) + 1));
            $src = (string) file_get_contents($f->getPathname());

            if (in_array($rel, $loopVarFiles, true)) {
                $this->assertStringContainsString('v-for="lang in', $src, "$rel 被列为 lang 循环变量排除文件，但 v-for 已不在——排除依据失效，请更新本测试");
                continue;
            }
            $skipKeys = $localVarKeysByFile[$rel] ?? [];
            if (preg_match_all("/\blang\.([a-z_0-9]+)/", $src, $m)) {
                foreach ($m[1] as $key) {
                    if (in_array($key, $skipKeys, true) || isset($objectKeys[$key])) {
                        continue;
                    }
                    $unbacked[$key] = $rel;
                }
            }
        }

        $this->assertSame([], $unbacked, "以下 lang.* 消费在 app.blade.php 的 lang 对象里没有条目（前端静默空白，两处同步规则）：\n"
            .implode("\n", array_map(fn ($k, $v) => "lang.$k  <- $v", array_keys($unbacked), $unbacked)));
    }
}
