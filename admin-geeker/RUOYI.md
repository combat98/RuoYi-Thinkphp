# Geeker-Admin 若依后台适配

业务界面采用 Geeker-Admin 原生风格，使用项目的 ProTable、TreeFilter、分页、卡片、表单和抽屉组件仿写。保留 Geeker 的布局、主题和标签页，以同级目录 `RuoYi-Vue3`（package.json 版本 3.9.2）的业务模块和 API 为参考，接入若依单体后台。参考项目在本地包含菜单排序、公告阅读记录和密码规则等扩展；这些功能需要对应后端接口支持。

## 已接入模块

- 登录：验证码、登录、用户信息、角色权限、动态菜单、会话失效和退出清理。记住账号只保存用户名，不保存密码。
- 系统管理：用户、角色、菜单、部门、岗位、字典类型与字典数据、参数配置、通知公告。
- 授权：用户分配角色、角色分配用户、菜单权限和数据权限；按钮支持 `v-hasPermi`、`v-hasRole` 和 `v-auth`。
- 系统监控：在线用户、操作日志、登录日志、定时任务、调度日志、服务监控、缓存监控及缓存列表、Druid。
- 开发工具：表单构建、代码生成与生成配置、Swagger 页面。
- 个人中心：个人资料、头像裁剪上传、修改密码。通知公告复用项目已有 WangEditor。
- 配套：字典标签、树选择、分页、列显隐、Excel 导入导出、文件及图片上传、若依 SVG 图标、内嵌链接、默认菜单参数。

顶部通知接入 `GET /system/notice/listTop`，铃铛使用服务端未读总数，以若依式单列表展示最近记录，用类型标签区分通知和公告，不设 Tab。详情使用仅登录可访问且只返回已发布公告的 `GET /system/notice/top/{noticeId}`；点击阅读及“本页已读”分别调用 `markRead`、`markReadAll`，保存成功后才更新红点。页面可见时每分钟同步一次，打开面板立即刷新；不展示虚构的消息和待办。配套 Laravel 后端需要同步更新公告详情路由。

菜单和按钮权限以服务端结果为准。接口失败时不回退本地演示菜单。无业务菜单的账号可以进入首页和个人中心，但不能获得额外业务入口。`src/views` 仅保留后端菜单页面、静态登录及首页、个人中心、授权详情和它们依赖的子组件；原 Geeker 演示页和旧系统管理占位页已清理。通用内嵌页及菜单缺失提示位于 `src/components/RouteView`。

## Geeker 页面规范

- 列表使用原生 `ProTable`，复用边框表格、工具栏、列设置、空状态和主题。
- 搜索区使用 Geeker 搜索卡片布局，原有查询字段、日期范围和重置逻辑保留；工具栏控制整块搜索区显隐。
- 新增编辑使用 Geeker 风格抽屉，用户部门筛选使用项目自带 `TreeFilter`。
- 系统监控、个人中心和详情使用项目的卡片、描述列表和图表组件，支持现有明暗主题和主色设置。
- 若依菜单图标标识在适配层转换为 Geeker 已注册的 Element 图标；后台菜单的原始图标字段不被修改。
- `src/styles/geeker-business.scss` 只补充业务布局，不覆盖 Geeker 原有主题；原若依页面容器、工具栏和分页样式已替换。

## 本地运行

建议使用 Node.js 20 或更高版本，并安装 pnpm。

```bash
cd admin-geeker
pnpm install
pnpm dev
```

访问 `http://localhost:8848`。`.env.development` 默认配置：

```dotenv
VITE_API_URL = /dev-api
VITE_PROXY = [["/dev-api","http://localhost:8080"]]
```

代理会去掉 `/dev-api` 前缀，例如浏览器 `/dev-api/getInfo` 转发到后台 `/getInfo`。如果后台监听其他端口或部署在子路径，修改代理目标并重启开发服务。使用真实后端账号及验证码登录，前端不内置可绕过认证的账号。

核心接口包括 `GET /captchaImage`、`POST /login`、`GET /getInfo`、`GET /getRouters`、`POST /logout`、`/system/**`、`/monitor/**`、`/tool/**` 和 `POST /common/upload`。受保护请求使用 `Authorization: Bearer <token>`。

