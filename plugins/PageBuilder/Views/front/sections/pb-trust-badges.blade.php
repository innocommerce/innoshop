@php
  /**
   * 成品区块包：pb-trust-badges —— 信任徽章条（B2B 外贸站通用信任链）。
   * 字段：title(locale-text) + badges(list: icon / title / text / href)。
   * 纯 CSS 栅格：图标圆底 + 标题 + 说明，整条可点击（配了 href 时）。
   */
  $badges = is_array($content['badges'] ?? null) ? $content['badges'] : [];
  $title  = trim((string) ($content['title'] ?? ''));
@endphp

@if (! empty($badges) || pb_is_design_mode())
  <section class="pb-pack pb-trust-badges"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if ($title !== '')
        <h2 class="pb-tb-title">{{ $title }}</h2>
      @endif

      @if (! empty($badges))
        <ul class="pb-tb-list">
          @foreach ($badges as $badge)
            @php
              $badgeLink = pb_content_link($badge['href'] ?? null);
              $href      = $badgeLink['url'];
              $icon      = trim((string) ($badge['icon'] ?? ''));
            @endphp
            <li class="pb-tb-item">
              @if ($href !== '' && $href !== 'javascript:void(0)')
                <a class="pb-tb-link" href="{{ $href }}"@if ($badgeLink['new_window']) target="_blank" rel="noopener"@endif>
              @else
                <div class="pb-tb-link">
              @endif
                @if ($icon !== '')
                  <span class="pb-tb-icon"><i class="bi {{ $icon }}"></i></span>
                @endif
                <span class="pb-tb-body">
                  @if (! empty($badge['title']))
                    <span class="pb-tb-name">{{ $badge['title'] }}</span>
                  @endif
                  @if (! empty($badge['text']))
                    <span class="pb-tb-text">{{ $badge['text'] }}</span>
                  @endif
                </span>
              @if ($href !== '' && $href !== 'javascript:void(0)')
                </a>
              @else
                </div>
              @endif
            </li>
          @endforeach
        </ul>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-trust-badges',
          'icon'        => 'bi-patch-check',
          'message'     => __('PageBuilder::common.no_content'),
        ])
      @endif
    </div>
  </section>
@endif
