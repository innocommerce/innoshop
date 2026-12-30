# PageBuilder 主题适配开发标准

> **适用对象**：主题开发者（新建主题 / 改造老主题）
> **参考实现**：`themes/lindenhouse`
> **插件版本**：PageBuilder「主题编排（theme orchestration）」模式
> **文档定位**：这是一份**验收标准**。照着做，做完即通过验收；条条对照，不留返工。

---

## 目录

| 章节 | 内容 | 读者 |
|---|---|---|
| 0 | 怎么用这份文档 + 十一条铁律 + 复刻协作流水线 | 所有人，先读 |
| 1 | 架构总览：适配后首页由谁渲染 | 所有人 |
| 2 | 术语表 | 所有人 |
| 3 | 契约一：区块注册表 `setup/sections.php` | 主题开发者 |
| 4 | 契约二：区块 partial（自取数据） | 主题开发者 |
| 5 | 契约三：首页驱动文件 | 主题开发者 |
| 6 | 契约四：主题 JS 的 `pb:section-updated` 契约 | 主题开发者 |
| 7 | 契约五：存储模型与恢复机制 | 主题开发者 |
| 8 | 契约六：双数据源（面板设置 vs 编排内容） | 主题开发者 |
| 9 | 契约七：模块宽度与主题内容宽度 | 主题开发者 |
| 10 | 字段词表 v1 / v2 与内容建模建议（含 §10.6 效果档位、§10.7 成品区块包） | 主题开发者 |
| 11 | 路径 A：新主题开发作业流程 | 新主题 |
| 12 | 路径 B：老主题改造作业流程（含 L0/L1/L2 分级决策） | 老主题 |
| 13 | 验收清单（DoD） | 所有人 |
| 14 | 故障排查表（症状 → 原因 → 修法） | 所有人 |
| 15 | 常见坑（编号速查） | 所有人 |
| 16 | 附录：插件侧文件索引 / 不该改的东西 | 所有人 |

---

## 0. 怎么用这份文档

### 0.1 两条路径

- **路径 A — 新主题开发**：从零做一个主题，顺带把 PageBuilder 适配做完。
- **路径 B — 老主题改造**：已经上线的主题，改造成能被编排的主题。

两条路径**共享第 1–10 章的全部契约**。差异只在第 11/12 章的作业清单：路径 A 从零搭，路径 B 从已有主题改造（多的是「解耦」步骤）。

### 0.2 怎么读

1. 先通读第 0 章的**十二条铁律**——这十二条覆盖了 80% 的线上事故来源。
2. 读第 1–2 章，建立心智模型。
3. 照第 11 或第 12 章的作业流程做，每一步后面都有**自检**。
4. 做完用第 13 章的清单验收。
5. 出问题查第 14 章。

### 0.3 十二条铁律

> 这十二条是硬约束，违反任何一条都会导致「前台空白」「改了没反应」「数据被覆盖」这类问题。

1. **主题只要存在 `setup/sections.php`，首页就永远由主题渲染**，插件不再整页接管；后台的「接管首页」开关对适配主题无效。
2. **编排画布不经过核心 `HomeController`** —— 每个区块 partial 必须**自己取数据**，不能依赖控制器变量。
3. 区块 partial 只允许依赖两个变量：`$instance`（实例元信息）与 `$content`（已规范化的编排内容）。其他都得自己取。
4. **内容有两层来源**：编排内容优先，主题自有内容（面板设置 → 主题 lang）兜底。取文案**一律走取值器**，不要直接读 `$content['xxx']`。
5. **原生区块**（`id = sec_{code}`）的空字段 = 跟随「主题设置」面板当前值；**副本**的空字段 = 回落注册表默认文案。这两套语义不能混用，也不能互相预填。
6. **副本与原生区块不能共用任何 DOM id**（轮播容器、锚点、tab、accordion id…）。副本必须加实例 id 后缀。
7. 主题自己的 JS 行为（滚动显现、轮播、手风琴…）必须做成**幂等的局部初始化**，并监听 `pb:section-updated` 事件重新接管新插入的节点。
8. 主题的 `public/js/app.js` **不会**被 `theme_js()` 自动拷贝到站点，必须手动放到 `public/static/themes/{code}/js/app.js`。
9. **布局一旦保存过，就完全取代默认布局** —— 之后往 `sections.php` 里新增的区块**不会**自动出现在前台，要进设计器手工补一次。
10. **删除主题区块是永久的**；恢复靠模块库里那块「已删除 · 点击恢复」的橙色角标（恢复的是原生实例，id 仍是 `sec_{code}`）。
11. **判断设计模式只能用 `pb_is_design_mode()`**，不要用 `request()->get('design')`。设计模式是「`?design=1` + 已登录的后台管理员会话」——裸看 query 参数会让匿名访客拿到设计器画布（重复页 / 空画布）。同理，**canonical 不要带 query string**：用 `request()->url()`，不要用 `request()->getUri()`。
12. **内容容器的 `id` 归布局所有**（v2.0.1 起）。`id="appContent"` 是**布局**（`views/layouts/app.blade.php`）的锚点，一个页面只能有一个。插件的 front 视图（`front/home.blade.php` / `front/page.blade.php`）**不再**输出 `id="appContent"`，改用插件自己的 `.pb-app-content` class；主题布局照常输出 `id="appContent"` 即可。
    - 为什么：插件与布局各输出一个 → 同页面两个同 id 节点（HTML 非法），`$('#appContent')` 命中两个节点，主题 JS 量高度/滚动定位全乱。
    - 主题侧要做什么：**布局里没有 `id="appContent"` 就补一个**（哪怕当前用不上）；已经有的**不要**再套第二层。
    - 存量主题在插件 v2.0.1 及更早版本上，构建器页会看到两个 `#appContent`——那是插件侧的 bug，升级到 v2.0.1 即消失，主题侧不需要为它做兼容补丁。

### 0.4 与复刻技能的协作：新主题「一次成型」流水线

> 适用于 theme-clone / page-clone / theme-generator 产出的新主题。核心思想：
> **结构约定前置到复刻阶段，声明式适配放在视觉定稿之后**——绕开第 12 章
> 「路径 B 解耦」这个风险最高、最费钱的环节。

| 阶段 | 做什么 | 依据 |
|---|---|---|
| ① 复刻（theme-clone / page-clone） | 两条结构约定：首页语义区块拆 `views/home/sections/*.blade.php` partial（`home.blade.php` 只做按序 include + 兜底）；partial **自取数据** + 取值器两层回落写法（默认文案进主题 lang） | 已固化进 theme-clone 技能铁律 19 |
| ② 视觉验收 | 复刻效果人工过目（复刻技能自身的验收流程不变） | — |
| ③ 适配补齐 | Step 2–7：boot.php helpers + content_width 声明 → `setup/sections.php` 注册表 → 首页驱动文件 → JS 幂等化 + `pb:section-updated` 监听 → reference / DOM id 唯一性 | 第 11 章 |
| ③' 子页面适配 | Step 10：盘点适配面三分类（§2.1）——单页构建器面 + 其它子页面**逐类**过一遍，不只看首页 | 第 11 章 Step 10 / §2.1 |
| ④ 演示数据 | seeder 把首页编排布局做成可导入 demo——客户装主题导一次即得完整、可进设计器编辑的首页 | 第 7 章 + theme-demo 技能 |
| ⑤ 验收 | 区块级 + 主题级 + 回归清单逐项过，**再过 §13.4 全页面矩阵** | 第 13 章 |

**为什么不能「先复刻完再适配」**：适配是结构性的（partial 自取数据 / DOM id 实例后缀 /
JS 幂等可重入），复刻期若把整页 HTML 堆进一个文件，事后适配就得走路径 B 的
像素级回归解耦，成本数倍。**为什么不能「先适配后复刻」**：注册表 `fields` 的
name 必须与 partial 取值键一一对应（§3.6 自检），内容模型只能在复刻中确定。
两条结构约定在 ① 就位后，③ 就从「HTML 手术」退化成「写声明文件」。

**单页（about/contact 类）在这条流水线里几乎零成本**：构建器单页的 markup、
design-mode、编辑按钮都是插件 front 视图内置的，主题侧只需内容宽度声明（§9.2）
+ 不做浮层 header 之类的覆盖。还有一个按页判定的事实必须记住：

> **插件前台对单页路由是逐页判定的**——`PageController::renderPage()`：
> 页面**有构建器模块数据** → 插件渲染，主题的 `views/pages/{slug}.blade.php`
> 被旁路（复刻进主题视图的内容不会显示）；页面**没有构建器数据** → 交还核心
> 链路，主题覆盖照常生效。一个页面只能选一头：要么进设计器编排（内容入库），
> 要么做主题视图（复刻归主题），不存在两者叠加。

---

## 1. 架构总览：适配后首页由谁渲染

### 1.1 三种首页模式

`HomeModeResolver::shouldRenderBuilderHome()` 决定首页归谁渲染：

| 主题状态 | 首页渲染者 | 说明 |
|---|---|---|
| 有 `setup/sections.php`（**已适配**） | **主题自己** | 与后台开关无关，永远走主题 |
| 无 `setup/sections.php` + 开关打开 | 插件整页接管 | 老模式：插件渲染模块列表 |
| 无 `setup/sections.php` + 开关关闭 / 站点没有已保存模块 | 主题自己 | 老模式的兜底 |

另外有一条**特例**：设计器预览请求（`?design=1`）**永远**由插件的画布渲染，否则模块库没法往画布上拖东西。

> **对主题开发者的意义**：适配之后，插件**不再**接管你的首页，它只做「编排」。你的首页永远是你自己的设计。

### 1.2 编排模式的数据流

```
                    ┌──────────────────────────────┐
   后台设计器  ───► │ PageBuilder 画布             │
   (panel 路由)     │  HomeController::renderOrchestrationCanvas()
                    │  ThemeLayoutResolver::items(designMode=true)
                    └──────────────┬───────────────┘
                                   │ 同一份 item 结构
                    ┌──────────────▼───────────────┐
   访客前台  ───►  │ 主题首页驱动文件              │
                    │  views/home.blade.php         │
                    │  pb_theme_layout_items()      │
                    └──────────────┬───────────────┘
                                   │
                    ┌──────────────▼───────────────┐
                    │ 区块 partial                  │
                    │  views/home/sections/*.blade   │
                    │  拿 $instance + $content       │
                    │  自取数据（面板设置 / DB / lang）│
                    └──────────────────────────────┘
```

**关键**：两条路径拿到的 `item` 结构完全一致（同一个 `ThemeLayoutResolver::items()`），所以「设计器里预览的样子」= 「访客看到的样子」。

### 1.3 item 结构（插件 → 主题的唯一接口）

```php
[
  'id'         => 'sec_hero',        // 实例 id：原生 = sec_{code}，副本 = sec_xxxxxxxx
  'code'       => 'hero',            // 区块 code，对应注册表
  'origin'     => 'theme',           // 'theme' | 'plugin'
  'visible'    => true,              // 访客可见性
  'hidden'     => false,             // 仅设计器模式为 true（隐藏的仍留在画布上）
  'invalid'    => false,             // 主题已不再声明该 code（主题改版遗留）
  'editable'   => true,              // 注册表声明了 fields → 可编辑
  'pinned'     => true,              // 注册表 first => true → 永远钉在顶部
  'overridden' => false,             // 原生区块被改过内容 → 显示「已自定义」角标
  'title'      => '品牌主视觉',       // 显示名
  'name'       => '',
  'view'       => 'home.sections.hero',  // 要 @include 的 blade 路径
  'data'       => [                  // 传给 partial 的数据
      'instance' => [...],           // 原始实例数组
      'content'  => [...],           // 已规范化的编排内容（见第 4 章）
  ],
]
```

主题侧**只需**用 `$item['view']` 和 `$item['data']`，其余字段是给插件自己用的。

### 1.4 首页 URL 集合：裸 `/` 与 `/{locale}/` 都归插件（v2.0.1）

插件在**任何** locale 配置下都持有裸 `/` 槽位：

| URL | 谁服务 | 路由名 |
|---|---|---|
| `GET /` | 插件 `HomeController`（内部再决定主题渲染还是画布） | `front.home.index` |
| `GET /{locale}/` | 同一个插件 `HomeController` | `{locale}.front.home.index` |

框架给插件的 `Routes/front.php` 加 locale 前缀（多语言站点上 `/` 变成
`/{locale}/`），所以插件另有一份 `Routes/root.php` 专门注册**不带前缀**的
裸 `/`。插件的 provider 在核心 `FrontServiceProvider` 之后 boot → 插件赢
URI 槽位（核心的 `/` 被覆盖）。

**主题侧要做什么**：
- **不要自己注册 `/` 路由** —— 会被插件覆盖；
- 首页可能同时出现在 `/` 与 `/{default_locale}/` 两个 URL 上。canonical
  用 `request()->url()`（不带 query string）；如果站点要只保留一个首页
  URL，在主题的 canonical 里按语言归一到 `/{locale}/`（这属于站点级
  决定，不是插件契约）。

---

## 2. 术语表

| 术语 | 含义 | 识别方式 |
|---|---|---|
| **注册表 / registry** | `themes/{code}/setup/sections.php` 返回的区块声明表 | 文件存在即存在 |
| **原生区块 / native** | 主题自带的区块。实例 id 恰好是 `sec_{code}` | `$instance['id'] === 'sec_'.$code` |
| **副本 / copy** | 设计器里从模块库插入的区块副本。实例 id 是随机串 | `id !== 'sec_'.$code` |
| **编排内容 / content** | 设计器里编辑并保存下来的内容，存 `theme_layouts` | `$content` 变量 |
| **主题自有内容** | 面板「主题设置」页 + 主题 lang 里的文案/图片 | 主题自己取 |
| **实例 / instance** | 布局里的一项（原生或副本） | `$instance` 变量 |
| **置顶区块 / pinned** | 注册表 `first => true` 的区块 | `pinned === true` |
| **无效实例 / invalid** | 布局里引用了主题已经不声明的 code | `invalid === true` |
| **适配面 / surface** | 插件会渲染的主题页面集合。见 §2.1 | 页面渲染归属 |

---

## 2.1 适配面：主题要适配的不止首页

> 2026-12-10 补。起因：basennova 适配时把「二级页 / 单页」写进了规格的
> 范围外，理由是「插件对单页是逐页判定，主题不用改」——**这是从机制跳到结论**。
> 机制只说明「谁来渲染」，没说「主题不用管」：页面仍然要过主题的布局、
> 主题的 CSS、主题的 JS、主题的容器 id 规则。

插件对主题的接触面分五类，**适配时五类都要过一遍**：

| 适配面 | 页面 | 谁渲染内容 | 主题要做什么 |
|---|---|---|---|
| **① 首页编排面** | `/` / `/{locale}/` | 主题（注册表 + partial），插件只提供画布与模块 | 第 11 / 12 章 Step 1–9 |
| **② 单页构建器面** | `/page-{slug}` 等有构建器数据的单页 | **插件**（`PageBuilder::front.page`），主题的 `views/pages/{slug}.blade.php` 被旁路 | 布局可用（容器 id / body 类 / 浮层 header 不打架）、主题设置面板有对应页、内容宽度声明生效 |
| **③ 其它子页面** | 产品列表 / 产品详情 / 分类 / 文章 / 搜索 / 购物车 / 结算 / 账户 | 主题 | **零改动也要验证**：不因插件启用而变形（回归硬关卡，见 §13.4） |
| **④ 设计器画布面** | `?design=1` + `auth('admin')` | 插件画布 + 主题布局同源 | robots meta、body class、页面内 JS 投放路径 |
| **⑤ 插件结构类皮肤面** | 构建器渲染页 + 画布（模块 markup） | 插件输出**默认主题的结构类** | **三件套**，详见 §2.2（basennova 2026-12-10 三连坑后立） |

**「逐页判定」的准确含义**（单页在 ② 与「主题自己的页面」之间二选一）：

| 单页状态 | 渲染链路 | 主题的 `views/pages/{slug}.blade.php` |
|---|---|---|
| 该页**有**构建器模块数据 | 插件 `PageBuilder::front.page` | **被旁路**，不渲染 |
| 该页**无**构建器模块数据 | 核心 `PageController@show` → 主题 slug 视图优先，否则核心 `pages.show` | 照常渲染 |

> 两个编辑入口是**二选一**的：给单页做主题视图 = 该页**不能**再进设计器编排；
> 要让该页进设计器 = 主题视图里的内容**不会**显示。要同时要两样，只能靠
> 「主题视图放引导内容、细节进构建器」这种**有损**折中，且要在交付文档里写明。

**盘点动作**（改编前必做，一次列全，别边做边想）：

1. 列出主题**全部**前台页面类型（首页 / 单页 / 产品列表 / 产品详情 / 分类 /
   文章 / 搜索 / 购物车 / 结算 / 账户 / 自定义路由…），逐类标注路由样例；
2. 对**每个单页**查一次它有没有构建器数据（读 `inno_page_module`，
   **只读**），把「走构建器」与「走主题」分开列；
3. 标出哪些页面被主题设置面板接管（`setup/theme-settings.php` 的 `pages` 段）；
4. 标出哪些页面主题**根本没有**视图（核心兜底渲染）——这些页最容易在
   适配中被漏掉，因为「主题里找不到它的文件」。

### 2.2 适配面 ⑤：插件结构类皮肤清单（2026-12-10 补，basennova 三连坑后立）

插件 front 视图输出的是**默认主题的结构类**，配套 CSS 长在默认主题里 ——
自定义主题不带那套 CSS 时，模块会「渲染成功但裸排版」。这类坑的特点是
**矩阵测不出**（HTTP 200 + 无报错 + 内容都在），只有比对样式来源 / 看截图
才暴露。适配自定义主题时，**三件套必须逐件核对**：

| # | 缺口 | 症状 | 修法 |
|---|---|---|---|
| 1 | `shared.product` fallback 卡（`product-list` 每列 `@include`） | 四个产品模块（custom / category / latest / brand-products）卡片裸排版：原始比例图片、蓝色下划线链接、`price-old + price-new` 双行价格 | 主题提供 `views/shared/product.blade.php` 主题卡。机制：主题 views 目录被 prepend 到全局查找路径（`FrontServiceProvider::loadThemeViewPath()`），放文件即整体接管，`brands/show` 等其它 `shared.product` 消费者一并修复 |
| 2 | 结构类 `module-line` / `module-category` / `module-title-wrap` / `module-title` / `module-sub-title` | 模块标题小字、段落零留白、两行卡片贴死（插件 `row gx-3` 只有水平 gutter，无纵向 row-gap） | 主题 SCSS 上皮肤：`module-line` 段落节奏（与主题 section 同款 80px）、`module-title` = 主题 section-header 同款（含 `::after` 品牌短线补 accent 节点）、`.module-category .row` 补纵向 `row-gap` |
| 3 | body 中性类 `page-builder` 无让位 | header 常驻 `position: fixed` 的主题：构建器单页内容从 y=0 起被 header 压住（前台与画布同源一起中招） | `body.page-builder { padding-top: $header-height; }`。header 非常驻 fixed 的主题（如 lindenhouse）不需要 —— 见 §12 常见小修 |

