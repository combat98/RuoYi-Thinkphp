import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import test from "node:test";
import ts from "typescript";

const require = createRequire(import.meta.url);

/** 编译实际业务模块，只有浏览器状态和 UI 提示使用替身，HTTP 仍执行真实 Axios 拦截器。 */
function loadSource(path, mocks = {}, replacements = {}) {
  let source = readFileSync(new URL(`../src/${path}`, import.meta.url), "utf8");
  for (const [from, to] of Object.entries(replacements)) source = source.replaceAll(from, to);
  const compiled = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022, esModuleInterop: true }
  }).outputText;
  const module = { exports: {} };
  new Function("require", "module", "exports", compiled)(
    name => (Object.hasOwn(mocks, name) ? mocks[name] : require(name)),
    module,
    module.exports
  );
  return module.exports;
}

const { formatRuoYiRouters, isExternalLink } = loadSource("utils/ruoyi-router.ts");
const { resolveAvatarUrl, handleAvatarError } = loadSource(
  "utils/avatar.ts",
  { "@/assets/images/avatar.gif": { __esModule: true, default: "/assets/default-avatar.gif" } },
  { "import.meta.env.VITE_API_URL": '"/dev-api"' }
);

test("头像兼容相对地址、代理前缀和完整地址，失效时只回退一次", () => {
  assert.equal(resolveAvatarUrl("/storage/avatar/a.png"), "/dev-api/storage/avatar/a.png");
  assert.equal(resolveAvatarUrl("storage/avatar/a.png"), "/dev-api/storage/avatar/a.png");
  assert.equal(resolveAvatarUrl("/dev-api/storage/avatar/a.png"), "/dev-api/storage/avatar/a.png");
  assert.equal(resolveAvatarUrl("/storage/a.png", "https://api.example.com/"), "https://api.example.com/storage/a.png");
  for (const value of ["https://example.com/a.png", "//example.com/a.png", "data:image/png;base64,abc", "blob:avatar"]) {
    assert.equal(resolveAvatarUrl(value), value);
  }
  for (const value of [undefined, "", "  "]) assert.equal(resolveAvatarUrl(value), "/assets/default-avatar.gif");
  let source = "/missing.png";
  let assignments = 0;
  const image = {
    getAttribute: () => source,
    set src(value) {
      source = value;
      assignments++;
    }
  };
  handleAvatarError({ currentTarget: image });
  handleAvatarError({ currentTarget: image });
  handleAvatarError({ currentTarget: null });
  assert.equal(source, "/assets/default-avatar.gif");
  assert.equal(assignments, 1);
});
const { buildBreadcrumbs, findMenuRoot } = loadSource("utils/navigation.ts", { "@/config": { HOME_URL: "/home/index" } });

test("详情面包屑保留业务父级，并且不修改菜单缓存", () => {
  const parent = { path: "/system", meta: { title: "系统管理" } };
  const user = { path: "/system/user", meta: { title: "用户管理" } };
  const menuMap = { "/system/user": [parent, user] };
  const route = {
    path: "/system/user-auth/role/2",
    matched: [],
    meta: { title: "分配角色", activeMenu: "/system/user" }
  };
  const result = buildBreadcrumbs(route, menuMap);
  assert.deepEqual(
    result.map(item => item.meta.title),
    ["首页", "系统管理", "用户管理", "分配角色"]
  );
  assert.equal(result.at(-1).path, route.path);
  assert.deepEqual(menuMap["/system/user"], [parent, user]);
  const pattern = "/detail/:id";
  const detail = { path: pattern, meta: { title: "详情" } };
  assert.equal(
    buildBreadcrumbs({ path: "/detail/2", matched: [{ path: pattern }], meta: {} }, { [pattern]: [detail] }).at(-1).path,
    "/detail/2"
  );
  assert.equal(detail.path, pattern);
});

