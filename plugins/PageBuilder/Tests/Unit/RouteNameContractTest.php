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
 * T40: 路由名契约扫查（回归线）。
 *
 * 背景：82d264c 真机 500 —— 桥脚本裸 route('pbuilder.entity.picker') 撞上
 * 插件 panel 路由的 `panel.` 注册前缀，单测只断言字符串发现不了，真机渲染
 * 即抛 RouteNotFoundException。本测试按核心加载器（PluginServiceProvider
 * ::loadPluginRootRoutes / loadPluginFrontRoutes / loadPluginPanelRoutes）的
 * 注册前缀规则静态复刻注册名集合，逐一解析插件源码里的路由名引用。
 *
 * 静态扫查的已知边界（写明，避免误判）：
 * - 只核对字面量路由名；`route($dynamic)` 拼接变量名扫不到（代码评审管）
 * - panel_route() 有 catch 兜底（错名静默回 /panel 不炸），所以错名必须
 *   靠这类契约测试抓，真机永远不会主动报
 * - 引用面板核心等外部注册名（如 panel.dashboard.index）走 $coreNames 白名单
 *   —— 新增外部引用必须有意识地加进来
 */
class RouteNameContractTest extends TestCase
{
    private array $pluginNames = [];
    private array $coreNames = [
        // 面板核心（innopacks/panel，真机运行时扫查验证可解析）：
        'panel.dashboard.index'      => true, // 面板首页（web.php:24），设计器返回链接
        'api.panel.base.index'       => true, // 面板 API 基址（裸 route()，完整注册名不带 panel. 组前缀）
        'panel.upload.images'        => true, // 图片上传
        'panel.content_ai.generate'  => true, // AI 文案生成
        'panel.translations.trans_text' => true, // 在线翻译
        'panel.themes_settings.index' => true, // 主题设置页（ThemeContentLocation 回跳）
        // 前台核心（innopacks/catalog 等，entity provider 落地页链接用）：
        'front.categories.slug_show' => true, // 分类详情
        'front.catalogs.slug_show'   => true, // 品牌目录详情
    ];

    private function pluginBase(): string
    {
        return dirname(__DIR__, 2);
    }

    private function buildRegisteredNames(): void
    {
        // 复刻加载器前缀规则：panel.php → panel.；root.php / front.php → front.
        // （front.php 多语言时注册为 {locale}.front.*，front_route() 两种都试，
        //   静态以 front. 前缀为通过口径）
        $map = [
            'panel.php' => 'panel.',
            'root.php'  => 'front.',
            'front.php' => 'front.',
        ];
        foreach ($map as $file => $prefix) {
            $path = $this->pluginBase().'/Routes/'.$file;
            if (!is_file($path)) {
                continue;
            }
            $src = (string) file_get_contents($path);
            preg_match_all("/->name\('([^']+)'\)/", $src, $m);
            foreach ($m[1] as $name) {
                $this->pluginNames[$prefix.$name] = true;
            }
        }
    }

    /** 扫 Views / Controllers / Support / Services / Boot.php 的路由名与视图引用。 */
    private function scanReferences(): array
    {
        $base = $this->pluginBase();
        $dirs = ['/Views', '/Controllers', '/Support', '/Services'];
        $files = [];
        foreach ($dirs as $dir) {
            if (!is_dir($base.$dir)) {
                continue;
            }
            $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base.$dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($iter as $f) {
                if ($f->isFile() && preg_match('/\.(php|blade\.php)$/', $f->getFilename())) {
                    $files[] = $f->getPathname();
                }
            }
        }
        $boot = $base.'/Boot.php';
        if (is_file($boot)) {
            $files[] = $boot;
        }

        $refs = [];
        foreach ($files as $path) {
            $src = (string) file_get_contents($path);
            $rel = str_replace('\\', '/', substr($path, strlen($base) + 1));
            if (preg_match_all("/(?:\bpanel_route|\bfront_route|(?<!panel_)(?<!front_)\broute|\bto_route)\(\s*['\"]([a-z0-9_\.\-]+)['\"]/i", $src, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[1] as $hit) {
                    $refs[] = [
                        'file' => $rel,
                        'line' => substr_count(substr($src, 0, $hit[1]), "\n") + 1,
                        'ctx'  => substr($src, max(0, $hit[1] - 14), 14),
                        'name' => $hit[0],
                    ];
                }
            }
        }
        return $refs;
    }

    public function test_all_route_name_references_resolve(): void
    {
        $this->buildRegisteredNames();
        $this->assertNotEmpty($this->pluginNames, '插件 Routes/*.php 必须能静态解析出注册名');
        $this->assertArrayHasKey('panel.pbuilder.index', $this->pluginNames, 'panel 路由必须以 panel. 前缀进集合');
        $this->assertArrayHasKey('panel.pbuilder.entity.names', $this->pluginNames);
        $this->assertArrayHasKey('panel.pbuilder.entity.picker', $this->pluginNames);

        $unresolved = [];
        foreach ($this->scanReferences() as $ref) {
            $ctx = $ref['ctx'];
            if (strpos($ctx, 'panel_route') !== false) {
                $resolved = isset($this->pluginNames['panel.'.$ref['name']]) || isset($this->coreNames['panel.'.$ref['name']]);
            } elseif (strpos($ctx, 'front_route') !== false) {
                $resolved = isset($this->pluginNames['front.'.$ref['name']]) || isset($this->coreNames['front.'.$ref['name']]);
            } else {
                $resolved = isset($this->pluginNames[$ref['name']]) || isset($this->coreNames[$ref['name']]);
            }
            if (!$resolved) {
                $unresolved[] = sprintf('%s:%d %s -> "%s"', $ref['file'], $ref['line'], trim($ctx), $ref['name']);
            }
        }

        $this->assertSame([], $unresolved, "存在解析不到的路由名引用（真机 panel_route 静默回首页 / 裸 route() 直接 500）：\n".implode("\n", $unresolved));
    }
}