**机械审计**（防「脑子过一遍就以为没问题」）：渲染全部 16 个模块的预览
HTML，提取 class 令牌与内联 `<style>`（slideshow / video / four-image /
four-image-plus / brands / image-text-list / module-empty 自带 `<style>`，
**只扫 CSS 文件会假报**；slideshow 曾走推送式头部输出，partial 单渲不含
推送栈，属已知假阳性 —— **2026-12-16 起已改内联（#28），该假阳性不再产生**），
与主题构建产物（**含 bootstrap.css** —— 栅格 /
工具类 / bootstrap-icons 在里面）+ 插件自带 `css/front/*.css` 逐令牌比对。
脚本：pb-theme-adapt 技能 `scripts/module-css-audit.php`（`PB_SITE` /
`PB_THEME` 环境变量，退出码非 0 = 白名单外有未覆盖令牌）。

2026-12-10 basennova 审计结论（三件套补齐后）：**16/16 模块全覆盖**；
残留 8 个已定性令牌 —— 4 个 slideshow `@push` 假阳性 + 4 个纯语义包裹类
（`module-article` / `module-rich-text` / `module-single-image` /
`module-brand-products`，无视觉职责；存量主题 fengrui 也只给
`.module-article` 补过 3rem 标题距，全局 `.module-title-wrap` 皮肤已覆盖）。

**JS 面**（同轮核实）：带脚本的模块（slideshow / card-slider / brands /
image-text-list）都是 body 内联 `<script>` —— 前台自然执行、设计器直插由
jQuery domManip eval 执行；slideshow 的 swiper 资源与初始化脚本自 v2.0.1（#28）
起随模块 markup 内联输出（初始化带 Swiper 就绪轮询守卫，AJAX 注入路径也生效），
brands / image-text-list 初始化带 `readyState` 守卫（同因修复）；
bootstrap-icons 在主题 bootstrap.css 捆绑包内。自定义主题无需动作，但主题
自己的 JS 幂等契约（§6.3）对这些脚本插入的节点同样适用。

**旧版模块的悬停档位**（插件 v2.0.1 起，#15）：旧版模块也接入了效果层档位
体系，主题侧只通过 CSS 变量参与，不需改代码：

| 模块 | 档位字段 | 可用档位 |
|---|---|---|
| 四个产品模块（latest / custom / category / brand-products） | `hover` | `''` / `lift` / `zoom` / `color` |
| `single-image` | `hover` + `layout` | 同上 + `layout`：`''` 堆叠 / `columns` 栅格 |
| `image-text-list` | `hover` | `''` 内建悬停 / `none` / `lift` / `zoom` |

- `lift` / `zoom` / `color` 走 `pb-cards` 卡片网格模式（§10.6），效果由插件
  `effects.css/js` 承担，主题零 JS 负担；页面按模块内容 opt-in 注入资产。
- `image-text-list` 的 `''` 是**内建悬停**（上浮 2px + 投影 + 强调色边框 +
  图片 scale 1.05）——存量内容走这一档，视觉与改造前一致。
- 主题可覆盖内建悬停的强调色：`--pb-pack-accent`（不设 = 原
  `#667eea`，与区块包 v1 共用同一令牌）。

**模块视图对缺省可选键的容错**（插件 v2.0.1 起，#15 附带修复）：插件自带模块
视图（`Views/front/modules/*`）对内容里的**可选键**一律按默认值兜底
（`autoplay` / `loop` / `muted` / `controls` / `videoType` / `title` /
`description` 等）—— 存量内容或手改 JSON 缺键时不再抛
`Undefined array key`（原本会 500），键存在时输出逐字节不变。主题侧无动作。

---

## 3. 契约一：区块注册表 `setup/sections.php`

### 3.1 文件位置（路径是硬约定）

```
themes/{themeCode}/setup/sections.php
```

插件**只认这一个路径**，没有别处 fallback。文件必须 `return` 一个数组。

> **注意与 `boot.php` 的不对称**：
> - `setup/sections.php` —— PageBuilder 私有约定，**必须**在 `setup/` 下。
> - 主题运行时 helper 文件 —— 框架约定放**主题根目录** `themes/{code}/boot.php`；放 `setup/boot.php` 仍能加载，但框架会打 deprecation warning。新主题请放根目录。

### 3.2 区块声明字段

```php
return [
    [
        'code'      => 'story',          // 必填。全主题唯一，snake_case
        'title'     => '品牌故事',        // 设计器侧栏 / 操作条显示名
        'title_key' => 'theme-lindenhouse::home.section_titles.story',  // 可选，lang key
        'icon'      => '<i class="bi bi-bookmark-heart"></i>',          // 可选，bootstrap icon
        'view'      => 'home.sections.story',   // 必填。主题内 blade 路径
        'first'     => false,            // 可选。true = 永远钉在布局顶部
        'fields'    => [ ... ],          // 可选。声明了才有可编辑字段
        'preset'    => [],               // 可选。新插入副本的初始内容（单数形态，仍有效）
        'presets'   => [ ... ],          // 可选（v2.0.1）。多成品预设，画板一条区块展开多个条目，见 §10.4
        // 不可编辑区块的内容位置（可选，见 §10.5）：
        'content_note' => '信任条在「主题设置 → 首页设置」里维护。',
        'settings_url' => 'themes_settings.index#tab-setting-home',
    ],
];
```

| 键 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `code` | ✅ | string | 区块唯一标识。**改 code 等于换区块**（旧实例会变成 invalid，见 §7.4） |
| `view` | ✅ | string | 主题内 blade 路径，相对 `themes/{code}/views/`。如 `home.sections.story` |
| `title` | | string | 显示名。强烈建议用 `theme_trans()` 动态生成，别写死 |
| `title_key` | | string | lang key，便于多语言 |
| `icon` | | string | HTML 字符串，`<i class="bi bi-xxx"></i>` |
| `first` | | bool | `true` → 该区块永远排第一，且设计器里不能上下移动、不能拖走 |
| `fields` | | array | 字段声明列表。**空数组 = 该区块在设计器里不可编辑** |
| `preset` | | array | 新插入副本的初始内容（单数形态）。`{}` = 副本跟随主题自有内容 |
| `presets` | | array | **多成品预设**（v2.0.1）：`[{title, title_key?, content}]`，画板一条区块展开多个条目。声明了它就忽略单数 `preset` 的「多条目」效果（单数形态仍作兜底）。见 §10.4 |
| `content_note` | | string | 不可编辑区块的**内容位置说明**（一句话）。设计器里点铅笔时显示。见 §10.5 |
| `settings_url` | | string | 上面那个位置的地址。设计器里点铅笔时给跳转按钮。见 §10.5 |

### 3.3 字段声明字段

```php
[
    'name'        => 'title',      // 必填。编排 content 里的键，partial 用它取值
    'type'        => 'locale-text', // 必填。十选一，见下表
    'label'       => '标题',        // 显示名
    'label_key'   => 'theme-lindenhouse::home.section_labels.title',
    'description' => '',            // 编辑器里的字段提示（控件上方 info 提示块，list 子字段同样支持）
    'default'     => ['zh-cn' => '按心情选购', 'en' => 'Shop by mood'],  // 默认值
    'reference'   => ['zh-cn' => '按心情选购', 'en' => 'Shop by mood'],  // 原文案参考（占位符）
    'options'     => [],            // select 型的选项（v2.0.1）：[{value, label, label_key?}]，value 空的条目被丢弃
    'entity_type' => 'product',     // entity 型必填（v2.0.1）：6 类之一（§10.1）；写错整条字段丢弃 + warning
    'multiple'    => true,          // 仅 entity 用：多选（缺省 true）/ 单选 false

    // ↓ 只有 type = 'list' 的字段才用到这些键（v2 词表；v2.0.1 起 list 也有 reference）
    'min'         => 0,             // 最少几行；0 = 不限
    'max'         => 12,            // 最多几行；0 = 不限
    'item_fields' => [              // 子行结构（见 §10.1 的 list 行）
        ['name' => 'icon',  'type' => 'text'],
        ['name' => 'label', 'type' => 'locale-text'],
        // 子字段也可带 description（显示在该子字段控件上方，v2.0.1 起）
        ['name' => 'image', 'type' => 'image', 'description' => '前台 16:9，建议 1280×720'],
        // v2.0.1 起子字段也可以是 entity（entity_type / multiple 同样生效）
        ['name' => 'product', 'type' => 'entity', 'entity_type' => 'product'],
    ],
    // list 的 reference 是**行数组**（当前生效的行，与 default 同形）——
    // 原生区块未接管时编辑器显示这些行；声明见 §8.5
    'reference'   => $listReferenceRows,
]
```

| 键 | 必填 | 说明 |
|---|---|---|
| `name` | ✅ | 字段名，即 `$content` 里的键。同一区块内唯一 |
| `description` | | 编辑器提示文案（不写入存储，仅设计器展示）：顶层字段渲染在控件上方 info 提示块；`list` 的 `item_fields` 子字段同口径，渲染在该子字段控件上方（v2.0.1 起支持）。**图片字段建议写明前台展示区尺寸 + 建议比例 / 分辨率**，避免运营上传后裁剪；多语言站点可用 `theme_trans()` 按 `locale_code()` 取值 |
| `type` | ✅ | 只能是 `locale-text` / `locale-textarea` / `image` / `link` / `switch` / `number` / `text` / `list` / `select`（v2.0.1）/ `entity`（v2.0.1）。**写错会被跳过并记 warning 日志**（`select` 缺 options、`entity` 的 `entity_type` 不在 6 类白名单 → **整条字段丢弃**）。`entity` 从 v2.0.1 起**也可作 `list` 的子字段** |
| `default` | | 默认值。多语言字段用 `{locale: text}` 映射；`list` 字段用**行数组**（`[['icon' => …, 'label' => …], …]`），行里的**多语言子字段**同样用 `{locale: text}`（见 §10.1）—— 写成单语种纯字符串也能跑，但副本在所有语种都渲染同一份文案。**`entity` 字段的 `default` 一律被插件强制置 null**（顶层字段与 list 子字段都一样）—— ID 是站点数据，不许主题预填（见 §10.1） |
| `reference` | | 原文案参考。**单值字段**：设计器里字段为空时以**灰色占位符**显示当前实际生效的文案，方便对照着改。**`list` 字段（v2.0.1）**：**行数组**「当前生效的行」（与 `default` 同形）—— 原生区块未接管时编辑器直接显示这些行，运营可逐条改；**改任意一条 = 接管整个列表**（见 §8.5）。取值推荐「面板当前值 > lang 默认」 |
| `item_fields` | | **仅 `list` 用**：每一行的子字段声明。子字段类型见 §10.1；**`list` 里不能再套 `list`**；**v2.0.1 起子字段可以是 `entity`**（`entity_type` / `multiple` 同样生效） |
| `min` / `max` | | **仅 `list` 用**：行数上下限。`0` = 不限。`max` 小于 `min` 时按 `min` 兜底 |
| `entity_type` | | **仅 `entity` 用（v2.0.1）**：`product` / `category` / `brand` / `article` / `article_category` / `page` 之一。不在白名单 → 整条字段丢弃 + warning（顶层字段与 list 子字段同样口径：**丢的是那一条字段**，其它字段/子字段照常） |
| `multiple` | | **仅 `entity` 用**：多选开关，缺省 `true`；`false` = 单选（选择即替换）。顶层字段与 list 子字段通用 |

### 3.4 `default` 与 `reference` 的区别（很容易搞混）

| | `default` | `reference` |
|---|---|---|
| 作用 | **数据层**：副本字段留空时的回落文案 | **显示层**：编辑器里的灰色占位符（`list` 字段则是**可编辑的参考行**，v2.0.1） |
| 谁消费 | `ThemeContentResolver`（前台渲染） | `locale-field` / `list-field` 组件（设计器） |
| 参与渲染吗 | ✅ 是（仅对副本） | ❌ 否，纯粹给人看（用户不动它就不写进 content） |
| 原生区块会生效吗 | ❌ 不会（原生留空字段一律走主题设置面板） | ✅ 会（单值 = 占位提示；`list` = 显示当前行，改任意一条才接管，见 §8.5） |
| 富文本需要转义吗 | 不需要 | **需要** —— 请 `strip_tags()`，否则占位符里会出现裸 HTML 标签 |

**推荐做法**：`default` 用主题 lang 的静态默认值；`reference` 用「面板已保存值优先，否则 lang 默认」的**当前生效值**。`list` 字段的参考行同思路 —— 参考实现：lindenhouse 的 `lh_registry_list_reference($key, $itemFields)`（§8.5）。

```php
function lh_registry_reference(string $key): array
{
    $reference = lh_registry_default($key);          // lang 默认

    if (function_exists('lh_home_setting')) {
        $stored = lh_home_setting($key);              // 面板已保存值优先
        if (is_array($stored)) {
            foreach ($reference as $code => $text) {
                $value = $stored[$code] ?? null;
                if (is_string($value) && trim($value) !== '') {
                    $reference[$code] = $value;
                }
            }
        }
    }

    // 只做占位符 → 去掉 HTML 标签
    return array_map(fn ($text) => is_string($text) ? trim(strip_tags($text)) : $text, $reference);
}
```

### 3.5 硬性规则

1. `code` 在全主题内唯一；重复会导致后一个覆盖前一个。
2. `view` 必须真实存在，否则前台该区块**静默不渲染**（`View::exists()` 守卫），页面上出现一个空档。
3. `type` 写错 → 该字段被**跳过并记 warning**（不是报错）。日志关键字：`[PageBuilder] theme 'xxx' section registry:`。
4. `fields` 为空数组的区块，设计器里铅笔按钮变成「主题设置入口」提示（不可编辑）。这用于**词表表达不了**的复合内容 —— v2 词表有了 `list` 类型后，「多条图标 + 文字」这类内容应该改成 `list` 字段（见 §10.1），别再整个区块设为不可编辑。
5. 注册表**不能抛异常**。文件加载失败、返回非数组、单条声明非法，都只记日志并跳过，**绝不能让前台 500**。
6. **声明的字段 / 子字段必须被 partial 真实消费**（v2.0.1 起固化）：编辑器里能改的每一栏都要真的影响前台渲染，否则运营「改了没效果」，比不能改更糟。典型反例：图标由主题固定渲染（SVG 循环池 / 写死类名）时，就不要把 `icon` 声明成可编辑子字段 —— 编辑器里那栏就是死栏。自检办法：对每个子字段问一句「partial 里谁读它？」，答不上来的从 `item_fields` 里删掉（lang 数据里多余的键会被 zip 声明过滤挡住，不会漏进注册表数据）。

### 3.6 自检

```bash
# 注册表能正常加载、不产生 warning
php -r '$s = require "D:/PublicSource/themes/{code}/setup/sections.php";
         echo count($s), " sections\n";
         foreach ($s as $x) {
             printf("%-12s view=%-28s fields=%d first=%s\n",
                 $x["code"], $x["view"], count($x["fields"] ?? []), var_export($x["first"] ?? false, true));
             foreach (($x["fields"] ?? []) as $f) {
                 if (!in_array($f["type"], ["locale-text","locale-textarea","image","link","switch","number","text","list"], true)) {
                     echo "  !! 非法 type: {$f["type"]}\n";
                 }
                 if (($f["type"] ?? "") === "list") {
                     foreach (($f["item_fields"] ?? []) as $sub) {
                         if (!in_array($sub["type"] ?? "", ["locale-text","locale-textarea","image","link","switch","number","text"], true)) {
                             echo "  !! 非法 item_field type: {$sub["type"]}\n";
                         }
                     }
                 }
             }
         }'
```

另需人工确认：每个 `view` 对应的 blade 文件真实存在。

---

## 4. 契约二：区块 partial（自取数据）

### 4.1 为什么必须自取数据

编排画布渲染区块时走的是插件的 `layout-section` partial → 直接 `@include($item['view'])`，**不经过核心 `HomeController`**。所以主题控制器里准备的那些 `$slideshow` / `$products` / `$banner` 变量，partial 里**一个都拿不到**。

参考实现里 hero 区块的写法（先看有没有控制器给的，有就用；没有就自己取）：

```php
$heroSlides = isset($slideshow) && is_array($slideshow)
    ? $slideshow
    : HomeRepo::getInstance()->getSlideShow();
```

### 4.2 partial 拿到的两个变量

| 变量 | 内容 | 用法 |
|---|---|---|
| `$instance` | 原始实例数组：`id` / `code` / `origin` / `visible` / `content` / `name` | 判断「我是原生还是副本」 |
| `$content` | **已规范化**的编排内容（`ThemeContentResolver::resolve()` 的输出） | 取编排文案 |

`$content` 的形态（按字段类型已转型）：

| 字段类型 | `$content['xxx']` 的形态 |
|---|---|
| `locale-text` / `locale-textarea` | **纯字符串**（已按当前语言解析好；**空串不算值** → 回落规则见下） |
| `image` | 字符串（图片路径或 URL） |
| `link` | 数组 `{type, value, new_window}` |
| `switch` | bool |
| `number` | int / float |
| `text` | 字符串（语言无关） |
| `select` | 字符串（语言无关）；值不在 options 里 → `''`（空 = 回落信号） |
| `list` | 行数组（每行按 `item_fields` 逐个规范化）；行里的 `entity` 子字段同样是**行数组 `[{id, name, image, url, code}, …]`**（v2.0.1） |
| `entity` | **行数组 `[{id, name, image, url, code}, …]`**（插件已按当前语言解析站点数据；未选 / 实体全部失效 → `[]`，空 = 回落信号，见 §10.1） |

> **注意**：`$content` 里**没有声明的字段也会出现**，值为 `''`（空串）。因为 `resolve()` 会给每个声明字段都填一个值。

> **多语言取值回落规则（#33 起，全路径一致）**：`locale-text` / `locale-textarea`
> 存的是 `{locale: text}`，取值时按 **当前语言 → 前台语言 → 任一有值语种** 回落；
> **空串不算值**（设计器把没填的语种存成空串，空串若直接命中，该语种前台就是空白）。
> 所有语种都空 → 取到空串（不凭空造文案）。主题区块路径
> （`ThemeContentResolver::localized`）与插件侧成品区块 / 模块路径
> （`DesignService::getMultilingualValue`）**同一套规则**，主题无需自己写回落。

> **`list` 行里的 `entity` 子字段（v2.0.1）**：每行的该键都是**已解析的行数组**
> `[{id, name, image, url, code}, …]`，形态与顶层 `entity` 字段**完全一致**
> —— partial 侧取值代码不用分两套。插件在解析整张列表时会把**所有行、同一
> `entity_type`** 的 ID **聚合成一次查询**（N+1 收口），所以行数变多不会让
> 查询次数线性上涨。

### 4.3 partial 骨架（照抄即可）

