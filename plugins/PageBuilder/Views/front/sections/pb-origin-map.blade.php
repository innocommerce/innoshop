@php
  /**
   * 成品区块包：pb-origin-map —— 产地航线地图（B2B 外贸站信任模块）。
   * 字段：title / subtitle(locale-text) + routes(list: origin / destination / label)
   *
   * 起运地与目的地从插件侧城市词表（Support/GeoCities）下拉选，管理员不查坐标；
   * 经纬度投影到点阵世界地图的坐标系（1440×720，与 Public/images/front/
   * world-dots.svg 同源），航线用二次贝塞尔画成弧线。
   *
   * 动画：描线与脉冲全走 CSS（sections.css），JS 只在滚入视口时加 .is-in。
   */
  $routes   = is_array($content['routes'] ?? null) ? $content['routes'] : [];
  $title    = trim((string) ($content['title'] ?? ''));
  $subtitle = trim((string) ($content['subtitle'] ?? ''));

  $arcs        = [];
  $wrapArcs    = [];
  $origins     = [];
  $destinations = [];

  foreach ($routes as $route) {
      $originCode = (string) ($route['origin'] ?? '');
      $destCode   = (string) ($route['destination'] ?? '');

      if (! \Plugin\PageBuilder\Support\GeoCities::has($originCode) || ! \Plugin\PageBuilder\Support\GeoCities::has($destCode)) {
          continue;
      }

      if ($originCode === $destCode) {
          continue;
      }

      $origin = \Plugin\PageBuilder\Support\GeoCities::city($originCode);
      $dest   = \Plugin\PageBuilder\Support\GeoCities::city($destCode);

      // 航线几何走插件侧（跨日界线的经度回绕在 GeoRoute 里）
      $arc = \Plugin\PageBuilder\Support\GeoRoute::arc($origin, $dest);
      $p1  = $arc['from'];
      // 目的地标记画在**真实位置**（展开坐标只用于弧线本身）
      $p2  = \Plugin\PageBuilder\Support\GeoCities::project((float) $dest['lat'], (float) $dest['lng']);

      $arc['index'] = count($arcs);
      $arcs[]       = $arc;

      // 跨日界线的航线：从画布一侧出图，由平移副本组在另一侧入图（图内连续）
      if ($arc['wrap'] !== 0) {
          $wrapArcs[$arc['wrap']][] = $arc;
      }

      if (! isset($origins[$originCode])) {
          $origins[$originCode] = [
              'x'     => $p1['x'],
              'y'     => $p1['y'],
              'name'  => $origin['name'],
              'index' => count($origins),
          ];
      }

      $destinations[$destCode] = [
          'x'     => $p2['x'],
          'y'     => $p2['y'],
          'name'  => $dest['name'],
          'label' => trim((string) ($route['label'] ?? '')),
      ];
  }
@endphp

@if (! empty($arcs) || pb_is_design_mode())
  <section class="pb-pack pb-origin-map"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if ($title !== '' || $subtitle !== '')
        <div class="pb-map-head">
          @if ($title !== '')
            <h2 class="pb-map-title">{{ $title }}</h2>
          @endif

          @if ($subtitle !== '')
            <p class="pb-map-subtitle">{{ $subtitle }}</p>
          @endif
        </div>
      @endif

      @if (! empty($arcs))
        <div class="pb-map-scroll">
        <div class="pb-map" data-pb-map style="--pb-map-dots: url('{{ plugin_asset('PageBuilder', 'images/front/world-dots.svg') }}')">
          <div class="pb-map-dots" aria-hidden="true"></div>

          <svg class="pb-map-svg" viewBox="0 0 1440 720" role="img"
               aria-label="{{ $title !== '' ? $title : __('PageBuilder::sections.blocks.pb-origin-map') }}">
            <g class="pb-map-arcs">
              @foreach ($arcs as $arc)
                <path class="pb-map-arc"
                      style="--pb-arc-len: {{ $arc['len'] }}; --d: {{ number_format($arc['index'] * 0.45, 2) }}s"
                      d="{{ $arc['d'] }}"></path>
              @endforeach
            </g>

            {{-- 跨日界线的航线：副本组平移 ±1440，在图另一侧接续（不横穿大陆）--}}
            @foreach ($wrapArcs as $shift => $shiftArcs)
              <g class="pb-map-arcs pb-map-arcs-wrap" transform="translate({{ $shift }} 0)">
                @foreach ($shiftArcs as $arc)
                  <path class="pb-map-arc"
                        style="--pb-arc-len: {{ $arc['len'] }}; --d: {{ number_format($arc['index'] * 0.45, 2) }}s"
                        d="{{ $arc['d'] }}"></path>
                @endforeach
              </g>
            @endforeach

            <g class="pb-map-destinations">
              @foreach ($destinations as $destination)
                <circle class="pb-map-dot" cx="{{ $destination['x'] }}" cy="{{ $destination['y'] }}" r="5"></circle>
                <text class="pb-map-label"
                      x="{{ $destination['x'] }}"
                      y="{{ $destination['y'] - 12 }}"
                      text-anchor="middle">{{ $destination['label'] !== '' ? $destination['label'] : $destination['name'] }}</text>
              @endforeach
            </g>

            <g class="pb-map-origins">
              @foreach ($origins as $origin)
                @php
                  // 相邻的产地（如宁波 / 深圳）标签会叠在一起：上下交错摆
                  $labelY = $origin['index'] % 2 === 0
                      ? $origin['y'] - 12
                      : $origin['y'] + 22;
                @endphp
                <circle class="pb-map-pulse" cx="{{ $origin['x'] }}" cy="{{ $origin['y'] }}" r="6"></circle>
                <circle class="pb-map-origin" cx="{{ $origin['x'] }}" cy="{{ $origin['y'] }}" r="6"></circle>
                <text class="pb-map-origin-label"
                      x="{{ $origin['x'] + 12 }}"
                      y="{{ $labelY }}">{{ $origin['name'] }}</text>
              @endforeach
            </g>
          </svg>
        </div>
        </div>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-origin-map',
          'icon'        => 'bi-globe',
          'message'     => __('PageBuilder::common.no_content'),
        ])
      @endif
    </div>
  </section>
@endif
