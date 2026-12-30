<template id="single-image-selector">
  <div class="image-selector">
    <div class="image-preview" @click="openSelector">
      <img v-if="displayImage" :src="previewSrc(displayImage)" class="preview-img" :alt="lang.preview_image" v-on:error="onPreviewError(displayImage)">
      <img v-else-if="placeholderSrc" :src="placeholderSrc" class="preview-img preview-img--placeholder" :alt="lang.preview_image" v-on:error="onPreviewError(reference)">
      <div v-else class="placeholder">
        <i class="el-icon-picture"></i>
        <span>@{{ lang.click_select_image }}</span>
      </div>
    </div>
    
    <div class="image-controls">
      <el-button type="primary" size="mini" @click="openSelector">
        <i class="el-icon-picture"></i> @{{ lang.select_image }}
      </el-button>
      <el-button v-if="displayImage" type="danger" size="mini" @click="clearImage">
        <i class="el-icon-delete"></i> @{{ lang.clear }}
      </el-button>
    </div>
    
    <!-- 多语言图片选择 -->
    <div v-if="showLanguageTabs" class="language-tabs">
      <el-tabs v-model="activeLanguage" type="card" size="mini">
        <el-tab-pane v-for="lang in languages" :key="lang.code" :label="lang.name" :name="lang.code">
          <div class="lang-image-selector">
            <div class="image-preview" @click="openSelector(lang.code)">
              <img v-if="getLangImage(lang.code)" :src="previewSrc(getLangImage(lang.code))" class="preview-img" :alt="lang.preview_image" v-on:error="onPreviewError(getLangImage(lang.code))">
              <div v-else class="placeholder">
                <i class="el-icon-picture"></i>
                <span>@{{ lang.click_select_image }}</span>
              </div>
            </div>
            <div class="image-controls">
              <el-button type="primary" size="mini" @click="openSelector(lang.code)">
                <i class="el-icon-picture"></i> @{{ lang.select_image }}
              </el-button>
              <el-button v-if="getLangImage(lang.code)" type="danger" size="mini" @click="clearLangImage(lang.code)">
                <i class="el-icon-delete"></i> @{{ lang.clear }}
              </el-button>
            </div>
          </div>
        </el-tab-pane>
      </el-tabs>
    </div>
  </div>
</template>

