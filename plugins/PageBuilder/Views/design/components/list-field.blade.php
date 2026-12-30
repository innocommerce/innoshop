{{-- 列表字段编辑器（字段词表 v2）：可增删、可排序的子行。
     行的结构由注册表声明的 item_fields 决定；每一行的取值按子字段自己的
     类型解析（多语言文案 / 图片 / 链接 / 开关 / 数字 / 纯文本 / 版式选择）。
     组件只管编辑，解析在 ThemeContentResolver 里做 —— 两边各管一头。 --}}
<template id="list-field-template">
  <div class="pb-list-field">
    <div class="pb-list-field__empty" v-if="!items.length">
      <i class="el-icon-warning-outline"></i>
      <span>@{{ lang.list_field_empty }}</span>
    </div>

    {{-- 「当前生效值」参考行（原生区块未接管时）：看着当前内容逐条改，
         改任意一条 emit 整表 → 接管；不编辑则继续跟随主题设置面板。 --}}
    <div class="pb-list-field__refhint" v-if="isReference">
      <i class="el-icon-info"></i>
      <span>@{{ lang.list_field_reference_hint }}</span>
    </div>

    <div
      class="pb-list-field__item"
      :class="{ 'pb-list-field__item--reference': isReference }"
      v-for="(item, index) in items"
      :key="index"
    >
      <div class="pb-list-field__head">
        <span class="pb-list-field__index">@{{ lang.list_field_item }} @{{ index + 1 }}</span>
        <div class="pb-list-field__ops">
          <el-button
            size="mini"
            icon="el-icon-top"
            :title="lang.list_field_move_up"
            :disabled="index === 0"
            @click="move(index, -1)"
          ></el-button>
          <el-button
            size="mini"
            icon="el-icon-bottom"
            :title="lang.list_field_move_down"
            :disabled="index === items.length - 1"
            @click="move(index, 1)"
          ></el-button>
          <el-button
            size="mini"
            type="danger"
            icon="el-icon-delete"
            :title="lang.list_field_remove"
            @click="remove(index)"
          ></el-button>
        </div>
      </div>

      <div class="pb-list-field__row" v-for="field in itemFields" :key="field.name">
        <div class="pb-list-field__label">@{{ field.label || field.name }}</div>
        <div class="pb-list-field__hint" v-if="field.description">
          <i class="el-icon-info"></i>
          <span>@{{ field.description }}</span>
        </div>
        <div class="pb-list-field__control">
          <el-input
            v-if="field.type === 'text'"
            :value="itemValue(item, field.name)"
            :placeholder="field.label || field.name"
            @input="setItem(index, field.name, $event)"
          ></el-input>

          <locale-field
            v-else-if="field.type === 'locale-text'"
            :value="itemValue(item, field.name)"
            type="text"
            :placeholder="field.label || field.name"
            :reference="field.reference || null"
            @input="setItem(index, field.name, $event)"
          ></locale-field>

          <locale-field
            v-else-if="field.type === 'locale-textarea'"
            :value="itemValue(item, field.name)"
            type="textarea"
            :rows="3"
            :placeholder="field.label || field.name"
            :reference="field.reference || null"
            @input="setItem(index, field.name, $event)"
          ></locale-field>

          <single-image-selector
            v-else-if="field.type === 'image'"
            :value="itemValue(item, field.name)"
            @input="setItem(index, field.name, $event)"
          ></single-image-selector>

          <link-selector
            v-else-if="field.type === 'link'"
            :value="linkValue(item, field.name)"
            @input="setItem(index, field.name, $event)"
          ></link-selector>

          <el-switch
            v-else-if="field.type === 'switch'"
            :value="!!itemValue(item, field.name)"
            @change="setItem(index, field.name, $event)"
          ></el-switch>

          <el-input-number
            v-else-if="field.type === 'number'"
            :value="itemValue(item, field.name)"
            :min="0"
            @change="setItem(index, field.name, $event)"
          ></el-input-number>

          {{-- 子行版式/风格开关（字段词表 v3）：选项来自子字段声明的 options --}}
          <el-select
            v-else-if="field.type === 'select'"
            :value="itemValue(item, field.name)"
            size="mini"
            :placeholder="field.label || field.name"
            clearable
            @change="setItem(index, field.name, $event)"
          >
            <el-option
              v-for="option in field.options"
              :key="option.value"
              :label="option.label"
              :value="option.value"
            ></el-option>
          </el-select>

          {{-- 子行站点数据引用（字段词表 v5）：与顶层 entity 字段共用
               entity-field 组件 —— 同一个选择器 UI、同一套交互流程。 --}}
          <entity-field
            v-else-if="field.type === 'entity'"
            :value="entityValue(item, field.name)"
            :entity-type="field.entity_type"
            :multiple="field.multiple !== false"
            @input="setItem(index, field.name, $event)"
          ></entity-field>
        </div>
      </div>
    </div>

    <el-button size="mini" icon="el-icon-plus" :disabled="atMax" @click="add">
      @{{ lang.list_field_add }}
    </el-button>
  </div>
</template>

