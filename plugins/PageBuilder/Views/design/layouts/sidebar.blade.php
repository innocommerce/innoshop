<div :class="['sidebar-edit-wrap', !design.sidebar ? 'v-hide' : '']" v-cloak v-loading="!design.ready">
  <div class="switch-design" :class="['hide-design', !design.sidebar ? 'v-hide' : '']" @click="design.sidebar = !design.sidebar">
    <i class="el-icon-arrow-left" v-if="design.sidebar"></i>
    <i class="el-icon-arrow-right" v-else></i>
  </div>

  <div class="design-head" v-if="design.editType != 'add'">
    <div class="module-nav">
      <div class="nav-left">
        <div class="current-module-info">
          <div class="module-icon">
            <template v-if="design.editType == 'layout'">
              <div v-if="isIcon(getCurrentLayoutIcon())" v-html="getCurrentLayoutIcon()"></div>
              <div class="img-icon" v-else><img :src="getCurrentLayoutIcon()" class="img-fluid"></div>
            </template>
            <template v-else>
              <div v-if="isIcon(getCurrentModuleIcon())" v-html="getCurrentModuleIcon()"></div>
              <div class="img-icon" v-else><img :src="getCurrentModuleIcon()" class="img-fluid"></div>
            </template>
          </div>
          <div class="module-name" v-if="design.editType == 'layout'">@{{ getCurrentLayoutTitle() }}</div>
          <div class="module-name" v-else>@{{ currentModuleTitle }}</div>
        </div>
      </div>
      <div class="nav-right">
        <span class="nav-item back-btn" @click="showAllModuleButtonClicked">
          <i class="el-icon-back"></i>
          @{{ lang.back }}
        </span>
      </div>
    </div>
  </div>

  <div class="module-edit" v-if="form.modules.length > 0 && design.editType == 'module' && form.modules[design.editingModuleIndex]">
    <component
      :is="editingModuleComponent"
      :key="design.editingModuleIndex"
      :module="form.modules[design.editingModuleIndex].content"
      :instance="schemaModuleInstance"
      :section="schemaModuleSection"
      @on-changed="moduleUpdated"
    ></component>
  </div>

  {{-- 编排实例编辑器：主题区块走通用字段编辑器，插入的插件模块复用模块编辑器；
       声明了 fields schema 的模块（成品区块 #31）也走通用编辑器，
       schema 由 schemaModuleSection 从模块库声明里取 --}}
  <div class="module-edit" v-if="form.orchestration && design.editType == 'layout' && currentLayoutInstance">
    <component
      :is="editingLayoutComponent"
      :key="'layout-' + design.editingLayoutIndex"
      :instance="currentLayoutInstance"
      :section="schemaModuleSection"
      :module="currentLayoutInstance.content"
      @on-changed="layoutInstanceUpdated"
    ></component>
  </div>

  <div class="modules-list" :class="{ 'with-design-head': design.editType != 'add' }">
    <div class="modules-header">
      <div class="modules-header-top">
        <div class="modules-title">
          <i class="el-icon-collection"></i> @{{ lang.module_library }}
        </div>
        
        <div class="modules-search">
          <el-input
            v-model="moduleSearch"
            placeholder="{{ __('PageBuilder::common.search_modules') }}"
            size="small"
            clearable
          ></el-input>
        </div>
      </div>
      
      <div class="modules-categories">
        <el-tag
          v-for="category in moduleCategories"
          :key="category.value"
          :type="selectedCategory === category.value ? 'primary' : 'info'"
          size="small"
          @click="selectedCategory = category.value"
          style="margin: 2px; cursor: pointer;"
        >
          @{{ category.label }}
        </el-tag>
      </div>
    </div>

    <div class="modules-content" v-show="design.editType == 'add'">
      <el-row id="module-list-wrap">
        {{-- 多 preset 区块展开后同 code 会有多条目：key 追加 preset_index，
             否则 keyed diff 撞车（生产版 Vue 不告警但过滤时可能错位补丁） --}}
        <el-col :span="12" v-for="(item, index) in libraryItems" :key="item.origin + '-' + item.code + (item.preset_index != null ? '-' + item.preset_index : '')" class="iframe-modules-sortable-ghost">
          <div @click="libraryItemClicked(item)" class="module-list" :data-code="item.code" :data-origin="item.origin" :data-preset-index="item.preset_index != null ? item.preset_index : ''">
            <div class="module-info">
              <div class="icon">
                <div v-if="isIcon(item.icon)" v-html="item.icon"></div>
                <div class="img-icon" v-else><img :src="item.icon" class="img-fluid"></div>
              </div>
              {{-- 主题区块条目的 title 是画板展开后的成品名（多 preset 时各自
                   不同），必须优先于 getModuleName 的区块标题，否则两条目同名 --}}
              <div class="name">@{{ item.title || getModuleName(item.code) || item.name }}</div>
            </div>
            {{-- 原生实例已被删除的主题区块：角标换成「点击恢复」提示 --}}
            <div class="module-origin-badge module-origin-badge--restore" v-if="item.origin === 'theme' && isNativeSectionMissing(item.code)">@{{ lang.theme_section_restore }}</div>
            <div class="module-origin-badge" v-else-if="item.origin === 'theme'">@{{ lang.theme_sections }}</div>
          </div>
        </el-col>
      </el-row>
    </div>

    <div v-if="libraryItems.length === 0 && (moduleSearch || selectedCategory !== 'all')" class="no-results">
      <i class="el-icon-search"></i>
      <p>@{{ lang.no_matching_modules }}</p>
    </div>
  </div>
</div>