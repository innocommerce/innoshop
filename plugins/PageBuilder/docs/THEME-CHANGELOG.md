# THEME-CHANGELOG — 主题契约变更日志

> 本文件是 **PageBuilder 插件 → 主题开发侧** 的唯一变更订阅源。
>
> 插件侧改动「主题契约面」（清单见文末）的任何对外可见行为，必须在这里
> 追加条目；**没有对应条目的契约变更 = 这次变更不算完成**（规则出处：
> 插件项目 `CLAUDE.md`）。
>
> **主题侧消费方式**：
> - 一条命令入口：`/pb-theme-adapt <主题code> [L0|L1|L2]` 技能（推荐，
>   自动完成 读本文件 → 分级 → 适配 → 验收 → 登记）；
> - 手动走流程时：动手适配 / 开发主题前，先读本文件最近条目，确认要
>   跟上哪些变化；
> - 每个适配完的主题在 `setup/sections.php` 头注释记录适配完成日期，
>   与本文件比对即知缺口。
>
> **当前已适配主题**：lindenhouse（2026-12-09，v2.0.0 基线 + v2.0.1 字段词表跟进）、basennova（2026-12-10，v2.0.1 基线；已适配面：首页编排 + 单页构建器渲染 + 其它子页面回归，见 theme-adaptation.md §2.1 / §13.4）、skincare（2026-12-14，v2.0.1 基线；已适配面：首页编排（8 区块）+ 单页构建器渲染 + 其它子页面回归 + 插件结构类皮肤三件套；边界原则：后台数据驱动内容不重复建编辑入口）、perlee（2026-12-15，v2.0.1 基线；已适配面：首页编排（13 区块）+ 单页构建器渲染 + 其它子页面回归 + 插件结构类皮肤三件套（主题卡接管 `views/shared/product.blade.php` + 结构类皮肤 SCSS）+ 效果层接入（reveal / hover，13 区块注册效果字段）；2026-12-16 #17–#28 批次复查通过，零迁移；边界原则：幻灯片图/分类画廊/品牌故事文章/评论等后台数据驱动内容与主题 SVG 图标不建编辑入口；遗留 perlee_home_settings 全空行不视作接管）、wilba（2026-12-28，v2.0.1 基线；已适配面：首页编排（11 区块）+ **单页编排（5 个系统单页 about/service/oem/contact/certifications 共 22 区块，`setup/page-sections.php`）** + 单页构建器渲染 + 其它子页面回归 + 设计器画布 + 插件结构类皮肤三件套（主题卡接管 `views/shared/product.blade.php` + module-* 结构类皮肤 SCSS + `body.page-builder` header 占位/白底例外）；边界原则：幻灯片归核心主题设置不建重复编辑入口）、gearclick（2026-12-29，v2.0.1 基线；已适配面：首页编排（12 区块）+ **单页编排（12 个自定义模板页分区块 + 35 个 CMS 单页动态声明，共 47 页 / 107 个区块声明，`setup/page-sections.php`）** + 其它子页面回归 + 设计器画布 + 插件结构类皮肤三件套（主题卡 `views/shared/product.blade.php` + module-* 结构类皮肤 SCSS + JS 幂等/作用域化））
>
> **影响级别定义**：
> - 🔴 **破坏** —— 主题必须跟进，不跟进会出 bug / 空白 / 功能失效
> - 🟡 **新增** —— 主题可选跟进，跟进后获得新能力
> - 🟢 **契约无变化** —— 仅记录插件侧版本，主题无需动作
>
> **版本口径**：本日志只有两个真实版本 —— **v2.0.0**（主题编排基线，本日志起点）
> 与 **v2.0.1**（当前发布版）。v2.0.0 基线之后的全部条目都是 v2.0.1 的累积变更，
> 条目之间靠**日期 + 标题**区分，不再逐条递增版本号（`config.json` 版本由仓库
> 所有者维护，AI 不代改）。

---

## 条目结构（固定，不许改）

```markdown
## [YYYY-MM-DD] 插件 vX.Y.Z — 一句话标题
- 影响级别：🔴 / 🟡 / 🟢
- 插件侧改了什么：……
- 主题侧要做什么：具体到文件 / 文档章节……
- 相关章节：theme-adaptation.md §x
```

---

## [2026-12-28] 插件 v2.0.1 — 单页编排（按页注册表 `setup/page-sections.php` + 按页布局存储/端点 + 前台单页分流）

- 影响级别：🟡 新增（主题侧**零迁移**：未声明 `setup/page-sections.php` 的主题完全走原路径；
  未注册单页 slug 的 `pageExists` 为 false 不进入任何新分支；首页 `sections.php` 与 `theme_layouts.home` 不受影响）
- 插件侧改了什么：
  - `ThemeSectionRegistry` 新增 `loadForPage` / `pageExists`（直接 require 主题 `setup/page-sections.php`，
    与 `sections.php` 相互独立、按 slug 缓存）。
  - `ThemeLayoutStore` 新增 `pageInstances` / `storedPageInstances` / `savePage` / `isPageEmptied`
    （存于 `theme_layouts.pages.{slug}`，缺省返回该页默认原生实例列表 `sec_{code}`）。
  - `ThemeLayoutResolver` 新增 `pageItems` 与 `buildItem(..., ?string $pageSlug)`。
  - 新增前台/通用 helpers：`pb_page_sections` / `pb_page_layout` / `pb_page_layout_items` /
    `pb_page_layout_emptied` / `pb_page_has_sections`。
  - 设计器端点新增按页变体：`PUT /pbuilder/{page}/layout`、`POST /pbuilder/{page}/layout/preview`；
    设计器 Vue `layoutUpdateUrl` / `layoutPreviewUrl` 与 header 导入演示（仅 home）按页适配。
  - `Services/PageBuilderService` 编排判定支持按页；`FrontEffectsAssets` 支持按页 layout items 注册；
    `Controllers/Front/PageController` 在无构建器模块接管的单页且该 slug 有注册表时走主题驱动编排分支。
- 主题侧要做什么：想启用单页编排的主题按 §10.8 三步（建 `setup/page-sections.php` + 拆区块 partial +
  单页驱动三态改造）；首个落地样例 wilba（5 页 22 区块）。不启用则**什么都不用改**。
- 相关章节：theme-adaptation.md §10.8（单页编排）、§16.2（主题侧文件清单）

---

## [2026-12-29] 插件 v2.0.1 — 修复设计器拖拽预览片段丢失区块 push 的 header 资源（外部区块包裸排版）

- 影响级别：🟢 契约无变化（主题侧零动作；修复设计器局部预览行为）
- 插件侧改了什么：
  - `Controllers/Panel/PageBuilderController::previewLayoutInstance`（首页 `PUT/POST pbuilder/layout/preview`
    与单页 `pbuilder/{page}/layout/preview` 共用）在渲染 `layout-section` 片段时，用 render 回调在栈被清理前
    读取 `yieldPushContent('header')` 与 `yieldPushContent('footer')`，把区块视图 `@push` 到 header/footer 的 `<link>` / `<style>` / `<script>` 一并拼到返回片段末尾（覆盖如 CaseShow 轮播样式脚本）。
  - 根因：外部区块包（如 CaseShow `pb-case-list` / `pb-scenario-list`）靠 partial 内 `@include(assets)` +
    `@push('header')` 注入自身 CSS；设计器 `addLayoutInstance` 通过 AJAX 预览接口拿 HTML 片段直插 `.modules-box`，
    不经过布局 `@stack('header')` → 片段里只剩裸 HTML（如 `.cs-grid` 无网格样式，图片全宽纵向堆叠）。
    整页刷新后 `?design=1` 或前台渲染时 `@push` 正常，仅拖拽添加/局部预览瞬间裸排版。
- 主题侧要做什么：**无**。所有使用 `layout-section` 预览的主题与外部区块包统一受益（不认主题码）。
- 相关章节：theme-adaptation.md §10.7（成品区块包 / 外部区块包）

 + 列表子行排版优化 + 子字段说明提示

- 影响级别：🟡 新增（主题侧**零迁移**：存量注册表不声明 `description` 照常工作，前台渲染无任何变化；仅设计器侧栏 UI 与预览行为改善）
- 插件侧改了什么：
  - **图片字段预览解析修复**（`Views/design/scripts/app.blade.php` + `Views/design/components/single-image-selector.blade.php`）：
    新增全局 `urls.theme_asset_base`（`asset('static/themes/' . system_setting('theme', 'default')) . '/'`）；
    `single-image-selector` 的预览 `src` 经 `previewSrc()` 解析 —— 绝对 URL / `data:` / `blob:` / 根相对
    路径原样返回；`images/...` 先按**当前主题静态资源根**解析（主题注册表默认值就是主题 `public/images`
    下的相对路径，此前直接拼在 `<base href="/panel">` 下 → 请求 `/panel/images/...` 404 破图），加载失败
    回落站点根 `asset + 路径`；其余相对路径拼站点根。多语言图片 tab 同样走该解析。
  - **列表子行排版优化**（`Views/design/components/list-field.blade.php`）：`.pb-list-field__row` 由横向
    flex 改为纵向列 —— 子字段标签**置顶**、控件占满侧栏整行宽度（360px 侧栏下 `desc` 多行文本、
    `locale-field` 输入框不再被左侧 56px 标签列挤窄）；标签字色/字重微调（#606266 / 500）。
  - **子字段 `description` 渲染**（`Views/design/components/list-field.blade.php`）：`item_fields` 子字段
    声明了 `description` 时，在设计器该子字段控件上方渲染 info 提示块（`.pb-list-field__hint`，与顶层
    字段同款）；此前只有 `layout-section` 渲染顶层字段的 `description`，子字段的 `description` 虽已被
    `ThemeSectionRegistry::normalizeItemFields()` 抽取但界面不显示。
  - **顶层字段 `description` 样式升级**（`Views/design/editors/layout-section.blade.php`）：`.setting-label`
    由灰色小字改为带 info 图标的浅灰底提示块（`.layout-section-editor .setting-label`），与子字段提示块一致。
- 主题侧要做什么：**无**（存量适配主题 lindenhouse / basennova / skincare / perlee / wilba 零改动仍正常）。
  可选跟进：① 给图片字段（顶层或 `item_fields` 子字段）补 `description`，写明前台展示区尺寸 + 建议比例 /
  分辨率；② 注册表图片默认值可用主题相对路径 `images/...`（设计器预览现按主题静态资源根解析），
  前台仍需主题自己的取值器转绝对 URL（`theme_asset` / `wb_image_src` 等）。
- 相关章节：theme-adaptation.md §3.3（字段声明 `description` / 子字段说明）、§10.1（`image` 预览解析）、
  §16.2（组件清单）

---

## [2026-12-16] 插件 v2.0.1 — 模块视图对缺省可选键容错（缺键不再 500）（#15）

