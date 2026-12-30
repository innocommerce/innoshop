{{-- 视频模块前台展示模板 --}}
@php
  $locale = locale_code();
  $coverRaw = $content['coverImage'] ?? null;
  if (is_array($coverRaw)) {
    $resolvedCoverImage = $coverRaw[$locale] ?? '';
    if ($resolvedCoverImage === '') {
      foreach ($coverRaw as $v) {
        if (is_string($v) && $v !== '') {
          $resolvedCoverImage = $v;
          break;
        }
      }
    }
  } else {
    $resolvedCoverImage = is_string($coverRaw) ? $coverRaw : '';
  }

  // 模块宽度：
  //   narrow / wide / full —— 视频本身不适合铺满整行，沿用这个模块自己的像素值；
  //   theme —— 用主题声明的内容容器类，宽度和左右留白与主题区块完全对齐。
  // 注意：原来写的是 `$content['width'] ?? 'wide' === 'narrow' ? ...`，PHP 里 ?? 优先级
  // 比 === 低，整段会被解析成「只要 width 有值就是 800px」，narrow/wide/full 实际不生效。
  $videoWidth = $content['width'] ?? 'wide';
  if ($videoWidth === 'theme') {
    $videoContainerClass = pb_get_width_class('theme');
    $videoContainerStyle = 'margin: 0 auto;';
  } else {
    $videoContainerClass = '';
    $videoContainerStyle = 'width: ' . ($videoWidth === 'narrow' ? '800px' : ($videoWidth === 'full' ? '100%' : '1200px')) . '; margin: 0 auto;';
  }

  // 可选键兜底（#15 附带修复）：
  // 这些键在存量内容 / 手改 JSON 里可能**整个不存在** —— 原先硬取键
  // （$content['autoplay']）会抛 "Undefined array key" → Laravel 转
  // ErrorException → 前台 500。缺键一律按默认值处理（默认值与 ModuleRepo
  // 的默认内容一致），键存在时行为逐字节不变。
  $videoType     = (string) ($content['videoType'] ?? '');
  $videoUrl      = (string) ($content['videoUrl'] ?? '');
  $videoAutoplay = (bool) ($content['autoplay'] ?? false);
  $videoLoop     = (bool) ($content['loop'] ?? false);
  $videoMuted    = (bool) ($content['muted'] ?? false);
  $videoControls = (bool) ($content['controls'] ?? true);

  // 标题 / 描述：多语言取值（当前语种 → 原值），缺键或非标量一律空串。
  $videoTitle = $content['title'][$locale] ?? $content['title'] ?? '';
  $videoTitle = is_array($videoTitle) ? '' : (string) $videoTitle;
  $videoDescription = $content['description'][$locale] ?? $content['description'] ?? '';
  $videoDescription = is_array($videoDescription) ? '' : (string) $videoDescription;
