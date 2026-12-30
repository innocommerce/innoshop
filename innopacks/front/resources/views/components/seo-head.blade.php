@php
    $seoHead = \InnoShop\Front\Services\SeoHeadService::getInstance()->detect();
@endphp

@if($seoHead)
    <link rel="canonical" href="{{ $seoHead['canonical'] }}">
    @foreach($seoHead['alternates'] as $seoAlternate)
        <link rel="alternate" hreflang="{{ $seoAlternate['locale'] }}" href="{{ $seoAlternate['url'] }}">
    @endforeach

    <meta property="og:site_name" content="{{ front_store_name() }}">
    <meta property="og:title" content="{{ $seoHead['title'] }}">
    <meta property="og:description" content="{{ $seoHead['description'] }}">
    <meta property="og:url" content="{{ $seoHead['canonical'] }}">
    <meta property="og:type" content="{{ $seoHead['type'] === 'products' ? 'product' : ($seoHead['type'] === 'articles' ? 'article' : 'website') }}">
    @if($seoHead['image'])
        <meta property="og:image" content="{{ $seoHead['image'] }}">
    @endif

    <meta name="twitter:card" content="{{ $seoHead['image'] ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoHead['title'] }}">
    <meta name="twitter:description" content="{{ $seoHead['description'] }}">
    @if($seoHead['image'])
        <meta name="twitter:image" content="{{ $seoHead['image'] }}">
    @endif

    @foreach($seoHead['jsonld'] as $seoGraph)
        <script type="application/ld+json">@json(['@context' => 'https://schema.org'] + $seoGraph)</script>
    @endforeach
@endif
