<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Tests\Feature;

use Illuminate\Support\Carbon;
use InnoShop\Panel\Controllers\SystemTaskController;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;

/**
 * The system task page used to read worker liveness exclusively from the
 * Horizon master registry. That registry only describes a *redis* worker
 * fleet, so on any other queue driver it either said nothing at all or —
 * worse — reported a sibling installation's master, because the Redis key
 * prefix is derived from APP_NAME and two checkouts can share one.
 *
 * The panel consequently showed a green "running" badge while the queue
 * had dozens of jobs nobody was consuming.
 *
 * This test pins down the two rules:
 *  - Horizon is only consulted for the redis driver,
 *  - every other driver derives liveness from the queue heartbeat, which
 *    the worker itself writes when it executes the probe job.
 */
class SystemTaskWorkerLivenessTest extends TestCase
{
    private ReflectionClass $reflection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reflection = new ReflectionClass(SystemTaskController::class);
    }

    #[Test]
    public function test_non_redis_driver_does_not_consult_horizon(): void
    {
        $health = $this->queueHealth('database');

        $this->assertNull($health['horizon_alive']);
        $this->assertSame([], $health['master_names']);
    }

    #[Test]
    public function test_non_redis_driver_reports_workers_down_without_heartbeat(): void
    {
        $health = $this->queueHealth('database');

        $this->assertFalse($health['workers_alive']);
    }

    #[Test]
    public function test_heartbeat_health_structure_is_stable(): void
    {
        $health = $this->queueHealth('database');

        foreach (['connection', 'is_sync', 'pending', 'failed', 'redis_ok', 'horizon_alive', 'workers_alive', 'master_names', 'can_view_horizon'] as $key) {
            $this->assertArrayHasKey($key, $health);
        }
    }

    #[Test]
    public function test_fresh_heartbeat_proves_workers_alive(): void
    {
        $health = $this->queueHealth('database', Carbon::now()->subMinutes(2));

        $this->assertTrue($health['workers_alive']);
    }

    #[Test]
    public function test_stale_heartbeat_proves_workers_down(): void
    {
        $health = $this->queueHealth('database', Carbon::now()->subHours(2));

        $this->assertFalse($health['workers_alive']);
    }

    #[Test]
    public function test_sync_driver_has_no_worker_requirement(): void
    {
        $health = $this->queueHealth('sync');

        // In sync mode jobs run inside the web request; there is no
        // consumer process to be alive or dead.
        $this->assertNull($health['workers_alive']);
        $this->assertTrue($health['is_sync']);
    }

    /**
     * Invoke the private getQueueHealth() helper with an explicit driver.
     */
    private function queueHealth(string $connection, ?Carbon $heartbeatAt = null): array
    {
        $method = $this->reflection->getMethod('getQueueHealth');
        $method->setAccessible(true);

        return $method->invoke(
            $this->reflection->newInstanceWithoutConstructor(),
            $connection,
            $heartbeatAt,
        );
    }
}