```blade
{{--
  首页 XXX 区块。
  PageBuilder 主题编排：编排内容优先，编排为空时用主题自己的内容。
--}}
@php
  $c = lh_content($content ?? []);

  $eyebrow = $c('eyebrow', lh_home_t('story_eyebrow'));
  $title   = $c('title',   lh_home_t('story_title'));
  $body    = $c('body',    lh_home_t('story_body'));
  $image   = lh_content_image($content ?? [], 'image', lh_home_img('story_image', 'images/hero/story-1.webp'));
  $link    = lh_content_link($content ?? [], 'cta_link', front_route('static.about-us'));
  $linkTarget = $link['new_window'] ? ' target="_blank" rel="noopener"' : '';
@endphp

<section class="lh-section lh-story" data-lh-reveal>
  ...
  <a class="lh-link" href="{{ $link['url'] }}"{!! $linkTarget !!}>{{ $ctaText }}</a>
</section>
```

### 4.4 四个取值器（主题自己实现一份，或照抄 lindenhouse）

#### `lh_content($content)` —— 文案取值器

```php
function lh_content(mixed $content): Closure
{
    $data = is_array($content) ? $content : [];

    return static function (string $key, mixed $fallback = '') use ($data): mixed {
        if (! array_key_exists($key, $data)) {
            return $fallback;
        }
        $value = $data[$key];
        if ($value === null || $value === '' || $value === []) {
            return $fallback;     // 空值 = 没填 → 回落主题自己的值
        }
        return $value;
    };
}
```

**空值判定是 `null / '' / []`**。这正好对应 `ThemeContentResolver` 的 `filled()` 语义 —— 两者必须一致，否则会出现「编辑器里看着是空的，前台却渲染着编排值」。

#### `lh_content_image($content, $key, $fallback)` —— 图片取值器

```php
function lh_content_image(mixed $content, string $key, string $fallback): string
{
    $data  = is_array($content) ? $content : [];
    $value = $data[$key] ?? null;

    if (! is_string($value) || trim($value) === '') {
        return $fallback;         // 必须在调用前判空
    }
    try {
        $url = image_origin($value);
    } catch (\Throwable $e) {
        $url = '';
    }
    return $url !== '' ? $url : $fallback;
}
```

> ⚠️ **必须先判空再调 `image_origin()`** —— 空值直接丢给 `image_origin()` 会返回**占位图**，而不是你的默认图。这是「图片变成灰色占位块」的经典原因。

#### `lh_content_link($content, $key, $fallback)` —— 链接取值器

```php
function lh_content_link(mixed $content, string $key, mixed $fallback): array
{
    $data  = is_array($content) ? $content : [];
    $value = $data[$key] ?? null;

    if (! is_array($value) || empty($value['type'])
        || ! isset($value['value']) || $value['value'] === '' || $value['value'] === null) {
        return ['url' => $fallback, 'new_window' => false];
    }
    try {
        $url = Link::getInstance()->link((string) $value['type'], $value['value']);
    } catch (\Throwable $e) {
        $url = '';
    }
    return [
        'url'        => is_string($url) && $url !== '' ? $url : $fallback,
        'new_window' => ! empty($value['new_window']),
    ];
}
```

链接对象结构（由插件的 `link-selector` 产出）：

```php
[
  'type'       => 'product'|'category'|'page'|'catalog'|'brand'|'static'|'custom',
  'value'      => '5',              // product/category/page/brand → id；static → 路由名；custom → URL
  'new_window' => true,
  'text'       => ['zh-cn' => '...'],  // ⚠️ 主题区块永远不要用它（见 §4.6）
]
```

> ⚠️ **`catalog` 类型的坑**：设计器里选「文章分类」存的是 `type => 'catalog'`，但框架的 `Link::TYPES` 里没有 `catalog`（只有 `page_category`），所以 `Link::link('catalog', $x)` 返回空串 → 链接回落主题默认值。**主题区块如果需要文章分类链接，请改用 `custom` 填完整 URL。**（见 §14 坑 12）

#### `lh_content_list($content, $key)` —— 列表取值器（v2 词表）

```php
function lh_content_list(mixed $content, string $key): array
{
    $data  = is_array($content) ? $content : [];
    $value = $data[$key] ?? null;

    if (! is_array($value)) {
        return [];              // 没给 / 不是数组 → 空数组，由调用方回落到主题自己的内容
    }

    $items = [];
    foreach ($value as $item) {
        if (is_array($item)) {
            $items[] = $item;
        }
    }

    return $items;
}
```

**列表的回落链比标量多一级**（标量是「编排 → 面板 → lang」，列表是「**编排列表 → 面板列表 → lang 列表**」），
因为列表整体要么有要么没有，不能逐字段回落。partial 侧照抄这个三段式：

```php
$trustItems = lh_content_list($content ?? [], 'items');   // 1) 编排
if ($trustItems === []) {
    $trustItems = lh_home_arr('trust');                    // 2) 主题设置面板
}
if (! is_array($trustItems) || $trustItems === []) {
    $trustItems = theme_trans('home.trust');                // 3) 主题 lang 默认
}
if (! is_array($trustItems)) {
    $trustItems = [];
}
```

> ⚠️ **列表里的多语言子字段**：插件的 `ThemeContentResolver` 已按当前语言把每行的
> `locale-text` 子字段解析成**纯字符串**。但从主题设置面板读回来的列表里，
> 多语言子字段仍是 `{locale: text}` map —— 输出时必须过 `lh_pick()`，
> 直接 `{{ $row['label'] }}` 遇到数组会抛「数组转字符串」。

### 4.5 副本 vs 原生：partial 里必须区别对待的三件事

#### ① 内容回落语义不同（自动处理，不用管）

| | 原生区块 | 副本 |
|---|---|---|
| 空字段回落目标 | 主题设置面板当前值 | 注册表 `default`（主题 lang 文案） |
| 由谁实现 | `ThemeContentResolver::resolve(..., fillDefaults=false)` | `resolve(..., fillDefaults=true)` |

**这条是插件自动完成的**，partial 侧统一用 `lh_content()` 即可。

#### ② DOM id 必须唯一（必须自己处理）

副本渲染出来的结构和原生一模一样，所有硬编码 id 会**重复**。

```php
// 判断是不是副本
$lhIsCopy = lh_section_is_copy($instance ?? null, 'hero');

// 轮播容器 id：原生固定，副本带实例 id 后缀
$heroSwiperId = $lhIsCopy ? 'lhHeroSwiper-'.(string)($instance['id'] ?? '') : 'lhHeroSwiper';
```

```php
function lh_section_is_copy(mixed $instance, string $code): bool
{
    $instanceId = is_array($instance) ? (string)($instance['id'] ?? '') : '';
    return $instanceId !== '' && $instanceId !== 'sec_'.$code;
}
```

**自检清单**（每个区块 partial 都要过一遍）：

- [ ] 区块里有没有 `<div id="xxx">` / `<section id="xxx">` / `href="#xxx"` / `for="xxx"` / `data-target="#xxx"`？
- [ ] 有的话，**全部**改成带实例 id 后缀的形式。
- [ ] 锚点链接（`href="#scent"`）也要注意 —— 副本区块自带锚点会指向错误目标，建议副本不输出锚点。

#### ③ 数据源可能不能共享（按业务判断）

有些区块的数据是**全局唯一**的（比如首页幻灯片列表）。副本若继承同一份数据，会出现「两个轮播显示同样的图」+「重复 id」双重问题。

参考实现的做法：**副本不继承面板幻灯**，改渲染成一张独立横幅（用自己的标题/副标题/按钮/图片）。

```php
$heroSlidesRaw = ($lhIsCopy || ! is_array($heroSlides)) ? [] : $heroSlides;
```

### 4.6 链接的「自定义名称」不要用

插件的链接选择器有一个「自定义名称」输入框，它写进 `link.text`。**主题区块永远不要用这个字段** —— 主题区块的按钮文字由独立的 `locale-text` 字段管（`cta_text`）。

设计器里已经不再显示它了（`Views/design/editors/layout-section.blade.php` 里的 `link-selector` 不传 `is-custom-name`）。

### 4.7 HTML 输出安全

- 普通文案 → `{{ }}`（转义）。
- 富文本（`locale-textarea`）→ `{!! !!}`（不转义）。**主题默认文案本身就带 HTML 时必须用 `{!! !!}`**，否则访客看到的是一串 `<p>` 标签。

  风险评估：编辑器只有后台管理员能用，属于可信输入，与插件的富文本模块一致。

### 4.8 自检

- [ ] 把 `$content` 整个删掉（临时改 `resolve()` 的 `fillDefaults`）后，区块仍能正常显示主题自己的内容？
- [ ] 同一区块插入两次，页面 HTML 里有没有重复 id？（浏览器控制台或 `grep -o 'id="[^"]*"' | sort | uniq -d`）
- [ ] 每个字段都能被「编排优先、主题兜底」正确取值？

---

## 5. 契约三：首页驱动文件

### 5.1 职责

首页驱动文件（通常是 `themes/{code}/views/home.blade.php`）负责：

1. 判断走**编排路径**还是**兜底路径**；
2. 编排路径下按 `pb_theme_layout_items()` 的顺序渲染每个区块。

### 5.2 标准写法（照抄）

```blade
@extends('layouts.app')
@section('body-class', 'page-home')

@section('content')
  @php
    // 编排数据（插件未启用时三个函数都不存在 → 走兜底路径）。
    $lhLayout  = function_exists('pb_theme_layout') ? (array) pb_theme_layout() : [];
    $lhItems   = function_exists('pb_theme_layout_items') ? (array) pb_theme_layout_items() : [];
    $lhEmptied = function_exists('pb_theme_layout_emptied') ? pb_theme_layout_emptied() : false;

    // 只要编排里有实例就走编排路径 —— 即使全部被隐藏，首页也尊重用户的编排，
    // 不会「偷偷」把被隐藏的区块又显示出来。
    //
    // 「显式清空」（管理员在设计器里删光了全部区块）也走编排路径（渲染为空），
    // 否则会回落兜底路径把固定区块又显示出来 —— 「删光」就永远不生效。
    $lhUseOrchestration = ! empty($lhLayout) || $lhEmptied;
  @endphp

  @hookinsert('home.content.top')

  @if ($lhUseOrchestration)
    @foreach ($lhItems as $lhItem)
      @if (! empty($lhItem['view']) && View::exists($lhItem['view']))
        @include($lhItem['view'], $lhItem['data'] ?? [])
      @endif
    @endforeach
  @else
    @include('home.sections.hero')
    @include('home.sections.trust')
    @include('home.sections.scent')
    @include('home.sections.best')
    @include('home.sections.story')
    @include('home.sections.category')
    @include('home.sections.ritual')
    @include('home.sections.journal')
  @endif

  @hookinsert('home.content.bottom')
@endsection
```

### 5.3 判空规则的含义（编排三态）

编排有**三种**状态，主题必须能区分「没编排过」和「编排被清空」：

| 情况 | `pb_theme_layout()` | `pb_theme_layout_items()` | `pb_theme_layout_emptied()` | 走哪条路 |
|---|---|---|---|---|
| 插件未安装 / 未启用 | 函数不存在 → `[]` | `[]` | `false` | 兜底路径 |
| 插件启用，主题未适配 | 返回默认布局（每区块一项） | 返回解析后的 item | `false` | 编排路径 |
| 适配主题，布局已保存且全隐藏 | 非空 | 非空（全 hidden） | `false` | 编排路径（尊重隐藏） |
| 适配主题，布局被**显式清空** | `[]` | `[]` | **`true`** | 编排路径（渲染为空） |
| 适配主题，布局全部失效（主题升级改了 code） | 非空（无效项） | `[]`（回落默认布局） | `false` | 编排路径（回落默认区块） |

**关键**：
- 判 `items()` 会在「布局里全是隐藏区块」时得到非空数组（隐藏项在设计器
  模式保留），判 `items()` 本身没问题；但**兜底路径存在的意义是「插件不在」**，
  此时函数都不存在。
- **「显式清空」必须靠 `pb_theme_layout_emptied()` 认**（v2.0.1 起提供）——
  光看 `pb_theme_layout()` 返回 `[]` 分不清「从没编排过」和「被删光了」。

> ⚠️ **兜底路径必须与编排路径渲染同一批区块**，否则「插件关闭前后首页长得不一样」。兜底路径就是固定顺序 `@include` 那几个 partial。

### 5.4 `pb_theme_layout_items()` 做了什么

```
ThemeLayoutStore::instances(themeCode)        ← 存储的布局，或默认布局
   ↓ 逐项
ThemeLayoutResolver::resolveInstance(...)      ← 解析出 view / data / editable / pinned …
   ↓ 过滤
hidden 项：访客跳过，设计器模式保留（标 hidden）
unknown code：访客跳过，设计器模式标记 invalid
   ↓ 全局兜底
全部实例都失效（主题升级改了 code）→ 回落到默认布局（前台不白屏）
   ↓ 置顶
pinFirstSections()                            ← first => true 的区块永远排最前
```

### 5.5 设计模式（`?design=1`）的鉴权契约（v2.0.1）

设计模式是「**`?design=1` + 已登录的后台管理员会话**」两个条件同时成立，
判定入口只有一个：

```php
pb_is_design_mode(): bool
```

**主题侧绝对不要用 `request()->get('design')` 判断设计模式。** 裸看 query
参数意味着任何访客 / 爬虫都能拿到设计器专属的 UI：

| | 匿名访客带 `?design=1` | 已登录管理员带 `?design=1` |
|---|---|---|
| v2.0.0 | 拿到设计器画布（首页内容被换掉） | 拿到设计器画布 |
| v2.0.1 | 拿到**与正常页面逐字节相同**的响应 | 拿到设计器画布 + `noindex` |

配套的输出 helper：

```blade
{{-- 设计模式页面带 noindex；普通访客输出空串（页面逐字节不变） --}}
{!! pb_design_robots_meta() !!}
```

放在主题 layout 的 `<head>` 里（`@push('header')` 或直接写在
`layouts/app.blade.php`）。

**canonical 同理**：用 `request()->url()`（不带 query string），不要用
`request()->getUri()`。`?design=1` / `?page=2` / `?sort=` 各自会变成一条
自引用的重复页。

### 5.6 自检

- [ ] 把插件停用，前台首页是否仍正常？（走兜底路径）
- [ ] 把某个区块隐藏，前台是否真的不见了？
- [ ] `first => true` 的区块是否永远在第一位？
- [ ] 在设计器里**删光**所有区块，前台首页是不是真的空了？（不是回落成默认区块）
- [ ] 匿名浏览器打开 `首页?design=1`，看到的是**正常首页**（不是画布 / 不是空页）？
- [ ] `首页?design=1` 的 canonical 是不是干净的首页 URL（不带 `?design=1`）？

---

## 6. 契约四：主题 JS 的 `pb:section-updated` 契约

### 6.1 问题现象

设计器画布会用 AJAX **直接替换 / 插入 HTML**：

| 操作 | 画布动作 | 事件 |
|---|---|---|
| 编辑区块内容 | `#layout-{id}` → `replaceWith(html)` | `pb:section-updated` |
| 从模块库插入新区块 | `.modules-box` → `append(html)` / `before(html)` | `pb:section-updated` |
| 编辑插件模块内容 | `#module-{id}` → `replaceWith(html)` | `pb:section-updated` |

换进来的新节点**从未被主题 JS 初始化过**。典型症状：

> 主题首页正常，**一进设计器就整块空白**。
> 因为滚动显现区块的 CSS 初始是 `opacity: 0`，`IntersectionObserver` 只在 iframe 首次加载时绑定过一次；新节点没人观察 → 永远停在 `opacity: 0`。

### 6.2 事件契约

```js
// 插件在**预览 iframe 的 document** 上派发
previewWindow.document.dispatchEvent(new previewWindow.CustomEvent('pb:section-updated', {
  detail: {
    id: 'layout-sec_hero',   // 被更新节点的 DOM id
    el: <该节点的 Element>   // 找不到时为 null
  }
}));
```

| 项 | 值 |
|---|---|
| 事件名 | `pb:section-updated` |
| 派发目标 | 预览 iframe 的 `document`（不是 window） |
| `detail.id` | `layout-{instanceId}` 或 `module-{module_id}` |
| `detail.el` | `document.getElementById(detail.id)`，找不到为 `null` |

**触发时机**：画布插入/替换 HTML 之后（3 个位置：模块内容更新、新增实例、编辑实例）。

### 6.3 主题侧必须实现：幂等的局部初始化

```js
/* ---------- Reveal on scroll（可重入） ---------- */
var revealObserver = null;
function getRevealObserver() {
  if (!revealObserver) {
    revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('is-in');
          revealObserver.unobserve(en.target);
        }
      });
    }, { threshold: 0.12 });
  }
  return revealObserver;
}

function initReveals(root) {
  var reveals = (root || document).querySelectorAll('[data-lh-reveal]');
  if (!reveals.length) return;
  if (!('IntersectionObserver' in window)) {
    reveals.forEach(function (el) { el.classList.add('is-in'); });
    return;
  }
  var io = getRevealObserver();
  reveals.forEach(function (el) {
    if (el.__lhRevealBound) return;      // ← 幂等标记
    el.__lhRevealBound = true;
    io.observe(el);
  });
}

/* ... initSwipers / initAccordions / initCardTouch 同理 ... */

function initScopedBehavior(root) {
  initReveals(root);
  initSwipers(root);
  initAccordions(root);
  initCardTouch(root);
}

initScopedBehavior(document);

/* ---------- PageBuilder 设计器契约：区块 HTML 被画布替换后重新接管 ---------- */
document.addEventListener('pb:section-updated', function (e) {
  initScopedBehavior(e.detail && e.detail.el ? e.detail.el : document);
});
```

### 6.4 三条硬性要求

1. **幂等**：每个节点上打一个 `el.__xxxBound = true` 标记，重复调用不重复绑定。否则事件冒泡/多次派发会绑出多个 handler（点击一次触发两次）。
2. **作用域化**：初始化函数必须接受 `root` 参数，用 `root.querySelectorAll(...)`，**不要**用 `document.querySelectorAll(...)`。否则每次事件都重新扫全文档，且拿不到新节点的范围语义。
3. **兜底**：`e.detail.el` 可能为 `null`（元素已被移除），此时必须能安全退化到 `document`。

### 6.5 哪些行为需要做成可重入

| 行为 | 为什么 |
|---|---|
| 滚动显现（IntersectionObserver） | 初始 `opacity:0`，不重新观察就永远隐形 |
| Swiper 轮播 | 需要在**新节点**上实例化，且不能对同一节点实例化两次 |
| 手风琴 / Tab | 事件监听器绑在新节点上 |
| 图片懒加载 | `loading="lazy"` 一般自动生效，但自定义懒加载库需要重扫 |
| 视差 / 滚动动画（GSAP 等） | 需要对新节点重新计算 |
| 计数动画 | 需要对新节点重新起算 |

### 6.6 主题 JS 的投放路径（容易踩坑）

```
themes/{code}/assets/js/app.js    ← 源码（可读、可维护）
themes/{code}/public/js/app.js    ← 压缩产物（被 theme_js('app') 加载）
public/static/themes/{code}/js/app.js  ← 站点上的实际服务文件
```