- 影响级别：🟢 无变化（主题侧零动作；键齐全时前台输出**逐字节不变**）
- 插件侧改了什么：
  - `Views/front/modules/image-text-list.blade.php`：`@if($content['autoplay'])`
    是硬取键（同文件其它键都是 `?? 默认`）→ 改为 `?? false`。存量内容 /
    手改 JSON 缺 `autoplay` 键时，原本抛 `Undefined array key "autoplay"`
    → Laravel 转 ErrorException → **前台 500**，现在照常渲染。
  - `Views/front/modules/video.blade.php`：同类硬取键一并兜底
    （`videoType` / `videoUrl` / `autoplay` / `loop` / `muted` / `controls` /
    `title` / `description`），缺键按 ModuleRepo 默认值处理（`controls` 默认
    `true`，其余 `false`）；标题 / 描述的多语言取值改为先取值再转字符串，
    数组型多语言值不再触发 `Array to string conversion`。
  - 验证：键齐全时两视图渲染输出与改前**逐字节相同**（改前 / 改后各渲染一次
    做 cmp 比对）；缺键时照常渲染（新增 `Tests/Unit/ModuleOptionalContentKeysTest.php`）。
- 主题侧要做什么：**无**。存量适配主题（lindenhouse / basennova / skincare /
  perlee）均无需改动 —— 这两个视图是插件自带的模块视图，主题不消费其内部取值。
- 相关章节：theme-adaptation.md §2 末（模块视图对缺省可选键的容错）
## [2026-12-16] 插件 v2.0.1 — 外部注册口区块与内置区块拉齐：效果档位自动继承 + 资产注入动态判定（#34）

- 影响级别：🟡 新增（主题侧无必须动作；含一处**契约修正**：外部声明的效果档位字段口径）
- 插件侧改了什么：
  - **效果档位字段自动继承**：`Support/SectionPack::fields()` 对外部注册口
    （`page_builder.section_pack`）的声明**自动追加** `reveal` / `hover` 两个效果档位
    字段，定义与内置区块**逐字段一致**（值域走效果目录白名单）—— 外部插件不必
    自己知道插件效果层的字段名与值域：
    - 声明**自带**同名字段 → 插件**不覆盖**（提供方说了算）；
    - 声明写 `'effects' => false` → 显式关闭（该标记只是声明级开关，不进注册
      声明、不进模块条目）。
    - ⚠️ **契约修正**：`#29` 时外部声明的字段是「原样返回、不追加效果档位」，
      本条起改为「自动追加」—— 已适配主题不受影响（外部注册口是插件间契约，
      存量主题没有外部声明）。
  - **资产注入判定动态化**：`FrontEffectsAssets::hasPackSection()` 不再查
    `ThemeEffectCatalog::SECTION_PACK`（内置 9 个的静态抄本），改查目录本身
    （`SectionPack::isPackCode()`：内置 code + 外部注册口一视同仁）→ 用了外部
    注册区块的页面同样注入插件侧 `sections.css/js`；未用区块包的页面仍是零字节。
    新增 `SectionPack::isPackCode()` 可传入已取回的外部声明，避免逐条 item 触发
    hook filter。
  - `Support/ThemeEffectCatalog::SECTION_PACK` 常量**保留且内容不变**（可能被主题侧
    引用），退化为「内置区块清单」的公开镜像。
- 主题侧要做什么：
  - **无必须动作**。外部注册口是**插件与插件之间**的契约；主题既不注册外部区块，
    也不参与效果档位字段的追加。
  - 存量适配主题核对：lindenhouse / basennova / skincare / perlee 四个主题
    **均无需改动**。
  - 提供成品区块的**外部插件**：什么都不用做即得 `reveal` / `hover` 效果档位字段；
    想要自己的字段定义就自带同名字段（不被覆盖），不想要就写 `'effects' => false`。
- 相关章节：theme-adaptation.md §10.7（成品区块包 · 外部注册口）、§16.1（文件索引）
## [2026-12-16] 插件 v2.0.1 — 多语言取值回落：非面板语种不再空白（空串不算值）（#33）

- 影响级别：🟡 新增（主题侧无必须动作；属**行为修正**，前台文案从空白变兜底）
- 插件侧改了什么：
  - `DesignService::getMultilingualValue()` 的回落链由 `??`（只跳过 null）改为
    **跳过空串**：当前语言 → 前台语言 → 任一有值语种；全部语种皆空 → 空串。
    此前空串直接命中回落链，成品区块（首页编排插件实例 + 单页模块）在**非面板语种**
    的前台文案是空白 —— 通用字段编辑器把未填写的语种存成空串，正是稳定触发条件。
  - 与主题区块路径对齐：`ThemeContentResolver::localized()` 本来就跳过空串，
    现在**两条路径同一套规则** —— 同一个区块，登记成主题区块与插成插件实例 / 单页模块
    的多语言表现一致（此前不一致）。
  - 新增 `DesignService::isFilledValue()`：只有标量且非空白才算「有值」；
    数组不参与回落（避免 `Array to string conversion`）。
- 主题侧要做什么：
  - **无必须动作**。取值在插件侧，主题 partial 继续直接用 `$content['xxx']`；
    主题自写的多语言回落逻辑可保留（不冲突），但已无必要。
  - 存量适配主题核对：lindenhouse / basennova / skincare / perlee 四个主题
    **均无需改动**（行为差异全在插件侧，主题不参与该取值链）。
- 相关章节：theme-adaptation.md §10（字段形态表 + 多语言取值回落规则）、§10.7（成品区块包）

## [2026-12-16] 插件 v2.0.1 — 成品区块上移通用模块库：任意页面拖入即用，主题零注册（#31）

- 影响级别：🟡 新增（主题侧无必须动作；四个已适配主题零注册、零迁移）
- 插件侧改了什么：
  - `Support/SectionPack::modules()`：区块包目录（内置 9 区块 + `page_builder.section_pack`
    外部注册的区块）统一供给 `ModuleRepo::getModules()`——成品区块与幻灯片 / 富文本
    同走插件通用模块库，首页编排画布 + 任意单页设计器都能拖入；默认 content 取
    第一个 preset（拖入即有内容），`view_path` 指向 `PageBuilder::front.sections.*`
    （视图单一来源，不复制一份到 modules）。
  - 设计器模块库按 code 去重（`PageBuilderService::dedupeModuleLibrary`）：主题用
    `pb_pack_section()` 注册了同 code → 该区块只在「主题区块」组出现（注册 = 覆写，
    改标题 / 图标 / 字段 / 预填）；未注册 → 在「模块」组出现。同一 code 不会两处重复。
  - 通用字段编辑器接管：模块声明带 `fields` schema 的模块（成品区块）在单页与编排
    实例编辑时都走 `layout-section-editor`（与主题区块同一套字段词表 UI）；存量 16 个
    模块继续各自的 bespoke 编辑器。
  - 视图解析：`ThemeLayoutStore::sanitizeViewPath` 白名单新增 `PageBuilder::front.sections.`
    前缀（仍拒绝外部/主题命名空间与路径穿越）；`ThemeLayoutResolver::resolvePluginInstance`
    与 `pb_module_view_path()` 对 view_path 缺失的 pack code 按 code 回落 sections 命名空间。
  - 模块渲染路径归一：`DesignService::handlePackSection` 按 `SectionPack::section($code)['fields']`
    声明归一 `locale-text` / `locale-textarea`（顶层 + list 的 `item_fields`），修复成品区块
    在单页 / 模块渲染路径上因 locale 数组残留导致的 `Array to string conversion` 500。
  - 资产注入：`FrontEffectsAssets::registerModuleItems()` 供单页构建器与老主题首页构建器
    渲染路径登记模块，`headHtml()` 合并后判定——页面含 pack 区块注入 `sections.css/js`，
    含合法效果值注入 `effects.css/js`，未用零字节。
- 主题侧要做什么：
  - **无必须动作**。`pb_pack_section()` 注册从「可用性闸门」降级为「覆写 / 定制手段」，
    不注册也能在模块组用到成品区块。
  - 存量适配主题核对：lindenhouse / basennova / skincare / perlee 四个主题**均未注册**
    任何 pack 区块 → 零迁移（perlee 上一批工作区里遗留的 `pb-origin-map` 注册行与
    「必须由主题注册」头注释从未提交，本批一并撤销，perlee 回到零注册、零残留）。
- 相关章节：theme-adaptation.md §10.7（成品区块包）、§16.1（文件索引）

## [2026-12-16] 插件 v2.0.1 — 区块包开放外部插件注册（`page_builder.section_pack`）

- 影响级别：🟡 新增
- 插件侧改了什么：
  - `Support/SectionPack` 新增**外部注册口**：其它插件可通过 hook filter
    `page_builder.section_pack` 注册成品区块（声明自持：`view` 用提供方插件
    自己的视图命名空间，`fields` / `presets` 由提供方给出，**不自动追加
    reveal / hover 效果档位**）。
  - `has()` / `view()` / `fields()` / `presets()` / `section()` 统一先查内置
    目录、再查外部注册；坏声明（无 code / 非数组 / 缺 view）跳过并记日志，
    画板不受影响；内置 code 不可被外部覆盖（重名声明忽略 + 日志）。
  - `pb_pack_section()` 对未知 code 现在真的返回空数组（对齐 helpers docblock
    既有承诺；此前会返回一份指向不存在视图的死声明）。
  - 外部区块不进 `ThemeEffectCatalog::SECTION_PACK` 资产注入镜像（资产由
    提供方插件自己的视图按需注入）。
    ⚠️ #34 起此口径已变：资产注入改查目录本身（`SectionPack::isPackCode()`），
    外部注册区块**同样**注入插件侧 `sections.css/js`；`SECTION_PACK` 常量保留
    为内置清单的公开镜像。
- 主题侧要做什么：
  - **无必须动作**。想用外部插件区块的（如 CaseShow 的 `pb-case-list`），
    注册表照常一行：`pb_pack_section('pb-case-list')`。
- 相关章节：theme-adaptation.md §10.7（成品区块包——「外部插件注册的成品区块」段）

## [2026-12-16] 插件 v2.0.1 — 幻灯片模块样式改内联输出（设计器预览不再丢样式，画布图片满宽）

- 影响级别：🟡 新增（输出形态变化；四个已适配主题均**覆写 slideshow 模块视图**，
  无需任何动作）
- 插件侧改了什么：
  - `Views/front/modules/slideshow.blade.php` 的 swiper 资源 + `<style>`
    从 `@push('header')` 改为**与模块 markup 共置内联输出**（其余 20+ 模块
    视图本就内联，slideshow 是唯一异类）。
  - 起因（#28）：设计器 AJAX 预览回填渲染 `front.partials.module-section`
    局部视图——没有 layout，推送式头部内容被**静默丢弃**，
    `.swiper-slide img { width:100% }` 缺失 → 画布图片回落自然宽度（实测
    一张 1078px 图与用户截图严丝合缝），预览看起来"不是全屏"；前台整页
    渲染走 layout 不受影响。
  - slideshow 轮播初始化改为 `window.Swiper` 就绪轮询守卫（AJAX 注入时
    DOMContentLoaded 已错过、bundle 仍在异步加载，两条路径都能初始化）；
    `brands` / `image-text-list` 初始化补 `readyState` 守卫（同病灶）。
  - 选择器与规则逐字节不变，只挪输出位置：整页渲染时样式从 `<head>` 挪到
    模块 markup 内联，页面级样式语义不变。
