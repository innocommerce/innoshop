<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InnoShop\Common\Models\Country;
use InnoShop\Common\Models\Division;
use InnoShop\Common\Models\State;

/**
 * Idempotently import an administrative-division tree for one country.
 *
 * Bundled dataset: database/data/cn-divisions.json, generated from
 * modood/Administrative-divisions-of-China (WTFPL). Other countries can
 * supply a JSON file in the same shape via --file without code changes.
 */
class UpdateDivisions extends Command
{
    protected $signature = 'division:update
                            {--file= : Path to divisions JSON (default: bundled CN dataset)}
                            {--dry-run : Report only, do not write}';

    protected $description = 'Import/update the administrative-division tree (idempotent, never truncates)';

    public function handle(): int
    {
        $path = $this->option('file') ?: base_path('innopacks/common/database/data/cn-divisions.json');
        if (! is_file($path)) {
            $this->error("Dataset not found: {$path}");

            return self::FAILURE;
        }

        $data  = json_decode((string) file_get_contents($path), true);
        $nodes = $data['nodes'] ?? [];
        if (empty($data['country']) || ! is_array($nodes) || ! $nodes) {
            $this->error('Invalid dataset: missing country or nodes.');

            return self::FAILURE;
        }

        $countryCode = strtoupper((string) $data['country']);
        $country     = Country::query()->whereRaw('UPPER(code) = ?', [$countryCode])->first();
        if (! $country) {
            $this->error("Country {$countryCode} not found. Run country:update first.");

            return self::FAILURE;
        }

        $stateIds = State::query()
            ->where('country_id', $country->id)
            ->pluck('id', 'code')
            ->map(fn ($id) => (int) $id)
            ->all();

        $existing = Division::query()
            ->where('country_id', $country->id)
            ->whereNotNull('code')
            ->get()
            ->keyBy('code')
            ->all();

        // Root-first so parent codes always resolve within the same run.
        usort($nodes, fn ($a, $b) => ($a['level'] ?? 0) <=> ($b['level'] ?? 0));

        $dryRun    = (bool) $this->option('dry-run');
        $created   = 0;
        $updated   = 0;
        $unchanged = 0;
        $gbToId    = [];
        $gbToState = [];

        DB::beginTransaction();
        try {
            foreach ($nodes as $node) {
                $gb     = (string) $node['gb'];
                $level  = (int) $node['level'];
                $parent = $node['parent_gb'] ?? null;

                $parentId = 0;
                if ($parent !== null) {
                    if (! isset($gbToId[$parent])) {
                        throw new \RuntimeException("Missing parent {$parent} for {$gb} before root import");
                    }
                    $parentId = $gbToId[$parent];
                }

                $stateId = null;
                if ($level === 1 && ! empty($node['state_iso'])) {
                    $stateId = $stateIds[$node['state_iso']] ?? null;
                } elseif ($parent !== null) {
                    // Denormalize the root's state_id onto descendants so
                    // province-level queries never need to walk the tree.
                    $stateId = $gbToState[$parent] ?? null;
                }
                $gbToState[$gb] = $stateId;

                $attrs = [
                    'state_id'  => $stateId,
                    'parent_id' => $parentId,
                    'level'     => $level,
                    'name'      => (string) $node['name'],
                ];

                if (isset($existing[$gb])) {
                    $model = $existing[$gb];
                    $dirty = $model->only(array_keys($attrs)) != $attrs;
                    if ($dirty) {
                        if (! $dryRun) {
                            $model->update($attrs);
                        }
                        $updated++;
                    } else {
                        $unchanged++;
                    }
                } else {
                    $model = new Division(array_merge($attrs, [
                        'country_id' => $country->id,
                        'code'       => $gb,
                        'active'     => true,
                    ]));
                    if (! $dryRun) {
                        $model->save();
                    }
                    $created++;
                }

                // Dry-run rows are not persisted; keep a synthetic key so children still validate order.
                $gbToId[$gb] = (int) ($model->id ?: -(count($gbToId) + 1));
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%s %s: created %d, updated %d, unchanged %d (total %d)',
            $dryRun ? 'DRY-RUN' : 'Synced',
            $countryCode,
            $created,
            $updated,
            $unchanged,
            count($nodes)
        ));

        return self::SUCCESS;
    }
}
