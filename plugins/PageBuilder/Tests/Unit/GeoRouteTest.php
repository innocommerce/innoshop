<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 产地航线地图的航线几何（跨日界线回绕）。
 *
 * 锁定行为：
 * - 经度差按短路径归一（|Δlng| > 180° 走补角，方向由符号决定）；
 * - 跨日界线的航线在画布上从一侧出图，由平移副本组在另一侧入图（航线连续、
 *   不横穿欧亚大陆）；
 * - 不跨日界线的航线**逐位不变**（存量三条航线端点与弧形完全一致）。
 */

namespace Plugin\PageBuilder\Tests\Unit;

use Plugin\PageBuilder\Support\GeoCities;
use Plugin\PageBuilder\Support\GeoRoute;
use Plugin\PageBuilder\Tests\TestCase as BaseTestCase;

class GeoRouteTest extends BaseTestCase
{
    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $this->assertFileExists($path, $relative.' 不存在。');

        return (string) file_get_contents($path);
    }

    public function test_delta_lng_uses_the_short_path(): void
    {
        // 宁波 121.55 → 洛杉矶 -118.24：原始差 -239.79（横穿欧亚），短路径向东 +120.21
        $this->assertEqualsWithDelta(
            120.21,
            GeoRoute::deltaLng(121.55, -118.24),
            0.01,
            '跨日界线的经度差必须走补角（向东）。'
        );

        $this->assertEqualsWithDelta(10.0, GeoRoute::deltaLng(100.0, 110.0), 0.0001);
        $this->assertEqualsWithDelta(-10.0, GeoRoute::deltaLng(110.0, 100.0), 0.0001);
    }

    public function test_crossing_route_is_expanded_and_marked_for_wrapping(): void
    {
        $arc = GeoRoute::arc(GeoCities::city('ningbo'), GeoCities::city('losangeles'));

        $p2 = GeoCities::project(
            (float) GeoCities::city('losangeles')['lat'],
            (float) GeoCities::city('losangeles')['lng']
        );

        $this->assertSame(-GeoCities::VIEW_W, $arc['wrap'], '向东绕图的航线要配套 -1440 副本组。');
        $this->assertGreaterThan(
            GeoCities::VIEW_W,
            $arc['to']['x'],
            '展开后的终点应在画布右侧之外（由副本组接续）。'
        );
        $this->assertEqualsWithDelta($p2['x'] + GeoCities::VIEW_W, $arc['to']['x'], 0.001);
        $this->assertEqualsWithDelta($p2['y'], $arc['to']['y'], 0.001, '纬度不受回绕影响。');
    }

    public function test_non_crossing_routes_are_bit_identical_to_the_legacy_geometry(): void
    {
        foreach ([['ningbo', 'rotterdam'], ['ningbo', 'sydney'], ['ningbo', 'dubai']] as [$from, $to]) {
            $arc = GeoRoute::arc(GeoCities::city($from), GeoCities::city($to));

            $p1 = GeoCities::project(
                (float) GeoCities::city($from)['lat'],
                (float) GeoCities::city($from)['lng']
            );
            $p2 = GeoCities::project(
                (float) GeoCities::city($to)['lat'],
                (float) GeoCities::city($to)['lng']
            );

            $this->assertSame(0, $arc['wrap'], "{$from} → {$to} 不该跨日界线。");
            $this->assertSame($p1['x'], $arc['from']['x']);
            $this->assertSame($p2['x'], $arc['to']['x'], "{$from} → {$to} 的终点必须与投影逐位一致。");

            // 旧算法（视图里的内联公式）——不跨日界线的航线弧形必须一字不差
            $chord = sqrt(($p2['x'] - $p1['x']) ** 2 + ($p2['y'] - $p1['y']) ** 2);
            $lift  = min(140.0, $chord * 0.22);
            $ctrl  = [
                'x' => ($p1['x'] + $p2['x']) / 2,
                'y' => ($p1['y'] + $p2['y']) / 2 - $lift,
            ];

            $this->assertSame(
                sprintf('M%s %s Q%s %s %s %s', $p1['x'], $p1['y'], $ctrl['x'], $ctrl['y'], $p2['x'], $p2['y']),
                $arc['d'],
                "{$from} → {$to} 的弧形路径变了。"
            );
        }
    }

    public function test_view_uses_the_shared_geometry_and_renders_wrap_group(): void
    {
        $blade = $this->read('Views/front/sections/pb-origin-map.blade.php');

        $this->assertStringContainsString(
            'GeoRoute::arc(',
            $blade,
            '视图必须用插件侧航线几何（经度回绕在 Support/GeoRoute 里）。'
        );

        $this->assertStringContainsString(
            'pb-map-arcs-wrap',
            $blade,
            '跨日界线的航线要配套平移副本组，才能在图内连续。'
        );
    }
}
