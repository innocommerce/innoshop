{{-- 编排实例的操作按钮：上移 / 下移 / 显隐 / 删除
     注意：这里只带 layout-edit，不要带 module-edit。
     旧的模块操作条选择器是 .module-edit .up/.down/.delete/.edit，
     两套选择器同时命中同一批按钮时，旧处理器会先执行并污染 app.form.modules，
     之后每次点击旧处理器都会抛异常、打断 jQuery 派发，编排按钮就全部失灵。 --}}
<div class="layout-edit">
  <div class="edit-wrap">
    <span class="layout-item-name">{{ $item['title'] ?? $item['code'] }}</span>
    @if (! empty($item['overridden']))
      {{-- 原生区块在设计器里改过内容：只接管了填写的字段，其余仍跟随主题设置面板 --}}
      <span class="layout-item-flag" title="{{ __('PageBuilder::modules.customized_flag') }}">{{ __('PageBuilder::modules.customized_flag') }}</span>
    @endif
    @if (! empty($item['pinned']))
      {{-- 主题声明 first => true 的区块渲染时永远被钉在顶部（ThemeLayoutResolver::pinFirstSections），
           上下移没有意义，用置顶标识代替上移/下移按钮，拖拽也会被拦下并给出提示。 --}}
      <div class="pin-flag" title="{{ __('PageBuilder::modules.pinned_section') }}" data-action="pinned-flag">
        <i class="bi bi-pin-angle-fill"></i>
      </div>
    @else
      <div class="up" title="{{ __('PageBuilder::modules.move_up') }}" data-action="move-up">
        <i class="bi bi-arrow-up"></i>
      </div>
      <div class="down" title="{{ __('PageBuilder::modules.move_down') }}" data-action="move-down">
        <i class="bi bi-arrow-down"></i>
      </div>
    @endif
    @if (! empty($item['editable']))
      <div class="edit" title="{{ __('PageBuilder::modules.edit_section') }}" data-action="edit">
        <i class="bi bi-pencil"></i>
      </div>
    @elseif (empty($item['invalid']))
      {{-- 主题原生区块：内容归主题维护（不在页面编辑器里编辑），铅笔只做说明 + 跳转，
           不进入编辑器，避免和主题设置面板形成双数据源。
           内容位置由主题在注册表里声明（content_note / settings_url）；
           主题没声明就没有跳转按钮 —— 插件不替主题猜一个地址。 --}}
      <div class="theme-edit" title="{{ __('PageBuilder::modules.theme_section_edit') }}" data-action="theme-edit"
           data-content-note="{{ $item['content_note'] ?? '' }}"
           data-settings-url="{{ $item['settings_url'] ?? '' }}">
        <i class="bi bi-pencil"></i>
      </div>
    @endif
    <div class="toggle" title="{{ ! empty($item['hidden']) ? __('PageBuilder::modules.show_section') : __('PageBuilder::modules.hide_section') }}" data-action="toggle-visibility">
      <i class="bi {{ ! empty($item['hidden']) ? 'bi-eye' : 'bi-eye-slash' }}"></i>
    </div>
    <div class="delete" title="{{ __('PageBuilder::modules.delete') }}" data-action="delete">
      <i class="bi bi-trash"></i>
    </div>
  </div>
</div>
