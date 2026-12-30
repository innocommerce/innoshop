{{-- 模块section模板 - 用于AJAX预览更新 --}}
<section id="module-{{ $module_id }}" class="module-item {{ pb_is_design_mode() ? 'module-item-design' : '' }}" data-module-id="{{ $module_id }}">

  @if (pb_is_design_mode())
    @include('PageBuilder::front.partials.module-edit-buttons', ['module' => $module])
  @endif
  
  <div class="module-content">
    @php($moduleViewPath = pb_module_view_path($module))
    @if (View::exists($moduleViewPath))
      @include($moduleViewPath, [
        'module' => $module,
        'content' => $content,
        'module_id' => $module_id,
      ])
    @endif
  </div>
</section> 