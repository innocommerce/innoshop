{{-- 通用字段编辑器：按主题注册表声明的字段渲染词表里的各种类型 --}}
<template id="layout-section-editor-template">
  <div class="layout-section-editor editor-container">
    <div class="editor-section" v-if="!fields.length">
      <div class="section-content">
        <div class="empty-content">
          <i class="el-icon-warning-outline"></i>
          <p>@{{ lang.no_editable_fields }}</p>
        </div>
      </div>
    </div>

    {{-- 原生主题区块：留空字段保持主题设置面板当前值，支持一键回落 --}}
    <div class="editor-section" v-if="isNative">
      <div class="theme-native-hint">@{{ lang.theme_fields_hint }}</div>
      <el-button size="mini" icon="el-icon-refresh-left" @click="resetToTheme">@{{ lang.reset_to_theme }}</el-button>
    </div>

    <div class="editor-section" v-for="field in fields" :key="field.name">
      <div class="section-title">
        <i class="el-icon-edit-outline"></i>
        @{{ field.label || field.name }}
      </div>
      <div class="section-content">
        <div class="setting-group">
          <div class="setting-label" v-if="field.description">
            <i class="el-icon-info"></i>
            <span>@{{ field.description }}</span>
          </div>

          <locale-field
            v-if="field.type === 'locale-text'"
            :value="fieldValue(field)"
            type="text"
            :placeholder="field.label || field.name"
            :reference="field.reference || null"
            @input="setField(field.name, $event)"
          ></locale-field>

          <locale-field
            v-else-if="field.type === 'locale-textarea'"
            :value="fieldValue(field)"
            type="textarea"
            :rows="3"
            :placeholder="field.label || field.name"
            :reference="field.reference || null"
            @input="setField(field.name, $event)"
          ></locale-field>

          <single-image-selector
            v-else-if="field.type === 'image'"
            :value="fieldValue(field)"
            :reference="field.reference || field.default || ''"
            @input="setField(field.name, $event)"
          ></single-image-selector>

          {{-- 纯文本（语言无关）：图标类名、slug 之类。用 locale-text 会让
               非中文站丢失图标（多语言字段按当前语言取值）。 --}}
          <el-input
            v-else-if="field.type === 'text'"
            :value="fieldValue(field)"
            :placeholder="field.label || field.name"
            @input="setField(field.name, $event)"
          ></el-input>

          {{-- 不传 is-custom-name：主题区块的链接文字由「按钮文字」字段管，
               link.text 对主题区块是死配置（partial 从不渲染它），显示出来只会让人困惑 --}}
          <link-selector
            v-else-if="field.type === 'link'"
            :value="fieldValue(field)"
            @input="setField(field.name, $event)"
          ></link-selector>

          <el-switch
            v-else-if="field.type === 'switch'"
            :value="!!fieldValue(field)"
            @change="setField(field.name, $event)"
          ></el-switch>

          <el-input-number
            v-else-if="field.type === 'number'"
            :value="fieldValue(field)"
            :min="0"
            @change="setField(field.name, $event)"
          ></el-input-number>

          {{-- 版式/风格开关（字段词表 v3）：选项由注册表 options 声明，
               清空 = 空值 = 前台逐字段回落主题设置面板 / lang --}}
          <el-select
            v-else-if="field.type === 'select'"
            :value="fieldValue(field)"
            :placeholder="field.label || field.name"
            clearable
            @change="setField(field.name, $event)"
          >
            <el-option
              v-for="option in field.options"
              :key="option.value"
              :label="option.label"
              :value="option.value"
            ></el-option>
          </el-select>

          {{-- 列表（字段词表 v2）：可增删、可排序的子行。
               reference = 当前生效行（面板 > lang）：原生区块未接管时显示它， --}}
          <list-field
            v-else-if="field.type === 'list'"
            :value="fieldValue(field)"
            :reference="field.reference || []"
            :item-fields="field.item_fields || []"
            :min="field.min || 0"
            :max="field.max || 0"
            @input="setField(field.name, $event)"
          ></list-field>

          {{-- 实体选择（字段词表 v4）：站点数据引用（产品/分类/品牌/文章/文章分类/单页）。
               存 ID 数组，前台渲染时解析器经 provider 转成真实实体数据。
               添加走官方实体选择弹窗（见 entity-picker-bridge 的隐藏 iframe 桥）。
               顶层字段与 list 子行共用 entity-field 组件（词表 v5）——
               UI 只此一份，编辑能力/交互流程全主题一致。 --}}
          <entity-field
            v-else-if="field.type === 'entity'"
            :value="fieldValue(field)"
            :entity-type="field.entity_type"
            :multiple="field.multiple !== false"
            @input="setField(field.name, $event)"
          ></entity-field>
        </div>
      </div>
    </div>
  </div>
