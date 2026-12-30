@extends('layouts.app')

@section('body-class', 'page-home device-' . ($device ?? 'pc'))

@push('header')
  {!! pb_design_robots_meta() !!}
  <script src="{{ asset('vendor/swiper/swiper-bundle.min.js') }}"></script>
  <link rel="stylesheet" href="{{ asset('vendor/swiper/swiper-bundle.min.css') }}">
  <link rel="stylesheet" href="{{ plugin_asset('PageBuilder', 'css/front/rich-text-responsive.css') }}">
  <link rel="stylesheet" href="{{ plugin_asset('PageBuilder', 'css/front/multi-row-images-responsive.css') }}">
  @php
    // 效果资产注入（批次 4）：legacy 模块内容映射成 items 形状复用 FrontEffectsAssets。
    // 无合法效果值且非设计模式 → 输出空串（opt-in 红线，编排模式的注入由 Boot hook 负责）。
    $pbLegacyFxItems = [];
    $pbLegacySiColumns = false;
    foreach (($modules ?? []) as $pbLegacyModule) {
        $pbLegacyContent = $pbLegacyModule['content'] ?? [];
        $pbLegacyFxItems[] = ['data' => ['content' => $pbLegacyContent]];
        if (($pbLegacyContent['layout'] ?? '') === 'columns') {
            $pbLegacySiColumns = true;
        }
    }
  @endphp
  {!! \Plugin\PageBuilder\Support\FrontEffectsAssets::htmlFor($pbLegacyFxItems, pb_is_design_mode()) !!}
  @if ($pbLegacySiColumns)
    <link rel="stylesheet" href="{{ plugin_asset('PageBuilder', 'css/front/single-image-responsive.css') }}">
  @endif
  @if (pb_is_design_mode())
    <link rel="stylesheet" href="{{ plugin_asset('PageBuilder', 'css/front/design-mode.css') }}">
    <link rel="stylesheet" href="{{ plugin_asset('PageBuilder', 'css/front/single-image-responsive.css') }}">
  @endif
@endpush

@section('content')
  {{-- 内容容器：id 归布局（layouts.app），插件只用自己的 class 定位。
       插件再输出一个 id="appContent" 会与布局的同名 id 重复 —— HTML 非法，
       主题 JS 常用 $('#appContent') 量高度，会命中两个节点。 --}}
  <div class="m-0 p-0 pb-app-content">
    <section class="module-content">
      <div id="home-modules-box" class="modules-box">
        @if (!empty($orchestration))
          {{-- 编排模式：画布渲染主题编排（主题区块 + 插入的插件模块） --}}
          @foreach ($items as $item)
            @include('PageBuilder::front.partials.layout-section', ['item' => $item])
          @endforeach
        @elseif (!empty($modules))
          @foreach ($modules as $module)
            <section id="module-{{ $module['module_id'] ?? $loop->index }}" class="module-item {{ pb_is_design_mode() ? 'module-item-design' : '' }}" data-module-id="{{ $module['module_id'] ?? $loop->index }}">

              @include('PageBuilder::front.partials.module-edit-buttons', ['module' => $module])

              <div class="module-content">
                @php($moduleViewPath = pb_module_view_path($module))
                @if (View::exists($moduleViewPath))
                  @include($moduleViewPath, [
                    'module' => $module,
                    'content' => $module['content'],
                    'module_id' => $module['module_id'] ?? $loop->index,
                  ])
                @endif
              </div>
            </section>
          @endforeach
        @else
          {{-- pb-modules-empty：设计器直插第一个模块预览时按这个类摘掉占位，
               否则「暂无模块数据」会和模块一起一直留在画布上。 --}}
          <div class="text-center py-5 pb-modules-empty">
            <p>{{ __('PageBuilder::modules.no_modules_data') }}</p>
          </div>
        @endif
      </div>
    </section>
  </div>

  @hookinsert('home.content.bottom')

@endsection
