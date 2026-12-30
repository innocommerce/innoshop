<script>
  const app = new Vue({
    el: '#app',
    data: {
      form: {
        modules: []
      },
      source: {
        locale: $locale || 'zh_cn',
        modules: [],
        theme_sections: [],
        orchestration: false,
      },
      lang: lang,
      pages: @json($pages ?? []),
      currentPage: '{{ $page ?? "home" }}',
      design: {
        type: 'pc',
        editType: 'add',
        sidebar: true,
        editingModuleIndex: 0,
        editingLayoutIndex: -1,
        ready: false,
        moduleLoadCount: 0,
        editorInitialized: false,
      },
      showPropertyPanel: false,
        saveStatus: 'saved',
        saveStatusText: lang.saved,
      lastSavedTime: null,
      moduleSearch: '',
      selectedCategory: null,
      // 编排布局预览/保存端点：首页走全局布局，已声明 setup/page-sections.php 的
      // 单页走按页布局端点（与首页布局互不覆盖）。
      layoutPreviewUrl: '{{ !empty($page_slug) ? panel_route('pbuilder.page.layout.preview', ['page' => $page_slug]) : panel_route('pbuilder.layout.preview') }}',
      layoutUpdateUrl: '{{ !empty($page_slug) ? panel_route('pbuilder.page.layout.update', ['page' => $page_slug]) : panel_route('pbuilder.layout.update') }}',

    },

    computed: {
      previewUrl() {
        if (this.currentPage === 'home') {
          return '{{ front_route("home.index") }}';
        } else {
          const page = this.pages.find(p => (p.slug || p.id) === this.currentPage);
          if (page && page.url) {
            return page.url;
          }
          return '{{ front_route("home.index") }}';
        }
      },
      
      editingModuleComponent() {
        if (!this.form.modules ||
          !this.form.modules.length ||
          this.design.editingModuleIndex < 0 ||
          !this.form.modules[this.design.editingModuleIndex] ||
          !this.form.modules[this.design.editingModuleIndex].code) {
          return null;
        }

        const module = this.form.modules[this.design.editingModuleIndex];
        // 声明了 fields schema 的模块（成品区块，#31）走通用字段编辑器——
        // 字段词表一套 UI；存量模块继续用各自的 bespoke editor，零回归。
        if (this.sourceModuleFields(module.code)) {
          return 'layout-section-editor';
        }
        return 'module-editor-' + module.code.replace('_', '-');
      },

      // The editor of the selected orchestration instance: theme sections use
      // the generic field editor, inserted plugin modules reuse their own
      // module editor — unless the module declares a fields schema (#31),
      // in which case the generic field editor takes over.
      editingLayoutComponent() {
        const instance = this.currentLayoutInstance;
        if (!instance) {
          return null;
        }

        if (instance.origin === 'plugin') {
          if (this.sourceModuleFields(instance.code)) {
            return 'layout-section-editor';
          }
          return 'module-editor-' + instance.code.replace('_', '-');
        }

        return 'layout-section-editor';
      },

      // The fields schema of a module declaration in the plugin library
      // (#31): the data source that lets schema modules reuse the generic
      // field editor. Null for the classic bespoke-editor modules.
      schemaModuleSection() {
        if (this.form.orchestration && this.design.editType == 'layout') {
          const instance = this.currentLayoutInstance;
          if (instance && instance.origin === 'plugin') {
            const fields = this.sourceModuleFields(instance.code);
            return fields ? { code: instance.code, fields: fields } : null;
          }
          return this.currentLayoutSection;
        }

        const module = this.form.modules && this.form.modules[this.design.editingModuleIndex];
        if (!module || !module.code) {
          return null;
        }
        const fields = this.sourceModuleFields(module.code);
        return fields ? { code: module.code, fields: fields } : null;
      },

      // Instance shape for the generic field editor when editing a schema
      // module on a single page (the editor reads instance.content).
      schemaModuleInstance() {
        if (this.form.orchestration && this.design.editType == 'layout') {
          return this.currentLayoutInstance;
        }

        const module = this.form.modules && this.form.modules[this.design.editingModuleIndex];
        if (!module) {
          return null;
        }
        return { id: module.module_id, code: module.code, content: module.content };
      },

      currentLayoutInstance() {
        if (!this.form.orchestration || !this.form.layout) {
          return null;
        }

        const index = this.design.editingLayoutIndex;
        if (index < 0 || !this.form.layout[index]) {
          return null;
        }

        return this.form.layout[index];
      },

      // The registry declaration of the selected theme section instance.
      currentLayoutSection() {
        const instance = this.currentLayoutInstance;
        if (!instance || instance.origin !== 'theme') {
          return null;
        }

        return (this.source.theme_sections || []).find(section => section.code === instance.code) || null;
      },

      // Title of the module that is being edited (legacy module mode).
      currentModuleTitle() {
        const module = this.form.modules ? this.form.modules[this.design.editingModuleIndex] : null;
        if (!module) {
          return lang.module_edit;
        }

        return this.getModuleName(module.code) || module.name || module.title || lang.module_edit;
      },

      moduleCategories() {
        const categories = [
          { value: 'product', label: lang.product_module },
          { value: 'media', label: lang.media_module },
          { value: 'content', label: lang.content_module },
          { value: 'layout', label: lang.layout_module }
        ];

        // The theme section group only exists in the orchestration mode of an
        // adapted theme — its tag is prepended so it can be filtered alone.
        if (this.source.orchestration) {
          categories.unshift({ value: 'theme', label: lang.theme_sections });
        }

        return categories;
      },

      // Combined library: theme sections first (orchestration mode only),
      // then the plugin modules. Both groups share search and category filter.
      libraryItems() {
        let items = [];

        if (this.source.orchestration) {
          const themeItems = [];
          (this.source.theme_sections || []).forEach(section => {
            // 多成品预设（注册表 presets）：一个区块展开成多条目，
            // 每条插入自己的预填内容；条目标题缺省回落区块标题。
            const presets = (Array.isArray(section.presets) && section.presets.length)
              ? section.presets
              : [{ title: '', content: section.preset || {} }];
            presets.forEach((preset, presetIndex) => {
              themeItems.push({
                ...section,
                title: preset.title || section.title,
                preset: preset.content || {},
                preset_index: presets.length > 1 ? presetIndex : null,
                origin: 'theme',
                icon: section.icon || '<i class="bi bi-puzzle"></i>'
              });
            });
          });
          items = themeItems.concat(this.source.modules.map(module => ({ ...module, origin: 'plugin' })));
        } else {
          items = this.source.modules.map(module => ({ ...module, origin: 'plugin' }));
        }

        if (this.selectedCategory === 'theme') {
          items = items.filter(item => item.origin === 'theme');
        } else if (this.selectedCategory) {
          items = items.filter(item => item.origin === 'plugin' && this.getModuleCategory(item.code) === this.selectedCategory);
        }

        if (this.moduleSearch) {
          const search = this.moduleSearch.toLowerCase();
          items = items.filter(item => {
            const title = (item.title || item.name || '').toLowerCase();
            const code = (item.code || '').toLowerCase();
            return title.includes(search) || code.includes(search);
          });
        }

        return items;
      },

      filteredModules() {
        // libraryItems 是 computed——按属性访问，不能当函数调（调了就 TypeError）
        return this.libraryItems.filter(item => item.origin === 'plugin');
      }
    },

    watch: {
      'design.editingModuleIndex': function(newVal) {
        if (newVal >= 0) {
          this.showPropertyPanel = true;
        }
      },

      'form.modules': {
        handler: function(newVal) {
          if (newVal.length === 0) {
            this.showPropertyPanel = false;
            this.design.editingModuleIndex = -1;
          }
        },
        deep: true
      }
    },

    methods: {
      switchPage(page) {
        if (!page) return;
        
        let newUrl;
        if (page === 'home') {
          newUrl = '{{ panel_route("pbuilder.index") }}';
        } else {
          newUrl = '{{ panel_route("pbuilder.page.index", ["page" => ":page"]) }}'.replace(':page', page);
        }
        
        window.location.href = newUrl;
      },
      
      moduleUpdated: inno.debounce(function(val) {
        if (!this.design || !this.design.editorInitialized) {
          if (this.design) {
            this.design.moduleLoadCount = 1;
            this.design.editorInitialized = true;
          }
          return;
        }
        
        this.form.modules[this.design.editingModuleIndex].content = val;
        const data = this.form.modules[this.design.editingModuleIndex];
        
        this.saveStatus = 'unsaved';
        this.saveStatusText = lang.unsaved;
        
        const page = '{{ $page ?? "home" }}';
        const url = page === 'home' ? '{{ panel_route('pbuilder.modules.preview') }}' : '{{ panel_route('pbuilder.page.modules.preview', ['page' => ':page']) }}'.replace(':page', page);
        axios.post(url + '?design=1', data).then((res) => {
          $(previewWindow.document).find('#module-' + data.module_id).replaceWith(res);
          if (typeof pbNotifySectionUpdated === 'function') {
            pbNotifySectionUpdated('module-' + data.module_id);
          }
          $(previewWindow.document).find('.tooltip').remove();
          const tooltipTriggerList = previewWindow.document.querySelectorAll('[data-bs-toggle="tooltip"]')
          const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new previewWindow.bootstrap.Tooltip(tooltipTriggerEl))
          
          // 重新初始化拖拽功能，确保更新后的模块可以拖拽
          if (typeof initModulesBoxSortable === 'function') {
            setTimeout(function() {
              initModulesBoxSortable();
            }, 100);
          }
        }).catch((error) => {
          let errorMessage = lang.failed_to_update_module;
          
          if (error.response) {
            const status = error.response.status;
            const data = error.response.data;
            
            if (status === 404) {
              errorMessage = lang.module_template_not_found;
            } else if (status === 500) {
              errorMessage = lang.internal_server_error;
            } else if (status === 422) {
              errorMessage = lang.module_data_format_error + ': ' + (data.message || lang.unknown_error);
            } else if (data && data.message) {
              errorMessage = data.message;
            } else {
              errorMessage = lang.request_failed + ' (' + status + ')';
            }
          } else if (error.request) {
            errorMessage = lang.network_connection_failed;
          } else {
            errorMessage = error.message || lang.unknown_error;
          }
          
          layer.msg(errorMessage, {
            icon: 2,
            time: 3000,
            shade: [0.3, '#000']
          });
          
          console.error(lang.failed_to_update_module + ':', error);
        })
      }, 300),

      // 画布里的「暂无模块数据」占位是 iframe 首次按服务端空数据渲染出来的，
      // 之后客户端直插模块预览并不会刷新 iframe —— 不摘掉的话它会永远留在
      // 画布上，用户会以为「加了模块但画布还是空的」。
      removeModulesEmptyState() {
        $(previewWindow.document).find('.modules-box .pb-modules-empty').remove();
      },

      addModuleButtonClicked(code, moduleItemIndex = null, callback = null) {
        // In orchestration mode a plugin module becomes a layout instance of
        // origin 'plugin' — it lives inside the theme arrangement.
        if (this.form.orchestration) {
          const sourceModule = this.source.modules.find(e => e.code == code);
          if (!sourceModule) return;
          const instance = {
            id: 'mod_' + randomString(8),
            code: code,
            origin: 'plugin',
            visible: true,
            content: sourceModule.make || sourceModule.content,
            name: sourceModule.title || sourceModule.name,
            view_path: sourceModule.view_path || ''
          };
          this.addLayoutInstance(instance, moduleItemIndex, callback);
          return;
        }

        const sourceModule = this.source.modules.find(e => e.code == code)
        const module_id = randomString(16)
        const _data = {
          code: code,
          content: sourceModule.make || sourceModule.content,
          module_id: module_id,
          name: sourceModule.title || sourceModule.name,
          view_path: sourceModule.view_path || '',
        }

        this.saveStatus = 'unsaved';
        this.saveStatusText = lang.unsaved;

        const page = '{{ $page ?? "home" }}';
        const url = page === 'home' ? '{{ panel_route('pbuilder.modules.preview') }}' : '{{ panel_route('pbuilder.page.modules.preview', ['page' => ':page']) }}'.replace(':page', page);
        axios.post(url + '?design=1', _data).then((res) => {
          this.removeModulesEmptyState();
          // moduleItemIndex 是拖入瞬间按画布 children 算的下标：空画布上
          // 「暂无模块数据」占位还占着 0 号位，算出的下标整体偏大 1；占位
          // 摘掉后 children 与 form.modules 一一对应，这里统一夹到
          // [0, form.modules.length]，越界（含空画布首拖）一律按追加处理 ——
          // 否则 eq(idx) 落在空集上静默失败（模块永远不出现），editingModuleIndex
          // 越界还会炸掉属性面板的 Vue 渲染（Cannot read properties of undefined）。
          let insertIndex = moduleItemIndex;
          if (insertIndex !== null && insertIndex > this.form.modules.length) {
            insertIndex = this.form.modules.length;
          }
          const modulesBox = $(previewWindow.document).find('.modules-box');
          if (insertIndex === null || insertIndex >= this.form.modules.length) {
            modulesBox.append(res);
            this.form.modules.push(_data);
            this.design.editingModuleIndex = this.form.modules.length - 1;
            this.design.editType = 'module';
          } else {
            modulesBox.children().eq(insertIndex).before(res);
            this.form.modules.splice(insertIndex, 0, _data);
            this.design.editingModuleIndex = insertIndex;
            this.design.editType = 'module';
          }

          setTimeout(() => {
            const moduleElement = $(previewWindow.document).find('#module-' + module_id);
            if (moduleElement.length > 0 && moduleElement.offset()) {
              $(previewWindow.document).find("html, body").animate({
                scrollTop: moduleElement.offset().top - 96
              }, 50);
            }
            // 重新初始化拖拽功能，确保新添加的模块可以拖拽
            if (typeof initModulesBoxSortable === 'function') {
              initModulesBoxSortable();
            }
          }, 200)
        }).catch((error) => {
          let errorMessage = lang.failed_to_add_module;

          if (error.response) {
            const status = error.response.status;
            const data = error.response.data;

            if (status === 404) {
              errorMessage = lang.module_template_not_found;
            } else if (status === 500) {
              errorMessage = lang.internal_server_error;
            } else if (status === 422) {
              errorMessage = lang.module_data_format_error + ': ' + (data.message || lang.unknown_error);
            } else if (data && data.message) {
              errorMessage = data.message;
            } else {
              errorMessage = lang.request_failed + ' (' + status + ')';
            }
          } else if (error.request) {
            errorMessage = lang.network_connection_failed;
          } else {
            errorMessage = error.message || lang.unknown_error;
          }

          layer.msg(errorMessage, {
            icon: 2,
            time: 3000,
            shade: [0.3, '#000']
          });

          console.error(lang.failed_to_add_module + ':', error);
        }).finally(() => {
          if (callback) {
            callback();
          }
        })
      },

      // Insert a new theme section instance into the layout.
      // presetIndex：画板条目对应的预设序号（多 preset 区块展开后每条带一个）；
      // 空 = 走第一条（与单数 preset 时代行为一致）。
      addSectionButtonClicked(code, itemIndex = null, callback = null, presetIndex = null) {
        const section = (this.source.theme_sections || []).find(e => e.code == code);
        if (!section) return;

        const presets = Array.isArray(section.presets) ? section.presets : [];
        let content = section.preset || {};
        if (presetIndex !== null && presets[presetIndex]) {
          content = presets[presetIndex].content || {};
        }

        const instance = {
          id: 'sec_' + randomString(8),
          code: code,
          origin: 'theme',
          visible: true,
          content: content,
          name: section.title,
          view_path: ''
        };

        this.addLayoutInstance(instance, itemIndex, callback);
      },

      // 主题原生区块（id = sec_{code}）是否已被删除：已保存的布局里没有它。
      isNativeSectionMissing(code) {
        return !(this.form.layout || []).some(e => e.id === 'sec_' + code);
      },

      // 模块库条目点击：插件模块 → 添加；主题区块 → 原生实例已被删掉时改为
      // 「恢复原生」，否则正常添加副本（多 preset 条目带上自己的 preset_index）。
      libraryItemClicked(item) {
        if (item.origin !== 'theme') {
          this.addModuleButtonClicked(item.code);
          return;
        }

        const presetIndex = typeof item.preset_index === 'number' ? item.preset_index : null;

        if (this.isNativeSectionMissing(item.code)) {
          this.restoreNativeSection(item.code, presetIndex);
          return;
        }

        this.addSectionButtonClicked(item.code, null, null, presetIndex);
      },

      // 恢复被删除的主题原生区块：沿用原生 id（sec_{code}），内容留空走
      // 逐字段回落（主题设置面板 > 主题 lang），并按注册表顺序插回相对位置
      // —— 与「从库重拖」生成的随机 id 副本不同，恢复回来的仍是原生区块。
      //
      // 例外：**成品区块**（插件成品包）没有主题面板可回落，内容空着前台就是
      // 空白 —— 所以恢复时写进该成品的预填内容（带 preset_index 的取那一条，
      // 否则取第一个成品 = section.preset）。普通主题区块的恢复语义不变。
      restoreNativeSection(code, presetIndex = null) {
        const sections = this.source.theme_sections || [];
        const section = sections.find(e => e.code == code);
        if (!section) return;

        if (!this.isNativeSectionMissing(code)) {
          // 原生实例还在（可能只是隐藏）——退化为普通添加副本
          this.addSectionButtonClicked(code, null, null, presetIndex);
          return;
        }

        // 注册表相对位置：插在第一个「注册序比自己大」的现有实例之前；
        // 都不比自己大（或自己是第一个）就追加到末尾。
        const regIndex = sections.findIndex(e => e.code === code);
        let itemIndex = this.form.layout.length;
        for (let i = 0; i < this.form.layout.length; i++) {
          const ri = sections.findIndex(e => e.code === this.form.layout[i].code);
          if (ri > regIndex) {
            itemIndex = i;
            break;
          }
        }

        const instance = {
          id: 'sec_' + code,
          code: code,
          origin: 'theme',
          visible: true,
          content: this.nativeRestoreContent(section, presetIndex),
          name: section.title,
          view_path: ''
        };

        this.addLayoutInstance(instance, itemIndex, null);
      },

      // 恢复原生实例时该写什么内容：
      // - 成品区块（插件成品包）：写该成品的预填内容（没有主题面板可回落，
      //   空内容前台就是空白）；
      // - 普通主题区块：写空内容 = 逐字段回落主题设置面板 / 主题 lang
      //   （既有语义，不动）。
      nativeRestoreContent(section, presetIndex = null) {
        const isPack = typeof pbPackCodes !== 'undefined'
          && pbPackCodes.indexOf(section.code) !== -1;

        if (!isPack) {
          return {};
        }

        const presets = Array.isArray(section.presets) ? section.presets : [];
        const preset = (presetIndex !== null && presetIndex !== undefined && presets[presetIndex])
          ? presets[presetIndex]
          : null;

        if (preset && preset.content && typeof preset.content === 'object') {
          return preset.content;
        }

        return section.preset && typeof section.preset === 'object' ? section.preset : {};
      },

      // Shared flow: preview the instance and drop it into the canvas + layout.
      addLayoutInstance(instance, itemIndex = null, callback = null) {
        this.saveStatus = 'unsaved';
        this.saveStatusText = lang.unsaved;

        const url = this.layoutPreviewUrl;
        axios.post(url + '?design=1', {
          instance_id: instance.id,
          code: instance.code,
          origin: instance.origin,
          content: instance.content,
          name: instance.name,
          view_path: instance.view_path || ''
        }).then((res) => {
          this.removeModulesEmptyState();
          // 同 addModuleButtonClicked：itemIndex 含空画布占位偏移（恢复原生
          // 区块时传的 layout.length 本身就是「追加」下标），摘掉占位后统一
          // 夹到 [0, form.layout.length]，越界按追加处理，避免 eq(idx) 落在
          // 空集上静默失败（画布不出现、数据却进了布局）。
          let insertIndex = itemIndex;
          if (insertIndex !== null && insertIndex > this.form.layout.length) {
            insertIndex = this.form.layout.length;
          }
          const modulesBox = $(previewWindow.document).find('.modules-box');
          if (insertIndex === null || insertIndex >= this.form.layout.length) {
            modulesBox.append(res);
            this.form.layout.push(instance);
          } else {
            modulesBox.children().eq(insertIndex).before(res);
            this.form.layout.splice(insertIndex, 0, instance);
          }

          // 拖入/新增的区块同样是直插 HTML，通知主题 JS 重新接管
          if (typeof pbNotifySectionUpdated === 'function') {
            pbNotifySectionUpdated('layout-' + instance.id);
          }

          setTimeout(() => {
            const instanceElement = $(previewWindow.document).find('#layout-' + instance.id);
            if (instanceElement.length > 0 && instanceElement.offset()) {
              $(previewWindow.document).find("html, body").animate({
                scrollTop: instanceElement.offset().top - 96
              }, 50);
            }
            if (typeof initModulesBoxSortable === 'function') {
              initModulesBoxSortable();
            }
          }, 200)
        }).catch((error) => {
          let errorMessage = lang.failed_to_add_module;

          if (error.response) {
            const status = error.response.status;
            const data = error.response.data;

            if (status === 404) {
              errorMessage = lang.module_template_not_found;
            } else if (data && data.message) {
              errorMessage = data.message;
            } else {
              errorMessage = lang.request_failed + ' (' + status + ')';
            }
          } else {
            errorMessage = error.message || lang.unknown_error;
          }

          layer.msg(errorMessage, { icon: 2, time: 3000, shade: [0.3, '#000'] });
          console.error(lang.failed_to_add_module + ':', error);
        }).finally(() => {
          if (callback) {
            callback();
          }
        })
      },

      editModuleButtonClicked(index) {
        if (this.design) {
          if (this.design.editingModuleIndex === index && this.design.editType === 'module') {
            console.log(lang.already_editing_module, index);
            return;
          }

          this.design.moduleLoadCount = 0;
          this.design.editingModuleIndex = index;
          this.design.editType = 'module';
          this.design.editorInitialized = false;
        }
      },

      // Open the editor of an orchestration instance (theme section or
      // inserted plugin module).
      editLayoutInstanceButtonClicked(index) {
        if (!this.form.layout || !this.form.layout[index]) {
          return;
        }

        this.design.editingLayoutIndex = index;
        this.design.editType = 'layout';
        this.design.editorInitialized = false;
        this.showPropertyPanel = true;
      },

      // The content of an orchestration instance changed — store it and
      // re-render the instance in the canvas.
      layoutInstanceUpdated: inno.debounce(function(content) {
        const instance = this.currentLayoutInstance;
        if (!instance) {
          return;
        }

        instance.content = content;

        this.saveStatus = 'unsaved';
        this.saveStatusText = lang.unsaved;

        const url = this.layoutPreviewUrl;
        axios.post(url + '?design=1', {
          instance_id: instance.id,
          code: instance.code,
          origin: instance.origin,
          content: instance.content,
          name: instance.name,
          view_path: instance.view_path || ''
        }).then((res) => {
          $(previewWindow.document).find('#layout-' + instance.id).replaceWith(res);
          // 编辑预览换掉的是整段 HTML，主题区块 JS 需要重新接管新节点
          if (typeof pbNotifySectionUpdated === 'function') {
            pbNotifySectionUpdated('layout-' + instance.id);
          }
          $(previewWindow.document).find('.tooltip').remove();

          if (typeof initModulesBoxSortable === 'function') {
            setTimeout(function() {
              initModulesBoxSortable();
            }, 100);
          }
        }).catch((error) => {
          let errorMessage = lang.failed_to_update_module;

          if (error.response) {
            const status = error.response.status;
            const data = error.response.data;

            if (status === 404) {
              errorMessage = lang.module_template_not_found;
            } else if (status === 500) {
              errorMessage = lang.internal_server_error;
            } else if (data && data.message) {
              errorMessage = data.message;
            } else {
              errorMessage = lang.request_failed + ' (' + status + ')';
            }
          } else if (error.request) {
            errorMessage = lang.network_connection_failed;
          } else {
            errorMessage = error.message || lang.unknown_error;
          }

          layer.msg(errorMessage, { icon: 2, time: 3000, shade: [0.3, '#000'] });
          console.error(lang.failed_to_update_module + ':', error);
        });
      }, 300),

      saveButtonClicked() {
        this.saveStatus = 'saving';
        this.saveStatusText = lang.saving;

        // The orchestration layout is saved separately from the module list —
        // it lives under the theme code instead of the page_builder.modules key.
        if (this.form.orchestration) {
          axios.put(this.layoutUpdateUrl, {
            instances: this.form.layout
          }).then((res) => {
            this.saveStatus = 'saved';
            this.saveStatusText = lang.saved;
            this.lastSavedTime = new Date();
            layer.msg(res.message, {icon: 1});
          }).catch((error) => {
            this.saveStatus = 'unsaved';
            this.saveStatusText = lang.save_failed;
            layer.msg(lang.save_failed + ': ' + (error.response?.data?.message || error.message), {icon: 2});
          });
          return;
        }

        const page = '{{ $page ?? "home" }}';
        const url = page === 'home' ? '{{ panel_route('pbuilder.modules.update') }}' : '{{ panel_route('pbuilder.page.modules.update', ['page' => ':page']) }}'.replace(':page', page);

        axios.put(url, this.form).then((res) => {
          this.saveStatus = 'saved';
          this.saveStatusText = lang.saved;
          this.lastSavedTime = new Date();
          layer.msg(res.message, {icon: 1});
        }).catch((error) => {
          this.saveStatus = 'unsaved';
          this.saveStatusText = lang.save_failed;
          layer.msg(lang.save_failed + ': ' + (error.response?.data?.message || error.message), {icon: 2});
        });
      },

      importDemoData() {
        const page = '{{ $page ?? "home" }}';
        if (page !== 'home') {
          layer.msg(lang.demo_data_home_only);
          return;
        }
        
        if (confirm(lang.confirm_import_demo)) {
          const url = '{{ panel_route('pbuilder.demo.import', ['page' => 'home']) }}';
          axios.post(url).then((res) => {
            layer.msg(res.message);
            setTimeout(() => {
              location.reload();
            }, 1000);
          }).catch((error) => {
            layer.msg(lang.import_failed + ': ' + (error.response?.data?.message || error.message));
          });
        }
      },

      viewHome() {
        location = '{{ front_route('home.index') }}';
      },

      isIcon(code) {
        return typeof code === 'string' && (code.indexOf('<i') === 0 || code.indexOf('&#') === 0);
      },
      
      getCurrentModuleIcon() {
        if (!this.form.modules || 
            !this.form.modules.length || 
            this.design.editingModuleIndex < 0 || 
            !this.form.modules[this.design.editingModuleIndex]) {
          return null;
        }
        
        const currentModule = this.form.modules[this.design.editingModuleIndex];
        const sourceModule = this.source.modules.find(module => module.code === currentModule.code);

        return sourceModule ? sourceModule.icon : null;
      },

      getCurrentLayoutIcon() {
        const section = this.currentLayoutSection;
        if (section) {
          return section.icon || '<i class="bi bi-puzzle"></i>';
        }

        const instance = this.currentLayoutInstance;
        if (instance && instance.origin === 'plugin') {
          const sourceModule = this.source.modules.find(module => module.code === instance.code);
          if (sourceModule) {
            return sourceModule.icon;
          }
        }

        return null;
      },

      getCurrentLayoutTitle() {
        const instance = this.currentLayoutInstance;
        if (!instance) {
          return lang.section_edit;
        }

        const section = this.currentLayoutSection;
        if (section) {
          return section.title || instance.name || instance.code;
        }

        return this.getModuleName(instance.code) || instance.name || instance.code;
      },
      
      // Fields schema declared by a plugin-library module (成品区块 #31).
      // Empty/null for classic modules — those keep their bespoke editors.
      sourceModuleFields(code) {
        const module = (this.source.modules || []).find(item => item.code === code);
        return (module && Array.isArray(module.fields) && module.fields.length) ? module.fields : null;
      },

      getModuleCategory(code) {
        const moduleCategories = {
          'slideshow': 'media',
          'single-image': 'media',
          'four-image': 'media',
          'four-image-plus': 'media',
          'multi-row-images': 'media',
          'video': 'media',
          'custom-products': 'product',
          'category-products': 'product',
          'latest-products': 'product',
          'brand-products': 'product',
          'card-slider': 'product',
          'rich-text': 'content',
          'article': 'content',
          'brands': 'content',
          'left-image-right-text': 'layout',
          'image-text-list': 'layout'
        };
        
        return moduleCategories[code] || 'layout';
      },
      
      getModuleName(code) {
        // Theme sections carry their own display title from the registry.
        if (this.source.orchestration) {
          const section = (this.source.theme_sections || []).find(section => section.code === code);
          if (section) {
            return section.title || code;
          }
        }

        const moduleNameMap = {
          'slideshow': lang.module_slideshow,
          'custom-products': lang.module_custom_products,
          'category-products': lang.module_category_products,
          'latest-products': lang.module_latest_products,
          'rich-text': lang.module_rich_text,
          'single-image': lang.module_single_image,
          'four-image': lang.module_four_image,
          'left-image-right-text': lang.module_left_image_right_text,
          'brands': lang.module_brands,
          'brand-products': lang.module_brand_products,
          'card-slider': lang.module_card_slider,
          'multi-row-images': lang.module_multi_row_images,
          'image-text-list': lang.module_image_text_list,
          'four-image-plus': lang.module_four_image_plus,
          'article': lang.module_article,
          'video': lang.module_video
        };
        
        return moduleNameMap[code] || code;
      },

      showAllModuleButtonClicked() {
        if (this.design) {
          this.design.editType = 'add';
          this.design.editingModuleIndex = 0;
        }
      },

      switchDevice(type) {
        if (this.design) {
          this.design.type = type;
        }
        const iframe = document.getElementById('preview-iframe');
        const previewContainer = document.querySelector('.preview-iframe');
        
        if (!previewContainer) {
          console.warn('Preview container not found');
          return;
        }
        
        previewContainer.classList.remove('device-pc', 'device-mobile');
        
        if (type === 'mobile') {
          previewContainer.classList.add('device-mobile');
          if (iframe) {
            iframe.style.width = '375px';
            iframe.style.height = '667px';
            iframe.style.maxWidth = '375px';
            iframe.style.maxHeight = '667px';
          }
        } else {
          previewContainer.classList.add('device-pc');
          if (iframe) {
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.style.maxWidth = 'none';
            iframe.style.maxHeight = 'none';
          }
        }
      },

      initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
          if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
            return;
          }
          
          if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            this.saveButtonClicked();
          }
          
          if (e.key === 'Delete' && this.design.editingModuleIndex >= 0) {
            e.preventDefault();
            this.deleteCurrentModule();
          }
          
          if (e.ctrlKey && e.key === 'z') {
            e.preventDefault();
          }
          
          if (e.ctrlKey && e.key === 'y') {
            e.preventDefault();
          }
          
          if (e.key === 'Escape') {
            e.preventDefault();
            this.showAllModuleButtonClicked();
          }
        });
      },
      
      deleteCurrentModule() {
        if (this.design.editingModuleIndex >= 0 && this.form.modules[this.design.editingModuleIndex]) {
          if (confirm(lang.confirm_delete_module)) {
            const index = this.design.editingModuleIndex;
            this.design.editType = 'add';
            this.design.editingModuleIndex = 0;
            this.form.modules.splice(index, 1);
            this.saveStatus = 'unsaved';
            this.saveStatusText = lang.unsaved;
          }
        }
      }
    },
    
    created () {
      this.form = @json($design_settings ?: ['modules' => []]);
      this.form.layout = this.form.layout || [];
      // PHP 空数组 json_encode 后是 []，JS 里成了 Array：字符串键会挂在数组
      // expando 上，再经 JSON.stringify 全部丢失（预览/保存拿到空 content）。
      // 统一归一成普通对象。
      this.form.layout.forEach(function(instance) {
        if (!instance.content || typeof instance.content !== 'object' || Array.isArray(instance.content)) {
          instance.content = {};
        }
      });
      this.form.orchestration = @json($source['orchestration'] ?? false);
      this.source.modules = @json($source['modules'] ?? []);
      this.source.theme_sections = @json($source['theme_sections'] ?? []);
      this.source.orchestration = @json($source['orchestration'] ?? false);
    },
    
    mounted () {
      this.switchDevice(this.design.type);
      
      setTimeout(() => {
        if (this.design) {
          this.design.ready = true;
        }
      }, 1000);
      
      this.initKeyboardShortcuts();
    },
  })
</script>