- 主题侧要做什么：
  - **无需动作**。主题若覆写过 slideshow 模块视图（现无任何已适配主题
    覆写）且用了推送式样式，需同样改内联；主题自有 CSS 对
    `.swiper-slide img` 的覆盖不受影响（选择器没变）。
  - 机械审计脚本（pb-theme-adapt `module-css-audit.php`）此前对 slideshow
    的 4 个「推送式假阳性」令牌不再产生，白名单可随之清理（不清理也不报错）。
- 相关章节：theme-adaptation.md 三件套机械审计（§结构类皮肤三件套）与 JS 面

## [2026-12-15] 插件 v2.0.1 — hover=color 有了真实默认色（不再是选了不变色的死选项）

- 影响级别：🟡 新增（主题可选跟进：覆盖成品牌色）
- 插件侧改了什么：
  - `Public/css/front/effects.css` 的 `:root` 新增 `--pb-hover-color: #1d1d1f`
    （中性深灰，与 wipe 遮罩回落色同源）。
  - 起因：`hover: color` 的规则是 `color: var(--pb-hover-color, currentColor)`，
    插件一直没给默认值 → 回落 `currentColor` → **颜色完全不变**；但编辑器与
    成品区块都把它当正常档位给管理员 —— 死选项。
  - 主题显式设置 `--pb-hover-color` 时仍以主题为准（插件默认值只是兜底）；
    不选 color 档位的页面输出逐字节不变（opt-in 红线不变）。
- 主题侧要做什么：
  - **可选跟进**：把 `--pb-hover-color` 覆盖成主题品牌强调色；不跟进则悬停
    变为中性深灰（现在有可见变化，不再是无反应）。
  - 已适配主题（lindenhouse / basennova / skincare / perlee）此前均未设置该
    令牌，无需改代码，按需补覆盖即可。
- 相关章节：theme-adaptation.md §10.6（效果档位 —— 主题可调令牌）

---

## [2026-12-15] 插件 v2.0.1 — 产地航线地图修订：移动端标签字号真正生效（媒体查询移到基础规则之后）

- 影响级别：🟡 新增（插件内部样式顺序修复，主题侧无需动作）
- 插件侧改了什么：
  - `Public/css/front/sections.css`：origin-map 的窄屏规则（`min-width: 720px` +
    标签 22px / 产地标签 24px）从文件前段的 `@media (max-width: 768px)` 块移到
    **基础规则之后**的独立媒体查询块。
  - 起因：基础字号（16px / 17px）写在文件后段，窄屏覆盖写在前段 —— 同权重
    规则靠源码顺序决胜负，**移动端放大字号一直是死代码**，窄屏标签只有 16px
    缩到看不清。修复未用 `!important`，纯顺序调整。
  - 桌面端（>768px）视觉不变；`min-width: 720px` 行为不变。
- 主题侧要做什么：
  - **无必须动作**。≤768px 窄屏下地图标签现在真的会放大可读。
- 相关章节：theme-adaptation.md §10.7（成品区块包 —— 产地航线地图）

---

## [2026-12-15] 插件 v2.0.1 — 画板成品插入修订：拖拽与点击插同一个成品，成品区块恢复带预填内容

- 影响级别：🟡 新增（设计器交互修复，主题侧无需动作）
- 插件侧改了什么：
  - **拖拽路径带 `preset_index`**：画板成品条目元素新增 `data-preset-index`，
    拖拽结束（`iframe-events.blade.php`）读出并传给 `addSectionButtonClicked()`。
    起因：此前拖拽不传下标，内容永远回落第一个成品 —— 拖「左右分栏」插进去
    的是「整幅」的内容；点击路径一直是对的，两条入口行为不一致。
  - **成品区块恢复带预填内容**：`restoreNativeSection()` 接受 `preset_index`，
    恢复被删掉的原生实例时，**成品区块**（`Support/SectionPack::CODES` 清单，
    经 `app.blade.php` 注入 `pbPackCodes`）写入该成品的预填 content。
    起因：成品区块没有主题设置面板可回落，此前恢复出来 `content: {}`
    前台渲染成空白。**普通主题区块**的恢复语义不变（空内容 = 回落主题面板）。
  - `libraryItemClicked()` 在原生缺失分支同样带上 `item.preset_index`。
- 主题侧要做什么：
  - **无必须动作**。主题声明的多成品区块（§10.4 `presets`）现在拖 / 点任一
    条目，插入内容一致。
- 相关章节：theme-adaptation.md §10.4（`preset` / `presets` 的用法 —— 拖拽与点击插入同一个成品）

---

## [2026-12-15] 插件 v2.0.1 — 效果档位下拉保留「无」选项（注册表不再丢弃空 value 的效果选项）

- 影响级别：🟡 新增（注册表归一化规则放开一处，主题侧无需动作）
- 插件侧改了什么：
  - `Support/ThemeSectionRegistry.php` 的 `normalizeOptions()` 增加
    `keepEmpty` 参数：**效果档位字段**（`reveal` / `hover` / `countup` /
    `parallax`，按字段名在效果目录白名单里判定，不认主题码）的**第一个**
    空 value 选项会被保留；其余空 value 选项照旧丢弃。
  - 字段级与列表行子字段级两个调用点都按同一规则处理。
  - 起因：插件成品区块在 `Support/SectionPack.php` 里声明了
    `['value' => '', 'label' => 无]` 首项（`pb-stats-band` 的 countup 声明
    `on` / `off`），但注册表把空 value 选项全丢了 —— 设计器下拉里**永远看不到
    「无」**，管理员只能靠 el-select 的清空按钮把值置空。文档 §10.6 的示例
    同样声明了这个选项，一直与实现对不上。
- 主题侧要做什么：
  - **无必须动作**。若主题已按 §10.6 声明了空 value 的「无」选项，现在它在
    设计器下拉里**可见且可保存**（存回 `''`，前台等价于不挂效果）。
  - 其它 select 字段的既有契约不变（空 value 选项仍被丢弃）。
- 相关章节：theme-adaptation.md §10.6（效果档位 —— 「无」选项会被保留）

---

## [2026-12-15] 插件 v2.0.1 — 进场揭示修订：超高目标不再永久隐藏（永不交集兜底）

- 影响级别：🟡 新增（进场判定加兜底，主题侧无需动作）
- 插件侧改了什么：
  - `effects.js` 的进场观察器：阈值从单一 `0.15` 改为
    `[0, 0.0005, 0.001, 0.005, 0.01, 0.05, 0.1, 0.15]`，放行条件改为
    **实际可见高度**达标：`min(15% 目标高度, 120px)`。
  - 起因：15% 是**面积**比例 —— 目标高于约 6.7 倍视口高时，可见比例永远达不到
    0.15，`opacity:0` 的初始隐藏就永远不解除，**整块内容彻底消失**。
  - 正常高度的区块时序**不变**（0.15 档位仍在，可见高度达标点与旧规则等价）；
    同组错峰（+120ms）保留。
- 主题侧要做什么：
  - **无必须动作**。
- 相关章节：theme-adaptation.md §10.6（效果档位）

---

## [2026-12-15] 插件 v2.0.1 — 悬停档位修订：档位挂在 <a> 上时链接自动块级（lift / zoom 在堆叠布局下也生效）

- 影响级别：🟡 新增（效果层补一条块级化规则，主题侧无需动作）
- 插件侧改了什么：
  - `effects.css` 新增规则：`a[data-pb-hover="lift"], a[data-pb-hover="zoom"] { display: block; }`
    （落在 `@media (hover: hover)` 内）。
  - 起因：档位挂在 `<a>` 上时，inline 盒的 `transform` 不生效（`lift` 看不到
    上浮）、`overflow:hidden` 也不裁剪（`zoom` 的图溢出压到相邻图片）。旧版
    `single-image` 模块的钩子正挂在 `<a>` 上，而唯一的块级化规则住在
    `single-image-responsive.css` —— 那份样式**只在 layout=columns 时加载**，
    于是堆叠布局（默认）下悬停毫无反应。
  - 效果资产随档位注入（`FrontEffectsAssets`），所以「声明了档位」与「拿到块级
    化规则」总是同时成立；未声明档位的页面不多加载任何字节（opt-in 红线不变）。
- 主题侧要做什么：
  - **无必须动作**。若主题把 `lift` / `zoom` 挂在 `<a>` 上，现在档位真的会生效
    （链接会变成块级 —— 视觉上原本 inline 的链接会占满一行，请自查）。
- 相关章节：theme-adaptation.md §10.6（效果档位 —— 工程红线）

---

## [2026-12-15] 插件 v2.0.1 — 产地航线地图修订：跨日界线的航线走短路径（不再横穿欧亚）

- 影响级别：🟡 新增（航线方向修正，主题侧无需动作）
- 插件侧改了什么：
  - 新增 `Support/GeoRoute`（航线几何唯一权威）：经度差归一到 (-180, 180]
    （短路径），跨日界线的航线按补角方向绕图。
  - `pb-origin-map` 视图改用 `GeoRoute::arc()`，绕出画布的那一段由一份平移
    ±1440 的**副本组**（`.pb-map-arcs-wrap`）在图另一侧接续 —— 航线在图内连续。
  - 起因：宁波 → 洛杉矶的经度差是 -239.8°（超过半个地球），原实现直接按差值
    连线，航线从宁波横扫中亚 / 俄罗斯 / 欧洲落到洛杉矶（与真实海运线相反）。
  - 不跨日界线的航线**端点与弧形逐位不变**（宁波 → 鹿特丹 / 悉尼 / 迪拜）。
- 主题侧要做什么：
  - **无必须动作**。地图配色与令牌不变。
- 相关章节：theme-adaptation.md §10.7（成品区块包 —— 产地航线地图补充说明）、§16.1（文件索引）

---

## [2026-12-15] 插件 v2.0.1 — 链接字段修订：成品区块按钮 / 徽章链接恢复可用 + 主题侧取值器

- 影响级别：🟡 新增（新增插件侧链接取值器 `pb_content_link()`；成品区块链接恢复可用，主题侧无需动作）
- 插件侧改了什么：
  - **新增插件侧链接取值器** `pb_content_link($link, $fallback = '')`（实现
    `Support/ThemeLinkResolver`）：link 字段值 → `['url' => 地址, 'new_window' => bool]`。
    设计器的 link-selector 产出的链接对象是 `{type, value, new_window, text?}`，
    **URL 存在 `value` 里**（`link` 键恒为空串，那是插件**模块**管线解析后的形态，
    section 管线不解析）。
  - 实体型链接（产品 / 分类 / 单页 / 品牌）由核心 `Link` 服务解析（插件不拼 URL）；
    解析不出（实体下架 / 非法 type）回落 `$fallback`，不抛异常、不输出空 href。
  - **成品区块修复**：`pb-cta-band` 的按钮此前读 `$link['link']`（恒空）→ **CTA
    按钮永远 `href="#"`**；`pb-trust-badges` 同理 → **配了链接也渲染成 `<div>`**。
    两处都改走 `pb_content_link()`，并支持 `new_window`（`target="_blank" rel="noopener"`）。
