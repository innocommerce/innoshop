<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 产地航线地图的航线几何（插件侧唯一权威）。
 *
 * 为什么要有这个类：等距圆柱投影的经度是 [-180, 180]，宁波 → 洛杉矶的经度差
 * 是 -239.8°（超过半个地球）。直接按差值连线，航线会从宁波横扫中亚 / 俄罗斯 /
 * 欧洲再落到洛杉矶 —— 与真实海运线（向东走太平洋）完全相反。
 *
 * 短路径回绕：经度差归一到 (-180, 180]，方向由差值符号决定。跨日界线的航线
 * 在画布上从一侧出图（SVG 视口裁掉），由一份平移 ±1440 的**副本组**在另一侧
 * 重新入图 —— 航线在图内连续、不横穿大陆。
 *
 * 红线：插件认契约不认主题名 —— 几何计算与任何主题无关。
 */

namespace Plugin\PageBuilder\Support;

class GeoRoute
{
    /**
     * 经度差归一（短路径）：结果落在 (-180, 180]。
     *
     * 正值 = 向东，负值 = 向西。
     */
    public static function deltaLng(float $fromLng, float $toLng): float
    {
        $delta = $toLng - $fromLng;

        if ($delta > 180.0) {
            return $delta - 360.0;
        }

        if ($delta < -180.0) {
            return $delta + 360.0;
        }

        return $delta;
    }

    /**
     * 航线几何：两个城市（GeoCities 词表项）→ 弧线参数。
     *
     * 返回：
     * - from / to：端点（to 的 x 是**展开后**的坐标，可能落在画布外）；
     * - ctrl：控制点（弦中点抬升，像航线不像直线）；
     * - d：SVG 二次贝塞尔路径；
     * - len：描线长度估算（dash 动画用）；
     * - wrap：需要配套的副本组平移量（-1440 / 0 / 1440）。
     *
     * @param  array  $from  起运地（city 词表项：lat / lng）
     * @param  array  $to    目的地（city 词表项：lat / lng）
     * @return array{from: array{x: float, y: float}, to: array{x: float, y: float}, ctrl: array{x: float, y: float}, d: string, len: int, wrap: int}
     */
    public static function arc(array $from, array $to): array
    {
        $p1 = GeoCities::project((float) $from['lat'], (float) $from['lng']);
        $p2 = GeoCities::project((float) $to['lat'], (float) $to['lng']);

        $rawDelta = (float) $to['lng'] - (float) $from['lng'];

        if ($rawDelta > 180.0) {
            // 向西的短路径：展开后的终点在画布左侧之外
            $x2     = $p2['x'] - GeoCities::VIEW_W;
            $wrap   = GeoCities::VIEW_W;
        } elseif ($rawDelta < -180.0) {
            // 向东的短路径：展开后的终点在画布右侧之外
            $x2     = $p2['x'] + GeoCities::VIEW_W;
            $wrap   = -GeoCities::VIEW_W;
        } else {
            // 不跨日界线：端点与投影结果逐位一致（存量航线不变）
            $x2     = $p2['x'];
            $wrap   = 0;
        }

        $end = ['x' => $x2, 'y' => $p2['y']];

        // 弧顶：控制点抬到弦中点上方，弧线才像航线不像直线
        $chord = sqrt(($end['x'] - $p1['x']) ** 2 + ($end['y'] - $p1['y']) ** 2);
        $lift  = min(140.0, $chord * 0.22);
        $ctrl  = [
            'x' => ($p1['x'] + $end['x']) / 2,
            'y' => ($p1['y'] + $end['y']) / 2 - $lift,
        ];

        return [
            'from' => $p1,
            'to'   => $end,
            'ctrl' => $ctrl,
            'd'    => sprintf(
                'M%s %s Q%s %s %s %s',
                $p1['x'],
                $p1['y'],
                $ctrl['x'],
                $ctrl['y'],
                $end['x'],
                $end['y']
            ),
            // dash 长度按弧长估（Q 曲线 ≈ 弦长 ×1.3~1.6，取上限保证整条线能画完）
            'len'  => (int) round(max(120.0, $chord * 1.6)),
            'wrap' => $wrap,
        ];
    }
}
