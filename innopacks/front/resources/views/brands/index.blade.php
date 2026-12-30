@extends('layouts.app')
@section('title', \InnoShop\Front\Services\SeoHeadService::listingTitle('brands.index'))
@section('description', \InnoShop\Front\Services\SeoHeadService::listingDescription('brands.index'))
@section('body-class', 'page-brands')

@section('content')
<x-front-breadcrumb type="route" value="brands.index" title="{{ __('front/product.brand') }}" />

@hookinsert('brand.index.top')

<div class="container">
  @if ($brands->isEmpty())
    <div class="brands-index-empty text-center py-2">
      <x-common-no-data text="{{ __('front/brand.no_brands') }}" />
    </div>
  @else
    <div class="btn-group brand-group" role="group">
      @foreach ($brands as $first => $items)
        <a href="{{ front_route('brands.index') }}#page-brands-{{ $first }}" class="btn">{{ $first }}</a>
      @endforeach
    </div>
    <div class="brands-wrap">
      @foreach ($brands as $first => $items)
        <div class="item" id="page-brands-{{ $first }}">
          <span class="fw-bold fs-4 mb-2">{{ $first }}</span>
          <ul>
            @foreach ($items as $brand)
              <li>
                <a href="{{ $brand->url }}" class="text-secondary">
                  <div class="img"><img src="{{ image_resize($brand->logo, 200, 200) }}" class="img-fluid" alt="{{ $brand->fallbackName() }}" /></div>
                  <span>{{ $brand->fallbackName() }} </span>
                </a>
              </li>
            @endforeach
          </ul>
        </div>
      @endforeach
    </div>
  @endif
</div>

@hookinsert('brand.index.bottom')

@endsection
@push('footer')
<script>

</script>
@endpush