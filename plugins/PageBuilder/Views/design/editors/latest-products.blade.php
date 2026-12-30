{{-- 最新商品编辑模块 --}}
<template id="module-editor-latest-products-template">
  <div class="editor-container">
    <div class="top-spacing"></div>
    
    {{-- 模块宽度设置 --}}
    <div class="editor-section">
      <div class="section-title">
        <i class="el-icon-monitor"></i>
        @{{ lang.module_width }}
      </div>
      <div class="section-content">
        <div class="segmented-buttons">
          <div 
            :class="['segmented-btn', { active: form.width === 'narrow' }]" 
            @click="form.width = 'narrow'"
          >
            <i class="el-icon-copy-document"></i>
            @{{ lang.narrow_screen }}
          </div>
          <div
            :class="['segmented-btn', { active: form.width === 'theme' }]"
            @click="form.width = 'theme'"
          >
            @{{ lang.theme_width }}
          </div>
          <div
            :class="['segmented-btn', { active: form.width === 'wide' }]"
            @click="form.width = 'wide'"
          >
            <i class="el-icon-copy-document"></i>
            @{{ lang.wide_screen }}
          </div>
          <div 
            :class="['segmented-btn', { active: form.width === 'full' }]" 
            @click="form.width = 'full'"
          >
            <i class="el-icon-full-screen"></i>
            @{{ lang.full_screen }}
          </div>
        </div>
      </div>
    </div>

    {{-- 模块标题设置 --}}
    <div class="editor-section">
      <div class="section-title">
        <i class="el-icon-edit"></i>
        @{{ lang.module_title }}
      </div>
      <div class="section-content">
        <locale-field v-model="form.title" @input="onChange" :placeholder="lang.enter_module_title" :label="lang.module_title"></locale-field>
      </div>
    </div>

    {{-- 显示设置 --}}
    <div class="editor-section">
      <div class="section-title">
        <i class="el-icon-setting"></i>
        @{{ lang.display_settings }}
      </div>
      <div class="section-content">
        {{-- 每行显示数量设置 --}}
        <div class="setting-group">
          <div class="setting-label">@{{ lang.items_per_row }}</div>
          <div class="segmented-buttons">
            <div 
              :class="['segmented-btn', { active: form.columns === 3 }]" 
              @click="form.columns = 3"
            >
              <i class="el-icon-grid"></i>
              @{{ lang.items_3 }}
            </div>
            <div 
              :class="['segmented-btn', { active: form.columns === 4 }]" 
              @click="form.columns = 4"
            >
              <i class="el-icon-grid"></i>
              @{{ lang.items_4 }}
            </div>
            <div 
              :class="['segmented-btn', { active: form.columns === 6 }]" 
              @click="form.columns = 6"
            >
              <i class="el-icon-grid"></i>
              @{{ lang.items_6 }}
            </div>
          </div>
        </div>

        {{-- 商品数量设置 --}}
        <div class="setting-group">
          <div class="setting-label">@{{ lang.product_quantity }}</div>
          <el-input 
            v-model="form.limit" 
            type="number" 
            size="small" 
            :placeholder="lang.enter_product_quantity"
            style="width: 100%;"
          ></el-input>
          <div class="setting-tip">
            <i class="el-icon-info"></i>
            @{{ lang.show_latest_products_count }}
          </div>
        </div>
      </div>
    </div>
    {{-- 悬停效果（批次 4）：复用效果层白名单档位，空串 = 无效果 --}}
    <div class="editor-section">
      <div class="section-title">
        <i class="el-icon-pointer"></i>
        @{{ lang.effect_hover }}
      </div>
      <div class="section-content">
        <div class="segmented-buttons">
          <div
            :class="['segmented-btn', { active: (form.hover || '') === '' }]"
            @click="setHover('')"
          >
            @{{ lang.hover_none }}
          </div>
          <div
            :class="['segmented-btn', { active: form.hover === 'lift' }]"
            @click="setHover('lift')"
          >
            @{{ lang.hover_lift }}
          </div>
          <div
            :class="['segmented-btn', { active: form.hover === 'zoom' }]"
            @click="setHover('zoom')"
          >
            @{{ lang.hover_zoom }}
          </div>
          <div
            :class="['segmented-btn', { active: form.hover === 'color' }]"
            @click="setHover('color')"
          >
            @{{ lang.hover_color }}
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

{{-- 最新商品编辑模块脚本 --}}
<script type="text/javascript">
  Vue.component('module-editor-latest-products', {
    template: '#module-editor-latest-products-template',
    props: ['module'],
    data: function() {
      return {
        debounceTimer: null,
        form: {
          title: {},
          limit: 8,
          columns: 4,
          width: 'wide'
        }
      }
    },

    watch: {
      form: {
        handler: function(val) {
          this.onChange();
        },
        deep: true
      }
    },

    created: function() {
      if (this.module) {
        this.form = JSON.parse(JSON.stringify(this.module));
      }

      if (!this.form.title) {
        this.$set(this.form, 'title', this.languagesFill(''));
      }

      if (!this.form.width) {
        this.$set(this.form, 'width', 'wide');
      }

      if (!this.form.columns) {
        this.$set(this.form, 'columns', 4);
      }

      if (!this.form.limit) {
        this.$set(this.form, 'limit', 8);
      }

      // 效果档位默认值（批次 4）：空串 = opt-in，存量模块零变化
      if (!this.form.hover) {
        this.$set(this.form, 'hover', '');
      }
      this.$emit('on-changed', this.form);
    },

    methods: {
    setHover(value) {
      this.$set(this.form, 'hover', value);
      this.onChange();
    },
      onChange() {
        // 清除之前的定时器
        if (this.debounceTimer) {
          clearTimeout(this.debounceTimer);
        }
        
        // 设置新的定时器
        this.debounceTimer = setTimeout(() => {
          this.$emit('on-changed', this.form);
        }, 300);
      },

      languagesFill(text) {
        const obj = {};
        $languages.forEach(e => {
          obj[e.code] = text;
        });
        return obj;
      }
    }
  });
</script> 