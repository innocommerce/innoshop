{{-- 多语言字段：产品编辑同款交互（主语言单行 + 🌐 弹窗 + 复制/翻译到所有空语言）。
     主语言小国旗收在「多语言」按钮里（pb-locale-open-flag，16×12），不在主行单独
     占一列 —— 窄容器（列表子行）里输入框能宽出一截；加载失败时整图隐藏。
     注意：本文件的注释里不能出现指令字样（verbatim / php / error 这类 @ 词），
     也不要写注释闭合序列 —— 指令扫描发生在注释剥离之前，会把注释当成块结构
     摘走，注释永远剥不掉，残留文本还会被编译成指令（本文件已踩过这个坑）。 --}}
@verbatim
<template id="locale-field-template">
  <div class="pb-locale-field">
    <div class="pb-locale-main">
      <el-input
        v-if="type !== 'textarea'"
        :value="primaryValue"
        :placeholder="refText(panelLocale) || placeholder || label"
        size="small"
        @input="setPrimary($event)"
      ></el-input>
      <el-input
        v-else
        type="textarea"
        :rows="rows"
        :value="primaryValue"
        :placeholder="refText(panelLocale) || placeholder || label"
        @input="setPrimary($event)"
      ></el-input>
      <el-button size="mini" class="pb-locale-open" @click="dialogVisible = true">
        <img
          v-if="primaryLocale"
          class="pb-locale-open-flag"
          :src="'/' + primaryLocale.image"
          :alt="primaryLocale.name"
          @error="hideFlag"
        >{{ lang.locale_btn }}
      </el-button>
    </div>

    <el-dialog
      :title="(label || placeholder) + ' — ' + lang.all_languages"
      :visible.sync="dialogVisible"
      append-to-body
      custom-class="pb-locale-dialog"
      width="560px"
    >
      <div
        v-for="row in localeRows"
        :key="row.code"
        class="pb-locale-row"
        :class="row.rowClass"
      >
        <div class="pb-locale-row-head">
          <img :src="'/' + row.image" :alt="row.name" class="pb-locale-flag-img" @error="hideFlag">
          <span class="pb-locale-row-name">{{ row.name }}</span>
          <span v-if="row.isPanel" class="el-tag el-tag--primary el-tag--mini">{{ lang.panel_locale }}</span>
          <span v-else-if="row.isFront" class="el-tag el-tag--success el-tag--mini">{{ lang.front_locale }}</span>
          <el-button
            v-if="hasTranslator && !row.isPanel"
            class="pb-locale-row-translate"
            size="mini"
            :disabled="translating || !primaryValue.trim()"
            @click="translateRow(row)"
          >{{ lang.translate_row }}</el-button>
        </div>
        <el-input
          v-if="type !== 'textarea'"
          v-model="values[row.code]"
          size="small"
          :placeholder="refText(row.code) || placeholder || label"
          @input="emitValue"
        ></el-input>
        <el-input
          v-else
          type="textarea"
          :rows="Math.min(rows, 3)"
          v-model="values[row.code]"
          :placeholder="refText(row.code) || placeholder || label"
          @input="emitValue"
        ></el-input>
      </div>

      <template #footer>
        <el-button
          size="small"
          :disabled="translating || !primaryValue.trim()"
          @click="smartFill"
        >{{ hasTranslator ? lang.translate_empty : lang.copy_empty }}</el-button>
        <el-button size="small" type="primary" @click="dialogVisible = false">{{ lang.confirm }}</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script type="text/javascript">
  Vue.component('locale-field', {
    template: '#locale-field-template',
    props: {
      value: { type: [Object, String, Number], default: null },
      type: { type: String, default: 'text' },
      placeholder: { type: String, default: '' },
      // 原文案参考（{locale: text}）：字段为空时以灰色占位符显示当前实际生效
      // 的文案（后台主题设置当前值 > 主题 lang 默认），方便对照着改。
      reference: { type: Object, default: null },
      label: { type: String, default: '' },
      rows: { type: Number, default: 3 }
    },
    data: function() {
      return {
        values: {},
        dialogVisible: false,
        translating: false
      };
    },
    computed: {
      // app.blade.php 顶层 const lang 是全局词法绑定，不在 window 上
      lang() { return typeof lang !== 'undefined' ? lang : (window.lang || {}); },
      locales() { return (typeof $languages !== 'undefined' && Array.isArray($languages)) ? $languages : []; },
      hasTranslator() { return !!this.lang.has_translator; },
      translateUrl() { return this.lang.translate_url || ''; },
      panelLocale() {
        const want = typeof $locale !== 'undefined' ? $locale : '';
        const found = this.locales.find(l => l.code === want);
        return found ? found.code : (this.locales[0] ? this.locales[0].code : '');
      },
      frontLocale() { return this.lang.front_locale_code || ''; },
      primaryLocale() {
        return this.locales.find(l => l.code === this.panelLocale) || null;
      },
      primaryValue: {
        get() { return this.values[this.panelLocale] || ''; },
        set(val) { this.$set(this.values, this.panelLocale, val); }
      },
      // 面板语言置顶、前台默认次之，其余按原顺序
      // 注意：computed 名字不能叫 rows —— props 里已经有一个 rows（文本框行数），
      // 同名会让 props.rows 被 computed 顶掉，文本框高度就再也传不进去了。
      localeRows() {
        const panel = this.panelLocale;
        const front = this.frontLocale;
        const sorted = this.locales.slice().sort((a, b) => {
          const rank = (l) => (l.code === panel ? 0 : (l.code === front ? 1 : 2));
          return rank(a) - rank(b);
        });
        return sorted.map(l => ({
          code: l.code,
          name: l.name,
          image: l.image,
          isPanel: l.code === panel,
          isFront: l.code === front && l.code !== panel,
          rowClass: l.code === panel ? 'pb-locale-row--panel' : (l.code === front ? 'pb-locale-row--front' : '')
        }));
      },
      emptyTargets() {
        const panel = this.panelLocale;
        return this.localeRows
          .filter(r => r.code !== panel && !(this.values[r.code] || '').trim())
          .map(r => r.code);
      }
    },
    watch: {
      value: {
        immediate: true,
        handler(val) {
          const isMap = (val && typeof val === 'object' && !Array.isArray(val));
          const map = isMap ? val : {};
          // 兼容只有一种语言的旧数据：当时组件存的是纯字符串，不是 {locale: text}。
          // 直接把纯字符串落到面板语言上，迁移到本组件后不会看起来「文案丢了」。
          const plain = (!isMap && (typeof val === 'string' || typeof val === 'number')) ? String(val) : '';
          const next = {};
          this.locales.forEach(l => {
            const v = map[l.code];
            next[l.code] = (v !== undefined && v !== null) ? v : (l.code === this.panelLocale ? plain : '');
          });
          this.values = next;
        }
      }
    },
    methods: {
      // 指定语种的原文案参考；没有传 reference 或该语种无值时返回空串
      refText(code) {
        if (!this.reference || typeof this.reference !== 'object') return '';
        const text = this.reference[code];
        return typeof text === 'string' ? text : '';
      },
      setPrimary(val) {
        this.primaryValue = val;
        this.emitValue();
      },
      emitValue() {
        this.$emit('input', Object.assign({}, this.values));
      },
      hideFlag(event) {
        event.target.style.display = 'none';
      },
      // 逐条调用面板翻译接口（source → target），成功后写入并回报
      translateOne(targetCode) {
        const text = (this.values[this.panelLocale] || '').trim();
        if (!text || !this.translateUrl) {
          return Promise.resolve(false);
        }
        return axios.post(this.translateUrl, {
          source: this.panelLocale,
          target: targetCode,
          text: text
        }).then((res) => {
          const list = res.data && Array.isArray(res.data) ? res.data : [];
          const first = list.length ? (list[0].result || '') : '';
          this.$set(this.values, targetCode, first);
          return true;
        }).catch((e) => {
          const msg = (e.response && e.response.data && e.response.data.message) || e.message;
          this.$message.error(msg || this.lang.translate_error);
          return false;
        });
      },
      translateRow(row) {
        if (this.translating) return;
        this.translating = true;
        this.translateOne(row.code).finally(() => {
          this.translating = false;
          this.emitValue();
        });
      },
      // 左下角智能填充：有翻译 → 翻译所有空语言；没有 → 主语言复制到所有空语言
      smartFill() {
        const targets = this.emptyTargets;
        if (!targets.length) {
          this.$message.info(this.lang.no_empty_languages);
          return;
        }
        if (!this.hasTranslator) {
          const text = (this.values[this.panelLocale] || '').trim();
          targets.forEach((code) => { this.$set(this.values, code, text); });
          this.emitValue();
          this.$message.success(this.lang.copied_languages);
          return;
        }
        this.translating = true;
        const run = (i) => {
          if (i >= targets.length) {
            this.translating = false;
            this.emitValue();
            this.$message.success(this.lang.translated_languages);
            return;
          }
          this.translateOne(targets[i]).finally(() => run(i + 1));
        };
        run(0);
      }
    }
  });
