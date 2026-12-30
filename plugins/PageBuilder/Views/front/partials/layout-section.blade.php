{{-- 编排实例（主题区块 / 插入的插件模块）——前台与设计器画布共用 --}}
@php
  $instanceId = $item['id'];
  $isInvalid  = ! empty($item['invalid']);
  $isHidden   = ! empty($item['hidden']);
  $isEditable = ! empty($item['editable']);
  $itemTitle  = $item['title'] ?? '';
  if ($itemTitle === '' || $itemTitle === $item['code']) {
    $itemTitle = $item['name'] ?? '';
  }
  if ($itemTitle === '') {
    $itemTitle = $item['code'];
  }
@endphp
<section id="layout-{{ $instanceId }}"
         class="module-item module-item-design layout-item {{ $isHidden ? 'layout-item-hidden' : '' }} {{ $isInvalid ? 'layout-item-invalid' : '' }}"
         data-instance-id="{{ $instanceId }}"
         data-origin="{{ $item['origin'] }}"
         data-code="{{ $item['code'] }}"
         data-editable="{{ $isEditable ? '1' : '0' }}"
         data-pinned="{{ ! empty($item['pinned']) ? '1' : '0' }}">

  @if (pb_is_design_mode())
    @include('PageBuilder::front.partials.layout-edit-buttons', ['item' => $item])
  @endif

  <div class="module-content">
    @if ($isInvalid)
      <div class="layout-item-invalid-box">
        <i class="bi bi-exclamation-triangle"></i>
        <span>{{ __('PageBuilder::modules.invalid_section') }}</span>
        <code>{{ $item['code'] }}</code>
      </div>
    @elseif (View::exists($item['view']))
      @include($item['view'], $item['data'])
    @endif
  </div>
</section>
