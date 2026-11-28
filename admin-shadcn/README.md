# Shadcn Vue 管理后台

此版本在原 shadcn-vue-admin 上对接管理后台协议，保留 Vue 3、shadcn-vue、Tailwind 的组件、主题和布局。

## 启动

```bash
pnpm install
pnpm dev
```

本地访问 `http://127.0.0.1:5176`。开发代理默认将 `/dev-api` 转发到 `http://127.0.0.1:8080`，可在 `vite.config.ts` 调整后端地址。后端应提供 `/captchaImage`、`/login`、`/getInfo`、`/getRouters` 及业务接口。

`.env.example` 中的 `VITE_API_BASE` 配置请求前缀，默认 `/dev-api`。生产环境应将该前缀反向代理到后端，并为 Vue history 路由配置入口回退。生产构建不会携带 Vite 的开发代理。

登录使用后端真实账号，不预设账号密码，也不回退到演示会话。Token 保存在当前浏览器标签页的 sessionStorage，请求使用 Bearer 认证。认证过期会清理会话并返回登录页。

## 已接入功能

- 工作台：当前用户、可访问的业务入口、后台公告。
- 系统管理：用户、角色、菜单、部门、岗位、字典类型及字典数据、参数配置、通知公告。
- 用户管理：部门与岗位选择、角色授权、重置密码、Excel 模板下载、导入及结果显示、导出。
- 角色管理：菜单权限树、数据范围、部门权限、分配和取消用户授权。
- 日志：操作详情、登录记录、时间范围查询、解锁、清空及导出。
- 系统监控：在线用户与强退、定时任务与执行日志、服务信息、数据库连接池、缓存监控及缓存列表。
- 开发工具：表单设计、代码生成表导入、配置、同步、模板预览和 ZIP 下载、Swagger 文档。
- 个人中心：基本资料、密码修改、头像上传。
- 公告编辑：右侧抽屉、Markdown 编辑/预览/分屏、标题与列表工具、代码块、表格、图片上传；详情支持 Markdown 与旧 HTML，旧正文仅在编辑内容时写回转换结果。
- 顶栏公告：单列表、真实未读数量、详情和已读处理；公告 HTML 保留颜色、链接、图片并过滤可执行内容。

后台下拉、日期及数字输入统一使用项目的 Select、Popover + Calendar 和 NumberField 组件，弹层沿用 shadcn-vue 主题。列表使用服务端查询及分页；部门和菜单树默认折叠。增删改及特殊操作按照后端返回的权限标识控制。后端仍须独立校验权限。

表单设计器在浏览器内配置、预览并导出 Vue 源码，不依赖不存在的表单保存接口。代码生成器只维护生成配置及下载文件，不在浏览器中写入服务器源码目录。

## 路由与业务结构

- `src/stores/auth.ts`：加载真实用户、权限和菜单，初始化失败时清理会话。
- `src/router/guard/auth-guard.ts`：认证及服务端菜单访问控制。
- `src/composables/use-backend-navigation.ts`：将后端菜单转换为原项目侧栏导航。
- `src/pages/[...path].vue`：保留文件路由机制，由 `features/admin` 按菜单分发业务页。
- `src/features/admin/`：与 React 版一致，一页一目录（如 `users/`、`roles/`、`server/`），`index.vue` 负责页面分发。
- `src/features/admin/<page>/api.ts`：页面专属接口；通用列表 CRUD/上传放在 `shared/api/`。
- `src/features/admin/shared/`：列表页、监控页与表单控件等跨页面复用组件。
- `src/features/admin/config/navigation.ts`：后端组件名到业务页面的映射；新增菜单组件时在这里扩展。
- `src/features/admin/config/resources.json`：业务字段与接口元数据，不包含演示业务数据。
- `src/services/api/http.api.ts`：底层 `request` / `download` / `messageOf`，页面不要直接散落路径字符串。

后台导航与受保护页面访问以 `/getRouters` 为准，不会回退到静态示例菜单。

## Swagger 与附件

接口文档使用同源 `/dev-api/swagger-ui/index.html`。为兼容当前后端的 iframe 认证，同时向该 API 路径写入 `Admin-Token` Cookie，退出时清理；Token 不进入文档 URL。若接入其他后端，需要确认文档路径及后端是否支持该 Cookie 认证。跨域 iframe 不能依靠前端 Bearer 请求头自动登录，建议保留同源反向代理。

头像及公告图片中的后端相对地址会添加 API 前缀；绝对 HTTP(S) 图片地址保留。反向代理须允许相应上传文件路径访问。

## 验证

```bash
pnpm lint:fix
pnpm test:run
pnpm build
```

自动化覆盖请求协议、认证失效、权限初始化、菜单映射、默认折叠树、授权父节点补齐、公告过滤与附件地址等逻辑。

运行 `pnpm build:analyze` 可以生成构建产物的体积分析报告。

## 上游项目

前端模板来自 [shadcn-vue-admin](https://github.com/Whbbit1999/shadcn-vue-admin)，原始设计来自 [shadcn-admin](https://github.com/satnaing/shadcn-admin)。

许可证见 [LICENSE](./LICENSE) 和 [LICENSE-shadcn-admin](./LICENSE-shadcn-admin)。
