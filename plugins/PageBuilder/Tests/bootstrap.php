<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 插件 phpunit 专用 bootstrap：站点 vendor 自动加载 + 显式引入插件测试基类。
 * 插件没有自己的 composer PSR-4 映射，Tests\TestCase 必须在这里 require_once，
 * 否则测试类继承时会 class not found。
 */

// 站点 vendor 自动加载器不写死机器路径（本文件会被提交，各人站点目录不同），
// 按序解析、命中即用：
//   1. INNOSHOP_SITE_VENDOR 环境变量 —— 显式指定站点 vendor 目录；
//   2. 正在运行的 phpunit 自身路径里的 /vendor/ —— 用站点 vendor/bin/phpunit 跑自动命中；
//   3. 当前工作目录及其上 3 级 —— 在站点根附近运行时命中。
// 全部落空则 exit 并给出配置指引，绝不静默猜测。
$candidates = [];

if ($envVendor = getenv('INNOSHOP_SITE_VENDOR')) {
    $candidates[] = rtrim(str_replace('\\', '/', $envVendor), '/').'/autoload.php';
}

$script = str_replace('\\', '/', (string) (realpath($_SERVER['argv'][0] ?? '') ?: ($_SERVER['argv'][0] ?? '')));
if (preg_match('#^(.*)/vendor/#', $script, $m)) {
    $candidates[] = $m[1].'/vendor/autoload.php';
}

$dir = str_replace('\\', '/', (string) getcwd());
for ($i = 0; $i < 4; $i++) {
    $candidates[] = $dir.'/vendor/autoload.php';
    $parent       = dirname($dir);
    if ($parent === $dir) {
        break;
    }
    $dir = $parent;
}

$vendorAutoload = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate)) {
        $vendorAutoload = $candidate;
        break;
    }
}

if ($vendorAutoload === null) {
    fwrite(STDERR, '[PageBuilder tests] 找不到站点 vendor autoload（不写死机器路径）。'
        .'请用站点自己的 vendor/bin/phpunit 运行本套件，或设置环境变量：'
        ."INNOSHOP_SITE_VENDOR=/站点根/vendor\n");
    exit(1);
}

require_once $vendorAutoload;

// 校验拿到的是 InnoShop 站点 vendor，而非其他项目的 composer 产物。
if (! class_exists('Illuminate\\Foundation\\Application')) {
    fwrite(STDERR, "[PageBuilder tests] {$vendorAutoload} 可加载，但不是 InnoShop 站点的 vendor，"
        ."请用 INNOSHOP_SITE_VENDOR 指向正确站点。\n");
    exit(1);
}

// 插件的 helper（pb_get_width_class / pb_module_view_path / pb_is_design_mode …）。
// 平时由插件的 service provider 引导加载，测试环境里插件没被引导，
// 于是 DesignService::handleModuleContent() 走到 pb_get_width_class() 直接炸 ——
// require_once 进来（helper 内部都有 function_exists 守卫，与线上加载方式一致）。
require_once dirname(__DIR__).'/helpers.php';

require_once __DIR__.'/TestCase.php';
