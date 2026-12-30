{{-- 产品列表组件 --}}
{{-- hover 档位（批次 4）：经 pb_effect_attrs 白名单发射，脏值/空值 = 零属性输出。
     pb-cards 修饰类把效果从容器级切到卡片级（effects.css 的 > div 规则），
     与主题 shared.product 内部标记解耦。修饰类与钩子同生同灭——
     无档位时一个多余字节都不加（opt-in 红线 AC1）。 --}}
@php
  $pbCardAttrs = pb_effect_attrs(['hover' => $content['hover'] ?? '']);
@endphp
@if (!empty($products) && ($productsCount ?? 0) > 0)
  <div class="row gx-3 gx-lg-4{{ $pbCardAttrs !== '' ? ' pb-cards' : '' }}"{!! $pbCardAttrs !!}>
    @foreach ($products as $product)
      <div class="{{ pb_get_bootstrap_columns($columns ?? 4) }}">
        @include('shared.product', ['product' => $product])
      </div>
    @endforeach
  </div>
@endif