- 主题侧要做什么：
  - **无必须动作**。
  - 主题自写的 section 区块若取 `link` 字段：**不要直接读 `$content['xxx']['link']`**
    （恒空）—— 改用 `pb_content_link($content['xxx'] ?? null)`。
- 相关章节：theme-adaptation.md §10.7（成品区块包 —— 「链接字段取值」段）、§16.1（文件索引）

---

## [2026-12-15] 插件 v2.0.1 — 数字滚动修订：只改写文本节点，元素内子标记不再被抹平

- 影响级别：🟡 新增（数字元素的子标记保留，主题侧无需动作）
- 插件侧改了什么：
  - 数字滚动引擎（`Public/js/front/effects.js`）改为**只改写元素内的文本节点**
    （`createTreeWalker` 找带数字的文本节点 → 写 `node.nodeValue`），
    动画收尾写回原始文本（终值 + 原始空白）。
  - 起因：引擎原来用 `el.textContent = …` 写入 —— 这会**删掉元素内的全部子节点**
    （`<span data-pb-countup>1,200 <b>USD</b></span>` 的单位标记动画第一帧就没了，
    收尾写回纯文本也救不回来）。
  - mask 逐词包词的清空改用 `replaceChildren()`（等价、且与「不写 textContent」
    的工程红线一致）。
  - 元素内没有带数字的文本节点时不动内容（不报错、不清空）。
- 主题侧要做什么：
  - **无必须动作**。数字元素照旧挂 `data-pb-countup`；单位 / 标签子标记现在
    会被完整保留。
- 相关章节：theme-adaptation.md §10.6（效果档位）

---

## [2026-12-15] 插件 v2.0.1 — 效果层修订：countup 改为元素级钩子（不再由容器属性承载）

- 影响级别：🔴 破坏（容器上不再输出 `data-pb-countup`；主题若依赖它做数字滚动，必须把钩子挂到数字元素上）
- 插件侧改了什么：
  - 效果目录拆成**容器级**（`reveal` / `hover` / `parallax`）与**元素级**
    （`countup`）两类（`ThemeEffectCatalog::CONTAINER_FIELDS` /
    `ELEMENT_FIELDS`）。
  - `pb_effect_attrs()`（= `ThemeEffectCatalog::attributes()`）**只输出容器级
    钩子** —— 内容里声明 `countup` 不再产生 `data-pb-countup` 属性。
  - 起因：容器上带 `data-pb-countup` 时，数字引擎会把容器当数字元素处理，
    `textContent` 写入时**抹平整块容器的子节点**（成品区块 `pb-stats-band`
    整条统计带塌成一行裸数字）。
  - 资产注入判定改用 `ThemeEffectCatalog::allAttributes()`（含元素级）——
    只声明 `countup` 的页面**仍会注入** `effects.css` / `effects.js`
    （引擎必须就位），opt-in 红线不变。
- 主题侧要做什么：
  - **迁移步骤**：若你的区块声明了 `countup` 字段，请把钩子从容器挪到数字元素：
    ```blade
    {{-- 旧（容器上挂 → 引擎会抹平容器子节点）--}}
    <section {!! pb_effect_attrs($content) !!}>
      <span>1200</span>
    </section>

    {{-- 新（数字元素自己挂钩子，HTML 先写终值保 SEO）--}}
    <section {!! pb_effect_attrs($content) !!}>
      <span data-pb-countup>1200</span>
    </section>
    ```
  - 不接 `countup` 的主题：**无需动作**（已适配的 lindenhouse / basennova /
    skincare / perlee 均未接 `countup`，perlee 明确声明不接）。
  - 只想让数字静态显示的：声明字段但不挂元素钩子即可。
- 相关章节：theme-adaptation.md §10.6（效果档位 —— 「容器级 vs 元素级」段）

---

## [2026-12-15] 插件 v2.0.1 — 成品区块：pb-origin-map 产地航线地图（047 移植）

- 影响级别：🟡 新增
- 插件侧改了什么：
  - **新成品区块 `pb-origin-map`**（视图 + 样式 + 成品预填齐备）：
    点阵世界地图 + 产地到市场的航线弧线（描线生长 + 原点脉冲）。
  - **城市词表归插件侧**（`Support/GeoCities`，约 60 个港口 / 产业带 / 市场
    城市）：注册表字段是 `select`（起运地 / 目的地），**管理员不查经纬度**；
    词表是插件自有契约，所有主题一致。
  - **地图资产随插件发布**：`Public/images/front/world-dots.svg`（约 35KB，
    由 Natural Earth 110m 陆地轮廓栅格化成圆点阵，公开领域）。坐标系
    1440×720，与 `GeoCities::project()` 严格一致；页面里以 CSS 遮罩渲染，
    颜色随主题 `currentColor`。重建：`node tools/build-dot-map.mjs`。
  - **动画分工**：描线与脉冲走 CSS，JS 只做进场检测（滚入视口 40% 加
    `.is-in`，只播一次）；`prefers-reduced-motion` 下航线完整显示、脉冲关闭。
  - 窄屏：地图保持 720px 最小宽度 + 容器横向滚动，标签放大（不让标签缩到看不清）。
  - 区块包清单由 8 个扩到 9 个（新增 `pb-origin-map`）。
- 主题侧要做什么：
  - **无必须动作**。要用的主题注册 `pb_pack_section('pb-origin-map')` 即可
    （字段与成品预填由插件侧目录带上）。
  - 想换弧线颜色 / 强调色：设 `--pb-pack-accent`（弧线与端点同色）。
  - 想换地图配色：地图点阵取 `currentColor`（跟随主题文字色），改主题正文字色即可。
- 相关章节：theme-adaptation.md §10.7（成品区块包）、§10.6（效果档位）

---

## [2026-12-15] 插件 v2.0.1 — 成品区块包 v2：插件侧目录 + 一行注册 + 三个新区块

- 影响级别：🟡 新增
- 插件侧改了什么：
  - **成品区块包 v2**：区块包的字段语义与成品预填从「每个主题手抄」收回
    插件侧目录 `Support/SectionPack`（清单 `SectionPack::CODES`）。主题注册表
    里一行即可注册，字段声明与 presets 不用抄：
    ```php
    'sections' => [
        pb_pack_section('pb-trust-badges'),
        pb_pack_section('pb-testimonials'),
    ],
    ```
    `pb_pack_section($code, $overrides = [])` 支持覆盖 `title` / `fields` /
    `presets`（只覆盖要改的键，其余走插件目录）。
  - **三个新区块**（视图 + 样式 + 成品预填齐备）：
    - `pb-trust-badges` 信任徽章条（图标圆底 + 标题 + 说明，整条可配链接）
    - `pb-testimonials` 客户之声引语卡栅格（引语大字 + 头像 + 署名）
    - `pb-cta-band` 询盘转化横幅（标题 + 副标题 + 按钮，可配背景图与遮罩）
  - **全部区块自带 `reveal` / `hover` 效果档位字段**（值域走效果目录白名单），
    注册即得动效能力；v1 区块视图同步接上 `pb_effect_attrs($content)`。
  - 资产注入镜像 `ThemeEffectCatalog::SECTION_PACK` 由 5 个扩到 8 个
    （与 `SectionPack::CODES` 同源，测试锁定两边一致）。
  - 新增主题可调令牌：`--pb-pack-card-bg`（卡片底色）、`--pb-pack-btn-fg`
    （CTA 按钮文字色）；沿用 `--pb-pack-accent` / `--pb-pack-bg` / `--pb-pack-fg`。
  - 新增插件侧语言文件 `Lang/{en,zh-cn}/sections.php`（区块名 / 字段标签 /
    档位选项 / 成品预填标题）。
- 主题侧要做什么：
  - **无必须动作**。v1 手写声明的主题继续有效，字段与预填语义不变。
  - 想省掉手抄字段的：把注册表里的区块声明换成 `pb_pack_section('<code>')`
    （等价声明，改完即可删掉整段 fields / presets）。
  - 想用新区块的：注册 `pb-trust-badges` / `pb-testimonials` / `pb-cta-band`
    即可（插件侧已带 presets，插入即有内容可改）。
- 相关章节：theme-adaptation.md §10.7（成品区块包）、§10.6（效果档位）

---

## [2026-12-15] 插件 v2.0.1 — 旧版 image-text-list 悬停统一定档（内建 / 无 / lift / zoom）

- 影响级别：🟢 无变化（存量内容 hover 为空 = 内建悬停，视觉逐像素一致；内建悬停
  的边框色由硬编码 `#667eea` 改为 `var(--pb-pack-accent, #667eea)`——默认值不变，
  主题可覆盖）
- 插件侧改了什么：
  - `image-text-list` 的悬停并入效果层档位体系（#15）：
    - `''`（默认，存量）→ **内建悬停**：上浮 2px + 投影 + 强调色边框 + 图片 scale 1.05
    - `none` → 无悬停
    - `lift` / `zoom` → 效果层档位（经 `pb-cards` 卡片网格模式，与产品模块一致），
      此时内建悬停 CSS 不输出，避免双套效果叠加
  - 内建悬停的颜色令牌化：`#667eea` → `var(--pb-pack-accent, #667eea)`
    （对齐「颜色经 CSS 变量继承主题令牌」红线）
  - 效果层 `zoom` 档位在卡片网格模式下补 `overflow:hidden`（图片推镜不溢出圆角）
  - 编辑器新增「悬停效果」段位（内建/无/上浮/放大），语言键两处同步
    （`Lang/{en,zh-cn}/editor.php` + `app.blade.php` lang 对象，新增 `hover_builtin`）
- 主题侧要做什么：无必须动作。要覆盖该模块的悬停色，设 `--pb-pack-accent` 即可
  （不设则与改造前完全一致）。
- 相关章节：theme-adaptation.md §10.6（效果档位）、§12（旧版模式）

---

## [2026-12-15] 插件 v2.0.1 — 修复：@php 块内 Blade 注释致单页 500 + 模块重复 DOM id