test("空路由和首页安全回退，分栏根据菜单层级定位并允许无匹配", () => {
  const home = { path: "/home/index", meta: { title: "首页" } };
  assert.deepEqual(buildBreadcrumbs({ path: "/", matched: [], meta: {} }, {}), [
    { path: "/home/index", meta: { title: "首页", icon: "HomeFilled" } }
  ]);
  assert.equal(buildBreadcrumbs({ path: home.path, matched: [], meta: home.meta }, { [home.path]: [home] }).length, 1);
  const root = { path: "/admin", children: [{ path: "/system", children: [{ path: "/system/user" }] }] };
  assert.equal(findMenuRoot([root], "/system/user"), root);
  assert.equal(findMenuRoot([root], "/user/profile"), undefined);
  assert.equal(findMenuRoot([], "/system/user"), undefined);
});

test("多层目录、默认参数、隐藏详情和缓存标志保持若依语义", () => {
  const menus = formatRuoYiRouters([
    {
      path: "/system",
      component: "Layout",
      alwaysShow: true,
      children: [
        {
          path: "user",
          name: "User",
          component: "system/user/index",
          query: '{"status":"0"}',
          meta: { title: "用户管理", icon: "user", noCache: true },
          children: [{ path: "detail", component: "system/user/view", hidden: true }]
        }
      ]
    }
  ]);
  const system = menus.find(menu => menu.path === "/system");
  assert.equal(system.children[0].path, "/system/user");
  assert.equal(system.children[0].meta.isKeepAlive, false);
  assert.equal(system.children[0].meta.icon, "User");
  assert.equal(system.children[0].meta.query.status, "0");
  assert.equal(system.children[0].children[0].path, "/system/user/detail");
  assert.equal(system.children[0].children[0].meta.isHide, true);
  assert.equal(system.redirect, "/system/user");
});

test("首页固定、单子目录折叠、空菜单和外链均可正确转换", () => {
  const menus = formatRuoYiRouters([
    { path: "/tool", component: "Layout", children: [{ path: "gen", component: "tool/gen/index" }] }
  ]);
  assert.equal(menus[0].meta.isAffix, true);
  assert.equal(menus[1].path, "/tool/gen");
  assert.equal(formatRuoYiRouters([]).length, 1);
  assert.throws(() => formatRuoYiRouters(null), /格式错误/);
  const external = formatRuoYiRouters([{ path: "https://example.com", name: "Docs" }])[1];
  assert.equal(external.meta.isLink, "https://example.com");
  assert.equal(isExternalLink("javascript:alert(1)"), false);
  assert.equal(isExternalLink("//example.com"), false);
});

/** 每个请求测试单独创建请求实例，验证加载计数与会话不会跨用例泄漏。 */
function createClient() {
  const state = {
    token: "test-token",
    roles: ["common"],
    permissions: [],
    resetUser() {
      this.token = "";
      this.roles = [];
    }
  };
  const events = { opened: 0, closed: 0, errors: [], redirects: [] };
  const mocks = {
    "element-plus": { ElMessage: { error: message => events.errors.push(message) } },
    "@/components/Loading/fullScreen": {
      showFullScreenLoading: () => events.opened++,
      tryHideFullScreenLoading: () => events.closed++
    },
    "@/config": { LOGIN_URL: "/login" },
    "@/enums/httpEnum": { ResultEnum: { SUCCESS: 200, OVERDUE: 401, TIMEOUT: 10000 } },
    "@/routers": { __esModule: true, default: { replace: path => events.redirects.push(path) } },
    "@/stores/modules/user": { useUserStore: () => state },
    "./helper/axiosCancel": {
      AxiosCanceler: class {
        addPending() {}
        removePending() {}
      }
    },
    "./helper/checkStatus": { checkStatus: code => events.errors.push(code) }
  };
  const http = loadSource("api/index.ts", mocks, { "import.meta.env.VITE_API_URL": '"/dev-api"' }).default;
  return { http, state, events };
}

function respond(http, data) {
  http.service.defaults.adapter = async config => ({ data, status: 200, statusText: "OK", headers: {}, config });
}

