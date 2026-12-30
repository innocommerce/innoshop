<div class="tab-pane fade show active mt-3" id="basic-tab-pane" role="tabpanel" aria-labelledby="basic-tab" tabindex="0">

  <div class="mb-3 col-12 col-md-6">
    <div class="mb-1 fs-6">{{ __('panel/article.title') }}</div>
    <x-common-form-locale-input
      name="title"
      :translations="locale_field_data($article, 'title')"
      type="input"
      :required="true"
      :label="__('panel/article.title')"
      :placeholder="__('panel/article.title')"
    />
    <div class="mt-1 text-muted small">
      <i class="bi bi-info-circle me-1"></i>{{ __('panel/article.title_required_hint') }}
    </div>
  </div>

  {{-- 主图：支持图片或视频，视频上传后自动抽取稳定一帧作为封面（共享组件 type="file"） --}}
  <div class="mb-3 col-12 col-md-8">
    <x-common-form-image title="{{ __('panel/article.main_image') }}" name="image"
                         value="{{ old('image', $article->getRawOriginal('image') ?? '') }}"
                         type="file"
                         :description="__('panel/article.main_image_description')"/>
  </div>

  {{-- 发布日期：前台展示的发布时间，可反选之前的时间补发历史文章（chuanmao/tickets#90） --}}
  <div class="mb-3 col-12 col-md-6">
    <x-common-form-input
      name="published_at"
      title="{{ __('panel/article.published_at') }}"
      :value="old('published_at', ($article->published_at ?? $article->created_at ?? now())->format('Y-m-d H:i'))"
      :readonly="true"
      description="{{ __('panel/article.published_at_description') }}"
    />
  </div>

  <x-common-form-switch-radio :title="__('panel/common.whether_enable')" name="active"
                              :value="old('active', $article->active ?? true)" />

</div>

@hookinsert('panel.article.edit.basic.bottom')

@push('footer')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var elem = document.querySelector('input[name="published_at"]');
  if (!elem || typeof laydate === 'undefined') return;

  var currentLang = document.documentElement.lang === 'zh-cn' ? 'cn' : 'en';
  laydate.render({
    elem: elem,
    type: 'datetime',
    format: 'yyyy-MM-dd HH:mm',
    trigger: 'click',
    lang: currentLang,
    done: function (value) {
      elem.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });
});
</script>
@endpush