- 影响级别：🟢 无变化（bug 修复，主题侧无感知）
- 插件侧改了什么：
  - **`Views/front/page.blade.php` 500 修复**：`@php` 块内的 `{{-- }}` 注释
    换成 `//`。根因：Blade 编译顺序里 `@php` 块整体直过在前、注释剥离在后，
    `@php` 块内的 Blade 注释编译后残留字面量 → PHP 解析错误 → 任何带模块
    数据的单页 500（批次 4 引入，全主题、全部单页渲染路径中招）。
  - **重复 DOM id 修复**：`front/modules/image-text-list.blade.php` 与
    `video.blade.php` 内层根 div 删掉 `id="module-N"`。该 id 归外层包装
    （home/page 的 section、编辑器预览的 module-section partial）所有——
    与「内容容器 id 归布局」铁律同源。主题 CSS/JS 的 `#module-N` 选择器
    仍命中外层 section，行为不变。
  - 新增 `Tests/Unit/FrontViewMarkupTest` 三条守卫：@php 块内禁 Blade 注释
    （全视图目录扫描）、模块内层禁输出 module id、外层包装必须保留 id。
- 主题侧要做什么：无动作。
- 相关章节：theme-adaptation.md §6（渲染契约）、§12（旧版模式）

---

## [2026-12-15] 插件 v2.0.1 — 效果档位：全主题共享的效果层（reveal / hover / countup / parallax）

- 影响级别：🟡 新增（可选跟进；opt-in 契约——**不声明效果字段的主题，前台一个多余字节都不加**，注册表归一化与渲染输出与效果层引入前完全一致，存量主题零动作）
- 插件侧改了什么：
  - **效果层资产**：新增 `Public/css/front/effects.css` + `Public/js/front/effects.js`
    （vanilla 零依赖）。工程红线已在实现里兑现：装饰只动 transform/opacity、
    进场初始隐藏挂在 JS 标记类 `.pb-fx` 下（无 JS 内容一个不少）、hover 只在
    `(hover: hover)` 生效、`prefers-reduced-motion` 全量降级、颜色经 CSS 变量
    继承主题令牌（`--pb-reveal-distance` / `--pb-reveal-duration` /
    `--pb-hover-color` / `--pb-wipe-color`）。
  - **效果目录**（`Support/ThemeEffectCatalog`，插件侧唯一权威）：约定字段名
    `reveal`（up/down/left/right/zoom/fade + 批次 2 的 mask 逐词遮罩上推、
    wipe 遮罩扫描擦除）、`hover`（lift/zoom/color 悬停浮起 / 图片推镜 / 文字
    变色）、`countup`（on，数字滚动：HTML 先写终值，进视口 30% 后 0→终值，
    只播一次）、`parallax`（fixed，固定背景视差：≤1024px 与 reduced-motion
    显式回退 scroll）。**复用 select 字段类型，词表不变**；值校验走白名单，
    脏值到不了前台。
  - **helper**：`pb_effect_attrs(array $content): string`——把声明的效果值转成
    ` data-pb-reveal="up" data-pb-hover="lift"` 属性串，空 / 脏值返回空串。
  - **资产注入**：插件经 `listen_blade_insert('front.layout.app.head.bottom')`
    挂监听（该 hook 点为核心主题骨架自带，四个适配主题 layout 均有），只有
    当前页面存在合法效果值（或设计模式 `?design=1`）才输出 link+script 标签
    （`Support/FrontEffectsAssets`）。主题零 enqueue 负担。
  - **设计模式可重入**：effects.js 监听 `pb:section-updated`（契约六），幂等
    初始化（`window.PBEffects.init(root)` + dataset 守卫），局部刷新后新内容照常进场。
  - **成品区块包**（批次 3）：插件发布 5 个通用成品区块——`pb-logo-marquee`
    （logo 墙跑马灯）、`pb-stats-band`（统计数字带，countup 内建）、
    `pb-timeline`（交替时间轴）、`pb-compare-slider`（前后对比拖拽滑块）、
    `pb-expanding-panels`（横向手风琴）。视图在 `Views/front/sections/`，样式
    与交互在 `Public/css|js/front/sections.*`（页面含区块包才注入，独立于
    effects 资产判定）。主题在注册表声明 `view =>
    'PageBuilder::front.sections.<code>'` + **`presets` 成品预填**（必须——
    pack 区块没有主题面板回落，空内容渲染空），设计器画板成品区插入即用。
    走现有编排管线零改动（ThemeLayoutResolver / ContentResolver 未动），
    字段声明归主题定制、值语义归插件，无任何主题码特判。
  - **旧版模式模块效果档位**（批次 4）：legacy 设计器的 4 个产品模块
    （latest / custom / category / brand-products）与 single-image 增加
    `hover` 档位（'' / lift / zoom / color），single-image 另有 `layout`
    档位（'' 堆叠现状 / columns 栅格，样式在 `css/front/single-image-responsive.css`，
    页面含 columns 模块才注入）。产品模块经共享 partial
    `front/partials/product-list` 发射：网格容器带 **`pb-cards` 修饰类** +
    hover 钩子，效果落到直接子卡片（悬停一格只浮一格，与主题
    `shared.product` 内部标记解耦）；effects.css 元素级规则用
    `:not(.pb-cards)` 守卫——**不带 pb-cards 的存量 partial 行为不变**。
    legacy 首页/单页（`front/home|page.blade.php`）按模块内容 opt-in 注入
    effects 资产（与编排模式同一套 `FrontEffectsAssets` 判定，无效果值
    不注入）。编辑器语言键在 `Lang/{en,zh-cn}/editor.php` 与设计器
    `app.blade.php` lang 对象两处同步。
- 主题侧要做什么：无必须动作。要用新能力时三步（详见 §10.6）：① 注册表里加
  效果字段的 select 字段（options 值取效果目录白名单）；② section 根元素回显
  `{!! pb_effect_attrs($content) !!}`；③ hover / countup 类钩子按需挂在对应
  元素（卡片包装层 / 数字元素）；钩子挂网格容器时加 `pb-cards` 修饰类可把
  效果切到卡片级（§10.6）。`hover: color` 记得设 `--pb-hover-color`，
  `wipe` 记得设 `--pb-wipe-color`，否则相应效果无变化；`wipe` 与 `hover: lift`
  不要声明在同一元素（wipe 的 overflow:hidden 会裁掉 lift 的外溢投影）；
  `parallax` 的背景图由主题自己设在元素上。
- 相关章节：theme-adaptation.md §10.6（效果档位全节：目录表 / 三步接入 / 工程红线 / 自检）、§10.7（成品区块包：可用区块表 / 接入三步 / 硬性规则 / 自检）、§10.1（select 字段）、§6（契约六，效果 JS 的可重入依据）
- 存量适配主题核对：lindenhouse / basennova / skincare / perlee 均未声明效果
  字段 → 归一化与前台输出与效果层引入前逐字节一致，**无需改动**（2026-12-15 逐主题确认）。

---

## [2026-12-10] 插件 v2.0.1 — 字段词表 v5：`entity` 进 `list` 子行（每行各自挑站点数据）

- 影响级别：🟡 新增（可选跟进；存量主题零动作，现有 registry / 编排数据完全兼容）
- 插件侧改了什么：
  - **词表 v5：`entity` 可作 `list` 的子字段**——`item_fields` 里给一条
    `['name' => 'product', 'type' => 'entity', 'entity_type' => 'product']`
    即可。子字段与顶层 `entity` 字段**同一套语义**：`entity_type` 必填（6 类
    白名单，不在白名单 → **丢这一个子字段**，其余子字段与所有行照常）、
    `multiple` 缺省 `true`、`default` 强制置 null。存储同样是 **ID 数组**。
  - **partial 拿到的形态不变**：行里该键是**已解析的行数组**
    `[{id, name, image, url, code}, …]`——与顶层 `entity` 字段一模一样，
    主题取值代码不用分两套；未选 / 实体全部失效 → `[]`（空 = 回落信号）。
  - **N+1 收口**：解析整张列表时，**所有行、同一 `entity_type`** 的 ID 聚合成
    **一次** provider 查询（12 行 1 次，不是 12 次）；不同 `entity_type` 各一次。
  - **编辑体验一致**：entity 的迷你列表 + 官方 `panel-entity-picker-dialog`
    弹窗抽成**公共组件** `Views/design/components/entity-field.blade.php`，
    顶层字段与 list 子行**共用同一个组件**（UI 只此一份，编辑能力 / 交互流程
    全主题一致）；每行各自持有回显缓存，**行间不串**；桥接未加载时按钮禁用并
    提示，不白屏。
  - **老主题零影响**：不声明 `entity` 子字段的主题，注册表归一化与解析输出与
    与 `entity` 进 `list` 子行之前完全一致（存量主题当前均未声明 `entity` 子字段）。
- 主题侧要做什么：无必须动作。要用新能力时：`item_fields` 里加一条
  `type => 'entity'` 子字段（给 `entity_type`），partial 里按顶层 `entity`
  字段同样的写法取行数组即可（行内取值零分支）。行数上限仍由 `list` 自身的
  `min` / `max` 管（entity 子字段不做 min/max）
- 相关章节：theme-adaptation.md §3.3（`type` / `item_fields` / `entity_type` /
  `multiple`）、§4.2（`$content` 形态表 + list 行内 entity 说明）、§10.1
  （子字段类型表 + entity 语义块 + v5 小节）、§10.3（矩阵行）

---

## [2026-12-10] 插件 v2.0.1 — 字段词表 v4 `entity`：站点数据引用（官方选择弹窗）

- 影响级别：🟡 新增（可选跟进；存量主题零动作，现有 registry / 编排数据完全兼容）
- 插件侧改了什么：
  - **词表 v4：`entity` 字段**——主题在字段声明里给 `entity_type`（必填，
    `product` / `category` / `brand` / `article` / `article_category` / `page`
    六类白名单，白名单外整条字段丢弃 + 日志）和 `multiple`（缺省 true 多选，
    false 单选即替换）。**编排 content 只存 ID 数组**；`default` 一律被插件
    强制置 null（ID 是站点数据，主题不许预填默认 ID）。
  - **插件代解析站点数据**（`Support/ThemeEntityProvider.php`，可插拔 `fake()`
    供测试）：partial 拿到的不再是 ID，而是已按当前语言解析的行数组
    `[{id, name, image, url, code}, …]`——name 翻译缺失回落任意非空语种、image
    原图地址、url 前台链接、code 仅 product 有值（SPU 优先）。**被删除的实体
    自动剔除**；未选 / 实体全部失效 → `[]`（空数组 = 回落主题默认的信号，与
    select 空值回落同语义）。`entity` 不做 list 子字段、无 min/max。
  - **编辑器交互**：迷你列表（缩略图 / 名称 / 上移 / 下移 / 删除）+「选择」
    按钮，弹**官方 `panel-entity-picker-dialog`**。设计器（Vue 2）与弹窗
    （Vue 3 + ElementPlus）通过**一次性隐藏 iframe + postMessage** 桥接
    （`Views/design/scripts/entity-picker-bridge.blade.php` +
    `Views/design/entity-picker.blade.php`），主题侧无感知；桥接未加载时按钮
    禁用并提示，不白屏。新增 panel 路由 `pbuilder.entity.names`（回显端点）与
    `pbuilder.entity.picker`（弹窗承载页，admin 守卫）。
  - **设计器两处修复（同批浏览器实测抓出）**：① `filteredModules` 把 computed
    `libraryItems` 当函数调的存量 TypeError（死代码，一访问即抛）；② entity
    缓存桶普通赋值不触发 Vue 2 重渲染——名称/图片回显会永远卡在 `#id` 占位
    （已改 `$set`，附回归测试）。
