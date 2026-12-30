@php
  /**
   * 成品区块包：pb-cta-band —— 询盘转化横幅（B2B 站转化收口）。
   * 字段：title / subtitle / button_text(locale-text) + button_link(link)
   *      + background(image) + overlay(switch)。
   * 背景图与遮罩都由主题/内容决定（插件不写死品牌色与图）。
   */
  $title       = trim((string) ($content['title'] ?? ''));
  $subtitle    = trim((string) ($content['subtitle'] ?? ''));
  $buttonText  = trim((string) ($content['button_text'] ?? ''));
  $background  = trim((string) ($content['background'] ?? ''));
  $overlay     = (bool) ($content['overlay'] ?? true);

  $buttonLink  = pb_content_link($content['button_link'] ?? null);
@endphp

@if (($title !== '' || $subtitle !== '' || $buttonText !== '') || pb_is_design_mode())
  <section class="pb-pack pb-cta-band{{ $background !== '' ? ' pb-cta-has-bg' : '' }}"{!! pb_effect_attrs($content) !!}>
           @if ($background !== '')
             style="background-image: url('{{ $background }}');"
           @endif>
    @if ($background !== '' && $overlay)
      <span class="pb-cta-overlay" aria-hidden="true"></span>
    @endif

    <div class="container">
      <div class="pb-cta-inner">
        @if ($title !== '')
          <h2 class="pb-cta-title">{{ $title }}</h2>
        @endif

        @if ($subtitle !== '')
          <p class="pb-cta-subtitle">{{ $subtitle }}</p>
        @endif

        @if ($buttonText !== '')
          <a class="pb-cta-btn" href="{{ $buttonLink['url'] !== '' ? $buttonLink['url'] : '#' }}"@if ($buttonLink['new_window']) target="_blank" rel="noopener"@endif>{{ $buttonText }}</a>
        @endif
      </div>
    </div>
  </section>
@endif