test("登录和验证码不携带旧 Token；受保护请求使用 Bearer，若依分页顶层字段不丢失", async () => {
  const { http } = createClient();
  const headers = [];
  http.service.defaults.adapter = async config => {
    headers.push(config.headers);
    return { data: { code: 200, rows: [{ userId: 1 }], total: 1 }, status: 200, statusText: "OK", headers: {}, config };
  };
  await http.post("/login", {}, { headers: { isToken: false }, loading: false });
  const result = await http.get("/system/user/list");
  assert.equal(headers[0].get("Authorization"), undefined);
  assert.equal(headers[0].has("isToken"), false);
  assert.equal(headers[1].get("Authorization"), "Bearer test-token");
  assert.equal(result.rows[0].userId, 1);
  assert.equal(result.total, 1);
});

test("业务 401 清空会话并拒绝请求；业务错误不会被当作成功数据", async () => {
  const { http, state, events } = createClient();
  respond(http, { code: 401, msg: "会话过期" });
  await assert.rejects(http.get("/getInfo"));
  assert.equal(state.token, "");
  assert.deepEqual(events.redirects, ["/login"]);
  respond(http, { code: 500, msg: "禁止操作" });
  await assert.rejects(http.post("/system/user", {}));
  assert.ok(events.errors.includes("禁止操作"));
  assert.equal(events.opened, events.closed);
});

test("日期范围序列化与文件下载符合若依接口，后台请求不影响前台加载计数", async () => {
  const { http, events } = createClient();
  const serializer = http.service.defaults.paramsSerializer;
  const serialize = typeof serializer === "function" ? serializer : serializer.serialize;
  assert.match(
    decodeURIComponent(serialize({ params: { beginTime: "2026-11-01" }, ids: [1, 2] })),
    /params\[beginTime\]=2026-11-01/
  );
  const blob = new Blob(["test"], { type: "application/octet-stream" });
  respond(http, blob);
  assert.equal(await http.get("/export", {}, { responseType: "blob" }), blob);
  respond(http, { code: 200 });
  await http.get("/captchaImage", {}, { loading: false });
  assert.equal(events.opened, 1);
  assert.equal(events.closed, 1);
});

// 内嵌链接不能误当作新窗口外链，否则后台配置的打开方式会失效。
test("InnerLink 保留内嵌地址，外链协议校验不放宽", () => {
  const menus = formatRuoYiRouters([{ path: "https://example.com/help", component: "InnerLink" }]);
  assert.equal(menus[1].meta.isLink, "");
  assert.equal(menus[1].meta.iframeSrc, "https://example.com/help");
});

const { resolveDownloadFilename } = loadSource("utils/download.ts");

test("下载优先采用后端真实附件名，CSV 不再伪装成 XLSX", () => {
  assert.equal(
    resolveDownloadFilename("user.xlsx", "attachment; filename=user.xlsx.csv", "application/vnd.ms-excel"),
    "user.xlsx.csv"
  );
  assert.equal(resolveDownloadFilename("user.xlsx", "attachment; filename=user.xlsx"), "user.xlsx");
  assert.equal(resolveDownloadFilename("user.xlsx", "", "text/csv; charset=utf-8"), "user.csv");
  assert.equal(resolveDownloadFilename("user.xlsx", "attachment; filename*=UTF-8''%E7%94%A8%E6%88%B7.csv"), "用户.csv");
  assert.equal(resolveDownloadFilename("user.xlsx", "attachment; filename=../user.csv"), "user.csv");
  assert.equal(resolveDownloadFilename("user.xlsx", "attachment; filename=rate%.csv"), "rate%.csv");
});

test("下载可取得完整二进制响应及附件头，普通请求返回结构保持一致", async () => {
  const { http } = createClient();
  const blob = new Blob(["test"], { type: "text/csv" });
  http.service.defaults.adapter = async config => ({
    data: blob,
    status: 200,
    statusText: "OK",
    headers: { "content-disposition": "attachment; filename=test.csv" },
    config
  });
  const response = await http.get("/export", {}, { responseType: "blob", returnResponse: true });
  assert.equal(response.data, blob);
  assert.equal(response.headers["content-disposition"], "attachment; filename=test.csv");
  assert.equal(await http.get("/export", {}, { responseType: "blob" }), blob);
});