<script>
Vue.component('single-image-selector', {
  template: '#single-image-selector',
  props: {
    value: {
      type: [String, Object],
      default: ''
    },
    multiLanguage: {
      type: Boolean,
      default: false
    },
    aspectRatio: {
      type: Number,
      default: null
    },
    targetWidth: {
      type: Number,
      default: null
    },
    targetHeight: {
      type: Number,
      default: null
    },
    // 当前生效的默认图（原生区块字段留空时预览用，半透明显示；不写入值）
    reference: {
      type: String,
      default: ''
    }
  },
  data() {
    return {
      activeLanguage: $locale || 'zh_cn',
      languages: $languages || [],
      showLanguageTabs: false,
      // 预览地址兜底标记：主题相对路径 images/... 先按主题静态资源解析，
      // 加载失败再回落到站点根 asset + 路径（兼容站点根 images/ 资源）
      previewFallbacks: {}
    }
  },
  computed: {
    placeholderSrc() {
      return (this.displayImage || !this.reference) ? '' : this.previewSrc(this.reference);
    },
    displayImage() {
      if (this.multiLanguage) {
        return this.getLangImage(this.activeLanguage);
      }
      
      if (typeof this.value === 'string') {
        return this.value;
      }
      
      if (typeof this.value === 'object' && this.value) {
        return this.value[this.activeLanguage] || Object.values(this.value)[0] || '';
      }
      
      return '';
    }
  },
  watch: {
    multiLanguage: {
      immediate: true,
      handler(val) {
        this.showLanguageTabs = val && this.languages.length > 1;
      }
    }
  },
  methods: {
    // 把存储值解析成浏览器可访问的预览 URL：
    // 绝对 URL / data / blob / 根相对路径原样返回；images/... 优先主题静态资源
    // （主题注册表默认值就是主题 public/images 下的相对路径），其余相对路径拼站点根。
    previewSrc(value) {
      if (!value || typeof value !== 'string') {
        return '';
      }

      const raw = value.trim();
      if (!raw) {
        return '';
      }
      if (/^(https?:)?\/\//i.test(raw) || /^(data|blob):/i.test(raw)) {
        return raw;
      }
      if (raw.charAt(0) === '/') {
        return raw;
      }

      const siteBase = (typeof asset !== 'undefined' && asset)
        ? asset
        : (window.location.origin + '/');

      if (raw.indexOf('images/') === 0) {
        if (this.previewFallbacks[raw]) {
          return siteBase + raw;
        }
        const themeBase = (typeof urls !== 'undefined' && urls.theme_asset_base)
          ? urls.theme_asset_base
          : '';
        return themeBase ? themeBase + raw : siteBase + raw;
      }

      return siteBase + raw;
    },

    onPreviewError(value) {
      if (!value || typeof value !== 'string' || this.previewFallbacks[value]) {
        return;
      }
      this.$set(this.previewFallbacks, value, true);
    },

    openSelector(langCode = null) {
      const targetLang = langCode || this.activeLanguage;
      
      // 使用InnoShop核心的文件管理器
      if (window.inno && window.inno.mediaIframe) {
        window.inno.mediaIframe((file) => {
          console.log("File selected:", file);
          
          // 修复URL
          let fileUrl = file.origin_url || file.url || file.path;
          if (fileUrl && !fileUrl.match(/^https?:\/\//)) {
            if (!fileUrl.startsWith("/")) {
              fileUrl = "/" + fileUrl;
            }
            fileUrl = window.location.origin + fileUrl;
          }
          
          this.setImage(fileUrl, targetLang);
        }, {
          type: 'image',
          multiple: false
        });
      } else {
        console.error('File manager not available');
        this.$message.error(lang.file_manager_unavailable);
      }
    },
    
    setImage(imagePath, langCode = null) {
      const targetLang = langCode || this.activeLanguage;
      
      if (this.multiLanguage) {
        // 多语言模式
        if (typeof this.value !== 'object') {
          this.$emit('input', {});
        }
        
        const newValue = { ...this.value };
        newValue[targetLang] = imagePath;
        this.$emit('input', newValue);
      } else {
        // 单语言模式
        this.$emit('input', imagePath);
      }
      
      this.$emit('change');
    },
    
    clearImage(langCode = null) {
      const targetLang = langCode || this.activeLanguage;
      
      if (this.multiLanguage) {
        const newValue = { ...this.value };
        delete newValue[targetLang];
        this.$emit('input', newValue);
      } else {
        this.$emit('input', '');
      }
      
      this.$emit('change');
    },
    
    getLangImage(langCode) {
      if (typeof this.value === 'object' && this.value) {
        return this.value[langCode] || '';
      }
      return '';
    },
    
    clearLangImage(langCode) {
      this.clearImage(langCode);
    }
  }
});
</script>

<style scoped>
.image-selector {
  width: 100%;
}

.image-preview {
  width: 100%;
  height: 120px;
  border: 2px dashed #d9d9d9;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s;
  margin-bottom: 10px;
}

.image-preview:hover {
  border-color: #409eff;
  background-color: #f0f9ff;
}

.preview-img {
  max-width: 100%;
  max-height: 100%;
  object-fit: cover;
  border-radius: 4px;
}

/* 原生区块留空时显示的默认图：半透明提示「当前生效图」，不算已选值 */
.preview-img--placeholder {
  opacity: 0.45;
}

.placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  color: #909399;
}

.placeholder i {
  font-size: 24px;
  margin-bottom: 5px;
}

.placeholder span {
  font-size: 12px;
}

.image-controls {
  display: flex;
  gap: 8px;
  margin-bottom: 10px;
}

.language-tabs {
  margin-top: 15px;
}

.lang-image-selector {
  padding: 10px 0;
}

.el-tabs--card .el-tabs__header .el-tabs__item {
  border: 1px solid #e4e7ed;
  border-bottom: none;
  border-radius: 4px 4px 0 0;
  margin-right: 5px;
}

.el-tabs--card .el-tabs__header .el-tabs__item.is-active {
  border-bottom-color: #fff;
  background-color: #fff;
}
</style>