</script>

<style scoped>
  .pb-locale-field {
    width: 100%;
  }

  .pb-locale-main {
    display: flex;
    align-items: stretch;
    gap: 6px;
  }

  .pb-locale-main .el-input {
    flex: 1;
  }

  .pb-locale-open {
    flex-shrink: 0;
    padding: 5px 8px; /* mini 按钮默认 7px 再收一档，给输入框让宽度 */
  }

  /* 主语言小国旗：收在「多语言」按钮里（16×12，比原主行独立列小一档） */
  .pb-locale-open-flag {
    width: 16px;
    height: 12px;
    object-fit: cover;
    margin-right: 4px;
    vertical-align: -1px;
  }

  .pb-locale-row {
    padding: 8px 10px;
    margin-bottom: 10px;
    border: 1px solid #dcdfe6;
    border-radius: 4px;
  }

  .pb-locale-row--panel {
    border-color: #409eff;
  }

  .pb-locale-row--front {
    border-color: #67c23a;
  }

  .pb-locale-row-head {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 6px;
  }

  .pb-locale-flag-img {
    width: 20px;
    height: 15px;
    object-fit: cover;
  }

  .pb-locale-row-name {
    font-weight: 500;
    font-size: 13px;
  }

  .pb-locale-row-translate {
    margin-left: auto;
  }
</style>
@endverbatim
