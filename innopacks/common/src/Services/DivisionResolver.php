<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Services;

use Illuminate\Support\Collection;
use InnoShop\Common\Models\Country;
use InnoShop\Common\Models\Division;

/**
 * Resolve province/city/district snapshots (+ optional CN USCI) to the
 * global administrative-division tree.
 *
 * Text path wins when a district matches; USCI code rescues functional-zone
 * districts and city-level USCI codes upgrade text paths that only reached
 * L2. Province-level USCI codes never downgrade a matched city, and USCI
 * codes outside the text province are ignored so state/division stay
 * consistent. String snapshots are never modified.
 */
class DivisionResolver
{
    /** County-to-city GB code upgrades not yet reflected in old USCI strings. */
    private const LEGACY_GB_CODES = [
        '510922' => '510981', // Shehong County upgraded to Shehong City
    ];

    /** @var array<string, array{roots: Collection, childrenOf: Collection, byGb: Collection, rootById: array<int,int>}|null> */
    private array $trees = [];

    /**
     * @return array{0:int,1:int|null,2:Division}|null [country_id, state_id, leaf division]
     */
    public function resolve(?string $province, ?string $city, ?string $district, ?string $usci = null, string $countryCode = 'CN'): ?array
    {
        $tree = $this->tree($countryCode);
        if (! $tree) {
            return null;
        }

        $province = trim((string) $province);
        $city     = trim((string) $city);
        $district = trim((string) $district);

        $usci   = strtoupper(trim((string) $usci));
        $usciGb = preg_match('/^[0-9A-HJKLMNPQRTUWXY]{18}$/', $usci) ? substr($usci, 2, 6) : null;
        if ($usciGb && isset(self::LEGACY_GB_CODES[$usciGb])) {
            $usciGb = self::LEGACY_GB_CODES[$usciGb];
        }

        $root = $tree['roots']->get($province);
        if (! $root && $usciGb) {
            $root = $tree['roots']->get(substr($usciGb, 0, 2).'0000');
        }
        if (! $root) {
            return null;
        }

        $textLeaf = $this->matchTextPath($root, $city, $district, $tree['childrenOf']);
        if ($textLeaf && $textLeaf->level === 3) {
            return [$root->country_id, $root->state_id, $textLeaf];
        }

        $usciNode = $usciGb ? $tree['byGb']->get($usciGb) : null;
        if ($usciNode && ($tree['rootById'][$usciNode->id] ?? null) === $root->id) {
            if ($textLeaf && $usciNode->level < $textLeaf->level) {
                return [$root->country_id, $root->state_id, $textLeaf];
            }

            return [$root->country_id, $root->state_id, $usciNode];
        }

        return [$root->country_id, $root->state_id, $textLeaf ?: $root];
    }

    /**
     * Preload the active division tree for a country once per request.
     *
     * @return array{roots: Collection, childrenOf: Collection, byGb: Collection, rootById: array<int,int>}|null
     */
    private function tree(string $countryCode): ?array
    {
        $countryCode = strtoupper($countryCode);
        if (array_key_exists($countryCode, $this->trees)) {
            return $this->trees[$countryCode];
        }

        $country = Country::query()->whereRaw('UPPER(code) = ?', [$countryCode])->first();
        $all     = $country
            ? Division::query()->where('country_id', $country->id)->where('active', true)->get()
            : collect();

        if ($all->isEmpty()) {
            return $this->trees[$countryCode] = null;
        }

        $byId     = $all->keyBy('id');
        $rootById = [];
        foreach ($all as $node) {
            $cursor = $node;
            while ($cursor->parent_id && isset($byId[$cursor->parent_id])) {
                $cursor = $byId[$cursor->parent_id];
            }
            $rootById[$node->id] = $cursor->id;
        }

        return $this->trees[$countryCode] = [
            'roots'      => $all->where('parent_id', 0)->keyBy('name'),
            'childrenOf' => $all->groupBy('parent_id'),
            'byGb'       => $all->whereNotNull('code')->keyBy('code'),
            'rootById'   => $rootById,
        ];
    }

    private function matchTextPath(Division $root, string $city, string $district, Collection $childrenOf): ?Division
    {
        if ($city === '') {
            return null;
        }

        $cityNode = ($childrenOf[$root->id] ?? collect())->firstWhere('name', $city);
        if (! $cityNode) {
            return null;
        }

        if ($district === '') {
            return $cityNode;
        }

        return ($childrenOf[$cityNode->id] ?? collect())->firstWhere('name', $district) ?: $cityNode;
    }
}