- 主题侧要做什么：无必须动作。要用新能力时：字段声明加
  `'type' => 'entity', 'entity_type' => 'product', 'multiple' => true`；
  partial 拿行数组直接渲染（名称 / 图片 / 链接都是现成的），空数组时按主题
  默认展示（partial 自己回落）。ID 不要出现在 partial 逻辑里——解析由插件负责
- 相关章节：theme-adaptation.md §3.3（`entity_type` / `multiple` / `default`
  强制 null）、§4.2（`$content` 形态表）、§10.1（entity 语义块）、§10.3（矩阵行）

---

## [2026-12-10] 插件 v2.0.1 — 字段词表 v3 `select` + 注册表多 `presets`（成品式插入）

- 影响级别：🟡 新增（可选跟进；存量主题零动作，现有 registry / 编排数据完全兼容）
- 插件侧改了什么：
  - **词表 v3：`select` 字段**——主题在字段声明里给 `options`（每条
    `{value, label, label_key?}`；`value` 为空的条目被丢弃，label 缺省取 value），
    设计器渲染可清空的下拉（清空 = 空值 = 前台逐字段回落主题设置面板 / lang）。
    顶层字段与 list 子行都可用。解析规则（`ThemeContentResolver::toSelect`）：
    值在 options 里 → 原样保留；**不在 → `''`**——主题改版删掉旧选项时残值优雅
    退化，不会把死值漏给 partial；误存多语言 map 同样 → `''`（select 不是多语言
    字段）。没有 options 的 select 整条丢弃 + 日志（与 list 无可用子字段同款）。
  - **注册表多 `presets`**——区块可选声明 `presets: [{title, title_key?, content}]`，
    画板把一个区块展开成多个**成品条目**（Shopify 式插入即成品：条目标题取
    preset.title，空则回落区块标题；搜索按条目标题匹配；点击插入对应 content）。
    没声明 `presets` → 单数 `preset`（早期形态）兜底成一个匿名条目，
    行为与今天完全一致；归一化输出保证 ≥1 条；`preset` 键保留 = 第一条 content
    （老读取方零感知）。非法条目丢弃 + 日志。
  - 版本号：`config.json` 的版本由**仓库所有者**维护（当前 v2.0.1），AI 不代改；
    本日志按日期记录条目，版本号统一对齐到发布版本。
- 主题侧要做什么：无必须动作。要用新能力时：
  - `select`：字段声明加 `'type' => 'select', 'options' => [['value' => 'full', 'label' => '全屏'], ...]`；
    partial 拿值分支排版，字段为空 / 值失效时按主题默认渲染（partial 自己回落）。
    运营改了没效果的字段不要声明（§3.5 规则 6 同样适用于 select）
  - `presets`：区块声明 `presets` 数组，每个成品带 `title`（建议经主题 trans 按当前
    语言取）与完整预填 `content`（含 list 行的预排）；多 preset 时 title 必须可区分，
    否则画板出现同名条目
- 相关章节：theme-adaptation.md §10（词表 v3 表格、select/presets 声明格式）

---

## [2026-12-10] 插件 v2.0.1 — 设计器修复：空画布拖入首个模块静默丢失 + Delete 键误删

- 影响级别：🟢 契约无变化（纯设计器 JS bugfix，主题无需动作）
- 插件侧改了什么：
  - **空画布拖入首个模块静默丢失（basennova 用户实报）**：单页 / 编排画布为空时，
    模块库拖拽 onEnd 在「暂无模块数据」占位（`.pb-modules-empty`）还占着 0 号位时
    按画布 children 算下标（= 1），而 `addModuleButtonClicked` 的 `.then` 是
    **先摘占位再按这个下标插 DOM** —— `children().eq(1).before(res)` 落在空集上
    **静默失败**（预览 200、画布始终无模块），`form.modules.splice(1)` 之后
    `editingModuleIndex = 1` 越界，侧栏属性面板渲染模板表达式
    `form.modules[1].content` 抛
    `TypeError: Cannot read properties of undefined (reading 'content')`，
    整棵 Vue 渲染树挂掉、编辑器失去响应。
    修复（`Views/design/scripts/vue-app.blade.php`）：`addModuleButtonClicked` 与
    `addLayoutInstance` 的 `.then` 把传入下标统一夹到 `[0, 数组.length]`，
    越界（含空画布首拖）一律按**追加**处理；DOM 插入、数组 splice、
    `editingModuleIndex` 三者共用同一个夹过的下标。
    附带同因修复：`restoreNativeSection` 恢复原生区块此前传 `layout.length`
    （「追加」语义）却走 else 分支 `eq(length)` 空集 no-op —— 画布不出现、
    数据却进了布局；夹下标后自动落入追加分支。
  - **Delete 键误删第一个模块**：`deleteCurrentModule` 先把 `editingModuleIndex`
    置 0 再 `splice(editingModuleIndex, 1)`，无论选中哪个都删第 0 个。
    修复：先存下标再重置。
  - **防御**：`Views/design/layouts/sidebar.blade.php` 模块属性面板 v-if 追加
    `&& form.modules[design.editingModuleIndex]`，下标越界时不再让模板表达式
    炸掉整棵渲染树（退化为不显示面板而不是编辑器瘫痪）。
- 主题侧要做什么：无。设计器 JS 是插件侧共享代码，lindenhouse / basennova 自动受益；
  适配文档 §14 故障排查表已补一行该症状（旧版遇到可先点库条目添加一个再拖第二个绕过）。
- 相关章节：theme-adaptation.md §14（故障排查表新增行）

---

## [2026-12-10] 插件 v2.0.1 — 内容容器 id 归布局所有（铁律 12）+ 规范 module code 的内容归一化补齐

- 影响级别：🔴 破坏（视图 markup 契约变化，主题侧要确认布局容器 id）
- 插件侧改了什么：
  - **构建器页不再输出 `id="appContent"`**：`Views/front/home.blade.php` 与
    `Views/front/page.blade.php` 的内容容器由
    `<div class="m-0 p-0" id="appContent">` 改为
    `<div class="m-0 p-0 pb-app-content">`。
    原因：核心 layout 与几乎所有主题的 layout **本来就有一个**
    `id="appContent"` 的容器，插件再输出一个 = 同页面两个同 id 节点
    （HTML 非法；`$('#appContent')` 命中两个节点，主题 JS 量高度 / 滚动
    定位全乱）。改后：**id 归布局，插件只用自己的 class 定位**。
  - **规范 module code 的内容归一化补齐**：`DesignService::getModuleHandlerMap()`
    此前只认**旧模块名**（image401 / image402 / rich_text / brand / tab_product …），
    而模块库 `ModuleRepo` 的**规范 code** 有 16 个（slideshow / custom-products /
    category-products / latest-products / rich-text / single-image / four-image /
    four-image-plus / left-image-right-text / brands / brand-products / card-slider /
    multi-row-images / image-text-list / article / video）。规范 code 落在 map 之外
    = 那个模块的图片**不过 `image_origin()`**（`src` 拿到相对路径 → 前台裂图）、
    商品数据**不刷新**（价格 / 图片陈旧）。
    本批把 16 个规范 code 全部交代清楚：15 个接上 handler，`rich-text` 显式
    豁免（视图直接渲染 `content`，多语言归一化已在
    `normalizeMultilingualFields()` 完成）。
    - `left-image-right-text` → 顶层单图 `image` 走插件的新解析规则；
    - `video` → 封面图 `coverImage` 同上；
    - `card-slider` → 每个 screen 的商品按 id 回库刷新
      （`ProductRepo::getListByProductIDs()` + `ProductSimple`），保持存储顺序，
      刷新失败保留原数据（宁可显示旧数据，也不要整页 500）；
    - 其余规范 code 接上已有 handler（`handleSlideShow` / `handleProducts` / …）。
    **旧模块名一个没删**（存量数据继续走老映射）。
  - **模块图的解析规则**（新增两个 handler 用）：**站点能解析就解析成绝对 URL，
    解析不出就保留原值**。空图保持空（视图据此走「无图」分支）。
    与核心 `image_origin()` 的唯一区别：后者解析不出本地文件时会**兜底成占位图**，
    原始路径就此丢失 —— 主题自有资源（`themes/{code}/public/…`）就再也认不出来，
    前台只剩一张灰图。插件不替别人编假值，保留原值才能让主题的
    `service.design.module.content` 过滤器（或前端）接着解析。
  - **文档补齐**（本次事故的直接成因是「适配面」这个维度整个缺失）：
    新增铁律 12（容器 id 归布局）、§2.1 适配面三分类、
    第 11 / 12 章 Step 10（全页面适配面盘点）、§13.4 全页面矩阵验收清单；
    §12.0 分级表补「L0 也要过 §13.4 矩阵」。
- 主题侧要做什么：
  1. **确认布局里有 `id="appContent"`**：
     有 → **什么都不做**（插件不再输出第二个，页面从「两个同 id 节点」变成
     「恰好一个」，属修复）；没有 → **补一个**（构建器页需要这个锚点），
     或确认主题完全不用它。
  2. **不要为「两个 `#appContent`」写兼容补丁** —— 那是插件 v2.0.0 基线版的 bug，
     升级即消失；主题侧加抑制逻辑反而让 `#appContent` 的 CSS 作用域错位。
  3. **模块图**：上传图 / `media://` / `storage/` / `static/` 这类站点自己能解析的，
     当前插件已经解析成绝对 URL，主题侧**不用管**；
     但**主题自有资源**（`themes/{code}/public/…`）插件认不出来（它不认
     `theme_asset`）→ 插件会**保留原值**，主题侧要用
     `service.design.module.content` 过滤器补成绝对 URL
     （写法见 theme-adaptation.md §13.4 备注）。这段过滤器同时也是插件
     v2.0.0 基线版时期的补丁。
  4. **按 §13.4 的全页面矩阵逐行验一遍**：不只首页，单页 + 其它子页面都要过。
- 存量适配主题核对：
  - **lindenhouse**：`views/layouts/app.blade.php` 已有 `id="appContent"`
    → **无需改动**；
  - **basennova**：布局用**条件输出** `id="appContent"`（兼容插件 v2.0.0 基线版的抑制逻辑），
    当前版本下照常输出唯一锚点 → P1 **无需改动**；本次顺带把
    `service.design.module.content` 过滤器**泛化成 code→字段映射**
    （`left-image-right-text`→`image`、`video`→`coverImage`），
    并在 `setup/sections.php` 头注释补记第三个适配面。
