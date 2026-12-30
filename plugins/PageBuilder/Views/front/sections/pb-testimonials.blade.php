@php
  /**
   * 成品区块包：pb-testimonials —— 客户之声（引语卡栅格）。
   * 字段：title(locale-text) + quotes(list: quote / name / role / avatar)。
   * 纯 CSS 栅格（桌面三列 / 移动单列），引号大字 + 头像 + 署名。
   */
  $quotes = is_array($content['quotes'] ?? null) ? $content['quotes'] : [];
  $title  = trim((string) ($content['title'] ?? ''));
@endphp

@if (! empty($quotes) || pb_is_design_mode())
  <section class="pb-pack pb-testimonials"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if ($title !== '')
        <h2 class="pb-tm-title">{{ $title }}</h2>
      @endif

      @if (! empty($quotes))
        <ul class="pb-tm-list">
          @foreach ($quotes as $quote)
            <li class="pb-tm-item">
              <span class="pb-tm-mark" aria-hidden="true">&ldquo;</span>
              @if (! empty($quote['quote']))
                <p class="pb-tm-text">{{ $quote['quote'] }}</p>
              @endif
              <div class="pb-tm-author">
                @if (! empty($quote['avatar']))
                  <img class="pb-tm-avatar" src="{{ $quote['avatar'] }}" alt="{{ $quote['name'] ?? '' }}" loading="lazy">
                @else
                  <span class="pb-tm-avatar pb-tm-avatar--fallback" aria-hidden="true">
                    <i class="bi bi-person"></i>
                  </span>
                @endif
                <span class="pb-tm-meta">
                  @if (! empty($quote['name']))
                    <span class="pb-tm-name">{{ $quote['name'] }}</span>
                  @endif
                  @if (! empty($quote['role']))
                    <span class="pb-tm-role">{{ $quote['role'] }}</span>
                  @endif
                </span>
              </div>
            </li>
          @endforeach
        </ul>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-testimonials',
          'icon'        => 'bi-chat-quote',
          'message'     => __('PageBuilder::common.no_content'),
        ])
      @endif
    </div>
  </section>
@endif