</template>

<script type="text/javascript">
  Vue.component('layout-section-editor', {
    template: '#layout-section-editor-template',
    props: {
      instance: {
        type: Object,
        default: function() {
          return {};
        }
      },
      section: {
        type: Object,
        default: null
      }
    },
    data: function() {
      const section = this.section || {};
      const fields = Array.isArray(section.fields) ? section.fields : [];
      // 实例 content 必须是普通对象：PHP 空数组序列化成 []（Array），字符串键
      // 挂上去会在 JSON 往返中丢失，这里防御性归一。
      const rawContent = this.instance && this.instance.content;
      const baseContent = (rawContent && typeof rawContent === 'object' && !Array.isArray(rawContent))
        ? rawContent : {};
      const content = JSON.parse(JSON.stringify(baseContent));

      // 副本（设计器插入）：registry 默认值就是前台的回落文案，编辑器里也
      // 预填出来，否则字段看着是空的、实际却渲染着默认值。
      // 原生区块（id = sec_{code}）绝不预填 —— 留空 = 保持「主题设置」页的
      // 当前值，预填会把用户没碰过的字段也一并接管。
      const native = !!this.instance && !!this.instance.code
        && this.instance.id === 'sec_' + this.instance.code;
      if (!native) {
        fields.forEach(function(field) {
          const name = field.name;
          if (!name) return;
          if (content[name] === undefined || content[name] === null || content[name] === '') {
            if (field.default !== undefined && field.default !== null) {
              content[name] = JSON.parse(JSON.stringify(field.default));
            }
          }
        });
      }

      return {
        content: content,
        emptyLink: { type: '', link: '', value: '', new_window: false }
      };
    },
    computed: {
      fields() {
        return (this.section && Array.isArray(this.section.fields)) ? this.section.fields : [];
      },

      // 主题自带的原生区块（id 形如 sec_{code}）：内容逐字段回落主题设置面板。
      isNative() {
        return !!this.instance && !!this.instance.code
          && this.instance.id === 'sec_' + this.instance.code;
      }
    },
    watch: {
      content: {
        handler: function(val) {
          this.$emit('on-changed', JSON.parse(JSON.stringify(val)));
        },
        deep: true
      }
    },
    methods: {
      fieldValue(field) {
        const value = this.content[field.name];

        if (field.type === 'link') {
          return (value && typeof value === 'object') ? value : this.emptyLink;
        }

        // select：注册表里已经删掉的旧选项值归一成空（显示 placeholder），
        // 别把裸残值晾在下拉框里
        if (field.type === 'select') {
          const raw = (value === undefined || value === null) ? '' : String(value);
          const options = Array.isArray(field.options) ? field.options : [];
          return options.some(option => option && option.value === raw) ? raw : '';
        }

        // entity：值恒为 ID 数组（残值归一成空数组，组件才吃得住）
        if (field.type === 'entity') {
          return Array.isArray(value) ? value : [];
        }

        return value;
      },

      setField(name, value) {
        this.$set(this.content, name, value);
      },

      // 恢复主题默认：清空自定义内容 → 实例内容为空数组 → 前台逐字段回落
      // 主题设置面板的当前值（on-changed 空对象由父级存储并刷新画布预览）。
      resetToTheme() {
        this.$confirm(lang.confirm_reset_to_theme, lang.reset_to_theme, {
          type: 'warning'
        }).then(() => {
          this.content = {};
        }).catch(() => {});
      }
    }
  });
</script>

<style scoped>
.layout-section-editor .empty-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 20px 10px;
  color: #999;
  font-size: 13px;
  text-align: center;
}

.layout-section-editor .setting-label {
  display: flex;
  align-items: flex-start;
  gap: 5px;
  margin-bottom: 8px;
  padding: 6px 8px;
  border-radius: 4px;
  background: #f4f6fa;
  color: #7b8794;
  font-size: 12px;
  line-height: 1.55;
}

.layout-section-editor .setting-label i {
  margin-top: 2px;
  color: #a8b3c2;
}

.layout-section-editor .theme-native-hint {
  margin-bottom: 8px;
  padding: 8px 10px;
  background: #f4f4f5;
  border-radius: 4px;
  color: #909399;
  font-size: 12px;
  line-height: 1.6;
}
</style>