**关键事实**：

- `theme_asset('css/app.css')` **会**自动拷贝（`should_copy_static_file`）→ CSS 不用管。
- `theme_js('app')` **不会**拷贝！它只检查 `public/static/themes/{code}/js/app.js` 是否存在，存在就返回它的 URL，不存在就回落核心 `build/front/js/app.js`。

**所以**：

> 改了 `assets/js/app.js` 之后，必须把压缩后的内容放到 `public/static/themes/{code}/js/app.js`。
> 否则前台跑的还是旧逻辑 —— 表现为「我改了 JS 怎么没生效」。

主题没有构建链时，`public/js/app.js` 就是 `assets/js/app.js` 的**逐字副本**（或压缩版）—— 保持两者同步更新。

### 6.7 自检

- [ ] 设计器里**编辑任一区块** → 画布上该区块没有变空白？
- [ ] 设计器里**从模块库插入一个区块** → 新区块的动效正常？
- [ ] 反复编辑同一区块 3 次 → 事件有没有绑出多份？（点击手风琴只应开合一次）
- [ ] `public/static/themes/{code}/js/app.js` 与 `assets/js/app.js` 逻辑一致？

---

## 7. 契约五：存储模型与恢复机制

### 7.1 存储位置

```php
plugin_setting('page_builder', 'theme_layouts')
```

结构：

```php
[
  'lindenhouse' => [
    'instances' => [
      [
        'id'        => 'sec_hero',       // 原生固定；副本随机；插件模块 mod_xxxxxxxx
        'code'      => 'hero',
        'origin'    => 'theme',          // 'theme' | 'plugin'
        'visible'   => true,
        'content'   => [],               // 编排内容（原始形态，未规范化）
        'name'      => '品牌主视觉',
        'view_path' => '',               // 仅 plugin 实例用
      ],
      // ...
    ],
  ],
]
```

**按主题 code 隔离** —— 换主题不会串布局。

### 7.2 默认布局 vs 存储布局

```php
// ThemeLayoutStore::instances()
$stored = self::storedInstances($themeCode);
if ($stored !== null) {
    return $stored;                    // 有存储 → 用存储
}
return self::defaultInstances(...);    // 无存储 → 默认（每个区块一项，全可见）
```

**默认布局 = 注册表里每个区块一项，`id = sec_{code}`、`content = []`、`visible = true`。**

**三态（v2.0.1）** —— `storedInstances()` 返回 `null` / `[]` / 非空，三者
含义不同，主题必须用 `pb_theme_layout_emptied()` 区分（§5.3）：

| `storedInstances()` | 含义 | `pb_theme_layout_emptied()` |
|---|---|---|
| `null` | 从未编排过 → 用默认布局 | `false` |
| `[]` | **显式清空** → 首页真的渲染成空 | `true` |
| 非空数组 | 已编排 → 用存储布局 | `false` |

另外：存储布局里的实例**全部失效**（主题升级改了 code）时，
`ThemeLayoutResolver` 会回落到默认布局 —— 主题改版不会让前台白屏。

### 7.3 ⚠️ 铁律 9 展开：保存即冻结

一旦用户保存过布局，存储布局就**完全取代**默认布局。此后：

- 你在 `sections.php` 里**新增**一个区块 → **前台不会出现**（存储布局里没有它）。
- 你在 `sections.php` 里**删除**一个区块 → 前台跳过它，但**存储里的实例还在**（见 §7.4）。

**主题改版后的正确做法**：

1. 让运营在设计器里打开后台 → 模块库「主题区块」分组会列出所有注册区块。
2. 新区块在模块库里**没有**「已删除」角标（因为它从来没有原生实例），点击它 = 插入一个**副本**（随机 id）。
3. 如果希望它是**原生**区块（内容跟随主题设置面板、id 稳定），需要**删掉刚插入的副本**，再在模块库里点那个区块 —— 插件检测到「原生实例不存在」会走 `restoreNativeSection()`，用 `sec_{code}` 恢复成原生。

> 这就是「已删除 · 点击恢复」角标的实现原理（`vue-app.blade.php` 的 `isNativeSectionMissing` / `restoreNativeSection`）。

### 7.4 未知 code 的处理

`normalizeInstances()` **保留**结构完整但 code 不认识的实例：

| 场景 | 访客 | 设计器 |
|---|---|---|
| 布局里有主题已不声明的 code | **跳过**（不渲染） | 标记 `invalid: true`，画布上显示橙色警告框，用户可以删掉 |

这样主题改版（改 `code`）不会**静默丢掉**用户的编排。

### 7.5 三层「恢复」机制

| 想恢复什么 | 在哪操作 | 效果 |
|---|---|---|
| **隐藏**的区块 | 画布上的眼睛按钮（`.toggle`） | `visible` 改回 `true` |
| **改过内容**的原生区块 | 编辑器里的「恢复主题默认」按钮 | 清空 `content` → 逐字段回落主题设置面板 |
| **删除**的原生区块 | 模块库里的「已删除 · 点击恢复」角标 | 恢复 `sec_{code}` 原生实例，按注册表相对位置插入 |

> 「改过内容」的判定：`overridden = native && content !== []`。原生的 `content` 为空数组时不显示「已自定义」角标；一旦在编辑器里填了任何字段，就显示角标。

### 7.6 恢复原生区块的插入位置

`restoreNativeSection()` 按**注册表相对位置**插入：插在第一个「注册序比自己大」的现有实例之前；都不比自己大则追加到末尾。

例：注册表顺序 `hero, trust, scent, best, story`，用户删了 `scent`，当前布局是 `[hero, trust, best, story]` → 恢复 `scent` 时插在 `best` 之前。

---

## 8. 契约六：双数据源（面板设置 vs 编排内容）

### 8.1 两个数据源

| 数据源 | 位置 | 谁维护 |
|---|---|---|
| **主题自有内容** | 面板「主题设置 → 首页设置」页 + 主题 `lang/*/home.php` | 主题开发者 / 运营 |
| **编排内容** | PageBuilder 设计器 → 保存到 `theme_layouts` | 运营（通过设计器） |

### 8.2 原生区块为什么是「逐字段回落」

原生区块的 `content` 初始是 `[]`。如果插件在解析时给空字段填上注册表 `default`（主题 lang 文案），那么：

- 用户在「主题设置」页把标题改成「按灵感选购」；
- 但编排里 `content.title` 被填成了 lang 默认「按心情选购」→ **面板的改动被遮住了**。

所以原生区块的解析走 `fillDefaults = false`：**空的字段保持空**，让 partial 逐字段回落到主题设置面板。

副本则相反：副本是「独立完整区块」，需要自带头像，所以 `fillDefaults = true`，空字段回落注册表默认文案。

### 8.3 编辑器里的预填规则

`Views/design/editors/layout-section.blade.php`：

| 实例类型 | 编辑器里字段的初始值 |
|---|---|
| 原生（`id === 'sec_'+code`） | **不预填**。留空 = 保持主题设置面板当前值 |
| 副本 | 预填 `field.default`（注册表默认值） |

原生区块的编辑器顶部还会显示一条提示 + 「恢复主题默认」按钮。

### 8.4 原文案参考（`reference`）

字段为空时，编辑器把 `reference[locale]` 作为**灰色占位符**显示 —— 就是「当前实际生效的文案」。

这解决了运营的经典痛点：「我不知道这段文字在主题的哪里，改了会影响什么」。有了参考文案，一眼就能对照。

> 参考文案按**前台语言**计算（`front_locale_code()`）。若后台管理员语言与前台默认语言不同，看到的是前台的文案。

### 8.5 列表级回落（v2 词表）

标量字段是**逐字段**回落（编排 → 面板 → lang）。列表字段是**整体**回落 —— 列表要么有一份，要么没有，
不能一行一行地混着回落：

```
编排里的列表  →  主题设置面板的列表  →  主题 lang 的列表
```

| 实例 | 编辑器里的初始值 | 前台渲染 |
|---|---|---|
| 原生（`id = sec_{code}`） | 字段声明了 `reference`（v2.0.1）→ 显示**参考行**（虚线灰底 + 提示条，行 = 面板当前值 > lang 默认）；没声明 → 空列表（`fillDefaults = false`，数据仍不预填） | 编排空 → 面板 → lang |
| 副本 | **预填**注册表 `default`（`fillDefaults = true`）→ 编辑器里直接是主题 lang 默认的那几行 | 编排有值 → 用编排 |

> **参考行只是显示层（v2.0.1）**：原生区块的 content 仍为空 = 前台继续跟随
> 主题设置面板。运营改动任意一条（编辑 / 加行 / 删行 / 移动）→ 组件
> **emit 整个列表** = 接管，灰调与提示条消失，此后面板的改动不再影响这个
> 列表；「恢复主题默认」清空 content → 回到参考行显示。
>
> 没声明 `reference` 的列表行为与引入 `reference` 之前完全一致（空态 + 「添加一条」；
> 留空 = 「我不接管，主题设置面板说了算」）。
>
> 声明方式：与 `default` 同形的**行数组**，取「主题设置面板当前值 > lang
> 默认」。参考实现：lindenhouse 的 `lh_registry_list_reference($key,
> $itemFields)`（`setup/sections.php` helper 区），多语言子字段同样要
> 逐语种 zip 成 `{locale: text}`。


---

## 9. 契约七：模块宽度与主题内容宽度

### 9.1 问题

插件的预设模块（图文左右布局、产品列表、幻灯片…）在后台有一个「模块宽度」选项：

| 选项 | 前台容器类 | 实际宽度 |
|---|---|---|
| 窄屏 | `container` | 框架默认（Bootstrap，≥1400px 视口时 1320px） |
| 宽屏 | `container-fluid` | 100% 通栏 |
| 全屏 | `swiper-fullscreen` | 通栏（幻灯片专用） |
| **主题宽度** | **主题自己声明的容器类** | **与主题区块完全一致** |

多数主题的内容宽度不是 1320px。比如 lindenhouse 的内容宽度是 **1440px**（`--lh-container`），主题自己的区块用 `.lh-container`；而插件模块默认落在 `container-fluid`（100%）或 `container`（1320px）——两边对不齐，模块和主题区块并排时左右边缘错开。

### 9.2 主题侧怎么声明（一行）

主题在自己的运行时文件（`boot.php`）里注册一个 filter，把**自己的内容容器类**告诉插件：

```php
// themes/{code}/boot.php 或 setup/boot.php 的返回闭包里
listen_hook_filter('page_builder.content_width_class', function ($class) {
    return 'lh-container';   // 主题自己的内容容器类
}, 20);
```

> **priority 必须传显式值**（如 `20`）。不传会走 `plugin_caller_priority()`，它按 `debug_backtrace()` 取调用方类名 —— 主题里调用取不到，会报错。

**声明的一定要是「内容容器类」，不是「宽度数字」。** 插件渲染时直接把类名写进 `class="..."`，所以这个类必须自带：内容宽度 + 左右留白（gutter）+ 居中。用宽度数字反而会对不齐（留白宽度不同）。

lindenhouse 的写法：

```scss
.lh-container {
  width: 100%;
  max-width: var(--lh-container);   /* 1440px */
  margin-inline: auto;
  padding-inline: var(--lh-gutter);  /* 24px */
}
```

### 9.3 插件侧怎么用

`pb_get_width_class()` 遇到 `width = 'theme'` 时，返回主题声明的类；主题没声明就回落 `container`：

```php
// plugins/PageBuilder/helpers.php
function pb_get_width_class(?string $width = 'wide'): string
{
    switch ($width) {
        case 'full':  return 'swiper-fullscreen';
        case 'wide':  return 'container-fluid';
        case 'theme': return pb_theme_content_width_class();   // 主题声明的类
        case 'narrow':return 'container';
        default:      return 'container';
    }
}
```

模块 partial 不用改 —— 它们本来就是 `{{ $content['width_class'] ?? pb_get_width_class($content['width'] ?? 'wide') }}`，`width_class` 由 `DesignService::handleModuleContent()` 统一算好。

### 9.4 没有声明的主题会怎样

回落 `container` —— 和「窄屏」等宽。这对「本来就用 Bootstrap `.container` 的主题」是正确的（主题区块也是 `.container`）；只有**自定义了内容宽度**的主题才需要声明。

**判断要不要声明**：打开前台首页，比较主题区块的左右边缘和 `.container` 的左右边缘。差得出来（比如 1440 vs 1320）就要声明。

### 9.5 自检

```bash
# 1) 主题声明的类确实被用上了
grep -rn "page_builder.content_width_class" themes/{code}/boot.php themes/{code}/setup/boot.php

# 2) 模块编辑器的宽度选项有四项
grep -c "lang.theme_width" plugins/PageBuilder/Views/design/editors/*.blade.php
```

前台验证：后台把某个模块的宽度选成「主题宽度」，保存后看前台 —— 模块左右边缘应与主题区块（同一行的其它区块）完全对齐。

---

## 10. 字段词表 v1 / v2 / v3 / v4 / v5 与内容建模建议

### 10.1 十种字段类型

v1 的六种（`locale-text` / `locale-textarea` / `image` / `link` / `switch` / `number`）
继续有效；**v2 新增 `text` 与 `list`**；**v3 新增 `select`**；**v4 新增 `entity`**；
**v5 让 `entity` 能进 `list` 子行**（类型数量不变，还是十种，只是 `entity`
不再只能独立成字段）。

| type | 编辑器组件 | 存储形态（原始） | 传入 partial（规范化后） | 适用 |
|---|---|---|---|---|
| `locale-text` | `locale-field`（单行） | `['zh-cn' => '…', 'en' => '…']` | 当前语言的**字符串** | 标题、眉题、按钮文字 |
| `locale-textarea` | `locale-field`（多行） | 同上 | 当前语言的**字符串** | 正文、描述（允许 HTML） |
| `image` | `single-image-selector` | 路径/URL 字符串（主题注册表默认值可写主题相对路径 `images/...`，设计器预览按当前主题静态资源根解析） | 字符串 | 配图、背景图 |
| `link` | `link-selector` | `{type, value, new_window}` | 同左 | 按钮跳转 |
| `switch` | `el-switch` | bool | bool | 开关型选项 |
| `number` | `el-input-number` | 数字 | int/float | 数量、列数 |
| `text` | `el-input`（单行） | 字符串 | **字符串（语言无关）** | 图标类名（`bi-flower1`）、slug、CSS 类名 |
| `list` | `list-field`（可增删 / 可上下移动的子行编辑器） | 行数组 `[{子字段}, …]` | 行数组（每行按 `item_fields` 逐个规范化） | 多条「图标 + 文字」信任条、数据行 |
| `select` | `el-select`（可清空下拉） | 字符串 | **字符串（语言无关）；不在 options 里 → `''`** | 版式开关：图左/图右、深色/浅色、风格变体 |
| `entity` | 迷你列表 + 官方 `panel-entity-picker-dialog` 弹窗 | **ID 数组** `[101, 102]` | **行数组 `[{id, name, image, url, code}, …]`**（插件已解析站点数据） | 精选商品 / 品牌 / 文章 / 单页等站点数据引用 |

**`text` 为什么单独存在**：`locale-text` 是**多语言**字段 —— 存的是 `{locale: text}`，
按当前语言取值。图标类名（`bi-flower1`）在所有语言里都一样，用 `locale-text` 会：
① 每个语种都要重复填一遍；② 非默认语种没填就取不到（回落到任意非空值，运气好才不丢）。
**语言无关的纯字符串一律用 `text`。**

**`list` 的子字段类型**：`locale-text` / `locale-textarea` / `image` / `link` / `switch` /
`number` / `text` / `select` / **`entity`（v2.0.1 起）** —— **不能是 `list`**
（列表不能嵌套列表）。
`item_fields` 里写错类型的子字段会被**跳过并记 warning**，不会让整个区块炸掉；
一个可用子字段都没有的 `list` 字段会被整条丢弃；
**没有 options 的 `select`（顶层或子行）同样整条丢弃 + warning**；
**`entity` 子字段的 `entity_type` 不在 6 类白名单 → 丢的是那一个子字段**
（其余子字段与所有行照常），与顶层 `entity` 字段同口径。
**每一栏都要有人消费**：图标这类由主题固定渲染的内容不要声明成子字段（§3.5 规则 6）——
每多一栏，列表行就窄一分，运营还会改了没效果。

**子字段的 `description`（v2.0.1 起）**：`item_fields` 里每个子字段都可以声明
`description`，设计器在该子字段控件上方渲染 info 提示块（与顶层字段同款样式）。
图片子字段建议写清「前台展示区尺寸 / 比例 + 建议上传分辨率」，例如
「前台 4:3（桌面约 340×255 px），建议上传 1200×900 px；保持 4:3 不会被裁剪」。
子字段标签从 v2.0.1 起改为**置顶**排列（控件占满侧栏整行宽度），窄侧栏里输入框
与多行文本不再被左侧标签列挤压。

**`select` 的语义（v2.0.1）**：声明时给 `options`（每条 `{value, label, label_key?}`，
label 缺省取 value），partial 拿到的是**语言无关的字符串**，自己按值分支排版：

```php
['name' => 'layout', 'type' => 'select', 'label' => '版式', 'options' => [
    ['value' => 'full',  'label' => '全屏'],
    ['value' => 'split', 'label' => '左右分栏'],
]],
```

- 字段留空 / 值不在 options 里 → partial 拿到 `''` —— **空值就是「回落主题默认」的
  信号**，partial 自己决定默认排版。主题改版删掉旧选项时，编排里的残值自动退化成
  空值回落，不会把死值漏给 partial
- 默认排版别用 `default` 锁死——留空回落才是原生区块「未接管跟面板」语义的一部分；
  副本（新插入）需要预填版式时再给 `default`
- 运营改了没效果的选项不要声明（§3.5 规则 6 同样适用于 select）

```php
'fields' => [
    [
        'name'        => 'items',
        'type'        => 'list',
        'label'       => '信任条目',
        'default'     => lh_registry_list_default('trust', $trustItemFields),      // 行数组
        'reference'   => lh_registry_list_reference('trust', $trustItemFields),    // 当前生效的行（v2.0.1）
        'min'         => 0,
        'max'         => 12,
        'item_fields' => [
            ['name' => 'icon',  'type' => 'text'],        // 语言无关
            ['name' => 'label', 'type' => 'locale-text'], // 每行各自带多语言
        ],
    ],
],
```

> **`default` 怎么来**：lang 里每个语种文件各有一份列表，多语言子字段要**逐语种 zip 成
> `{locale: text}`**（参考实现：lindenhouse 的 `lh_registry_list_default($key, $itemFields)`，
> 见该主题 `setup/sections.php`）。注意别用「只返回字符串」的 trans 包装去取 —— 数组
> 会被整个丢掉，默认值永远是空的，副本预填不出一行。直接把单语种数组拿来当默认也能跑
> （插件的语言回落链会兜住，见 §10.2），但副本在所有语种都渲染同一份文案。
>
> **`reference` 怎么来（v2.0.1，可选）**：与 `default` 同形的行数组，取「主题设置面板
> 当前值（存过就非空）> lang 默认」。原生区块未接管时编辑器显示这些行，运营能逐条改；
> 改任意一条 = 接管整个列表（§8.5）。参考实现：lindenhouse 的
> `lh_registry_list_reference($key, $itemFields)`。不声明也不影响运行 —— 没声明的
> 原生列表保持空态。

