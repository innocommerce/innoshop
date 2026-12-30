<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Services;

use Illuminate\Http\Request;
use InnoShop\Common\Services\Notification\NotificationChannelInterface;
use InnoShop\Common\Services\Notification\NotificationEventSubscriber;
use InnoShop\Common\Services\Notification\NotificationManager;
use InnoShop\Common\Tests\TestCase;
use Symfony\Component\Console\Exception\RuntimeException as ConsoleRuntimeException;

/**
 * Crash notifications must describe the real origin of the failure.
 *
 * A CLI usage mistake (e.g. `php artisan route:list --columns=...` — that
 * option does not exist) used to be pushed to the WeCom bot as
 * "应用异常" with `URL: https://www.scselects.com`, because
 * request()->fullUrl() falls back to APP_URL when there is no HTTP
 * request. Operators read that as a broken production page.
 */
class NotificationEventSubscriberTest extends TestCase
{
    /** @var array<int, array{title: string, content: string, level: string}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->sent = [];
        NotificationManager::resetInstance();
        NotificationManager::getInstance()->registerChannel('spy', new class($this->sent) implements NotificationChannelInterface
        {
            /** @param array<int, array{title: string, content: string, level: string}>  $sink */
            public function __construct(private array &$sink) {}

            public function send(string $title, string $content, string $level = 'info'): void
            {
                $this->sink[] = ['title' => $title, 'content' => $content, 'level' => $level];
            }
        });
    }

    protected function tearDown(): void
    {
        NotificationManager::resetInstance();
        parent::tearDown();
    }

    public function test_console_usage_error_is_not_pushed(): void
    {
        NotificationEventSubscriber::notifyException(
            new ConsoleRuntimeException('The "--columns" option does not exist.')
        );

        $this->assertSame([], $this->sent, 'CLI usage mistakes must not page anyone');
    }

    public function test_console_error_reports_cli_source_instead_of_a_fake_url(): void
    {
        NotificationEventSubscriber::notifyException(new \RuntimeException('Boom in console'));

        $this->assertCount(1, $this->sent);
        $content = $this->sent[0]['content'];
        $this->assertStringContainsString('**Source:** CLI', $content);
        $this->assertStringNotContainsString('**URL:**', $content);
    }

    public function test_http_error_still_reports_the_request_url(): void
    {
        $this->app->instance('request', Request::create('https://www.scselects.com/panel/dashboard', 'GET'));

        WebContextSubscriber::notifyException(new \RuntimeException('Boom in web'));

        $this->assertCount(1, $this->sent);
        $content = $this->sent[0]['content'];
        $this->assertStringContainsString('**URL:** https://www.scselects.com/panel/dashboard', $content);
        $this->assertStringNotContainsString('**Source:** CLI', $content);
    }

    public function test_failure_from_a_script_outside_the_app_does_not_page_anyone(): void
    {
        // A leftover helper script (e.g. /tmp/verify_something.php) executed on
        // the production box used to push "应用异常" while the site was fine.
        $directory = sys_get_temp_dir().'/notify-external-'.uniqid();
        mkdir($directory);
        $script = $directory.'/thrower.php';
        file_put_contents($script, "<?php\nthrow new \\RuntimeException('Boom from external script');\n");

        try {
            (static function (string $file) {
                require $file;
            })($script);
            $exception = null;
        } catch (\Throwable $e) {
            $exception = $e;
        } finally {
            @unlink($script);
            @rmdir($directory);
        }

        $this->assertNotNull($exception);

        NotificationEventSubscriber::notifyException($exception);

        $this->assertSame([], $this->sent, 'external script failures must not page anyone');
    }
}

/**
 * Forces the web branch: the test runner itself is a console process.
 */
class WebContextSubscriber extends NotificationEventSubscriber
{
    protected static function contextIsConsole(): bool
    {
        return false;
    }
}
