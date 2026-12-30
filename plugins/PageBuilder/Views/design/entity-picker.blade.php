{{-- 实体选择弹窗承载页（隐藏 iframe 加载，词表 v4）
     设计器本体是 Vue 2 应用，官方 panel-entity-picker-dialog 是 Vue 3 组件，
     共存方案 = 本页自带独立 Vue 3 栈（本地 vendor 构建 + panel bundle，
     主题设置页已验证的同款组合），选择结果 postMessage 回设计器。
     用法：/panel/pbuilder/entity/picker?type=product&multiple=1 --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Entity Picker</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="api-token" content="{{ session('panel_api_token') }}">
  <link rel="stylesheet" href="{{ asset('vendor/element-plus/index.css') }}">
  <style>
    html, body { margin: 0; padding: 0; background: #f5f7fa; }
    .pb-picker-status { padding: 40px 20px; color: #909399; font-size: 13px; text-align: center; }
  </style>
</head>
<body>
<div id="picker"></div>
<div class="pb-picker-status" id="picker-status">{{ __('PageBuilder::common.entity_picker_loading') }}</div>

<script src="{{ asset('vendor/vue/3.5/vue.global.prod.js') }}"></script>
<script src="{{ asset('vendor/element-plus/index.full.js') }}"></script>
{{-- panel bundle：提供 window.InnoPanel（installVue + PanelEntityPickerDialog 组件定义） --}}
<script src="{{ asset('build/panel/js/app.js') }}"></script>

<script>
  (function () {
    var params   = new URLSearchParams(window.location.search);
    var entityType = params.get('type') || 'product';
    var multiple = params.get('multiple') === '1';

    var mountEl = document.getElementById('picker');
    var statusEl = document.getElementById('picker-status');

    // 栈不齐（bundle 未导出 InnoPanel 等）：明示失败，父窗口拿到 cancelled
    if (!window.Vue || !Vue.createApp || !window.ElementPlus || !window.InnoPanel || !InnoPanel.installVue) {
      if (statusEl) {
        statusEl.textContent = '{{ __('PageBuilder::common.entity_picker_missing') }}';
      }
      if (window.parent) {
        window.parent.postMessage({ source: 'pb-entity-picker', cancelled: true, type: entityType }, '*');
      }
      return;
    }

    if (statusEl) {
      statusEl.parentNode.removeChild(statusEl);
    }

    var selected = false;

    var app = Vue.createApp({
      setup: function () {
        var visible = Vue.ref(true);

        function onSelect(result) {
          var items = Array.isArray(result) ? result : [result];
          selected = true;
          if (window.parent) {
            window.parent.postMessage({ source: 'pb-entity-picker', type: entityType, items: items }, '*');
          }
          visible.value = false;
        }

        // 用户直接关掉弹窗（X / 取消）：通知父窗口本轮选择作废
        Vue.watch(visible, function (val) {
          if (!val && !selected && window.parent) {
            window.parent.postMessage({ source: 'pb-entity-picker', cancelled: true, type: entityType }, '*');
          }
        });

        return {
          visible: visible,
          onSelect: onSelect,
          entityType: entityType,
          multiple: multiple
        };
      },
      template:
        '<panel-entity-picker-dialog v-model="visible" :entity-type="entityType" :multiple="multiple"' +
        ' @select="onSelect" />'
    });

    app.use(ElementPlus);
    InnoPanel.installVue(app);
    app.mount(mountEl);
  })();
</script>
</body>
</html>
