<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 插件测试基类：带 sqlite 铁律守卫。
 *
 * 背景（2026-12-08 事故）：从插件目录裸跑 phpunit 时，Laravel 会按 composer
 * 加载器目录推断应用根（Application::inferBasePath），引导站点真实 app + .env，
 * RefreshDatabase 的 migrate:fresh 直接清掉站点库。phpunit.xml 已强制
 * DB_CONNECTION=sqlite / DB_DATABASE=:memory:，这里再加一道运行时守卫：
 * 只要默认连接不是 sqlite 就立刻抛异常终止，宁可测试失败也绝不静默连 MySQL。
 */

namespace Plugin\PageBuilder\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']['database.default'];
        if ($connection !== 'sqlite') {
            throw new \RuntimeException(
                '[PageBuilder tests] 默认数据库连接是 "' . $connection . '"，不是 sqlite —— '
                . '拒绝运行以免触碰站点数据库。请检查 phpunit.xml 的 DB_CONNECTION/DB_DATABASE。'
            );
        }

        $database = $app['config']['database.connections.sqlite.database'];
        if ($database !== ':memory:') {
            throw new \RuntimeException(
                '[PageBuilder tests] sqlite 数据库是 "' . $database . '"，不是 :memory: —— '
                . '拒绝运行：测试库只准用内存 sqlite，不准落盘/连远程。'
            );
        }

        return $app;
    }

    /**
     * 让当前请求带上后台管理员会话。
     *
     * 设计模式（?design=1）只对已登录的后台管理员开放（见 helpers.php 的
     * pb_is_design_mode()），所以设计器相关用例必须先调用它。
     */
    protected function actingAsAdmin(): void
    {
        Auth::guard('admin')->setUser($this->fakeAdmin());
    }

    /**
     * 一个不落库的后台管理员身份（测试库只有内存 sqlite，不写真实 admin 表）。
     */
    protected function fakeAdmin(): Authenticatable
    {
        return new class implements Authenticatable
        {
            public function getAuthIdentifierName(): string
            {
                return 'id';
            }

            public function getAuthIdentifier(): mixed
            {
                return 1;
            }

            public function getAuthPassword(): string
            {
                return '';
            }

            public function getAuthPasswordName(): string
            {
                return 'password';
            }

            public function getRememberToken(): ?string
            {
                return null;
            }

            public function setRememberToken($value): void {}

            public function getRememberTokenName(): string
            {
                return '';
            }
        };
    }
}