**`entity` 的语义（v2.0.1）**：引用**站点数据**（商品 / 分类 / 品牌 / 文章 / 文章分类 /
单页，共 6 类），声明时给 `entity_type`（必填，白名单外整条字段丢弃 + warning）
和 `multiple`（缺省 `true` 多选；`false` 单选，选择即替换）：

```php
['name' => 'products', 'type' => 'entity', 'label' => '精选商品',
 'entity_type' => 'product', 'multiple' => true],
```

- **存储**：编排 content 里只存一列 ID（`[101, 102]`）。ID 是站点数据，跨环境
  （导入演示 / 换库）必然漂移，所以 **`default` 一律被插件强制置 null** —— 主题
  在声明里写默认 ID 也会被丢弃，副本预填请走 `preset`（同样不推荐放 ID）
- **partial 拿到的**：插件**已解析**的行数组 `[{id, name, image, url, code}, …]`：
  `name` 按当前语言取标题（翻译缺失回落任意非空语种），`image` 原图地址（无图
  `''`），`url` 前台链接（分类 / 文章分类走 slug 路由，其余走模型 URL 访问器），
  `code` 仅 product 有值（SPU 优先），其余类型为 `''`
- **空数组就是「回落主题默认」的信号**（与 select 的空值回落同语义）：字段没选、
  存的 ID 对应的实体已被删除 → 行数组为 `[]`，partial 自己决定默认展示（比如
  取主题自己的商品列表逻辑）。**被删除的实体自动从行数组里剔除**，不会漏出死 ID
- **编辑器交互**：迷你列表（缩略图 + 名称 + 编码 + 上移 / 下移 / 删除）+
  「选择」按钮，弹**官方 `panel-entity-picker-dialog`**（插件自带桥接，设计器
  Vue 2 与弹窗 Vue 3 通过一次性隐藏 iframe + postMessage 隔离，主题侧无感知）；
  桥接组件未加载时按钮禁用并提示，不会白屏
- **范围**：没有 `min` / `max`；不做输入联想（选全靠弹窗）。
  **v2.0.1 起 `entity` 也可以作 `list` 的子字段**（见下）

**`entity` 进 `list` 子行（v2.0.1）**：列表行里的站点数据引用 —— 每行各自挑
自己的商品 / 文章，语义与顶层 `entity` 字段**完全一致**：

```php
['name' => 'items', 'type' => 'list', 'label' => '推荐位', 'item_fields' => [
    ['name' => 'title',   'type' => 'locale-text'],
    ['name' => 'product', 'type' => 'entity', 'entity_type' => 'product'],
]],
```

- **声明**：子字段照样给 `entity_type`（必填，6 类白名单，不在白名单 → **丢这一个
  子字段**）+ `multiple`（缺省 `true`）；`default` 一律被强制置 null
- **存储**：行的该键存 **ID 数组**（`[101, 102]`），与顶层字段同一套格式
- **partial 拿到的**：行里该键是**已解析的行数组** `[{id, name, image, url, code}, …]`
  —— 和顶层字段的形态一模一样，partial 不用写两套取值代码
- **查询次数**：解析整张列表时，**所有行、同一 `entity_type`** 的 ID 聚合成
  **一次** provider 查询（12 行 1 次，不是 12 次）；不同 `entity_type` 各一次
- **编辑体验**：子行内也是同一套迷你列表 + 官方选择弹窗（与顶层字段**同一个
  组件**，UI 与交互流程全主题一致）；每行各自持有自己的回显缓存，**行间不串**
- **老主题零影响**：不声明 `entity` 子字段的主题，行为与 `entity` 进 `list` 子行之前完全一致


### 10.2 多语言字段的语言回落链

`ThemeContentResolver::localized()`：

```
当前语言  →  前台语言  →  任意一个非空值  →  ''（空串）
```

**注意**：如果只填了 `en` 而当前语言是 `zh-cn`，会回落成 `en` 的内容 —— 不会空。

### 10.3 v5 仍然表达不了的类型，怎么处理

| 需求 | v2 能表达吗 | 建议做法 |
|---|---|---|
| 多条「图标 + 文字」的列表 | ✅ `list` | `type => 'list'` + `item_fields`（见 §10.1）；主题设置面板作为兜底（§8.5） |
| 幻灯片列表 | ✅ `list` | 子字段用 `image` + `locale-text` + `link`；列表里不要再套列表 |
| 商品 / 品牌 / 文章 / 单页列表 | ✅ v4 `entity` | `type => 'entity'` + `entity_type`（6 类，见 §10.1）—— 存 ID、插件代解析站点数据；需要复杂排版（轮播 / 详情卡）时也可以用插件自带模块 |
| 每行各自挑不同的商品 / 文章（列表里带站点数据） | ✅ v5 `list` + `entity` 子字段 | `item_fields` 里给一个 `type => 'entity'` 子字段（v2.0.1 起，见 §10.1）；语义与顶层 `entity` 完全一致 |
| 富文本（HTML） | ✅ 用 `locale-textarea` | partial 用 `{!! !!}` 输出 |
| 单选下拉 | ✅ v3 `select` | `type => 'select'` + `options`（见 §10.1）；二值也可以用 `switch` |
| 多层嵌套（列表里的对象里再套对象） | ❌ | 拆成多个字段或多个区块；实在表达不了就把区块设为不可编辑 |

> **核心策略**：**能表达成「一个标量 / 一段文案 / 一张图 / 一列行」的，就做成可编辑字段；表达不了的（多层嵌套结构），就整个区块设为不可编辑，内容留在主题设置面板。**

设计器里这类区块的铅笔按钮会变成一个提示弹层，不会给出空白编辑器。弹层说「这个区块的内容由主题维护」，
**跳转按钮由主题自己声明**（`content_note` + `settings_url`，见 §10.5）—— 插件不替主题猜内容放在哪，
没声明就没有跳转按钮，而不是给一个可能落空的链接。

### 10.4 `preset` / `presets` 的用法

`preset` 是「**新插入的副本**的初始内容」。

```php
'preset' => [
    'title' => ['zh-cn' => '限时特惠', 'en' => 'Limited Offer'],
],
```

- 优先级：`preset` > `default`（`resolve()` 里 preset 值非空就不填 default）。
- 适合「同一个区块插入多次但文案要不一样」的场景，比如「限时特惠」「新品上市」两个 hero 副本。
- 留空 `[]` → 副本跟随主题自有内容。

**多成品预设 `presets`（v2.0.1，可选）**：一个区块在画板里展开成**多个成品条目**
（Shopify 式「插入即成品」），每条带自己的标题和完整预填内容：

```php
'presets' => [
    ['title' => '横幅 · 全屏', 'content' => ['layout' => 'full', 'title' => ['zh-cn' => '…', 'en' => '…']]],
    ['title' => '横幅 · 左右分栏', 'content' => ['layout' => 'split', 'title' => ['zh-cn' => '…', 'en' => '…']]],
],
```

- `title` 是**画板里直接显示的字符串**，多语言站建议经主题 trans 按当前语言取；
  **多 preset 时 title 必须可区分**，否则画板出现同名条目
- `content` 形态与副本 content 相同（locale 字段给 `{locale: text}` map，list 字段
  可以**预排整表行**——插入自带内容，运营在其上增删改）
- 没声明 `presets` → 单数 `preset` 兜底成一个匿名条目（行为与早期单数形态完全一致）；
  声明了 `presets` → 单数 `preset` 被忽略（归一化 `preset` 键 = 第一条 content，
  老读取方零感知）
- 非法条目（非数组）丢弃 + warning；输出保证至少一条

> **拖拽与点击插入同一个成品（插件 v2.0.1 修订）**：画板成品条目的**拖拽**
> 与**点击**两条插入路径都带 `preset_index` —— 拖「横幅 · 左右分栏」和点它，
> 插进去的是同一份 content（此前拖拽路径没带下标，永远插第一个成品）。
> 另外：删掉原生实例后再点成品条目，**成品区块**（插件成品包）恢复的是该成品的
> 预填内容（成品区块没有主题面板可回落，空内容前台是空白）；**普通主题区块**
> 恢复语义不变（空内容 = 回落主题设置面板 / 主题 lang）。

### 10.5 不可编辑区块的「内容位置声明」（`content_note` / `settings_url`）

**什么时候用**：区块的 `fields` 是空的（内容是词表表达不了的复合结构，见 §10.3），
内容由主题自己的后台页面维护。这时设计器里的铅笔不能给空白编辑器，也不能假装知道内容在哪。

> **一旦区块声明了 `fields`（哪怕只有一个），铅笔就直接进字段编辑器**，`content_note` /
> `settings_url` 不再生效 —— 内容已经在设计器里能改了，再弹「内容在别处维护」是多余的。
> 这两个键是**不可编辑区块专用**的。

**声明形态**（写在区块条目里，与 `fields` / `preset` 同级）：

```php
[
    'code'         => 'trust',
    'view'         => 'home.sections.trust',
    'fields'       => [],          // 不可编辑
    'content_note' => '信任条（4 条图标 + 文字）在「主题设置 → 首页设置 → 信任条」里维护。',
    'settings_url' => 'themes_settings.index#tab-setting-home',
]
```

| 键 | 说明 |
|---|---|
| `content_note` | 一句话说明内容在哪维护。建议走主题 lang（`home.section_notes.{code}`），跟着主题语言走 |
| `settings_url` | 那个地方的地址。**可带 `#锚点`**（插件原样保留在 URL 末尾） |

**`settings_url` 的解析规则**（`Support/ThemeContentLocation::resolveUrl()`）：

| 写法 | 结果 |
|---|---|
| `themes_settings.index` | panel 路由名 → `panel_route()` 生成的绝对地址 |
| `themes_settings.index#tab-setting-home` | 同上 + 锚点保留在末尾 |
| `/panel/themes/settings` | 站内相对路径 → 原样 |
| `https://example.com/docs` | 绝对 http(s) 地址 → 原样 |
| 不存在的路由名 / `javascript:` / `data:` / 空 | **解析为空 → 弹层不给跳转按钮** |

> **路由不存在就不给地址**，绝不回落到「panel 首页」这种看着能点、其实不对的链接。

**弹层的四种表现**：

| `content_note` | `settings_url` | 弹层内容 | 按钮 |
|---|---|---|---|
| 有 | 有 | note + 「内容由主题维护」说明 | 前往编辑 + 取消 |
| 有 | 无 | note + 说明 | 仅取消 |
| 无 | 有 | 「内容由主题维护」说明 | 前往编辑 + 取消 |
| 无 | 无 | 「主题没有声明编辑入口」 | 仅取消 |

**锚点要主题自己兑现**：Bootstrap 的 tab 不会因为地址栏里的 `#fragment` 自动激活。
主题想在深链跳转时直接落到某个 tab，就在自己的设置页里加一小段脚本，按 `location.hash`
找到对应的 `data-bs-target` 并激活（参考实现：`themes/lindenhouse/views/panel/settings_home_nav.blade.php`）。

### 10.6 效果档位（`reveal` / `hover`，插件 v2.0.1 起可选跟进）

**是什么**：插件发布的全主题共享效果层。主题用 **select 字段**声明效果档位
（不新增字段类型，词表不变），区块的 section 根元素回显一行 helper，前台就
多出一套进场 / 悬停动效——全部由插件的 `effects.css` / `effects.js` 接管，
主题零 JS、零 CSS 负担。

**opt-in 红线**：不声明效果字段 = 前台一个多余字节都不加（插件只在页面存在
合法效果值时注入资产）。存量主题什么都不用改。

**效果目录**（插件侧唯一权威：`Support/ThemeEffectCatalog`）：

| 字段名 | 类型 | 允许值 | 效果（来源） |
|---|---|---|---|
| `reveal` | select | `up` / `down` / `left` / `right` / `zoom` / `fade` | 进场揭示：进入视口淡入，同组兄弟 +120ms 错峰（web-effects 034）；**超高目标不会永久隐藏**（可见 15% 面积不可达时按 120px 绝对高度兜底） |
| `reveal` | select | `mask` | 逐词遮罩上推进场（JS 拆纯文本词盒；带子元素自动降级普通淡入）（web-effects 035） |
| `reveal` | select | `wipe` | 遮罩扫描擦除揭示：色块两段式扫过 + 图 1.25→1 推近归位（web-effects 030；元素会被加 `overflow:hidden`，别与 `hover: lift` 同元素声明，投影会被裁） |
| `hover` | select | `lift` / `zoom` / `color` | 悬停微交互：浮起投影 / 图片推镜 / 文字变色（web-effects 015 / 012 / 009） |
| `countup` | select | `on` | 数字滚动：进视口 30% 后 0→终值，2s easeOutCubic 只播一次；**数字元素自己挂钩子**，HTML 先写终值保 SEO（web-effects 008）；**元素级字段 —— 容器属性不承载它**（见下方说明）；引擎只改写元素内的**文本节点**，单位 / 标签等子标记保留 |
| `parallax` | select | `fixed` | 固定背景视差横幅：背景钉在视口坐标系；≤1024px 与 reduced-motion 回退 scroll；**背景图由主题设在元素上**（web-effects 040） |

**主题侧接入三步**：

```php
// 1. 注册表里声明效果字段（与其它字段并列，label 走主题 lang）
['name' => 'reveal', 'type' => 'select', 'label' => '进场动效', 'default' => '',
 'options' => [
     ['value' => '',     'label' => '无'],
     ['value' => 'up',   'label' => '上浮'],
     ['value' => 'fade', 'label' => '淡入'],
     // ... 值必须取自上方效果目录白名单
]],
```

```blade
{{-- 2. section 根元素回显钩子（值为空串时输出空，无副作用）--}}
<section class="hero" {!! pb_effect_attrs($content) !!}>
```

```blade
{{-- 3. hover 类微交互挂在想生效的元素上（根元素或每张卡片的包装层）--}}
<div class="card-wrap" {!! pb_effect_attrs(['hover' => $content['hover'] ?? '']) !!}>
```

> `pb_effect_attrs()` 值校验走效果目录白名单：空值 / 脏值 / 手工改 JSON 塞进来的
> 未知值一律输出空串，脏数据到不了前台。

> **「无」选项会被保留（插件 v2.0.1 修订）**：效果档位字段（`reveal` / `hover` /
> `countup` / `parallax`）的**第一个空 value 选项**（`['value' => '', 'label' => '无']`）
> 会被注册表保留下来 —— 它是「不挂效果」的显式表达，丢了的话设计器下拉里只剩
> 具体档位，管理员想回到「无」只能点清空按钮。其它 select 字段沿用既有契约
> （空 value 选项照旧丢弃）。所以上面那段声明**照写即可**，不用改。

**容器级 vs 元素级（插件 v2.0.1 修订）**：`pb_effect_attrs()` 只输出**容器级**
钩子 —— `reveal` / `hover` / `parallax`。`countup` 是**元素级**字段：数字滚动
引擎只改写元素内的文本节点，把钩子打在区块容器上会把容器子节点整个抹平
（整块统计带塌成一行裸文字）。所以：

- 容器上**不要**指望 `pb_effect_attrs($content)` 帮你输出 `data-pb-countup`；
- 数字元素自己挂：`data-pb-countup`（属性无值即可），HTML 先写终值保 SEO；
- 主题侧只声明 `countup` 字段、不挂元素钩子 = 数字静态显示（不算 bug）。

**卡片网格档位（`pb-cards` 修饰类，插件 v2.0.1 批次 4 起）**：hover 效果默认
挂在哪个元素就作用于哪个元素；当钩子挂在**网格容器**上时，给容器加 `pb-cards`
修饰类，效果会自动切到**直接子卡片**（bootstrap col 级）——悬停一格只浮一格，
且与主题卡片内部标记完全解耦：

```blade
{{-- 网格容器：pb-cards + hover 钩子，效果作用于每个子卡片列 --}}
<div class="row pb-cards" {!! pb_effect_attrs(['hover' => $content['hover'] ?? '']) !!}>
```

不带 `pb-cards` 的存量 partial 行为不变（插件 CSS 用 `:not(.pb-cards)` 守卫
元素级规则）。插件旧版模式的产品模块 partial（`front/partials/product-list`）
已内置此模式；`data-pb-hover="color"` 在网格档下作用于子卡片文字色。

**工程红线（插件已兑现，主题侧扩展效果时同样要守）**：
- 装饰只动 `transform` / `opacity`；
- 进场初始隐藏挂在 JS 标记类 `.pb-fx` 下（无 JS / 旧浏览器内容一个不少）；
- hover 只在 `@media (hover: hover)` 生效，触屏不粘滞；
- `prefers-reduced-motion` 全量降级；
- 颜色经 CSS 变量继承主题令牌（`--pb-hover-color` 等），插件不写死品牌色；
- 效果 JS 监听 `pb:section-updated`（契约六），设计模式局部刷新后照常工作。
- 档位挂在 `<a>` 上时（`lift` / `zoom`），插件在 `effects.css` 里把该链接**块级化**
  —— inline 链接的 `transform` 不生效（lift 看不到效果）、`overflow:hidden` 也不
  裁剪（zoom 的图会溢出压到相邻图片）。

**主题可调令牌**：`--pb-reveal-distance`（默认 24px）、`--pb-reveal-duration`
（默认 .7s）、`--pb-hover-color`（`hover: color` 的悬停目标色，插件默认
`#1d1d1f` 中性深灰 —— 不设默认色会回落 `currentColor`，选 color 档位完全不变色；
建议主题覆盖成自己的品牌强调色）、
`--pb-wipe-color`（`reveal: wipe` 的遮罩色，未设回落 `--pb-hover-color`，再回落中性深灰）。

**自检**：
1. 效果字段 options 值全部在效果目录白名单内（注册表不产生 warning）。
2. 声明效果后，前台 section 容器出现 `data-pb-reveal` / `data-pb-hover`，
   `<head>` 里出现 effects.css / effects.js。
3. 禁用 JS 刷新，内容完整可见。
4. 系统开启「减少动效」后无位移类动画。

### 10.7 成品区块包（`PageBuilder::front.sections.*`，插件 v2.0.1 起**通用模块**——零主题注册）

**是什么**：插件发布的**通用成品区块**——视图、交互、样式、字段声明、成品预填
全由插件提供（`Views/front/sections/*.blade.php` + `sections.css/js` +
`Support/SectionPack`）。**插件认契约不认主题名**：区块包对所有适配主题一致
可用，不存在主题特例。

**v2.0.1 起（#31）：成品区块进插件通用模块库，主题零注册**

- 成品区块与幻灯片 / 富文本**同走插件模块库**：首页编排画布的「模块」分组、
  任意单页的设计器都能直接看到并拖入——**任意页面拖了就能用**；
- 拖入即有内容：模块默认 content 取该区块第一个 preset（成品预填），
  成品区块没有主题设置面板可回落，空内容前台是空白；
