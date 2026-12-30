<script>
  var previewWindow = null;
  var modulesBoxSortable = null;
  var moduleListSortable = null;

  // 画布 HTML 直插（编辑预览 replaceWith / 拖入 append/before）后的通知契约：
  // 主题区块的自有 JS（滚动显现、轮播、手风琴…）只在 iframe 首次加载时初始化，
  // 换进来的新节点没人接管 —— 例如 data-lh-reveal 区块会永远停在 opacity:0，
  // 表现为「编辑后预览整块空白」。适配主题在自身 JS 里监听 pb:section-updated，
  // 对 detail.el 范围做局部重新初始化（参考实现见 lindenhouse assets/js/app.js）。
  function pbNotifySectionUpdated(id) {
    if (!previewWindow || !previewWindow.document || typeof previewWindow.CustomEvent === 'undefined') return;
    const el = previewWindow.document.getElementById(id);
    previewWindow.document.dispatchEvent(new previewWindow.CustomEvent('pb:section-updated', {
      detail: { id: id, el: el }
    }));
  }

  function initModulesBoxSortable() {
    if (!previewWindow || !previewWindow.document) return;
    
    if (modulesBoxSortable) {
      modulesBoxSortable.destroy();
      modulesBoxSortable = null;
    }
    
    const homeModulesBox = previewWindow.document.getElementById('home-modules-box');
    const pageModulesBox = previewWindow.document.getElementById('page-modules-box');
    const modulesBox = homeModulesBox || pageModulesBox;
    
    if (modulesBox && typeof Sortable !== 'undefined') {
      modulesBoxSortable = new Sortable(modulesBox, {
        group: {
          name: 'shared',
          pull: 'clone',
        },
        animation: 150,
        onUpdate: function (evt) {
          // The canvas can hold either the legacy module list or the
          // orchestration layout — keep the matching array in sync.
          if (app.form && app.form.orchestration) {
            const $item = $(evt.item);

            // 主题置顶区块（first => true）在渲染时永远被钉回顶部，移动它们
            // 只会造成「画布一个样、前台另一个样」的错觉，直接还原并提示。
            // 同理，普通区块也不能拖到置顶区块上面。
            const draggedPinned = !!$item.data('pinned');
            const landedAbovePinned = $item.nextAll('.layout-item[data-pinned="1"]').length > 0;
            if (draggedPinned || landedAbovePinned) {
              const box = evt.item.parentNode;
              if (evt.oldIndex < evt.newIndex) {
                box.insertBefore(evt.item, box.children[evt.oldIndex]);
              } else {
                const ref = box.children[evt.oldIndex + 1];
                if (ref) {
                  box.insertBefore(evt.item, ref);
                } else {
                  box.appendChild(evt.item);
                }
              }
              layer.msg(lang.pinned_order_tip, { icon: 2, time: 2500 });
              return;
            }

            const layout = app.form.layout;
            const instance = layout.splice(evt.oldIndex, 1)[0];
            layout.splice(evt.newIndex, 0, instance);
            app.form.layout = layout;
            return;
          }

          const modules = app.form.modules;
          const module = modules.splice(evt.oldIndex, 1)[0];
          modules.splice(evt.newIndex, 0, module);
          app.form.modules = modules;
        }
      });
    }
  }
  
  $('#preview-iframe').on('load', function(event) {
    previewWindow = document.getElementById("preview-iframe").contentWindow;
    if (typeof app !== 'undefined' && app.design) {
      app.design.ready = true;
    }
    
    setTimeout(function() {
      initModulesBoxSortable();
    }, 500);

    // 模块库拖拽排序在父文档里，每次 load 都会重建一次 —— 先销毁旧的再重建，
    // 否则同一个 #module-list-wrap 上会叠着多个 Sortable 实例。
    if (moduleListSortable) {
      moduleListSortable.destroy();
      moduleListSortable = null;
    }
    const moduleListWrap = document.getElementById('module-list-wrap');
    if (moduleListWrap && typeof Sortable !== 'undefined') {
      moduleListSortable = new Sortable(moduleListWrap, {
        group: {
          name: 'shared',
          pull: 'clone',
          put: false
        },
        animation: 150,
        sort: false,
        onEnd: function (evt) {
          const validContainers = ['home-modules-box', 'page-modules-box'];
          if (!validContainers.includes(evt.to.id)) {
            return;
          }

          const index = $(previewWindow.document).find('.modules-box').children().index(evt.item);
          const moduleCode = $(evt.item).find('.module-list').data('code');
          const origin = $(evt.item).find('.module-list').data('origin') || 'plugin';
          // 多成品区块：拖拽走的也是「某一个成品」，必须带上它的下标 ——
          // 不带就回落第一个成品（拖「分栏横幅」插进去的是「整幅横幅」的内容）。
          const presetRaw = $(evt.item).find('.module-list').data('preset-index');
          const presetParsed = (presetRaw === '' || presetRaw === undefined || presetRaw === null)
            ? NaN
            : parseInt(presetRaw, 10);
          const presetIndex = isNaN(presetParsed) ? null : presetParsed;
          const callback = () => {
            evt.item.parentNode.removeChild(evt.item);
          };

          if (origin === 'theme') {
            app.addSectionButtonClicked(moduleCode, index, callback, presetIndex);
          } else {
            app.addModuleButtonClicked(moduleCode, index, callback);
          }
        }
      });
    }

    // 同一个 iframe 文档可能触发多次 load（src 重设、刷新、子资源跳转）。
    // 每次都会再绑一遍下面的委托处理器，导致一次点击被执行两遍。
    // 标志位挂在文档对象上：文档换了（新导航）标志位自然失效，可以重新绑定；
    // 同一个文档重复 load 则跳过绑定。
    const previewDoc = previewWindow.document;
    if (previewDoc.__pbPreviewHandlersBound) return;
    previewDoc.__pbPreviewHandlersBound = true;

    // ===== 旧模块列表的操作处理器 =====
    //
    // 编排模式（主题编排）下画布上摆的是主题编排实例，旧模块列表 app.form.modules
    // 根本不参与，所以这里一律跳过。
    //
    // 为什么不加这个守卫会出事：旧处理器先于编排处理器绑定，jQuery 按绑定顺序派发，
    // 旧处理器先跑。它在 findIndex 拿不到模块时（编排实例 id 是 sec_xxx，不是 module_id）
    // 仍然会去 splice(app.form.modules)，把 undefined 塞进模块数组；之后每次点击旧处理器
    // 都会在 undefined.module_id 上抛 TypeError，而 jQuery 的派发循环不捕获异常，
    // 异常会中断整个派发队列 —— 后绑的编排处理器根本没机会执行，表现为"点了完全没反应"。

    $(previewWindow.document).on('click', '.module-edit .edit', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.modules) return;
      if (app.form.orchestration) return;
      const module_id = $(this).parents('.module-item').prop('id').replace('module-', '');
      const modules = app.form.modules;
      const editingModuleIndex = modules.findIndex(e => e.module_id == module_id);
      if (editingModuleIndex >= 0) {
        app.editModuleButtonClicked(editingModuleIndex);
      }
    });

    $(previewWindow.document).on('click', '.module-edit .delete', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.modules) return;
      if (app.form.orchestration) return;
      const module_id = $(this).parents('.module-item').prop('id').replace('module-', '');
      const editingModuleIndex = app.form.modules.findIndex(e => e.module_id == module_id);
      if (editingModuleIndex >= 0) {
        if (confirm(lang.confirm_delete_module)) {
          app.design.editType = 'add';
          app.design.editingModuleIndex = 0;
          $(previewWindow.document).find('.tooltip').remove();
          $(this).parents('.module-item').remove();
          app.form.modules.splice(editingModuleIndex, 1);
        }
      }
    });

    $(previewWindow.document).on('click', '.module-edit .up', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.modules) return;
      if (app.form.orchestration) return;
      const module_id = $(this).parents('.module-item').prop('id').replace('module-', '');
      const modules = app.form.modules;
      const editingModuleIndex = modules.findIndex(e => e.module_id == module_id);
      if (editingModuleIndex > 0) {
        const module = modules[editingModuleIndex];
        modules.splice(editingModuleIndex, 1);
        modules.splice(editingModuleIndex - 1, 0, module);
        $(this).parents('.module-item').insertBefore($(this).parents('.module-item').prev());
        app.form.modules = modules;
      }
    });

    $(previewWindow.document).on('click', '.module-edit .down', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.modules) return;
      if (app.form.orchestration) return;
      const module_id = $(this).parents('.module-item').prop('id').replace('module-', '');
      const modules = app.form.modules;
      const editingModuleIndex = modules.findIndex(e => e.module_id == module_id);
      // findIndex 返回 -1 时不能继续 splice：modules[-1] 是 undefined，
      // splice(-1, 1) 会误删数组最后一项。
      if (editingModuleIndex >= 0 && editingModuleIndex < modules.length - 1) {
        const module = modules[editingModuleIndex];
        modules.splice(editingModuleIndex, 1);
        modules.splice(editingModuleIndex + 1, 0, module);
        $(this).parents('.module-item').insertAfter($(this).parents('.module-item').next());
        app.form.modules = modules;
      }
    });

    // ===== Orchestration layout operations (theme sections + inserted modules) =====

    $(previewWindow.document).on('click', '.layout-edit .edit', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.layout) return;
      const instanceId = $(this).parents('.layout-item').data('instance-id');
      const index = app.form.layout.findIndex(e => e.id == instanceId);
      if (index >= 0) {
        app.editLayoutInstanceButtonClicked(index);
      }
    });

    // 主题原生区块的铅笔：不进编辑器，弹说明并给出主题声明的内容编辑入口。
    // 原生区块的内容归主题维护（单一数据源），这里只解释「去哪改」。
    // 主题在注册表里声明内容位置（content_note / settings_url）；没声明入口时
    // 只剩「取消」—— 宁可说不知道在哪，也不给一个可能落空的链接。
    $(previewWindow.document).on('click', '.layout-edit .theme-edit', function(event) {
      if (typeof layer === 'undefined') return;

      const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
      }[char]));

      const $pencil = $(this);
      const note = $pencil.attr('data-content-note') || '';
      const settingsUrl = $pencil.attr('data-settings-url') || '';

      let content = lang.theme_content_managed_by_theme;
      if (note) {
        content = '<div class="alert alert-info-light py-2 px-3 small mb-2">'
          + escapeHtml(note) + '</div>' + content;
      }
      if (!note && !settingsUrl) {
        content = lang.theme_content_location_unknown;
      }

      layer.open({
        title: lang.theme_section_content,
        content: content,
        btn: settingsUrl ? [lang.go_edit_content, lang.cancel] : [lang.cancel],
        yes: function(index) {
          if (settingsUrl) {
            window.open(settingsUrl, '_blank');
          }
          layer.close(index);
        },
      });
    });

    $(previewWindow.document).on('click', '.layout-edit .up', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.layout) return;
      const $item = $(this).parents('.layout-item');
      // 主题置顶区块（first => true）渲染时永远在顶部，移动没有意义。
      if ($item.data('pinned')) return;
      const instanceId = $item.data('instance-id');
      const layout = app.form.layout;
      const index = layout.findIndex(e => e.id == instanceId);
      if (index > 0) {
        const instance = layout[index];
        layout.splice(index, 1);
        layout.splice(index - 1, 0, instance);
        $item.insertBefore($item.prev());
        app.form.layout = layout;
      }
    });

    $(previewWindow.document).on('click', '.layout-edit .down', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.layout) return;
      const $item = $(this).parents('.layout-item');
      if ($item.data('pinned')) return;
      const instanceId = $item.data('instance-id');
      const layout = app.form.layout;
      const index = layout.findIndex(e => e.id == instanceId);
      if (index >= 0 && index < layout.length - 1) {
        const instance = layout[index];
        layout.splice(index, 1);
        layout.splice(index + 1, 0, instance);
        $item.insertAfter($item.next());
        app.form.layout = layout;
      }
    });

    $(previewWindow.document).on('click', '.layout-edit .toggle', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.layout) return;
      const instanceId = $(this).parents('.layout-item').data('instance-id');
      const instance = app.form.layout.find(e => e.id == instanceId);
      if (!instance) return;

      instance.visible = !instance.visible;
      $(this).parents('.layout-item').toggleClass('layout-item-hidden', !instance.visible);
      const $icon = $(this).find('i');
      $icon.toggleClass('bi-eye-slash', instance.visible);
      $icon.toggleClass('bi-eye', !instance.visible);
      $(this).attr('title', instance.visible ? lang.hide_section : lang.show_section);
      app.saveStatus = 'unsaved';
      app.saveStatusText = lang.unsaved;
    });

    $(previewWindow.document).on('click', '.layout-edit .delete', function(event) {
      if (typeof app === 'undefined' || !app.form || !app.form.layout) return;
      const instanceId = $(this).parents('.layout-item').data('instance-id');
      const index = app.form.layout.findIndex(e => e.id == instanceId);
      if (index >= 0 && confirm(lang.confirm_delete_module)) {
        $(previewWindow.document).find('.tooltip').remove();
        $(this).parents('.layout-item').remove();
        app.form.layout.splice(index, 1);
        app.saveStatus = 'unsaved';
        app.saveStatusText = lang.unsaved;
      }
    });

  });
</script>