test("若依菜单图标映射为 Geeker 已注册图标，未知标识安全回退", () => {
  const { resolveMenuIcon } = loadSource("utils/ruoyi-router.ts");
  const icons = require("@element-plus/icons-vue");
  for (const name of [
    "system",
    "monitor",
    "tool",
    "user",
    "peoples",
    "tree-table",
    "tree",
    "post",
    "dict",
    "edit",
    "message",
    "log",
    "online",
    "job",
    "druid",
    "server",
    "redis",
    "redis-list",
    "swagger",
    "build",
    "code",
    "logininfor",
    "form",
    "dashboard",
    "profile",
    "setting"
  ]) {
    assert.ok(icons[resolveMenuIcon(name)], `未注册的图标：${name}`);
  }
  assert.equal(resolveMenuIcon("unknown-icon"), "Menu");
});

const { useUserStatus } = loadSource("views/system/user/useUserStatus.ts");

test("用户状态确认带真实用户名，确认保存前不改值且同一行不会重复提交", async () => {
  const row = { userId: 2, userName: "test_user", status: "0" };
  const messages = [],
    requests = [],
    successes = [];
  let approve;
  const { statusLoading, handleStatusChange } = useUserStatus({
    confirm: message => {
      messages.push(message);
      return new Promise(resolve => {
        approve = resolve;
      });
    },
    changeStatus: async (...args) => {
      requests.push(args);
    },
    onSuccess: message => successes.push(message)
  });
  const result = handleStatusChange(row);
  assert.deepEqual(messages, ["确认停用用户「test_user」？"]);
  assert.equal(statusLoading.value["2"], true);
  assert.equal(row.status, "0");
  assert.equal(requests.length, 0);
  assert.equal(await handleStatusChange(row), false);
  assert.equal(messages.length, 1);
  approve();
  assert.equal(await result, true);
  assert.deepEqual(requests, [[2, "1"]]);
  assert.deepEqual(successes, ["停用成功"]);
  assert.equal(statusLoading.value["2"], undefined);
});

test("取消确认或保存失败时，用户状态不变并释放行加载状态", async () => {
  for (const failure of ["cancel", "request"]) {
    const row = { userId: 3, userName: "test_user", status: "1" };
    const requests = [],
      successes = [];
    const { statusLoading, handleStatusChange } = useUserStatus({
      confirm: async () => {
        if (failure === "cancel") throw "cancel";
      },
      changeStatus: async (...args) => {
        requests.push(args);
        throw new Error("保存失败");
      },
      onSuccess: message => successes.push(message)
    });
    assert.equal(await handleStatusChange(row), false);
    assert.equal(row.status, "1");
    assert.equal(requests.length, failure === "cancel" ? 0 : 1);
    assert.equal(successes.length, 0);
    assert.equal(statusLoading.value["3"], undefined);
  }
});

test("空占位行不能操作；用户名缺失时使用昵称或编号，不显示 undefined", async () => {
  const messages = [],
    requests = [];
  const { handleStatusChange } = useUserStatus({
    confirm: async message => {
      messages.push(message);
    },
    changeStatus: async (...args) => {
      requests.push(args);
    },
    onSuccess() {}
  });
  assert.equal(await handleStatusChange({ status: "1" }), false);
  assert.equal(await handleStatusChange({ userId: 2, status: "invalid" }), false);
  assert.equal(messages.length, 0);
  assert.equal(requests.length, 0);
  assert.equal(await handleStatusChange({ userId: 3, nickName: "测试用户", status: 0 }), true);
  assert.equal(await handleStatusChange({ userId: 4, status: 1 }), true);
  assert.deepEqual(messages, ["确认停用用户「测试用户」？", "确认启用用户「编号 4」？"]);
  assert.deepEqual(requests, [
    [3, "1"],
    [4, "0"]
  ]);
});