- 编辑走**通用字段编辑器**（`layout-section-editor`）：字段 schema 来自插件侧
  声明，与主题区块同一套字段词表 UI；
- 全主题一致可用，不依赖主题在 `setup/sections.php` 里注册任何 `pb_*` 区块；
- 资产（`sections.css/js` + `effects.css/js`）由插件按页面内容 opt-in 注入，
  **首页编排 / 单页构建器 / 老主题首页构建器**三条渲染路径一致：页面含 pack
  区块或合法效果值才注入，未用零字节。

**主题侧 `pb_pack_section()` 注册口仍在——降级为「覆写 / 定制」手段**

- 想改标题 / 图标 / 字段标签 / 成品预填内容（`overrides`），或想把区块固定在
  首页编排的「主题区块」分组里（作为主题 section 出现、可配合主题覆写字段）
  时才在注册表里注册；**不注册也能在模块组用**。
- 设计器模块库按 **code 去重**：主题注册了同 code → 该区块**只在「主题区块」
  组**出现（主题覆写生效，模块组不再重复上架）；没注册 → 在「模块」组出现。
  同一 code 绝不两处重复。
- 注册一行搞定，字段声明与 presets 不用抄（权威目录 `Support/SectionPack`）：

```php
// setup/sections.php —— 仅当需要覆写/定制时才写
'sections' => [
    pb_pack_section('pb-trust-badges'),
],
```

`pb_pack_section($code, $overrides = [])` 返回一份可直接注册的完整声明
（`code` / `title` / `view` / `fields` / `presets`）。要换成主题自己的字段
标签或预填内容，传 overrides（只覆盖要改的键，其余走插件侧目录）：

```php
pb_pack_section('pb-stats-band', [
    'title' => __('theme.stats_band'),   // 设计器里的区块名
    // 'fields'  => [...],               // 要改字段标签/默认值时才传
    // 'presets' => [...],               // 要改成品预填内容时才传
]),
```

**可用区块**（清单权威：`Support/SectionPack::CODES`；`ThemeEffectCatalog::SECTION_PACK`
是内置清单的公开镜像，两者必须一致 —— 资产注入判定本身查目录，#34 起内置与
外部注册一视同仁）：

| code | 一句话 | 字段面（目录已含，主题不用重写） |
|---|---|---|
| `pb-logo-marquee` | logo 墙无缝跑马灯（hover 暂停 + 边缘渐隐） | `title`(locale-text) + `logos`(list: image / name) |
| `pb-stats-band` | 统计数字带（countup 内建） | `title`(locale-text) + `stats`(list: value / suffix / label) + `countup`(select) |
| `pb-timeline` | 交替旅程时间轴（桌面交替 / 移动单栏） | `title`(locale-text) + `items`(list: year / title / text) |
| `pb-compare-slider` | 前后对比跟随滑块（指针拖拽） | `before_image` / `after_image`(image) + `before_label` / `after_label`(locale-text) |
| `pb-expanding-panels` | 横向手风琴（hover/focus 展开，移动堆叠） | `panels`(list: image / title / text) |
| `pb-trust-badges` | 信任徽章条（图标圆底 + 标题 + 说明，整条可配链接） | `title`(locale-text) + `badges`(list: icon / title / text / href) |
| `pb-testimonials` | 客户之声引语卡栅格（引语大字 + 头像 + 署名） | `title`(locale-text) + `quotes`(list: quote / name / role / avatar) |
| `pb-cta-band` | 询盘转化横幅（标题 + 副标题 + 按钮，可配背景图与遮罩） | `title` / `subtitle` / `button_text`(locale-text) + `button_link`(link) + `background`(image) + `overlay`(switch) |
| `pb-origin-map` | 产地航线地图（点阵世界地图 + 航线描线动画） | `title` / `subtitle`(locale-text) + `routes`(list: origin / destination / label) |

**每个区块都自带 `reveal` / `hover` 效果档位字段**（select，值域走效果目录
白名单，见 §10.6）——注册即得动效能力，主题零额外声明。区块包 v1 手写声明的
主题**不受影响**（旧声明继续有效），但那些区块拿不到 v2 的效果档位字段。

**多语言文案取值（#33 起）**：区块内容里的 `locale-text` / `locale-textarea`
字段（顶层与 `list` 行内子字段都算）按 **当前语言 → 前台语言 → 任一有值语种**
回落，**空串不算值** —— 设计器里没填的语种存空串，若空串直接命中回落，
换到那个语种看前台就是一片空白。全语种皆空 → 取空串。主题区块路径与成品区块
路径**同一套规则**，主题 partial 直接用 `$content['xxx']` 即可，不必自己写回落。

**链接字段取值（`link` 类型）**：`pb-cta-band` 的 `button_link` 与
`pb-trust-badges` 的 `href` 都是 `link` 类型字段。设计器产出的链接对象是
`{type, value, new_window, text?}` —— **URL 存在 `value` 里**（`link` 键恒为空串；
那是插件**模块**管线解析后的形态，section 管线不解析）。区块视图统一用插件侧
取值器：

```php
$link = pb_content_link($content['button_link'] ?? null);
// ['url' => 'https://example.com/contact', 'new_window' => true]
```

实体型链接（产品 / 分类 / 单页 / 品牌）由核心 `Link` 服务解析，插件不拼 URL；
解析不出（实体下架 / 非法 type）回落 `$fallback`，不抛异常。**主题自写的
section 区块拿 link 字段也照此办理** —— 不要直接读 `$content['xxx']['link']`
（恒空 → 按钮永远 `href="#"`）。

**手写声明（v1 形态，仍受支持）**：

```php
[
    'code'  => 'pb-stats-band',
    'title' => __('theme.stats_band'),
    'view'  => 'PageBuilder::front.sections.pb-stats-band',
    'fields' => [
        ['name' => 'title', 'type' => 'locale-text', 'label' => '标题', 'default' => ''],
        ['name' => 'countup', 'type' => 'select', 'label' => '数字滚动', 'default' => 'on',
         'options' => [
             ['value' => 'on', 'label' => '开启'],
             ['value' => '',   'label' => '关闭'],
         ]],
        ['name' => 'stats', 'type' => 'list', 'label' => '统计项', 'min' => 2, 'max' => 6,
         'item_fields' => [
             ['name' => 'value',  'type' => 'locale-text', 'label' => '数字', 'default' => '12'],
             ['name' => 'suffix', 'type' => 'text',        'label' => '后缀', 'default' => '+'],
             ['name' => 'label',  'type' => 'locale-text', 'label' => '说明', 'default' => ''],
         ]],
    ],
    // 成品预填：画板成品区一条插入即得完整区块（强烈建议，
    // 否则空内容对访客渲染空——pack 区块没有主题面板回落）
    'presets' => [
        ['title' => '统计数字带', 'content' => [
            'countup' => 'on',
            'stats' => [
                ['value' => ['en' => '12'], 'suffix' => '+', 'label' => ['en' => 'Years']],
            ],
        ]],
    ],
],
```

插入成品 → 管理员改内容保存。资产（sections.css/js）由插件按需注入
（页面含区块包才注入），主题零 enqueue 负担。

**外部插件注册的成品区块（`page_builder.section_pack`）**：

区块包目录不限于插件内置清单（`SectionPack::CODES`）：其它插件可通过 hook
filter `page_builder.section_pack` 注册自己的成品区块。声明自持——`view` 用
该插件自己的视图命名空间（如 `CaseShow::front.sections.pb-case-list`），
`fields` / `presets` 由提供方插件给出。

- **效果档位字段自动继承（#34 起）**：外部区块与内置区块**同权** —— 插件自动
  追加 `reveal` / `hover` 两个效果档位字段（值域走效果目录白名单，与内置区块
  **逐字段一致**），外部插件不必自己知道插件效果层的字段名与值域：
  - 声明**自带**同名字段 → 插件**不覆盖**（提供方说了算）；
  - 声明写 `'effects' => false` → **显式关闭**（不追加；该标记只是声明级开关，
    不进注册声明、不进模块条目）。
- **外部注册的区块同样进插件通用模块库**（#31 起）：首页编排与任意单页的
  模块组都能拖入，默认 content 取第一个 preset，视图仍用声明里的提供方命名
  空间；首页编排实例保存时 `view_path` 白名单只接受插件自有命名空间，外部
  命名空间的实例按 code 回落解析到声明视图；
- 主题侧注册方式与内置区块完全一致，仍是一行（同样降级为覆写/定制手段，
  设计器按 code 去重）：

```php
// 例：CaseShow 插件提供案例列表区块（需要覆写时才注册；不注册也能在模块组用）
'sections' => [
    pb_pack_section('pb-case-list'),
],
```

- **资产注入按目录动态判定**（#34 起）：页面用了**任一**区块（内置或外部注册）
  → 注入插件侧 `sections.css/js`；判定查目录本身（`SectionPack::isPackCode()`），
  不再查内置清单的静态抄本 —— 外部区块也拿得到插件的区块包基础样式，
  提供方插件自己的 CSS/JS 仍由它自己负责，主题零 enqueue 负担不变；
  `Support/ThemeEffectCatalog::SECTION_PACK` 常量**保留**（可能被主题侧引用），
  退化为「内置区块清单」的公开镜像；
- 内置 code 不可被外部覆盖（重名声明被忽略并记日志）；坏声明（缺 view /
  非数组）跳过并记日志，画板不受影响；
- 未知 code 的 `pb_pack_section()` 返回空数组（注册表跳过并记日志，不炸画板）。

**硬性规则**：
- pack 区块**必须配 `presets`**：原生实例空内容不渲染（pack 没有主题面板回落），
  成品预填让插入即可用。走 `pb_pack_section()` 时 presets 由插件目录自动带上；
  模块库路径的默认 content 也取第一个 preset。
- 不要把 pack 区块的 `view` 写成主题视图路径——视图归插件维护，主题只声明字段。
- pack 区块的字段**值语义归插件**（改字段要改插件侧目录，主题间不漂移），
  **标签归主题**（用 overrides 定制）。
- 插件认契约不认主题名：全部区块对所有主题一致可用，主题之间不许出现
  「这个区块只有我能用」的差异。
- **主题零注册即可用**：模块库供给与主题注册解耦；注册只为覆写/定制，
  设计器按 code 去重，不存在「必须注册才出现」的闸门。

**主题可调令牌**：`--pb-pack-accent`（强调色，默认继承正文字色）、
`--pb-pack-bg` / `--pb-pack-fg`（区块底色 / 文字色，默认跟随主题页面）、
`--pb-pack-card-bg`（卡片底色，默认半透明灰）、
`--pb-pack-btn-fg`（CTA 按钮文字色，默认白）。
在主题 CSS 里给 `.pb-pack` 或单个区块类覆盖即可。

**产地航线地图（`pb-origin-map`）补充说明**：

- **城市词表归插件侧**（`Support/GeoCities`，约 60 个港口 / 产业带 / 市场城市）：
  注册表字段是 `select`，管理员从下拉里挑，**不用查经纬度**。词表是插件自有
  契约，所有主题一致；主题要加城市只能提插件侧需求，不许自己塞一份。
- **地图资产随插件发布**：`Public/images/front/world-dots.svg`（点阵世界地图，
  由 Natural Earth 110m 陆地轮廓栅格化而成，公开领域）。坐标系 1440×720，
  与词表投影 `GeoCities::project()` 严格一致 —— 航线端点落在地图上正确的位置。
  资产在页面里以 CSS 遮罩（`mask-image`）方式渲染，颜色随主题 `currentColor`，
  主题不用做任何事。重建资产：`node tools/build-dot-map.mjs`。
- **航线走短路径**（`Support/GeoRoute`）：经度差归一到 (-180, 180]，跨日界线的
  航线（|Δlng| > 180°，如宁波 → 洛杉矶）**向东/向西绕图**，不横穿欧亚大陆；
  绕出画布的那一段由一份平移 ±1440 的副本组（`.pb-map-arcs-wrap`）在图另一侧
  接续，航线在图内连续、不出图。
- **动画分工**：描线（`stroke-dashoffset`）与原点脉冲全走 CSS，JS 只在滚入
  视口 40% 时给容器加 `.is-in`（播一次）。`prefers-reduced-motion` 下航线
  直接完整显示、脉冲关闭。
- **窄屏**：地图保持 720px 最小宽度，容器横向滚动，标签放大——不让标签缩成
  蚂蚁。

**自检**：
1. 注册表声明后无 warning；设计器画板出现成品条目。
2. 插入成品 → 前台渲染正常，`<head>` 出现 sections.css / sections.js。
3. 未使用区块包的主题页面，前台无 sections 资产注入。
4. 移动端（≤768px）时间轴单栏、手风琴堆叠、跑马灯不停摆、信任徽章与引语卡单列。
5. 打开区块的 `reveal` / `hover` 档位 → 前台动效生效。

---

---

### 10.8 单页编排（`setup/page-sections.php`，插件 v2.0.1 起可选）

**是什么**：让主题声明哪些**系统单页**（`inno_pages` 里的 about / service / 自定义单页）
支持「主题区块编排」。声明后，这些单页在页面设计器里不再面对空白模板，而是直接
加载该页自己的区块注册表，像首页一样拖拽 / 编辑 / 复制 / 显隐 / 排序。

**主题侧三件事**：

1. **`setup/page-sections.php`**：返回 `slug => [区块code => 定义]` 映射（格式与
   `setup/sections.php` 完全相同，部分页可写各自的 `first` / `title` / `fields`）。
   没有该文件 = 该主题未启用单页编排，插件一切行为退回原样。
2. **区块 partial**：放 `views/pages/{slug}/sections/{code}.blade.php`（`view` 指定），
   取值走 `$content`（或 `wb_content($content)` 回落 lang）。**DOM id / aria 关联**
   用 `wb_section_id_suffix($instance ?? null, '{code}')`（或插件通用
   `pb_section_id_suffix`）加后缀，保证同区块复制成副本时不产生重复 id。
3. **单页驱动 `views/pages/{slug}.blade.php` 三态**：

   - 设计模式（`pb_is_design_mode()`）：输出 `<div id="page-modules-box" class="modules-box">`
     包裹 `@include('PageBuilder::front.layout-section', ...)`（用
     `pb_page_layout_items($slug)` 循环）；
   - 编排态（`pb_page_layout($slug)` 非空或 `pb_page_layout_emptied($slug)`）：按
     `pb_page_layout_items($slug)` 渲染（访客已过滤 `visible=false`，手动循环需自行跳过）；
   - 兜底态（插件停用 → helper 不存在 → 两个条件均假）：按原顺序 include partial，
     **输出与改造前逐字节等价**（未启用插件 100% 不变铁律）。

**插件侧行为**：

- `ThemeSectionRegistry::loadForPage($slug)` / `pageExists($slug)` 读取按页注册表；
  首页编排与单页编排互不串台。
- 存储：`theme_layouts` 设置里新增 `pages.{slug}` 子键存该页 instances，`home` 键照旧。
- 布局项解析：`ThemeLayoutResolver::pageItems($slug, ...)`（原生实例 `fillDefaults=false`
  空 content 回落主题 lang；副本 `fillDefaults=true` 取注册表 default）。
- 设计器按页端点：`PUT {panel}/pbuilder/{page}/layout`（保存单页布局）、
  `POST {panel}/pbuilder/{page}/layout/preview`（预览单页区块）；首页仍走原端点。
- 前台分流：`Controllers/Front/PageController::renderPage` 在页面**未被构建器模块
  （PageModule）接管**且 `pb_page_has_sections($slug)` 时走 `renderByCore`（正常主题驱动
  + `FrontEffectsAssets::registerPageLayoutItems` 注入画布/效果资产）。若主题单页视图
  按上面三态写，插件与主题渲染的是同一套 partial，不会双重渲染。


## 11. 路径 A：新主题开发作业流程

> 目标：做一个**天生就适配** PageBuilder 的主题。

### Step 0 — 主题骨架

```
themes/{code}/
├── boot.php              ← 运行时 helper（放根目录，不要放 setup/）
├── config.json
├── lang/
│   ├── en/{home,header,footer,...}.php
│   └── zh-cn/{home,header,footer,...}.php
├── views/
│   ├── layouts/app.blade.php
│   ├── home.blade.php              ← 首页驱动文件（Step 4）
│   ├── home/sections/*.blade.php   ← 区块 partial（Step 2）
│   └── panel/...
├── assets/js/app.js       ← 源码
├── assets/scss/...
└── public/{css,js,images}/ ← 压缩产物 + 静态资源
```

### Step 1 — 先把首页拆成独立区块 partial

**在写注册表之前**先把页面拆开。拆分的判据：

- 每个区块有**独立的语义**（首屏 / 信任条 / 分类 / 品牌故事…）。
- 每个区块的**数据来源不同**（有的查商品、有的查文章、有的纯静态文案）。
- 每个区块的**排版独立**（不是一张大图里的小块）。

拆完之后：

```blade
{{-- views/home/sections/story.blade.php --}}
@php
  $c = lh_content($content ?? []);   // 编排内容（Step 3 才有，但先写好）
  $title = $c('title', lh_home_t('story_title'));
@endphp
<section class="lh-section lh-story">...</section>
```

**自检**：每个 partial **不依赖控制器变量**也能正常渲染。

### Step 2 — 写运行时 helper（`boot.php`）

需要这些能力（照抄 lindenhouse 的 `setup/boot.php`）：

| helper | 作用 |
|---|---|
| `lh_home_setting($key)` | 读面板设置（点路径） |
| `lh_home_text($key, $default)` | 读面板设置的多语言文案 |
| `lh_home_t($key)` | 面板设置 → 主题 lang 默认 |
| `lh_home_img($key, $default)` | 面板图片 → 主题默认图 |
| `lh_content($content)` | **编排内容取值器**（§4.4） |
| `lh_content_image(...)` | 编排图片取值器 |
| `lh_content_link(...)` | 编排链接取值器 |
| `lh_section_is_copy($instance, $code)` | 判断是否副本 |

> **注意**：`boot.php` 必须 `return` 一个 callable（或什么都不返回）。放主题根目录；放 `setup/boot.php` 会打 deprecation warning。

**还要声明主题的内容宽度**（§9.2）—— 否则插件模块的「主题宽度」选项会回落框架的 1320px，和主题自己的 1440px 区块对不齐：

```php
listen_hook_filter('page_builder.content_width_class', function ($class) {
    return 'lh-container';
}, 20);
```

**自检**：主题 helper 的函数名**不要**与其它主题重名（helper 是全局函数，跨主题共存时会冲突）。用主题前缀（`lh_` / 你的主题简称）。

### Step 3 — 写注册表 `setup/sections.php`

照 §3 的格式，为每个区块写一条声明。

