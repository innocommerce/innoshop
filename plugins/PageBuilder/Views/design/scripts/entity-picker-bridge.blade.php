{{-- 实体选择桥（词表 v4）：设计器（Vue 2）↔ 官方实体选择弹窗（Vue 3，隐藏 iframe）。
     设计器全局是 Vue 2.7，官方弹窗组件需要 Vue 3 + ElementPlus —— 两者塞进同一个
     全局会互相覆盖。方案：每次选择开一个一次性隐藏 iframe，里面是插件自带的
     picker 承载页（自带 Vue 3 栈 + InnoPanel.installVue），结果 postMessage 回来。
     同时暴露 names 端点给编辑器回显（存的是 ID，显示需要名称/图片）。 --}}
<script type="text/javascript">
  window.pbEntityPicker = (function () {
    {{-- 面板路由注册名带 `panel.` 组前缀，必须用 panel_route() 解析；
         裸 route() 在真机直接 RouteNotFoundException（设计器整页 500） --}}
    var pickerUrl = @json(panel_route('pbuilder.entity.picker'));
    var namesUrl = @json(panel_route('pbuilder.entity.names'));

    var iframe = null;
    var pending = null; // 本轮选择的回调（一次只开一个弹窗）
    var pendingTimer = null;

    function settle(result) {
      if (!pending) return;
      var cb = pending;
      pending = null;
      if (pendingTimer) { clearTimeout(pendingTimer); pendingTimer = null; }
      destroy();
      cb(Array.isArray(result) ? result : []);
    }

    window.addEventListener('message', function (ev) {
      var data = ev.data;
      if (!data || data.source !== 'pb-entity-picker') return;

      // cancelled / 异常统一成空数组 —— 编辑器把空结果当「没选」处理
      settle(data.items);
    });

    function destroy() {
      if (iframe && iframe.parentNode) {
        iframe.parentNode.removeChild(iframe);
      }
      iframe = null;
    }

    // 打开官方弹窗：一次性隐藏 iframe（type/multiple 走 query，承载页自动弹窗）
    function open(entityType, multiple, onSelect) {
      if (pending) return;
      destroy();
      pending = onSelect || function () {};

      iframe = document.createElement('iframe');
      iframe.style.cssText = 'position:fixed;left:-9999px;top:0;width:760px;height:680px;border:0;';
      iframe.src = pickerUrl + '?type=' + encodeURIComponent(String(entityType || 'product')) + '&multiple=' + (multiple ? '1' : '0');
      document.body.appendChild(iframe);

      // iframe 加载失败（会话过期 401 / 网络断）：消息永远不来，
      // 90s 兜底放行，别把下一次选择堵死
      pendingTimer = setTimeout(function () {
        settle([]);
      }, 90000);
    }

    // 批量取实体显示信息（编辑器回显：存的是 ID，显示要名称/图片）
    function fetchNames(entityType, ids, onDone) {
      if (!Array.isArray(ids) || ids.length === 0) {
        if (onDone) onDone([]);
        return;
      }

      fetch(namesUrl + '?type=' + encodeURIComponent(String(entityType || '')) + '&ids=' + ids.join(','),
        { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (res) { return res.json(); })
        .then(function (body) {
          var rows = (body && body.data && Array.isArray(body.data.data)) ? body.data.data : [];
          if (onDone) onDone(rows);
        })
        .catch(function () {
          if (onDone) onDone([]);
        });
    }

    return {
      open: open,
      fetchNames: fetchNames,
      ready: true
    };
  })();
</script>
