<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Console\Commands;

use InnoShop\Common\Models\Country;
use InnoShop\Common\Models\Division;
use InnoShop\Common\Models\State;
use InnoShop\Common\Tests\TestCase;

class UpdateDivisionsTest extends TestCase
{

    private string $fixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = tempnam(sys_get_temp_dir(), 'div_').'.json';
        file_put_contents($this->fixture, json_encode([
            'country' => 'CN',
            'nodes'   => [
                ['gb' => '510000', 'name' => '四川省', 'level' => 1, 'parent_gb' => null, 'state_iso' => 'SC'],
                ['gb' => '510900', 'name' => '遂宁市', 'level' => 2, 'parent_gb' => '510000', 'state_iso' => null],
                ['gb' => '510981', 'name' => '射洪市', 'level' => 3, 'parent_gb' => '510900', 'state_iso' => null],
            ],
        ], JSON_UNESCAPED_UNICODE));

        $cn = Country::query()->firstOrCreate(['code' => 'CN'], ['name' => 'China', 'continent' => 'Asia']);
        State::query()->firstOrCreate(['country_id' => $cn->id, 'code' => 'SC'], ['name' => 'Sichuan', 'country_code' => 'CN']);
    }

    protected function tearDown(): void
    {
        if (is_file($this->fixture)) {
            unlink($this->fixture);
        }
        parent::tearDown();
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->artisan('division:update', ['--file' => $this->fixture, '--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(0, Division::query()->count());
    }

    public function test_import_bridges_state_and_is_idempotent(): void
    {
        $this->artisan('division:update', ['--file' => $this->fixture])->assertSuccessful();
        $this->artisan('division:update', ['--file' => $this->fixture])->assertSuccessful();

        $this->assertSame(3, Division::query()->count());
        $root = Division::query()->where('code', '510000')->firstOrFail();
        $leaf = Division::query()->where('code', '510981')->firstOrFail();
        $this->assertSame('SC', $root->state?->code);
        $this->assertSame($root->state_id, $leaf->state_id);
        $this->assertSame($root->id, $leaf->parent?->parent?->id);
        $this->assertSame(3, $leaf->level);
    }
}
