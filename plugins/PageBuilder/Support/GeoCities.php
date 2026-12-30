<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 *
 * 城市坐标词表（产地航线地图 / pb-origin-map 的地理语义来源）。
 *
 * 为什么要有词表：航线的起运地/目的地如果让管理员填经纬度，多半填错，
 * 而且没有城市名可显示。词表把「有哪些地方可选」收回插件侧——主题只声明
 * 一个 select 字段，管理员从下拉里挑，不用查坐标（数据归注册表声明的红线）。
 *
 * 坐标系：等距圆柱投影（equirectangular）
 *   x = (lng + 180) / 360 * VIEW_W      经度 -180..180 → 0..1440
 *   y = (90 - lat) / 180 * VIEW_H        纬度 90..-90   → 0..720
 * 与 Public/images/front/world-dots.svg（点阵世界地图）的坐标系严格一致，
 * 所以航线端点能落在地图上正确的位置。
 *
 * 红线：插件认契约不认主题名 —— 词表里没有任何主题码，主题间完全一致。
 */

namespace Plugin\PageBuilder\Support;

class GeoCities
{
    /**
     * 地图坐标系宽度（与点阵地图资产的 viewBox 一致）。
     */
    public const VIEW_W = 1440;

    /**
     * 地图坐标系高度。
     */
    public const VIEW_H = 720;