```php
return [
    [
        'code'   => 'hero',
        'title'  => lh_registry_title('hero'),
        'view'   => 'home.sections.hero',
        'first'  => true,
        'fields' => [
            lh_registry_field('title', 'locale-text', 'title', 'hero_title'),
            lh_registry_field('subtitle', 'locale-textarea', 'subtitle', 'hero_sub'),
            lh_registry_field('cta_text', 'locale-text', 'cta_text', 'hero_cta'),
            lh_registry_field('cta_link', 'link', 'cta_link'),
            lh_registry_field('image', 'image', 'image'),
        ],
        'preset' => [],
    ],
    // ...
];
```

`fields` 里每个字段的 `name` **必须和 partial 里 `lh_content()` 取的键一致**。

**自检**：
- [ ] 每个 `view` 对应的 blade 文件存在
- [ ] 每个 `type` 在白名单内
- [ ] 每个 `name` 与 partial 取值键一一对应
- [ ] `code` 全局唯一

### Step 4 — 写首页驱动文件

照 §5.2 照抄，两条路径都写。兜底路径的 `@include` 顺序 = 注册表顺序。

**自检**：
- [ ] 停用插件 → 首页仍正常
- [ ] 启用插件（已适配）→ 首页仍正常

### Step 5 — 做主题 JS 的可重入初始化

照 §6.3 改造 `assets/js/app.js`：

- 把所有「一次性全局初始化」拆成 `initXxx(root)` 形式；
- 每个加幂等标记；
- 末尾加 `pb:section-updated` 监听；
- 同步到 `public/js/app.js`；
- **手动**放到站点的 `public/static/themes/{code}/js/app.js`。

**自检**：
- [ ] 首页正常
- [ ] 设计器里编辑区块 → 不空白
- [ ] 设计器里插入区块 → 动效正常

### Step 6 — 加 `reference`（原文案参考）

让运营在编辑器里能对照到原文案。照 §3.4 实现 `lh_registry_reference()`，在 `lh_registry_field()` 里带上 `'reference' => ...`。

**自检**：编辑器里空字段的灰色占位符 = 主题设置面板当前值。

### Step 7 — 检查 DOM id 唯一性

对每个区块 partial，把所有硬编码 id 改成实例 id 后缀（§4.5②）。

**自检**：插入两个同款区块 → `grep -o 'id="[^"]*"' | sort | uniq -d` 无输出。

### Step 8 — 面板「主题设置」页

如果主题有可后台化的内容，注册面板 tab：

```php
listen_blade_insert('panel.themes.settings.hot_products.tab', fn () => view('mytheme::panel.settings_home_nav')->render(), 20);
listen_blade_insert('panel.themes.settings.hot_products.tab_content', fn () => view('mytheme::panel.settings_home_pane')->render(), 20);
```

### Step 9 — 走第 13 章的验收清单

### Step 10 — 盘点并适配**全部**页面（不止首页）

照 §2.1 把适配面三分类列全，逐面过：

- **① 首页编排面**：Step 1–8 已覆盖；
- **② 单页构建器面**：确认主题布局能被构建器页安全复用 ——
  布局有且只有一个 `id="appContent"`（铁律 12）、body 类不触发浮层 header
  （用 `page-builder` 这类中性类）、主题设置面板有对应页、
  `pb_get_width_class()` 声明的内容宽度生效；
- **③ 其它子页面**：零改动也要**逐类访问验证**（§13.4 全页面矩阵）。

**自检**：按 §13.4 的矩阵逐行过，每行都有结论（页面 / 路由 / 结论）。

---

## 12. 路径 B：老主题改造作业流程

> 目标：把一个已经在跑的主题改造成可编排的主题。

老主题改造的最大风险是**改坏现有前台**。所以每一步都要保证「不启用插件时前台 100% 不变」。

### 12.0 先分级：不是所有老主题都值得全适配

| 级别 | 做什么 | 成本 | 得到什么 | 放弃什么 |
|---|---|---|---|---|
| **L0 零适配**（默认） | 什么都不做 | 零 | v2.0.0 兼容保证：老主题照常跑；开三态「接管首页」开关可用老模块模式；构建器单页天然可用 | 首页不能编排（设计器里没有主题区块） |
| **L1 轻适配** | content_width 声明（§9.2）+ 浮层 header 类排查 + JS 投放路径检查（§6.6） | 小时级 | 单页构建器与接管模式体验完整 | 同 L0 |
| **L2 全适配** | 下面 Step 0–10 全流程 | 天级 | 首页进设计器编排：区块拖拽 / 排序 / 显隐 / 字段编辑；**全部页面**（含单页与其它子页面）都过了适配面盘点 | 无 |

**决策口诀**：这个主题的客户需不需要「在设计器里调整首页区块顺序 / 改文案」？
不需要 → L0 / L1；需要 → L2。

> ⚠️ **分级只决定「首页编排面」做到哪一步**，不管分级多低，**单页构建器面
> 和其它子页面都要过 §13.4 的矩阵**——L0 也要过（§12.0「常见小修」）。

**常见小修（L0 也可能遇到）**：主题把构建器渲染页的 body 类写成
`page-home` / `page-about` 这类会触发主题浮层 header 的类，单页正文会和
header 重叠——改成中性类（参照 lindenhouse 的 `page-builder` 约定）即可。
⚠️ 中性类只保证「不误触发」主题的浮层特判；如果主题的 header 是**常驻
`position: fixed`**（靠每个页面的 body 类自己 `padding-top` 让位，basennova
就是这样），主题还必须给中性类本身补让位，例如
`body.page-builder { padding-top: $header-height; }`（basennova 适配
2026-12-10 补齐）——否则构建器单页内容仍从 y=0 起被 header 压住。
另一条：**布局里没有 `id="appContent"`**（铁律 12）——补一个，别让构建器页
失去这个锚点。

**L0 也要做的最小验收**：§13.4 的矩阵至少要跑一遍「每行 200 + 恰好一个
`#appContent` + 无重复 id」。L0 不改主题代码，但**要证明主题本来就没问题**。

**L2 的 AI 加速三招**（人工只把关两个点：像素回归 + 内容模型 review）：

1. **拆 partial 由 AI 一次完成**，像素级截图回归是唯一硬关卡——不过关不继续；
2. 注册表和 fields 由 AI 从 partial 提取生成，人只 review 内容模型
   （每个字段的 name 与 partial 取值键对应、默认值来源是否正确）；
3. 每拆完一个区块立刻进设计器验证（拖拽 / 编辑 / 删除 / 恢复），
   不攒到最后批量验。

> 动手前先读 `docs/THEME-CHANGELOG.md` 最近条目，确认插件契约有无更新
> （本主题适配完成日期记在 `setup/sections.php` 头注释，便于比对缺口）。

### Step 0 — 备份现状 & 建立对照

- [ ] 记录当前首页的完整区块顺序和视觉。
- [ ] 记录当前首页用到的所有数据来源（控制器变量 / 面板设置 / lang）。
- [ ] 确认当前主题的 `views/home.blade.php` 结构。

### Step 1 — 把首页拆成独立 partial（**可回退**）

把 `home.blade.php` 里的大块 HTML 搬进 `views/home/sections/*.blade.php`。

**搬的时候必须做到**：

- 把原来用控制器变量的地方改成**自取数据**（`HomeRepo::getInstance()->…` / `CategoryRepo::…` / `theme_trans(…)`）。
- 保留原有的 `@hookinsert` / `@push` / `@stack`（钩子不能丢）。
- `@php` 块里的中间变量一并搬过去。

**自检**：拆完后**前台页面与拆分前像素级一致**。这是改造的**第一个硬检查点** —— 不过这关，后面都别做。

### Step 2 — 引入运行时 helper

新建 `boot.php`（主题根目录），把 §11 Step 2 的 helper 放进去，**用你的主题前缀**改名（不要抄 `lh_`）。

同时在 `boot.php` 里声明主题的内容宽度（§9.2），让插件模块的「主题宽度」选项对齐你的内容宽度：

```php
listen_hook_filter('page_builder.content_width_class', function ($class) {
    return 'my-container';   // 你的内容容器类
}, 20);
```

同时给每个 partial 加一个「双层取值」改造：

```php
// 改造前
<h2>{{ $title }}</h2>

// 改造后
@php
  $c = my_content($content ?? []);
  $title = $c('title', my_home_t('xxx_title'));
@endphp
<h2>{{ $title }}</h2>
```

> `my_home_t()` = 主题原本取该文案的方式（面板 > lang）。**回落值必须和改造前完全一致。**

**自检**：前台页面仍与改造前一致。

### Step 3 — 写注册表

照 §3。为**每一个**首页区块写一条声明。

- `fields` 从少到多：先只声明**最有价值的 2–3 个文案字段**，跑通全链路后再加。
- 数组型 / 列表型区块 → 声明 `type => 'list'` 字段（v2 词表，§10.1）；插件版本过老
  或结构实在表达不了 → `fields => []`（不可编辑，内容留在主题设置面板）。

**自检**：
- [ ] 注册表能加载，无 warning
- [ ] 每个 `view` 存在
- [ ] 前台页面**仍然不变**（注册表存在不改变前台渲染 —— 前提是驱动文件还没切）

### Step 4 — 改造首页驱动文件

照 §5.2：

```blade
@php
  $myLayout = function_exists('pb_theme_layout') ? (array) pb_theme_layout() : [];
  $myItems  = function_exists('pb_theme_layout_items') ? (array) pb_theme_layout_items() : [];
  $useOrchestration = ! empty($myLayout);
@endphp

@if ($useOrchestration)
  @foreach ($myItems as $myItem)
    @if (! empty($myItem['view']) && View::exists($myItem['view']))
      @include($myItem['view'], $myItem['data'] ?? [])
    @endif
  @endforeach
@else
  {{-- 兜底：与改造前的固定顺序一致 --}}
  @include('home.sections.hero')
  @include('home.sections.promo')
  ...
@endif
```

> ⚠️ **兜底路径的 `@include` 顺序必须等于改造前的区块顺序**，否则插件停用时首页会变样。

**自检**：
- [ ] 插件启用 → 首页与改造前一致（默认布局 = 每个区块一项，顺序 = 注册表顺序）
- [ ] 插件停用 → 首页与改造前一致

> 💡 **注册表顺序 = 首页顺序**。如果你的首页区块顺序和「按代码顺序排」不一样，就在注册表里按首页顺序声明。

### Step 5 — 修 DOM id 唯一性

改造后的主题可能有一堆硬编码 id（`#banner`, `#gallery`…）。照 §4.5② 改成实例 id 后缀。

**自检**：设计器里插入两个同款区块 → 页面无重复 id、无 JS 报错。

### Step 6 — 做主题 JS 的可重入初始化

照 §6。老主题通常有一堆 `$(document).ready(...)` 里的初始化，**全部**要改成 `initXxx(root)` 形式 + 幂等标记 + `pb:section-updated` 监听。

**自检**：设计器里编辑区块 → 不空白。

### Step 7 — 加 `reference`

照 §3.4 / §10 Step 6。

### Step 8 — 面板「主题设置」页

老主题如果**没有**主题设置面板，先做（否则 `my_home_t()` 的回落链只有 lang 一层）。照 §10 Step 8。

> ⚠️ **顺序建议**：先做面板页再做 §2 的双层取值改造，取值器才有完整的回落链。

### Step 9 — 走第 13 章的验收清单

### Step 10 — 盘点并适配**全部**页面（不止首页）

照 §2.1 把适配面三分类列全。老主题最容易漏的就是这一步：
**首页拆 partial 时把所有精力花在首页，二级页 / 单页只做了「确认没坏」，
没有确认「是不是适配面」**。

- **① 首页编排面**：Step 1–8 已覆盖；
- **② 单页构建器面**：老主题的布局通常写死了首页假设，逐条查 ——
  ① 布局有且只有一个 `id="appContent"`（铁律 12）；
  ② body 类不触发浮层 header（老主题爱写 `page-about` / `page-home`
  这类，主题 CSS 会把 header 变成 absolute 透明浮层盖在正文上 →
  改成中性类 `page-builder`，参照 lindenhouse）；
  ③ 主题设置面板有对应页（否则单页内容回落主题 lang 而不是面板值）；
  ④ `pb_get_width_class()` 声明的内容宽度在构建器页生效；
  ⑤ 构建器页的模块图片是**绝对 URL**（插件 v2.0.1 起 `left-image-right-text` /
  `video` 的图已过 `image_origin()`；插件更老的版本主题侧要自己补，
  见 §13.4 备注）。
- **③ 其它子页面**：零改动也要**逐类访问验证**（§13.4 全页面矩阵）。

**自检**：按 §13.4 的矩阵逐行过，每行都有结论（页面 / 路由 / 结论）。

---

## 13. 验收清单（DoD）

### 13.1 区块级清单（**每个**区块各过一遍）

- [ ] **partial 自取数据**：不依赖任何控制器变量，单独 `@include` 也能正常渲染。
- [ ] **双层取值**：所有文案都走取值器（编排优先 / 主题兜底），没有裸读 `$content['x']`。
- [ ] **空值语义一致**：编排值 `''` / `null` / `[]` 都会回落主题自有内容。
- [ ] **图片空值**：先判空再 `image_origin()`，空编排图片显示主题默认图而不是占位图。
- [ ] **链接空值**：非法 `type` / 空 `value` 回落到主题默认链接。
- [ ] **DOM id 唯一**：副本与原生不共用 id；锚点链接不指向副本区块。
- [ ] **副本可独立**：插入两个同款区块，内容互不影响。
- [ ] **HTML 输出**：普通文案用 `{{ }}`；富文本用 `{!! !!}`。
- [ ] **钩子保留**：原主题的 `@hookinsert` / `@push` / `@stack` 一个没丢。
- [ ] **JS 接管**：编辑 / 插入该区块后，主题 JS 的行为仍然生效。

### 13.2 主题级清单

- [ ] `setup/sections.php` 存在于正确路径，能加载，无 warning 日志。
- [ ] 每个 `code` 唯一；每个 `view` 文件存在；每个 `type` 合法。
- [ ] 每个字段的 `name` 与 partial 取值键一一对应。
- [ ] 首页驱动文件有**两条路径**，且两条路径渲染同一批区块、同一顺序。
- [ ] 插件停用 → 首页正常（兜底路径）。
- [ ] 插件启用 → 首页正常（编排路径）。
- [ ] 插件停用 → 再启用 → 首页仍正常。
- [ ] 设计器画布显示的区块顺序 = 前台显示的顺序。
- [ ] 隐藏区块：前台消失，画布上仍在（灰显）。
- [ ] 删除区块 → 保存 → 刷新 → 仍不在；模块库出现「已删除 · 点击恢复」角标 → 点击 → 恢复成原生（id = `sec_{code}`）。
- [ ] 编辑原生区块的某一个字段 → 保存 → 前台只改了这一个字段，其它字段仍跟随主题设置面板。
- [ ] 「恢复主题默认」→ 保存 → 该字段回到主题设置面板的值。
- [ ] 插入副本 → 编辑副本的字段 → 保存 → **原生区块不受影响**。
- [ ] 换主题 → 布局不串（按 theme code 隔离）。
- [ ] 多语言：切前台语言 → 编排内容与主题默认文案都正确。
- [ ] 主题 JS 改动已同步到 `public/static/themes/{code}/js/app.js`。
- [ ] 已在 `boot.php` 声明内容宽度（§9.2）：模块宽度选「主题宽度」→ 模块左右边缘与主题区块完全对齐。

### 13.3 回归清单

- [ ] 首页所有区块顺序与改造前一致。
- [ ] 首页视觉与改造前一致（截图对比）。
- [ ] 移动端 / 桌面端布局正常。
- [ ] 非首页页面（产品/分类/文章/关于/联系）未被影响。
- [ ] 面包屑、页脚、头部正常。
- [ ] 控制台无 JS 报错。
- [ ] 页面无重复 id。

### 13.4 全页面矩阵清单（**硬关卡**：不逐页过不算适配完成）

> 2026-12-10 补。起因同上：只验首页 = 只覆盖了一个适配面。
> 这一章不是「顺手看一眼」，是**逐行填表**的交付物。

**矩阵（按主题实际页面填，不要照抄本表）**：

| # | 页面类型 | 路由样例 | 适配面 | 走哪条渲染链路 | 验收结论 |
|---|---|---|---|---|---|
| 1 | 首页 | `/` `/en/` | ① | 主题编排 / 主题兜底 | |
| 2 | 单页（有构建器数据） | `/en/page-xxx` | ② | 插件 `front.page` | |
| 3 | 单页（无构建器数据） | `/en/page-yyy` | ③ | 核心 → 主题 slug 视图 | |
| 4 | 产品列表 | `/en/products` | ③ | 主题 | |
| 5 | 产品详情 | `/en/product-xxx` | ③ | 主题 | |
| 6 | 分类 | `/en/category-xxx` | ③ | 主题 | |
| 7 | 文章 / 文章详情 | `/en/articles` | ③ | 主题 | |
| 8 | 搜索 | `/en/search?keyword=` | ③ | 主题 | |
| 9 | 购物车 / 结算 | `/en/cart` | ③ | 主题 | |
| 10 | 账户 / 会员中心 | `/en/account` | ③ | 主题 | |

**每一行都要过的判据**：

- [ ] HTTP 200（不是 500，也不是被 nginx 拦下来的假 404）；
- [ ] 页面**恰好一个** `#appContent`（铁律 12）——重复 id 是 HTML 非法，
      `$('#appContent')` 会命中两个节点；
- [ ] 页面**无重复 DOM id**（`grep -o 'id="[^"]*"' | sort | uniq -d` 无输出）；
- [ ] 主题 header / footer / 面包屑 正常；
- [ ] 控制台无 JS 报错；
- [ ] 插件**启用**与**停用**两种状态下页面都正常（停用态 = 回归基线）。

**单页（②）的额外判据**：

- [ ] 构建器页 body 类是中性类（`page-builder`），不触发主题浮层 header；
- [ ] 页面 `<head>` 的 canonical 不带 query string；robots 正常
      （设计器态 `?design=1` 才允许 noindex）；
- [ ] 模块里的图片 `src` 是**绝对 URL**（相对路径 = 裂图）；
- [ ] 模块宽度「主题宽度」= 主题内容容器宽度（§9.2 声明生效）。

**备注（插件版本相关的两个坑）**：

- 插件 v2.0.0 基线版：构建器页会出现**两个** `#appContent`（插件与布局各一个）。
  这是插件侧 bug，**主题侧不要为此加兼容补丁**（加了反而让 `#appContent`
  的 CSS 作用域错位）；当前版本已消失。