- 相关章节：theme-adaptation.md 铁律 12 / §2.1 / 第 11 章 Step 10 /
  第 12 章 Step 10 / §13.4

---

## [2026-12-09] 插件 v2.0.1 — 设计器排版收紧：多语言国旗收进按钮、属性面板加宽（无主题侧动作）

- 影响级别：🟢 契约无变化（仅记录版本；主题无需任何跟进）
- 插件侧改了什么：
  - **`locale-field` 主行布局**：主语言国旗（原主行独立一列 20×15）收进
    「多语言」按钮（16×12 小图，加载失败自动隐藏）；按钮 `size="mini"` +
    内边距收窄。窄容器（`list` 子行）里输入框能宽出一截，长文案不再被裁
    得只剩两三个字；
  - **属性面板加宽** 320px → 360px，`list` 子行 label 列 90px → 56px；
  - 设计器内部排版调整，不涉及任何数据 / 接口 / 字段词表变化。
- 主题侧要做什么：**什么都不做**。
- 顺带固化一条主题侧自检（theme-adaptation.md §3.5 规则 6 / §10.1）：
  **声明的字段 / 子字段必须被 partial 真实消费** —— 图标由主题固定渲染的
  不要声明成可编辑子字段。参考实现：lindenhouse trust 收掉 icon 栏
  （图标改由 partial 循环池渲染），同批已更新其面板表单。
- 相关章节：theme-adaptation.md §3.5 / §10.1

---

## [2026-12-09] 插件 v2.0.1 — `list` 字段新增 `reference`：原生区块显示「当前生效值」参考行

- 影响级别：🟡 新增
- 插件侧改了什么：
  - **`list` 字段注册表新增可选键 `reference`**：行数组，语义是「这个列表
    当前生效的行」（主题设置面板当前值 > 主题 lang 默认）。注册表解析对
    所有字段类型透传该键，不新增校验；
  - **`list-field` 组件新增 `reference` prop**：页面编辑器 content 为空且
    reference 非空时，**显示 reference 行**（虚线灰底样式 + 顶部提示条，
    语言键 `list_field_reference_hint`），不再是空态；一旦用户改动任何
    一行（编辑 / 加行 / 删行 / 移动），**emit 整个列表** = 接管，灰调与
    提示条消失；「恢复主题默认」清空 content 后回到参考行；
  - 通用字段编辑器 `list` 分支给 list-field 透传 `field.reference`；
  - 语言键新增 1 个：`list_field_reference_hint`（中英）。
  - **语义演化（对照「字段词表 v2」条目的「注意语义」）**：原生区块的列表从
    「一律不预填、显示空态」变为「**声明了 `reference` 的显示参考行**，
    没声明的保持空态」。参考行只存在于显示层 —— content 仍为空 = 前台
    继续跟随主题设置面板；只有用户真正改动才把整表写进 content。
- 主题侧要做什么：
  - **什么都不做也继续跑**：没声明 `reference` 的 `list` 字段行为与
    与引入 `reference` 之前完全一致（空态 + 「添加一条」）；
  - **建议跟进**（原生区块里有数组内容、想让运营逐条改的主题）：`list`
    字段声明 `reference`，取值与 `default` 同形（行数组，多语言子字段
    zip 成 `{locale: text}`），来源 = 主题设置面板当前值（非空时）否则
    lang 默认。参考实现：lindenhouse 的
    `lh_registry_list_reference($key, $itemFields)`；
  - **向运营交代交互语义**：改任意一条 = 接管整个列表（此后不再跟随
    「主题设置」页）；「恢复主题默认」= 清空自定义回落面板当前值。
- 存量适配主题核对：
  - **lindenhouse**（已适配）已跟进 —— trust 区块 `items` 声明
    `reference = lh_registry_list_reference('trust', $trustItemFields)`，
    原生 trust 在页面编辑器里显示 4 条参考行，可逐条改；
  - **basennova**（适配进行中）：若其数组型区块走同样的「运营逐条改」
    路线，在 `setup/sections.php` 里同样声明 `reference` 即可，不声明
    也不影响验收。
- 相关章节：theme-adaptation.md §3.3 / §8.5 / §10.1

---

## [2026-12-09] 插件 v2.0.1 — 字段词表 v2：新增 `text` / `list`（数组型内容能在设计器里编辑了）

- 影响级别：🟡 新增
- 插件侧改了什么：
  - **字段词表白名单从 6 种扩到 8 种**：新增 `text`（语言无关的纯字符串）与
    `list`（可增删、可排序的子行列表）。v1 的六种
    （`locale-text` / `locale-textarea` / `image` / `link` / `switch` / `number`）
    语义完全不变；
  - **`ThemeSectionRegistry`**：`list` 字段多三个键 —— `item_fields`（每一行的子字段
    声明）、`min` / `max`（行数上下限，`0` = 不限）。子字段类型非法 → **跳过该子字段
    并记 warning**；一个可用子字段都没有的 `list` → **整条字段丢弃**（不会给出一个
    空白编辑器）。`list` 里不能再套 `list`；
  - **`ThemeContentResolver`**：新增 `text` / `list` 两个转型分支。`text` 保持纯字符串
    （误存成多语言 map 时按当前语言取值，不再抛「数组转字符串」）；`list` 的每一行
    **按自己的子字段类型**规范化（多语言子字段取当前语言的纯字符串）；
  - **设计器**：新增 `list-field` 组件（加一行 / 删一行 / 上下移动，子字段按类型分别用
    单行输入、多语言输入、图片选择器、链接选择器、开关、数字控件）；通用字段编辑器
    增加 `text` / `list` 两个分支；
  - 语言键新增 6 个（`list_field_add` / `list_field_item` / `list_field_empty` /
    `list_field_remove` / `list_field_move_up` / `list_field_move_down`），中英各一份。
- 主题侧要做什么：
  - **什么都不做也继续跑**：v1 的六种类型继续有效，老主题行为不变；
  - **建议跟进**（有数组型内容的主题）：把「多条图标 + 文字」这类区块从
    `fields => []`（不可编辑，内容全在主题设置面板）改成 `list` 字段 —— 运营就能
    在页面编辑器里直接增删排序，不用去后台改 JSON；
  - 改造清单：
    1. 注册表里声明 `type => 'list'` + `item_fields`（子字段类型见 §10.1，**不能是
       `list`**）+ 可选 `min` / `max`；
    2. `list` 的 `default` 是**行数组**（`[['icon' => …, 'label' => …], …]`），
       不是 `{locale: text}` map —— 主题 lang 里的数组可以取来当默认，但行里的
       **多语言子字段要逐语种 zip 成 `{locale: text}`**（单语种纯字符串也能跑，
       副本所有语种渲染同一份文案；且别用只返回字符串的 trans 包装去取数组）；
       参考实现：lindenhouse 的 `lh_registry_list_default($key, $itemFields)`；
    3. partial 侧用列表取值器走**三段式回落**：编排列表 → 主题设置面板列表 → 主题
       lang 列表（§8.5）。列表整体有或没有，不能逐字段回落；
    4. 列表里的多语言子字段，输出前过 `lh_pick()` —— 直接 `{{ $row['label'] }}`
       遇到数组会抛「数组转字符串」（面板存的是 `{locale: text}`）；
  - **注意语义**：原生区块（`id = sec_{code}`）的列表在设计器里**不预填**（留空 =
    主题设置面板说了算）；副本才预填注册表默认；
  - 存量适配主题核对：**lindenhouse** 已跟进 —— trust 区块从不可编辑改成 `list` 字段
    （子字段 `icon` = `text`，`label` = `locale-text`），partial 改成三段式回落。
- 相关章节：theme-adaptation.md §3.3 / §4.4 / §8.5 / §10.1 / §10.3

---

## [2026-12-09] 插件 v2.0.1 — 主题区块「内容位置」声明（弹层不再替主题猜地址）

- 影响级别：🟡 新增
- 插件侧改了什么：
  - **`setup/sections.php` 的区块条目新增两个可选键**：
    `content_note`（这个区块的内容在哪维护，一句话说明）、`settings_url`
    （那个地方的地址，可带 `#锚点`）；
  - 新增 `Support/ThemeContentLocation::resolveUrl()`：解析 `settings_url` ——
    panel 路由名（`themes_settings.index`）/ 站内相对路径（`/panel/xxx`）/
    绝对 `http(s)` 地址；**路由不存在、`javascript:`、`data:` 一律解析为空**；
  - 编排 item 新增 `content_note` / `settings_url` 两个键（`ThemeLayoutResolver`）；
  - **设计器弹层改写**：原来写死跳 `themes_settings.index` 并断言「内容在后台
    『主题设置』页维护」；现在按主题声明渲染 —— 有 `settings_url` 才给跳转按钮，
    **没声明就没有按钮**（宁可说「不知道在哪」，也不给可能落空的链接）；
  - 语言键换名：`theme_settings_hint` / `go_theme_settings` →
    `theme_content_managed_by_theme` / `theme_content_location_unknown` / `go_edit_content`。
- 主题侧要做什么：
  - **什么都不做也继续跑**：新键可选，老主题不声明 → 行为不变，唯一变化是弹层
    不再显示那个可能落空的跳转按钮；
  - **建议跟进**（有 `fields => []` 的不可编辑区块的主题）：在区块条目里声明
    `content_note` + `settings_url`，用户点铅笔时能直达真正维护内容的地方；
  - **锚点要主题自己兑现**：Bootstrap 的 tab 不会因为地址栏里的 `#fragment` 自动
    激活 —— 想让深链直接落到某个 tab，主题要在自己的设置页里按 `location.hash`
    找到对应 `data-bs-target` 并激活。参考实现：
    `themes/lindenhouse/views/panel/settings_home_nav.blade.php`；
  - 已适配主题核对：**lindenhouse**（当前唯一已适配主题）已跟进 —— trust 区块
    声明了内容位置（`themes_settings.index#tab-setting-home`）+ 锚点激活脚本。
- 相关章节：theme-adaptation.md §3.2 / §10.3 / §10.5

---

## [2026-12-09] 插件 v2.0.1 — 裸 `/` 路由归属回归 + 设计模式鉴权 + 编排三态