Swagger iframe 无法通过 Axios 添加请求头，登录状态会同步为同源 API 路径下的 `Admin-Token` Cookie，退出或认证失效时同步清除。后端需要支持文档路径的 Cookie 鉴权并校验 `tool:swagger:list` 权限；文档地址不携带 Token。开发环境通过 `/dev-api` 代理访问，跨域 API 不会自动同步该 Cookie。

## 菜单配置

后台组件路径与本地 `src/views` 保持一致，省略 `.vue`：

```text
system/user/index
system/role/index
system/menu/index
system/dept/index
system/dict/index
system/post/index
system/config/index
system/notice/index
monitor/online/index
monitor/operlog/index
monitor/logininfor/index
monitor/job/index
monitor/server/index
monitor/cache/index
monitor/cache/list
tool/gen/index
tool/build/index
```

支持目录组件 `Layout`、`ParentView` 及内嵌链接 `InnerLink`；支持 `hidden`、`alwaysShow`、`meta.noCache`、`meta.activeMenu` 和 JSON 格式的 `query`。组件路径找不到时会显示配置提示，避免点击菜单后静默空白。角色授权、字典数据、任务日志及生成配置等详情路由会按权限单独注册。

## 构建与部署

```bash
pnpm type:check
pnpm test
pnpm build:pro
```

生产构建输出 `dist/`，API 前缀为 `/prod-api`；测试构建使用 `/stage-api`。生产环境需要由 Nginx 等服务器代理 API，Vite 开发代理不会打入产物。以后台监听本机 8080 端口为例：

```nginx
location /prod-api/ {
    proxy_pass http://127.0.0.1:8080/;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
}

location / {
    root /var/www/geeker-admin/dist;
    index index.html;
    try_files $uri $uri/ /index.html;
}
```

若依后端需要允许部署域名访问，并正确配置附件 URL。数据库监控采用 Geeker 卡片与表格，读取 `/monitor/druid` 和 `/monitor/druid/tables`，需要后端提供兼容接口及 `monitor:druid:list` 权限；连接状态每 10 秒刷新，离开页面后停止。Swagger 等内嵌页面还受后端访问控制和浏览器 iframe 响应头约束。

## 验证范围

`tests/ruoyi.test.mjs` 使用实际路由转换代码及实际 Axios 拦截器，替换 UI 与浏览器状态，验证嵌套路由、隐藏菜单、目录折叠、默认查询参数、外链与内嵌链接、Bearer 请求头、业务 401、错误响应、若依分页、日期参数和二进制响应。测试不会向真实后台新增、修改或删除数据。

已使用本机 Laravel 后端完成以下联调：

- 登录成功，22 个主要查询接口返回正常，实际菜单涉及的 20 个页面组件全部存在。
- 静态核对 113 个业务请求，其路径和请求方法均与后端路由匹配。
- 通过实际前端请求层验证用户详情、角色详情和菜单授权树。
- 使用独立前缀的禁用临时岗位完成新增、读取、修改、删除，并确认测试数据清理完毕。
- 验证 8 个导出接口及用户导入模板下载；当前 Laravel 导出为带 UTF-8 BOM 的 CSV，导入模板为 XLSX。下载功能保留后端附件名，避免 CSV 内容被保存成 `.xlsx`。
- 退出接口返回成功，退出后的同一 Token 请求用户信息返回 401；联调会话及临时凭据文件已清理。
- 请求与下载回归、图标映射、20 个业务列表的列插槽及操作绑定检查、17 个主要页面的真实组件渲染检查均已覆盖。运行 `pnpm test` 可执行全部检查。

浏览器控制通道仍不可用，因此浏览器内的逐页点击、实际文件导入、头像上传及不同权限账号切换尚未完成端到端验收。上述 API 联调不代表这些场景已经全部验证。

## 来源与维护

API 契约、业务字段、Cron 编辑组件、表单生成逻辑、字典与通用工具等参考或移植自本地 `RuoYi-Vue3`，沿用其 MIT 许可；若依与 Geeker 的原始版权和许可证应一并保留。适配层集中在 `src/plugins/ruoyi.ts`、`src/utils/request.ts`、`src/utils/ruoyi-router.ts` 和 `src/routers/modules/dynamicRouter.ts`，后续自定义页面可继续使用 Geeker 原有组件。