<script type="text/javascript">
  Vue.component('list-field', {
    template: '#list-field-template',
    props: {
      // 当前值：一串行，每行是 {子字段名: 值}
      value: { type: Array, default: function() { return []; } },
      // 当前生效值（注册表 reference：面板当前值 > 主题 lang 默认）。
      // 原生区块还没接管时（value 为空）拿它显示参考行；一旦编辑就整表接管。
      // 副本不走这个 —— 副本的 content 已由字段编辑器按 default 预填。
      reference: { type: Array, default: function() { return []; } },
      // 子字段声明（注册表里的 item_fields）
      itemFields: { type: Array, default: function() { return []; } },
      // 下限：主题建议的最小条数（设计器只提示，不强制）
      min: { type: Number, default: 0 },
      // 上限：0 = 不限条数
      max: { type: Number, default: 0 }
    },
    data: function() {
      const own = this.normalize(this.value);
      return {
        items: own.length ? own : this.normalize(this.reference),
        emptyLink: { type: '', link: '', value: '', new_window: false }
      };
    },
    computed: {
      atMax() {
        return this.max > 0 && this.items.length >= this.max;
      },
      // 显示的是参考行（原生区块未接管）：编排值为空、但行里有内容。
      // 只要 emit 过一次（父级存了编排值），就走正常态。
      isReference() {
        return this.normalize(this.value).length === 0 && this.items.length > 0;
      }
    },
    watch: {
      // 父级换了值（切换区块 / 一键恢复主题默认）→ 跟着换。
      // 编排值被清空（恢复主题默认）时回落到参考行 —— 与初始状态一致。
      // 每次输入都会 emit 一次（父级存的是新数组），内容没变就别重建行对象 ——
      // 否则用户在输入框里打字时，行会被整体换掉（焦点/光标容易抖）。
      value: {
        handler: function(val) {
          let next = this.normalize(val);
          if (!next.length && this.reference.length) {
            next = this.normalize(this.reference);
          }
          if (JSON.stringify(next) !== JSON.stringify(this.items)) {
            this.items = next;
          }
        }
      }
    },
    methods: {
      normalize: function(val) {
        if (!Array.isArray(val)) {
          return [];
        }

        return val.map(function(row) {
          return (row && typeof row === 'object' && !Array.isArray(row)) ? Object.assign({}, row) : {};
        });
      },

      itemValue: function(item, name) {
        return item && Object.prototype.hasOwnProperty.call(item, name) ? item[name] : '';
      },

      // entity 子行的值恒为 ID 数组（词表 v5）：空值给空数组，别给字符串
      entityValue: function(item, name) {
        const value = this.itemValue(item, name);
        return Array.isArray(value) ? value : [];
      },

      // 链接字段的值必须是对象（link-selector 的契约），空值给一个空链接
      linkValue: function(item, name) {
        const value = this.itemValue(item, name);
        return (value && typeof value === 'object') ? value : this.emptyLink;
      },

      // 新增一行：每个子字段给一个类型匹配的初值
      add: function() {
        if (this.atMax) {
          return;
        }

        const row = {};
        this.itemFields.forEach(field => {
          row[field.name] = this.emptyValue(field.type);
        });

        this.items.push(row);
        this.emit();
      },

      emptyValue: function(type) {
        switch (type) {
          case 'switch':
            return false;
          case 'number':
            return 0;
          case 'link':
            return { type: '', link: '', value: '', new_window: false };
          case 'entity':
            return []; // 站点数据引用：ID 数组（词表 v5）
          default:
            return '';
        }
      },

      setItem: function(index, name, value) {
        if (!this.items[index]) {
          return;
        }

        this.$set(this.items[index], name, value);
        this.emit();
      },

      remove: function(index) {
        this.items.splice(index, 1);
        this.emit();
      },

      move: function(index, delta) {
        const target = index + delta;
        if (target < 0 || target >= this.items.length) {
          return;
        }

        const moved = this.items.splice(index, 1)[0];
        this.items.splice(target, 0, moved);
        this.emit();
      },

      emit: function() {
        this.$emit('input', this.items.map(item => Object.assign({}, item)));
      }
    }
  });
</script>

<style scoped>
  .pb-list-field {
    width: 100%;
  }

  .pb-list-field__empty {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 10px;
    margin-bottom: 8px;
    background: #f4f4f5;
    border-radius: 4px;
    color: #909399;
    font-size: 12px;
  }

  .pb-list-field__refhint {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    padding: 8px 10px;
    margin-bottom: 8px;
    background: #ecf5ff;
    border-radius: 4px;
    color: #909399;
    font-size: 12px;
    line-height: 1.5;
  }

  .pb-list-field__item {
    padding: 10px;
    margin-bottom: 10px;
    border: 1px solid #dcdfe6;
    border-radius: 4px;
  }

  /* 参考行（未接管）：灰调 + 虚线边框，一眼区分「当前值」和「已编排」 */
  .pb-list-field__item--reference {
    border-style: dashed;
    background: #fafafa;
  }

  .pb-list-field__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
  }

  .pb-list-field__index {
    font-weight: 500;
    font-size: 13px;
    color: #606266;
  }

  .pb-list-field__ops {
    display: flex;
    gap: 4px;
  }

  /* 标签置顶、控件占满整行（360px 侧栏里资源列不再挤压输入框 / 多行文本） */
  .pb-list-field__row {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 4px;
    margin-bottom: 12px;
  }

  .pb-list-field__row:last-child {
    margin-bottom: 0;
  }

  .pb-list-field__label {
    flex: none;
    color: #606266;
    font-size: 12px;
    font-weight: 500;
    line-height: 1.5;
  }

  .pb-list-field__hint {
    display: flex;
    align-items: flex-start;
    gap: 5px;
    padding: 6px 8px;
    border-radius: 4px;
    background: #f4f6fa;
    color: #7b8794;
    font-size: 12px;
    line-height: 1.55;
  }

  .pb-list-field__hint i {
    margin-top: 2px;
    color: #a8b3c2;
  }

  .pb-list-field__control {
    width: 100%;
    min-width: 0;
  }
</style>