- 影响级别：🔴 破坏
- 插件侧改了什么：
  - **裸 `/` 路由归属回归**：`Routes/root.php` 恢复。v2.0.0 删掉它之后，
    框架给 `Routes/front.php` 加 locale 前缀 → 插件的首页只挂在
    `/{locale}/`，裸 `/` 落回核心控制器。后果：首页接管开关对根 URL
    完全失效；sitemap（`{locale}.front.home.index`）与根 URL 指向两个
    首页，两个各自 self-canonical → 重复内容。现在插件在**任何** locale
    配置下都持有裸 `/` 槽位（插件 provider 在核心 `FrontServiceProvider`
    之后 boot → 插件赢 URI 槽位）。
  - **设计模式（`?design=1`）加鉴权**：`pb_is_design_mode()` 现在要求
    「已登录的后台管理员会话」。访客 / 爬虫再带 `?design=1`，拿到的是与
    正常页面**逐字节相同**的响应（不再有画布、不再有占位符顶掉正文、
    不再有 self-canonical 重复页）；管理员进画布时页面带
    `<meta name="robots" content="noindex,nofollow">`。
  - **编排布局改三态**：「从未编排」/「显式清空」/「已编排」不再混为
    一谈 —— 管理员把区块全删了，首页真的渲染成空（新增
    `pb_theme_layout_emptied()` 供主题判空）；主题升级改了区块 code
    导致编排全失效时，仍回落默认布局（前台不白屏）。
  - **`view_path` 白名单**：编排里插件模块的 `view_path` 只允许指向
    `PageBuilder::front.modules.*`（模块库内部）；越界路径在**保存时**
    被丢弃，模块回落成 `PageBuilder::front.modules.{code}`。
- 主题侧要做什么（🔴 迁移步骤，逐条核对）：
  1. **首页驱动文件改判空**（契约三 §5.2）：`! empty($lhLayout)` →
     `! empty($lhLayout) || pb_theme_layout_emptied()`。否则管理员
     「删光区块」在前台看着像没删（回落成默认区块）。
  2. **不要用 `request()->get('design')` 判断设计模式**，改用
     `pb_is_design_mode()`。否则匿名访客会拿到设计器专属的 UI / 空画布。
  3. **canonical 不要带 query string**：`request()->getUri()` →
     `request()->url()`。`?design=1` / `?page=2` / `?sort=` 各自会变成
     一条自引用的重复页，把首页权重劈开。
  4. **自定义模块视图必须放在模块库内部**（`PageBuilder::front.modules.*`）；
     越界的 `view_path` 会被丢弃，模块回落成 `PageBuilder::front.modules.{code}`。
  5. **不要自己注册 `/` 路由**：裸 `/` 由插件持有（主题若也注册 `/`，
     会被插件覆盖）。
- 存量适配主题核对：
  - **lindenhouse**（已适配）：第 1、2、3 条已于 2026-12-09 同步落地
    （`views/home.blade.php` 判空 + `views/layouts/app.blade.php` 的
    canonical）；第 4 条不涉及（该主题不自定义模块视图）；第 5 条本来
    就没踩（主题不注册 `/` 路由）。
- 相关章节：theme-adaptation.md §1.4 / §5.2 / §5.3 / §5.6 / §14 / §16.1

---

## [2026-12-09] 插件 v2.0.0 — 主题编排模式基线（本日志起点）

- 影响级别：🟡 新增（基线条目，此前无契约）
- 插件侧改了什么：
  - **主题编排**上线：主题存在 `setup/sections.php` 即视为已适配，首页
    永远由主题渲染（插件不再整页接管；后台「接管首页」开关对适配主题
    无效——三条铁律 1）；
  - 设计器侧栏出现「主题区块」分组：可拖拽 / 排序 / 显隐 / 删除主题
    区块，可插入副本并按注册表 `fields` 编辑（字段词表六种：
    `locale-text` / `locale-textarea` / `image` / `link` / `switch` / `number`）；
  - 双数据源回落链：设计器填写 > 主题设置面板当前值 > 主题 lang 默认；
    原生区块（id=`sec_{code}`）空字段逐字段回落面板，副本回落注册表默认；
  - 前台单页路由**逐页判定**：有构建器数据的页由插件渲染（主题
    `views/pages/{slug}.blade.php` 被旁路），无构建器数据的页交还核心
    链路（主题覆盖照常生效）；
  - 主题 JS 需监听 `pb:section-updated` 事件做幂等局部初始化（契约四）；
  - 内容宽度声明：`page_builder.content_width_class` filter（契约七）。
- 主题侧要做什么：
  - **新主题**：按 theme-adaptation.md §0.4 流水线在复刻期就位两条结构
    约定（sections/ partial 拆分 + 自取数据取值器），视觉定稿后走第 11 章
    Step 2–7 适配；
  - **老主题**：按第 12 章开头分级决策（L0 零适配 / L1 轻适配 / L2 全适配）；
  - 基线契约全文 = theme-adaptation.md 第 1–10 章（十条铁律 + 七个契约）。
- 相关章节：theme-adaptation.md 全文档（基线）

---

## 契约面文件清单（什么改动必须写条目）

插件侧以下文件 / 行为的**任何对外可见变化**（结构、字段、事件、类名、
存储格式、视图 markup、helper 签名）都算契约变更，必须追加条目：

| 契约面 | 主题侧依赖方式 |
|---|---|
| `ThemeLayoutResolver` / `ThemeContentResolver` | item 结构、回落语义、可编辑性判定；item 新增 `content_note` / `settings_url`（v2.0.1）；字段转型新增 `text` / `list`（v2.0.1）、`select`（不在选项内的值 → `''` 回落，v2.0.1）、`entity`（ID 数组 → 插件解析的行数组 `[{id, name, image, url, code}]`，失效实体剔除、空 → `[]` 回落，v2.0.1）；`list` 行内 `entity` 子字段同形态归一 + 同 `entity_type` 聚合成一次查询（v2.0.1） |
| `Services/DesignService`（插件模块内容取值） | 插件侧模块 / 成品区块内容的归一化与多语言取值：**多语言回落 = 当前语言 → 前台语言 → 任一有值语种**，**空串不算值**（v2.0.1 #33）；全语种皆空 → 空串；与 `ThemeContentResolver::localized()` 同规则 |
| sections.php 注册表解析（字段词表白名单） | 区块声明格式、字段类型（10 种，`text` / `list` v2.0.1、`select` v2.0.1、`entity` v2.0.1）；`list` 字段可选声明 `reference` 当前值参考行（v2.0.1）；区块条目可选声明 `content_note` / `settings_url`（v2.0.1）、多 `presets` 成品条目（v2.0.1，单数 `preset` 向后兼容）；`entity` 字段声明 `entity_type`（6 类白名单）/ `multiple`，`default` 强制 null（v2.0.1）；`entity` 可作 `list` 子字段（`entity_type` / `multiple` / `default` 同口径，v2.0.1） |
| `Views/front/home.blade.php` / `page.blade.php` / `partials/*` | body 类、modules-box、编辑按钮 markup、`pb-modules-empty`；内容容器 class（v2.0.1 起 `pb-app-content`，插件不再输出 `id="appContent"`——id 归布局） |
| `Views/design/editors/*`（layout-section、字段编辑器） | 编辑器字段渲染与取值键；不可编辑区块的弹层按主题声明渲染（v2.0.1）；`entity` 字段迷你列表 + 官方选择弹窗（v2.0.1，v2.0.1 起该 UI 移入公共组件 `entity-field`） |
| `Views/design/components/entity-field.blade.php` | entity 字段编辑器**公共组件**（迷你列表 + 官方选择弹窗 + 移除 / 上下移 + 回显缓存）；顶层字段与 `list` 子行共用同一个组件（v2.0.1） |
| `Views/design/scripts/entity-picker-bridge.blade.php` + `Views/design/entity-picker.blade.php` | 实体选择桥（设计器 Vue 2 ↔ 官方弹窗 Vue 3，隐藏 iframe + postMessage，v2.0.1）；`pbuilder.entity.names` / `pbuilder.entity.picker` panel 路由 |
| `Views/design/components/list-field.blade.php` | `list` 型字段的子行编辑器（增删 / 排序，v2.0.1）；`reference` prop + 参考行显示 / 接管语义（v2.0.1）；子行 label 列收窄（v2.0.1）；子行支持 `entity` 子字段（复用 `entity-field` 组件，v2.0.1） |
| `Views/design/components/locale-field.blade.php` | 多语言字段的编辑器组件（多语言弹窗 / 翻译）；主语言国旗收进「多语言」按钮（v2.0.1） |
| `pb:section-updated` 事件（design/scripts/iframe-events） | 主题 JS 局部初始化触发 |
| `pb_theme_layout_items()` / `pb_is_design_mode()` 等 helper | 首页驱动文件调用契约；`pb_pack_section($code, $overrides = [])` 返回可直接注册的区块声明（v2.0.1） |
| `Support/SectionPack`（成品区块包目录）+ `ThemeEffectCatalog::SECTION_PACK` | 区块包 code 清单、字段声明与成品预填的权威来源（v2.0.1）；清单为 9 个（新增 `pb-trust-badges` / `pb-testimonials` / `pb-cta-band` / `pb-origin-map`），两个常量必须保持一致；v2.0.1 #31 起 `modules()` 把目录（内置 + 外部注册）供给通用模块库（首页编排 + 任意单页，零主题注册，设计器按 code 去重）；v2.0.1 #34 起外部注册口的字段声明**自动继承**效果档位字段（自带同名字段不被覆盖，`'effects' => false` 显式关闭，该标记不进声明也不进模块条目），并新增 `SectionPack::isPackCode()` 作为「是否区块包区块」的统一判定（资产注入改查目录，不再查 `SECTION_PACK` 抄本 —— 该常量保留为内置清单的公开镜像，内容不变） |
| `Support/GeoCities.php`（城市坐标词表） | 产地航线地图的地理语义：城市 code 清单、经纬度、`project()` 投影坐标（v2.0.1） |
| `Public/images/front/world-dots.svg`（点阵世界地图资产） | 产地航线地图底图，坐标系 1440×720（v2.0.1）；重建脚本 `tools/build-dot-map.mjs` |
| `Views/front/sections/*.blade.php`（成品区块包视图） | 区块包视图 markup 与 class（`.pb-pack` + 各区块前缀类）；v2.0.1 起全部区块接 `pb_effect_attrs($content)`（reveal / hover 生效），新增 `.pb-tb-*` / `.pb-tm-*` / `.pb-cta-*` |
| `Views/front/modules/*.blade.php`（插件自带模块视图） | 模块视图 markup 与 class；内容里的**可选键**一律按默认值兜底（缺键不再 500，v2.0.1 #15）；主题不消费其内部取值 |
| `pb_theme_layout_emptied()` | 「显式清空」判空（编排三态，v2.0.1） |
| `pb_design_robots_meta()` | 设计模式 noindex 输出（v2.0.1） |
| `Routes/root.php`（裸 `/` 归属） | 主题不得注册 `/`；首页 URL 集合（v2.0.1） |
| 编排实例的 `view_path` 白名单 | 模块视图路径只能落在插件自有命名空间内（v2.0.1；v2.0.1 #31 起接受 `PageBuilder::front.modules.` 与 `PageBuilder::front.sections.`，外部/主题命名空间与路径穿越仍拒绝） |
| `page_builder.content_width_class` filter | 内容宽度声明（§9.2） |
| 存储模型（inno_page_* 表、layout JSON 结构） | 布局保存 / 冻结 / 恢复语义（契约五） |

> 判定口诀：**主题开发者按文档依赖的任何东西变了，就要写条目。**
> 拿不准算不算契约面 → 按「算」处理，多写一条永远比漏写便宜。
