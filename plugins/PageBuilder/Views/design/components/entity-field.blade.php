{{-- 实体选择字段编辑器（词表 v4 / v5 公共组件）
     顶层 entity 字段与 list 子行的 entity 字段共用这一个组件：编辑能力、
     交互流程、渲染语义必须完全一致（插件能力一致铁律 —— 不许出现
     「顶层能选、子行不能选」这类层级差异）。
     值 = 实体 ID 数组；显示信息（名称/图片）经 names 端点回显缓存。 --}}
<template id="entity-field-template">
  <div class="pb-entity-field">
    <div class="pb-entity-list" v-if="entityItems.length">
      <div class="pb-entity-item" v-for="(ent, idx) in entityItems" :key="ent.id">
        <img class="pb-entity-thumb" :src="ent.image || placeholderImage" alt="">
        <div class="pb-entity-meta">
          <div class="pb-entity-name">@{{ ent.name || ('#' + ent.id) }}</div>
          <div class="pb-entity-code" v-if="ent.code">@{{ ent.code }}</div>
        </div>
        <div class="pb-entity-tools">
          <i class="el-icon-arrow-up" v-if="idx > 0" @click="moveEntity(idx, -1)"></i>
          <i class="el-icon-arrow-down" v-if="idx < entityItems.length - 1" @click="moveEntity(idx, 1)"></i>
          <i class="el-icon-delete" @click="removeEntity(idx)"></i>
        </div>
      </div>
    </div>
    <div class="pb-entity-empty" v-else>@{{ lang.entity_empty_hint }}</div>
    <el-button size="mini" icon="el-icon-plus" :disabled="!entityPickerReady" @click="pickEntity">@{{ lang.entity_pick_button }}</el-button>
    <div class="pb-entity-hint" v-if="!entityPickerReady">@{{ lang.entity_picker_missing }}</div>
  </div>
</template>

<script type="text/javascript">
  Vue.component('entity-field', {
    template: '#entity-field-template',
    props: {
      // 当前值：实体 ID 数组（顶层字段与子行同构）
      value: { type: Array, default: function() { return []; } },
      // 实体类型：product / category / brand / article / article_category / page
      entityType: { type: String, default: 'product' },
      // 多选：默认多选（与注册表 entity 字段的 multiple 语义一致）
      multiple: { type: Boolean, default: true }
    },
    data: function() {
      return {
        // 名称/图片回显缓存：{id: {id, name, image, code}}。
        // 组件实例私有 —— 顶层字段与每一行子行各持一份，天然不串味。
        entityCache: {},
        // 官方实体选择桥可用（桥脚本随页加载）；不可用则禁用添加按钮并提示
        entityPickerReady: !!(window.pbEntityPicker && window.pbEntityPicker.ready),
        placeholderImage: @json(asset('images/placeholder.png'))
      };
    },
    computed: {
      // 选择列表的显示形态：ID 数组 + 缓存的名称/图片（没命中的先占位）
      entityItems() {
        const ids = Array.isArray(this.value) ? this.value : [];
        const cache = this.entityCache;
        return ids.map(id => cache[id] || { id: id, name: '', image: '', code: '' });
      }
    },
    watch: {
      // 值变化（换实体 / 行被移动 / 父级换内容）→ 补一次显示信息
      value: {
        handler: function() {
          this.syncNames();
        },
        deep: true
      }
    },
    mounted: function() {
      // 初始就有存量 ID：补一次显示信息（名称/图片）
      this.syncNames();
    },
    methods: {
      // 向 names 端点补缺失的显示信息（缓存去重，避免重复请求）
      syncNames() {
        const ids = Array.isArray(this.value) ? this.value : [];
        if (ids.length === 0) return;
        const missing = ids.filter(id => !this.entityCache[id]);
        if (missing.length === 0 || !window.pbEntityPicker || !window.pbEntityPicker.fetchNames) return;
        window.pbEntityPicker.fetchNames(this.entityType, missing, rows => {
          (rows || []).forEach(row => {
            if (row && row.id) this.$set(this.entityCache, row.id, row);
          });
        });
      },

      // 打开官方实体选择弹窗（桥回调带回 {id,name,image,code,url} 数组）
      pickEntity() {
        if (!window.pbEntityPicker || !window.pbEntityPicker.open) return;
        const current = Array.isArray(this.value) ? this.value.slice() : [];
        window.pbEntityPicker.open(this.entityType, this.multiple !== false, items => {
          if (!items || items.length === 0) return; // 取消 / 异常：不动现值

          const ids = [];
          items.forEach(item => {
            const id = parseInt(item.id, 10);
            if (!id || ids.indexOf(id) > -1) return;
            ids.push(id);
            this.$set(this.entityCache, id, {
              id: id,
              name: item.name || '',
              image: item.image || '',
              code: item.code || '',
              url: item.url || ''
            });
          });

          // 单选模式：替换；多选：追加去重（弹窗里选过的不重复进）
          const merged = this.multiple === false
            ? ids.slice(0, 1)
            : current.concat(ids.filter(id => current.indexOf(id) === -1));
          this.$emit('input', merged);
        });
      },

      removeEntity(index) {
        const ids = Array.isArray(this.value) ? this.value.slice() : [];
        ids.splice(index, 1);
        this.$emit('input', ids);
      },

      moveEntity(index, dir) {
        const ids = Array.isArray(this.value) ? this.value.slice() : [];
        const target = index + dir;
        if (target < 0 || target >= ids.length) return;
        const moved = ids.splice(index, 1)[0];
        ids.splice(target, 0, moved);
        this.$emit('input', ids);
      }
    }
  });
</script>

<style scoped>
  .pb-entity-list {
    margin-bottom: 8px;
  }

  .pb-entity-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 8px;
    border: 1px solid #ebeef5;
    border-radius: 4px;
    margin-bottom: 6px;
    background: #fafafa;
  }

  .pb-entity-thumb {
    width: 36px;
    height: 36px;
    object-fit: cover;
    border-radius: 4px;
    flex-shrink: 0;
    background: #f0f0f0;
  }

  .pb-entity-meta {
    flex: 1;
    min-width: 0;
  }

  .pb-entity-name {
    font-size: 13px;
    color: #303133;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .pb-entity-code {
    font-size: 11px;
    color: #909399;
  }

  .pb-entity-tools {
    display: flex;
    gap: 6px;
    flex-shrink: 0;
  }

  .pb-entity-tools i {
    cursor: pointer;
    color: #909399;
    font-size: 14px;
  }

  .pb-entity-tools i:hover {
    color: #409eff;
  }

  .pb-entity-empty {
    font-size: 12px;
    color: #909399;
    margin-bottom: 8px;
  }

  .pb-entity-hint {
    font-size: 12px;
    color: #c0c4cc;
    margin-top: 6px;
    line-height: 1.5;
  }
</style>