- **模块里的图**：插件 v2.0.1 起，`left-image-right-text` / `video` 这类
  「顶层单图」模块的图会走插件的解析规则 —— **站点能解析就解析成绝对 URL，
  解析不出就保留原值**（不替它编一张占位图）。于是：
  - 上传图 / `media://` / `storage/` / `static/` → 插件已经解析成绝对 URL，
    主题侧**不用管**；
  - **主题自有资源**（`themes/{code}/public/…`，插件不认 `theme_asset`）
    → 插件保留原值，**主题侧要用过滤器补上**：

  ```php
  // 主题自有资源（themes/{code}/public/…）的模块图补全：
  // 插件解析不出的路径会原样保留（不编占位图），这里用主题自己的
  // 资源解析器补成绝对 URL。已经是绝对 URL 的一律原样放过。
  listen_hook_filter('service.design.module.content', function ($content) {
      if (! is_array($content)) { return $content; }

      $imageFields = [
          'left-image-right-text' => 'image',
          'video'                 => 'coverImage',
      ];

      $field = $imageFields[$content['module_code'] ?? ''] ?? '';
      if ($field === '') { return $content; }

      $image = trim((string) ($content[$field] ?? ''));
      if ($image === '' || preg_match('#^(https?:)?//#i', $image) || str_starts_with($image, 'data:')) {
          return $content;
      }

      $content[$field] = theme_asset($image);   // 或主题自己的解析器

      return $content;
  }, 10);
  ```

  > 为什么插件不直接兜底成占位图：占位图一旦替换掉原始路径，主题就再也
  > 认不出「这是主题自己的资源」，前台只剩一张灰图 —— 原始值比假值有用。
  > 插件 v2.0.0 基线版时这两个模块压根不过任何解析（相对路径 → 裂图），
  > 上面这段过滤器同时也是那个老问题的补丁。

---

## 14. 故障排查表

| 症状 | 根因 | 修法 |
|---|---|---|
| **前台整页空白** | 编排路径里某个 `view` 不存在 → `@include` 报错；或 partial 依赖控制器变量 → 未定义变量 | ① 检查注册表每个 `view` 对应文件存在 ② 检查 partial 有没有裸读控制器变量 |
| **前台首页少了一个区块 / 出现空档** | 该 `code` 不在注册表里（存储布局引用了未知 code） | 查日志 `layout references the unknown section`；把 code 加回注册表，或在设计器里删掉该无效项 |
| **改了设计器内容，前台不变** | ① 没点保存 ② 存储布局里没这个实例 ③ partial 没走取值器 | 确认保存状态；确认 partial 用了 `lh_content()` 而不是裸读 |
| **编辑区块后，设计器预览整块空白** | 主题 JS 没做可重入初始化；新节点没人接管（如 `data-lh-reveal` 停在 `opacity:0`） | 照 §6.3 改造：幂等局部初始化 + 监听 `pb:section-updated` |
| **改了 `assets/js/app.js` 没生效** | `theme_js()` 不自动拷贝；实际服务的是 `public/static/themes/{code}/js/app.js` | 手动同步到该路径 |
| **在设计器里改主题设置面板的值，前台没变** | 原生区块被「编排内容」遮住了（原生字段被填过） | 在编辑器里点「恢复主题默认」；或检查 partial 是否绕过取值器 |
| **副本区块显示的是原生内容 / 和原生一模一样** | partial 没区分副本；或副本继承了全局数据源（如面板幻灯） | 照 §4.5③ 处理数据源；照 §4.5② 处理 id |
| **页面出现重复 id，JS 行为错乱** | 副本复用了原生硬编码 id | 照 §4.5② 加实例 id 后缀 |
| **图片变成灰色占位图** | 空编排图片直接丢给了 `image_origin()` | 先判空，空则用主题默认图（§4.4） |
| **链接点了没反应 / 跳回默认地址** | `type => 'catalog'` 不在框架 `Link::TYPES` 里 | 改用 `custom` 填完整 URL（§14 坑 12） |
| **设计器里点区块没反应（完全无响应）** | 旧模块操作条 `.module-edit` 与新编排操作条 `.layout-edit` 同时命中，旧处理器先执行并抛 TypeError，打断 jQuery 派发 | 主题 partial 不要输出 `.module-edit` 类名；只带 `.layout-edit` |
| **新增区块后前台没出现** | 存储布局已存在，完全取代默认布局 | 进设计器手工补（§7.3） |
| **注册表里某个字段编辑器里没有** | `type` 写错被跳过；或 `fields` 不是数组 | 查日志 `[PageBuilder] theme 'xxx' section registry:` |
| **区块在设计器里不可编辑（提示「无可编辑字段」）** | 该区块 `fields` 为空数组（设计如此） | 想让它可编辑 → 在注册表补 `fields` |
| **列表字段在设计器里是空的，前台却有内容** | 原生区块的列表**不预填**（留空 = 跟随主题设置面板，见 §8.5） | 要接管就在设计器里加一行；只想看当前内容就先看主题设置面板 |
| **前台列表项报「数组转字符串」** | 列表子字段是多语言 map，partial 直接 `{{ $row['label'] }}` | 过 `lh_pick()`（§4.4） |
| **列表字段整个不出现 / 被丢弃** | `list` 没声明可用的 `item_fields`；或子字段 type 写错 | 查日志 `[PageBuilder] theme 'xxx' section registry:`（§10.1） |
| **编辑器里看不到原文案参考（占位符是空的）** | 注册表没给 `reference`；或 `reference` 计算函数没实现 | 照 §3.4 实现 `lh_registry_reference()` |
| **模块与主题区块左右边缘对不齐** | 主题没声明内容宽度；模块宽度不是「主题宽度」；或声明的是宽度数字而不是容器类 | 照 §9.2 在 `boot.php` 声明内容**容器类**；模块宽度选「主题宽度」 |
| **切了前台语言，设计器里显示的还是旧语言** | `reference` / `default` 按注册表加载时的语言算 | `lh_registry_locale()` 优先 `front_locale_code()`；检查会话 locale |
| **插件停用后首页变了** | 兜底路径的 `@include` 顺序/内容与编排路径不一致 | 对齐两条路径 |
| **设计器里删光了区块，前台还是老样子** | 首页驱动文件用 `! empty($lhLayout)` 判空 → 清空态被当成「没编排过」，回落兜底路径 | 改成 `! empty($lhLayout) || pb_theme_layout_emptied()`（§5.2 / §5.3） |
| **匿名访客打开 `?design=1` 看到画布 / 空页** | 主题（或插件旧代码）用 `request()->get('design')` 判断设计模式 | 改用 `pb_is_design_mode()`（§5.5） |
| **首页出现多个「自己指向自己」的重复 URL** | canonical 用了 `request()->getUri()`（带 query string） | 改用 `request()->url()`（§5.5） |
| **自定义模块视图没生效，回落成默认模块了** | 编排实例的 `view_path` 越出模块库 → 保存时被丢弃 | 把自定义视图放进 `PageBuilder::front.modules.*`（§16.1） |
| **首页区块被钉在最上面挪不动** | 该区块注册表里 `first => true` | 预期行为。不想钉住就去掉 `first` |
| **设计器里区块能拖，但前台顺序不对** | 前台用 `pinFirstSections()` 重排；`first` 区块永远第一 | 预期行为 |
| **注册表改动后前台没反应** | ① 注册表有缓存（同一请求内缓存）② 存储布局已冻结 | ① 重新加载页面（缓存是 per-request）② 见 §7.3 |
| **`boot.php` 的 helper 全是 undefined** | 主题 helper 放错位置 | 放主题**根目录** `boot.php`（`setup/boot.php` 已 deprecated） |
| **`lh_content()` 等 helper 在别的主题里也定义了** | helper 是全局函数，跨主题冲突 | 用你的主题前缀改名 |
| **设计器空画布拖入第一个模块没反应，控制台报 `Cannot read properties of undefined (reading 'content')`** | 拖入下标按「占位还在」的画布 children 算（偏大 1），摘掉占位后 `eq(idx)` 落空集静默失败，`editingModuleIndex` 越界炸掉属性面板渲染（**当前版本已修**） | 升级到当前版本；旧版绕过法：先点库条目添加一个，再拖第二个 |
| **自定义主题上插件产品模块（custom/category/latest/brand-products）排版乱**（裸链接、双行价格、图片原始比例、无卡片容器） | 模块 `product-list` partial 每列 `@include('shared.product')`，自定义主题没覆盖该视图 → 落到框架 fallback 卡（默认主题的样式，主题不带那套 CSS） | 主题提供 `views/shared/product.blade.php` 主题卡（lindenhouse = `lh-card`；basennova = 复用精选产品卡样式，零新增 CSS）。主题 views 目录会被 prepend 到全局查找路径（`FrontServiceProvider::loadThemeViewPath()`），放文件即整体接管，brands/show 等其它 `shared.product` 消费者一并修复 |

---

## 15. 常见坑（编号速查）

**坑 1 —— partial 依赖控制器变量**
编排画布不经过 `HomeController`。partial 里出现 `{{ $slideshow }}` 这类未定义变量 → 报错或空白。
**做法**：partial 内自取数据。

**坑 2 —— 原生区块的默认值遮住面板设置**
原生区块在 `resolve()` 里必须 `fillDefaults = false`。这是插件自动做的，但**主题自己写注册表 `default` 时要知道**：原生区块的 `default` 不参与前台渲染，只用于副本和编辑器预填。

**坑 3 —— 副本与原生共用 DOM id**
**做法**：所有 id 加实例 id 后缀（§4.5②）。

**坑 4 —— 编辑后预览空白**
**做法**：主题 JS 幂等局部初始化 + `pb:section-updated`（§6）。

**坑 5 —— 改了 JS 不生效**
**做法**：手动同步到 `public/static/themes/{code}/js/app.js`（§6.6）。

**坑 6 —— 保存后新区块不出现**
**做法**：存储布局冻结，需手工补（§7.3）。

**坑 7 —— 空图片变占位图**
**做法**：先判空再 `image_origin()`（§4.4）。

**坑 8 —— 副本继承了全局数据源**
**做法**：副本用独立数据，或用 `lh_section_is_copy()` 分支（§4.5③）。

**坑 9 —— 混用 `.module-edit` 与 `.layout-edit`**
**做法**：主题 partial 只输出 `.layout-edit`（`Views/front/partials/layout-edit-buttons.blade.php` 的注释里也写了原因）。

**坑 10 —— helper 函数名跨主题冲突**
**做法**：主题前缀。

**坑 11 —— `boot.php` 放 `setup/` 下**
**做法**：放主题根目录。

**坑 12 —— `link` 的 `type => 'catalog'` 解析不出来**
框架 `Link::TYPES` = `category, product, brand, page, page_category, order, rma, static, custom`；设计器的「文章分类」存的是 `catalog` → `Link::link()` 返回 `''` → 回落默认链接。
**做法**：主题区块需要文章分类链接时用 `custom` + 完整 URL。

**坑 13 —— 「删光区块」在前台看着像没删**
`pb_theme_layout()` 在「显式清空」时返回 `[]`，与「从没编排过」长得一样；
只判 `! empty($lhLayout)` 的驱动文件会回落兜底路径，把固定区块又显示出来。
**做法**：判空加上 `pb_theme_layout_emptied()`（§5.2 / §5.3）。

**坑 14 —— 用 `request()->get('design')` 判断设计模式**
匿名访客 / 爬虫带 `?design=1` 会拿到设计器画布 → 重复页 / 空画布 / 正文被
占位符顶掉。
**做法**：用 `pb_is_design_mode()`（§5.5）；canonical 用 `request()->url()`。

**坑 13 —— `reference` 里塞了 HTML**
占位符会把 `<p>` 裸显示出来。
**做法**：`strip_tags()`（§3.4）。

**坑 14 —— 注册表抛异常导致前台 500**
**做法**：注册表里不要有条件性 `throw`；工具函数取不到值要返回空串而不是抛异常。

**坑 15 —— `fields` 里 `name` 与 partial 取值键不一致**
表现为「编辑器里改了前台不变」或「前台改了编辑器没反应」。
**做法**：逐字段对照（§12.2）。

**坑 16 —— 区块 partial 里输出裸 HTML 的富文本却用了 `{{ }}`**
访客看到 `<p>` 标签。
**做法**：富文本用 `{!! !!}`。

**坑 17 —— 同一个 `code` 在注册表里出现两次**
后一条覆盖前一条（`normalizeSection` 按数组顺序处理，两个 `code` 相同的都会保留，但布局里按 code 索引，后一个生效）。
**做法**：`code` 全局唯一。

**坑 18 —— 删掉了区块但 `sections.php` 里还留着**
不算坑 —— 这正是「已删除 · 点击恢复」能工作的前提。删掉注册表声明才会变成 invalid。

**坑 19 —— 在设计器里把原生区块「删除」，其实只是想隐藏**
删除是**永久**的（存储布局里没了）。
**做法**：用眼睛按钮隐藏。

**坑 20 —— `pb:section-updated` 里没做幂等**
反复编辑同一区块 → 事件绑出多份 → 点击一次触发两次。
**做法**：每个节点打 `__xxxBound` 标记。

---

## 16. 附录

### 16.1 插件侧文件索引（了解即可，主题开发者**不需要**改）

| 文件 | 职责 |
|---|---|
| `Support/ThemeSectionRegistry.php` | 读注册表、规范化、字段词表白名单 |
| `Support/SectionPack.php` | 成品区块包目录（区块 code 清单 + 字段声明 + 成品预填 + 外部插件注册口 `page_builder.section_pack`，唯一权威）；`modules()` 把区块目录供给通用模块库（v2.0.1 #31：首页编排 + 任意单页，零主题注册，设计器按 code 去重）；`isPackCode()` 是资产注入的判定入口（v2.0.1 #34：内置 + 外部注册一视同仁）；外部声明默认继承 `reveal` / `hover` 效果档位字段（`effects => false` 可关闭，v2.0.1 #34） |
| `Support/GeoCities.php` | 城市坐标词表（产地航线地图的地理语义唯一权威 + 经纬度投影） |
| `Support/GeoRoute.php` | 航线几何（经度短路径回绕 + 弧线参数 + 绕图副本组平移量） |
| `tools/build-dot-map.mjs` | 点阵世界地图资产的构建脚本（重跑即重建 `Public/images/front/world-dots.svg`） |
| `Support/ThemeEffectCatalog.php` | 效果档位约定表 + 内置区块包清单常量（`SECTION_PACK`；v2.0.1 #34 起保留为公开镜像，资产注入判定改查目录本身） |
| `Support/ThemeLinkResolver.php` | 编排链接解析（link 字段 → 地址 + 新窗口开关），成品区块与主题 section 共用 |
| `Support/ThemeContentLocation.php` | 解析 `settings_url`（panel 路由名 / 站内相对 / 绝对地址；非法 → 空） |
| `Support/ThemeLayoutStore.php` | 读写 `theme_layouts`、默认布局、实例规范化 |
| `Support/ThemeLayoutResolver.php` | 布局 → 可渲染 item；置顶；原生/副本区分 |
| `Support/ThemeContentResolver.php` | 字段类型转型、多语言回落、链接规范化 |
| `Support/HomeModeResolver.php` | 首页归谁渲染 |
| `helpers.php` | `pb_theme_sections()` / `pb_theme_layout()` / `pb_theme_layout_items()` / `pb_theme_layout_emptied()` / `pb_module_view_path()` / `pb_is_design_mode()` / `pb_design_robots_meta()` / `pb_pack_section()` / `pb_effect_attrs()` / `pb_content_link()` |
| `Routes/root.php` | 注册**不带 locale 前缀**的裸 `/`（与 `Routes/front.php` 的 `/{locale}/` 配对） |
| `Services/PageBuilderService.php` | 设计器数据、布局保存 |
| `Controllers/Panel/PageBuilderController.php` | 设计器路由、画布预览 |
| `Controllers/Front/HomeController.php` | 首页接管判定、编排画布 |
| `Views/front/partials/layout-section.blade.php` | 前台/画布共用的区块外壳 |
| `Views/front/partials/layout-edit-buttons.blade.php` | 画布操作条 |
| `Views/design/editors/layout-section.blade.php` | 通用字段编辑器（字段 `description` 渲染为控件上方 info 提示块） |
| `Views/design/components/list-field.blade.php` | `list` 型字段的子行编辑器（增删 / 上下移动；子行标签置顶、控件整行宽；子字段 `description` 提示块） |
| `Views/design/components/single-image-selector.blade.php` | 图片字段编辑器；预览 URL 解析：绝对 URL / data / blob / 根相对路径原样，`images/...` 优先按当前主题静态资源根（`urls.theme_asset_base`）解析、加载失败回落站点根 `asset`，其余相对路径拼站点根 |
| `Views/design/scripts/vue-app.blade.php` | 设计器 Vue 应用（插入/删除/恢复逻辑） |
| `Views/design/scripts/iframe-events.blade.php` | `pb:section-updated` 派发、画布事件 |

### 16.2 主题侧文件清单（适配需要动的）

| 文件 | 必须？ | 说明 |
|---|---|---|
| `setup/sections.php` | ✅ 必须 | 首页区块注册表 |
| `setup/page-sections.php` | 可选 | 单页编排区块注册表（§10.8）：`slug => 注册表` |
| `views/home.blade.php` | ✅ 必须 | 首页驱动文件（两条路径） |
| `views/home/sections/*.blade.php` | ✅ 必须 | 每个区块一个 partial，自取数据 |
| `boot.php`（主题根） | ✅ 必须 | 运行时 helper（取值器等）+ 内容宽度声明（§9.2） |
| `assets/js/app.js` | ✅ 必须 | 幂等初始化 + `pb:section-updated` |
| `public/js/app.js` | ✅ 必须 | 上面那份的产物（同步） |
| `lang/*/home.php` | 强烈建议 | 区块标题、字段名、默认文案 |
| `views/panel/*` | 可选 | 主题设置页 |

### 16.3 主题开发者**不应该**碰的东西

- 插件目录（`plugins/PageBuilder/**`）—— 除非你就是要改插件。
- 核心目录（`innopacks/**`、`app/**`、`config/**`、`routes/**`、`database/**`）—— 任何情况下都不要改。
- `plugin_setting('page_builder', 'theme_layouts')` 的**结构** —— 存储格式由插件定义，主题只读不写。

### 16.4 跑插件测试的铁律（给协作的开发者）

插件测试**只准**用插件自带的 sqlite 内存库：

```bash
cd D:/PublicSource/plugins/PageBuilder
php D:/wwwroot/factory.test/vendor/bin/phpunit -c phpunit.xml
```

`phpunit.xml` 强制 `DB_CONNECTION=sqlite` + `DB_DATABASE=:memory:`，`Tests/TestCase.php` 还有一道运行时守卫（默认连接不是 sqlite 直接抛异常）。

**绝不要**从插件目录裸跑 `phpunit Tests/Unit` —— Laravel 的 `Application::inferBasePath()` 会按 composer 加载器目录推断出**站点根**，引导站点真实 `.env`（MySQL 线上库），`RefreshDatabase` 的 `migrate:fresh` 会把站点库**清空重建**。2026-12-08 出过这个事故。

### 16.5 相关文档

| 文档 | 位置 |
|---|---|
| 本文档 | `plugins/PageBuilder/docs/theme-adaptation.md` |
| 插件开发说明 | `plugins/PageBuilder/docs/DEV.md` / `README.md` |
| 主题编排实施计划 | `.claude/plans/2026-12-07-theme-orchestration-p0-p1.md` |
| 内容位置声明 + 词表 v2 计划 | `.claude/plans/2026-12-09-theme-section-content-editing.md` |
| 主题设置后台化技能 | skill `innoshop-theme-settings` |
| 主题骨架生成 | skill `theme-generator` |
