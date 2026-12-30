@if (!empty($content['rows']))
  <section class="module-line py-5">
    <div class="module-four-image">
      <div class="{{ $content['width_class'] ?? pb_get_width_class($content['width'] ?? 'wide') }}">
        @if (!empty($content['title']))
          <div class="module-title-wrap text-center mb-4">
            <div class="module-title h3">{{ $content['title'][front_locale_code()] ?? '' }}</div>
            @if (!empty($content['subtitle']))
              <div class="module-sub-title text-muted">{{ $content['subtitle'][front_locale_code()] ?? '' }}</div>
            @endif
          </div>
        @endif

        @php
          $hasImages = false;
          foreach ($content['rows'] as $row) {
            if (!empty($row['images']) && count($row['images']) > 0) {
              $hasImages = true;
              break;
            }
          }
        @endphp

        @if ($hasImages)
          @foreach ($content['rows'] as $row)
            <div class="row g-4 mb-4">
              @for ($i = 0; $i < $row['count']; $i++)
                <div class="col">
                  <div class="ratio ratio-1x1 position-relative">
                    @if (!empty($row['images'][$i]))
                      @php
                        $mrLinkCfg = $row['images'][$i]['link'] ?? [];
                        $mrLinkUrl = (!empty($mrLinkCfg['type']) && !empty($mrLinkCfg['value']))
                          ? \InnoShop\Common\Libraries\Link::getInstance()->link($mrLinkCfg['type'], $mrLinkCfg['value'])
                          : '';
                      @endphp
                      <a href="{{ $mrLinkUrl !== '' ? $mrLinkUrl : 'javascript:void(0)' }}"
                        class="d-block h-100 w-100">
                        <img src="{{ image_resize($row['images'][$i]['image'] ?? '') }}"
                          class="w-100 h-100 object-fit-cover rounded" alt="">
                        @php
                          $descBgColor = $row['images'][$i]['descBgColor'] ?? 'rgba(255,255,255,0.75)';
                          $descTextColor = $row['images'][$i]['descTextColor'] ?? '#222';
                          $descFontSize = $row['images'][$i]['descFontSize'] ?? 14;
                        @endphp
                        @if (!empty($row['images'][$i]['description']))
                          <div class="position-absolute bottom-0 start-0 w-100 text-center text-break p-2"
                            style="background: {{ $descBgColor }}; color: {{ $descTextColor }}; font-size: {{ $descFontSize }}px; line-height: 1.4;">
                            {{ $row['images'][$i]['description'][front_locale_code()] ?? '' }}
                          </div>
                        @endif
                      </a>
                    @endif
                  </div>
                </div>
              @endfor
            </div>
          @endforeach
        @elseif (request('design'))
          @include('PageBuilder::front.partials.module-empty', [
              'moduleClass' => 'multi-row-images',
              'icon' => 'bi-grid-3x3',
              'message' => __('PageBuilder::modules.no_images'),
          ])
        @endif
      </div>
    </div>
  </section>
@endif
