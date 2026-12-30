@extends('layouts.app')

{{-- 单页（构建器渲染）不能带 page-home：
     主题里 .page-home/.page-about 会把 header 变成 absolute 透明浮层盖在内容上
     （lindenhouse header.scss），内容页的正文从页面最顶端开始就会和 header 重叠。
     用中性的 page-builder，既不给主题任何浮层触发，也让主题能定向识别构建器页面。 --}}
@section('body-class', 'page-builder')

@section('title', \InnoShop\Common\Libraries\MetaInfo::getInstance($page)->getTitle())
@section('description', \InnoShop\Common\Libraries\MetaInfo::getInstance($page)->getDescription())
@section('keywords', \InnoShop\Common\Libraries\MetaInfo::getInstance($page)->getKeywords())

@push('header')
  {!! pb_design_robots_meta() !!}
  <script src="{{ asset('vendor/swiper/swiper-bundle.min.js') }}"></script>
  <link rel="stylesheet" href="{{ asset('vendor/swiper/swiper-bundle.min.css') }}">
  <link rel="stylesheet" href="{{ plugin_asset('PageBuilder', 'css/front/rich-text-responsive.css') }}">
  <link rel="stylesheet" href="{{ plugin_asset('PageBuilder', 'css/front/multi-row-images-responsive.css') }}">
  @php
    // 效果资产注入（批次 4）：legacy 模块内容映射成 items 形状复用 FrontEffectsAssets。
    // 无合法效果值且非设计模式 → 输出空串（opt-in 红线）。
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
  @if(empty($modules) && !pb_is_design_mode())
    <x-front-breadcrumb type="page" :value="$page" />
  @endif

  @hookinsert('page.show.top')

  @php
    $isDesignMode = pb_is_design_mode();
    $hasModules = !empty($modules);
  @endphp

  @if($isDesignMode || $hasModules)
    {{-- 内容容器：id 归布局（layouts.app），插件只用自己的 class 定位。
         插件再输出一个 id="appContent" 会与布局的同名 id 重复 —— HTML 非法，
         主题 JS 常用 $('#appContent') 量高度，会命中两个节点。 --}}
    <div class="m-0 p-0 pb-app-content">
      <section class="module-content">
        <div id="page-modules-box" class="modules-box">
          @if ($hasModules)
            @foreach ($modules as $module)
              <section id="module-{{ $module['module_id'] ?? $loop->index }}" class="module-item {{ $isDesignMode ? 'module-item-design' : '' }}" data-module-id="{{ $module['module_id'] ?? $loop->index }}">
                @if($isDesignMode)
                  @include('PageBuilder::front.partials.module-edit-buttons', ['module' => $module])
                @endif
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
  @elseif(isset($result))
    {!! $result !!}
  @else
    <div class="page-service-content">
      <div class="container">
        <div class="row">
          {!! $page->translation->content !!}
        </div>
      </div>
    </div>
  @endif

  @hookinsert('page.show.bottom')
@endsection