@endphp
<div class="module-item module-video">
  <div class="module-content">
    <div class="video-container {{ $videoContainerClass }}" style="{{ $videoContainerStyle }}">
      
      {{-- 模块标题 --}}
      @if(!empty($videoTitle))
        <div class="video-header">
          <h2 class="video-title">{{ $videoTitle }}</h2>
          @if(!empty($videoDescription))
            <p class="video-description">{{ $videoDescription }}</p>
          @endif
        </div>
      @endif

      {{-- 视频播放器 --}}
      <div class="video-player-wrapper">
        @if($videoType === 'local' && !empty($videoUrl))
          {{-- 本地视频 --}}
          <video 
            class="video-player"
            @if($videoAutoplay) autoplay @endif
            @if($videoLoop) loop @endif
            @if($videoMuted) muted @endif
            @if($videoControls) controls @endif
            preload="metadata"
            style="width: 100%; height: auto; border-radius: 8px;"
          >
            <source src="{{ $videoUrl }}" type="video/mp4">
            <source src="{{ $videoUrl }}" type="video/webm">
            <source src="{{ $videoUrl }}" type="video/ogg">
            {{ __('PageBuilder::common.browser_not_support_video') }}
          </video>
          
        @elseif($videoType === 'youtube' && !empty($videoUrl))
          {{-- YouTube视频 --}}
          @php
            $youtubeId = '';
            if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#]+)/', $videoUrl, $matches)) {
              $youtubeId = $matches[1];
            }
          @endphp
          @if($youtubeId)
            @php
              $youtubeParams = [];
              if ($videoAutoplay) $youtubeParams[] = 'autoplay=1';
              if ($videoMuted) $youtubeParams[] = 'mute=1';
              if ($videoLoop) {
                $youtubeParams[] = 'loop=1';
                $youtubeParams[] = 'playlist=' . $youtubeId;
              }
              if (!$videoControls) $youtubeParams[] = 'controls=0';
              $youtubeQuery = !empty($youtubeParams) ? '?' . implode('&', $youtubeParams) : '';
            @endphp
            <div class="youtube-container" style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 8px;">
              <iframe 
                src="https://www.youtube.com/embed/{{ $youtubeId }}{{ $youtubeQuery }}"
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;"
                allowfullscreen
              ></iframe>
            </div>
          @else
            <div class="video-error">
              <p>{{ __('PageBuilder::common.youtube_url_invalid') }}</p>
            </div>
          @endif
          
        @elseif($videoType === 'vimeo' && !empty($videoUrl))
          {{-- Vimeo视频 --}}
          @php
            $vimeoId = '';
            if (preg_match('/vimeo\.com\/(\d+)/', $videoUrl, $matches)) {
              $vimeoId = $matches[1];
            }
          @endphp
          @if($vimeoId)
            @php
              $vimeoParams = [];
              if ($videoAutoplay) $vimeoParams[] = 'autoplay=1';
              if ($videoLoop) $vimeoParams[] = 'loop=1';
              if ($videoMuted) $vimeoParams[] = 'muted=1';
              if (!$videoControls) $vimeoParams[] = 'controls=0';
              $vimeoQuery = !empty($vimeoParams) ? '?' . implode('&', $vimeoParams) : '';
            @endphp
            <div class="vimeo-container" style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 8px;">
              <iframe 
                src="https://player.vimeo.com/video/{{ $vimeoId }}{{ $vimeoQuery }}"
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;"
                allowfullscreen
              ></iframe>
            </div>
          @else
            <div class="video-error">
              <p>{{ __('PageBuilder::common.vimeo_url_invalid') }}</p>
            </div>
          @endif
          
        @else
          {{-- 无视频或封面图片 --}}
          @if($resolvedCoverImage !== '')
            <div class="video-placeholder" style="position: relative; border-radius: 8px; overflow: hidden;">
              <img 
                src="{{ $resolvedCoverImage }}"
                alt="{{ __('PageBuilder::common.video_cover') }}"
                style="width: 100%; height: auto; display: block;"
              >
              <div class="play-button-overlay" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(0,0,0,0.7); border-radius: 50%; width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                <i class="bi bi-play-fill" style="color: white; font-size: 32px; margin-left: 5px;"></i>
              </div>
            </div>
          @elseif(request('design'))
            @include('PageBuilder::front.partials.module-empty', [
                'moduleClass' => 'video',
                'icon' => 'bi-camera-video',
                'message' => __('PageBuilder::modules.add_video_content'),
            ])
          @endif
        @endif
      </div>
    </div>
  </div>

  @if(request()->has('design'))
    <div class="module-edit">
      <div class="edit-wrap">
        <div class="edit" onclick="editModule('{{ $module_id }}')">
          <i class="bi bi-pencil"></i>
          <span>{{ __('PageBuilder::modules.edit') }}</span>
        </div>
        <div class="delete" onclick="deleteModule('{{ $module_id }}')">
          <i class="bi bi-trash"></i>
          <span>{{ __('PageBuilder::modules.delete') }}</span>
        </div>
        <div class="up" onclick="moveModule('{{ $module_id }}', 'up')">
          <i class="bi bi-arrow-up"></i>
          <span>{{ __('PageBuilder::modules.move_up') }}</span>
        </div>
        <div class="down" onclick="moveModule('{{ $module_id }}', 'down')">
          <i class="bi bi-arrow-down"></i>
          <span>{{ __('PageBuilder::modules.move_down') }}</span>
        </div>
      </div>
    </div>
  @endif
</div>

<style>
.module-video {
  margin-bottom: 30px;
}

.video-header {
  text-align: center;
  margin-bottom: 20px;
}

.video-title {
  font-size: 24px;
  font-weight: 600;
  color: #333;
  margin-bottom: 8px;
}

.video-description {
  font-size: 14px;
  color: #666;
  line-height: 1.6;
  margin: 0;
}

.video-player-wrapper {
  position: relative;
  background: #000;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.video-player {
  display: block;
  width: 100%;
  height: auto;
}

.video-error {
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 8px;
  padding: 40px 20px;
  text-align: center;
  color: #6c757d;
}

.video-placeholder {
  background: #f8f9fa;
  border: 2px dashed #dee2e6;
  border-radius: 8px;
  transition: all 0.3s ease;
}

.video-placeholder:hover {
  border-color: #667eea;
  background: #f0f4ff;
}

.play-button-overlay {
  transition: all 0.3s ease;
}

.play-button-overlay:hover {
  background: rgba(0,0,0,0.8) !important;
  transform: translate(-50%, -50%) scale(1.1) !important;
}

/* 响应式设计 */
@media (max-width: 768px) {
  .video-container {
    width: 100% !important;
    padding: 0 15px;
  }
  
  .video-title {
    font-size: 20px;
  }
  
  .video-description {
    font-size: 13px;
  }
}

@media (max-width: 480px) {
  .video-title {
    font-size: 18px;
  }
  
  .play-button-overlay {
    width: 60px !important;
    height: 60px !important;
  }
  
  .play-button-overlay i {
    font-size: 24px !important;
  }
}
</style>