    /**
     * 城市词表：code => [name, country, lat, lng]。
     *
     * 覆盖 B2B 外贸常见产地（港口 / 产业带）与目的市场（欧美、南美、
     * 大洋洲、中东、东南亚、南亚）。名字用通用英文写法——地图标签是专有名词，
     * 拉丁字母在多语言站点的地图上通行度最高。
     *
     * @var array<string, array{name: string, country: string, lat: float, lng: float}>
     */
    public const CITIES = [
        // —— 产地（中国为主）——
        'ningbo'       => ['name' => 'Ningbo', 'country' => 'China', 'lat' => 29.87, 'lng' => 121.55],
        'shanghai'     => ['name' => 'Shanghai', 'country' => 'China', 'lat' => 31.23, 'lng' => 121.47],
        'shenzhen'     => ['name' => 'Shenzhen', 'country' => 'China', 'lat' => 22.54, 'lng' => 114.06],
        'guangzhou'    => ['name' => 'Guangzhou', 'country' => 'China', 'lat' => 23.13, 'lng' => 113.26],
        'xiamen'       => ['name' => 'Xiamen', 'country' => 'China', 'lat' => 24.48, 'lng' => 118.09],
        'qingdao'      => ['name' => 'Qingdao', 'country' => 'China', 'lat' => 36.07, 'lng' => 120.38],
        'tianjin'      => ['name' => 'Tianjin', 'country' => 'China', 'lat' => 39.12, 'lng' => 117.20],
        'yiwu'         => ['name' => 'Yiwu', 'country' => 'China', 'lat' => 29.31, 'lng' => 120.07],
        'dongguan'     => ['name' => 'Dongguan', 'country' => 'China', 'lat' => 23.02, 'lng' => 113.75],
        'zhongshan'    => ['name' => 'Zhongshan', 'country' => 'China', 'lat' => 22.52, 'lng' => 113.39],
        'wenzhou'      => ['name' => 'Wenzhou', 'country' => 'China', 'lat' => 28.00, 'lng' => 120.70],
        'chongqing'    => ['name' => 'Chongqing', 'country' => 'China', 'lat' => 29.56, 'lng' => 106.55],

        // —— 亚太市场 ——
        'hongkong'     => ['name' => 'Hong Kong', 'country' => 'China', 'lat' => 22.32, 'lng' => 114.17],
        'taiwan'       => ['name' => 'Taipei', 'country' => 'Taiwan', 'lat' => 25.03, 'lng' => 121.57],
        'tokyo'        => ['name' => 'Tokyo', 'country' => 'Japan', 'lat' => 35.68, 'lng' => 139.69],
        'osaka'        => ['name' => 'Osaka', 'country' => 'Japan', 'lat' => 34.69, 'lng' => 135.50],
        'seoul'        => ['name' => 'Seoul', 'country' => 'Korea', 'lat' => 37.57, 'lng' => 126.98],
        'busan'        => ['name' => 'Busan', 'country' => 'Korea', 'lat' => 35.10, 'lng' => 129.04],
        'singapore'    => ['name' => 'Singapore', 'country' => 'Singapore', 'lat' => 1.35, 'lng' => 103.82],
        'manila'       => ['name' => 'Manila', 'country' => 'Philippines', 'lat' => 14.60, 'lng' => 120.98],
        'jakarta'      => ['name' => 'Jakarta', 'country' => 'Indonesia', 'lat' => -6.21, 'lng' => 106.85],
        'hochiminh'    => ['name' => 'Ho Chi Minh', 'country' => 'Vietnam', 'lat' => 10.82, 'lng' => 106.63],
        'bangkok'      => ['name' => 'Bangkok', 'country' => 'Thailand', 'lat' => 13.76, 'lng' => 100.50],
        'mumbai'       => ['name' => 'Mumbai', 'country' => 'India', 'lat' => 19.08, 'lng' => 72.88],
        'chennai'      => ['name' => 'Chennai', 'country' => 'India', 'lat' => 13.08, 'lng' => 80.27],
        'delhi'        => ['name' => 'New Delhi', 'country' => 'India', 'lat' => 28.61, 'lng' => 77.21],
        'karachi'      => ['name' => 'Karachi', 'country' => 'Pakistan', 'lat' => 24.86, 'lng' => 67.01],
        'dhaka'        => ['name' => 'Dhaka', 'country' => 'Bangladesh', 'lat' => 23.81, 'lng' => 90.41],

        // —— 中东 / 欧洲 / 非洲 ——
        'dubai'        => ['name' => 'Dubai', 'country' => 'UAE', 'lat' => 25.20, 'lng' => 55.27],
        'istanbul'     => ['name' => 'Istanbul', 'country' => 'Turkey', 'lat' => 41.01, 'lng' => 28.98],
        'moscow'       => ['name' => 'Moscow', 'country' => 'Russia', 'lat' => 55.76, 'lng' => 37.62],
        'rotterdam'    => ['name' => 'Rotterdam', 'country' => 'Netherlands', 'lat' => 51.92, 'lng' => 4.48],
        'hamburg'      => ['name' => 'Hamburg', 'country' => 'Germany', 'lat' => 53.55, 'lng' => 9.99],
        'antwerp'      => ['name' => 'Antwerp', 'country' => 'Belgium', 'lat' => 51.22, 'lng' => 4.40],
        'london'       => ['name' => 'London', 'country' => 'United Kingdom', 'lat' => 51.51, 'lng' => -0.13],
        'paris'        => ['name' => 'Paris', 'country' => 'France', 'lat' => 48.86, 'lng' => 2.35],
        'berlin'       => ['name' => 'Berlin', 'country' => 'Germany', 'lat' => 52.52, 'lng' => 13.40],
        'milan'        => ['name' => 'Milan', 'country' => 'Italy', 'lat' => 45.46, 'lng' => 9.19],
        'madrid'       => ['name' => 'Madrid', 'country' => 'Spain', 'lat' => 40.42, 'lng' => -3.70],
        'johannesburg' => ['name' => 'Johannesburg', 'country' => 'South Africa', 'lat' => -26.20, 'lng' => 28.05],
        'lagos'        => ['name' => 'Lagos', 'country' => 'Nigeria', 'lat' => 6.45, 'lng' => 3.39],
        'cairo'        => ['name' => 'Cairo', 'country' => 'Egypt', 'lat' => 30.04, 'lng' => 31.24],

        // —— 北美 / 南美 ——
        'newyork'      => ['name' => 'New York', 'country' => 'United States', 'lat' => 40.71, 'lng' => -74.01],
        'losangeles'   => ['name' => 'Los Angeles', 'country' => 'United States', 'lat' => 34.05, 'lng' => -118.24],
        'chicago'      => ['name' => 'Chicago', 'country' => 'United States', 'lat' => 41.88, 'lng' => -87.63],
        'houston'      => ['name' => 'Houston', 'country' => 'United States', 'lat' => 29.76, 'lng' => -95.37],
        'seattle'      => ['name' => 'Seattle', 'country' => 'United States', 'lat' => 47.61, 'lng' => -122.33],
        'toronto'      => ['name' => 'Toronto', 'country' => 'Canada', 'lat' => 43.65, 'lng' => -79.38],
        'vancouver'    => ['name' => 'Vancouver', 'country' => 'Canada', 'lat' => 49.28, 'lng' => -123.12],
        'mexicocity'   => ['name' => 'Mexico City', 'country' => 'Mexico', 'lat' => 19.43, 'lng' => -99.13],
        'panama'       => ['name' => 'Panama City', 'country' => 'Panama', 'lat' => 8.98, 'lng' => -79.52],
        'saopaulo'     => ['name' => 'São Paulo', 'country' => 'Brazil', 'lat' => -23.55, 'lng' => -46.63],
        'buenosaires'  => ['name' => 'Buenos Aires', 'country' => 'Argentina', 'lat' => -34.60, 'lng' => -58.38],
        'santiago'     => ['name' => 'Santiago', 'country' => 'Chile', 'lat' => -33.45, 'lng' => -70.67],

        // —— 大洋洲 ——
        'sydney'       => ['name' => 'Sydney', 'country' => 'Australia', 'lat' => -33.87, 'lng' => 151.21],
        'melbourne'    => ['name' => 'Melbourne', 'country' => 'Australia', 'lat' => -37.81, 'lng' => 144.96],
        'auckland'     => ['name' => 'Auckland', 'country' => 'New Zealand', 'lat' => -36.85, 'lng' => 174.76],
    ];

    /**
     * 全部城市 code（保持声明顺序）。
     *
     * @return array<int, string>
     */
    public static function codes(): array
    {
        return array_keys(self::CITIES);
    }

    /**
     * 城市是否存在。
     *
     * @param  string  $code
     * @return bool
     */
    public static function has(string $code): bool
    {
        return isset(self::CITIES[$code]);
    }

    /**
     * 城市数据（不存在返回空数组）。
     *
     * @param  string  $code
     * @return array{name: string, country: string, lat: float, lng: float}
     */
    public static function city(string $code): array
    {
        return self::CITIES[$code] ?? [];
    }

    /**
     * select 字段的选项（value = code，label = 「城市, 国家」）。
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::CITIES as $code => $city) {
            $options[] = [
                'value' => $code,
                'label' => $city['name'].', '.$city['country'],
            ];
        }

        return $options;
    }

    /**
     * 经纬度投影到地图坐标系（等距圆柱）。
     *
     * @param  float  $lat
     * @param  float  $lng
     * @return array{x: float, y: float}
     */
    public static function project(float $lat, float $lng): array
    {
        return [
            'x' => ($lng + 180) / 360 * self::VIEW_W,
            'y' => (90 - $lat) / 180 * self::VIEW_H,
        ];
    }
}
