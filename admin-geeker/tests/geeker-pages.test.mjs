import assert from "node:assert/strict";
import { readFileSync, existsSync, statSync } from "node:fs";
import { createRequire } from "node:module";
import path from "node:path";
import { fileURLToPath } from "node:url";
import test from "node:test";
import ts from "typescript";
import { createSSRApp, defineComponent, h, ref } from "vue";
import { compileScript, compileTemplate, parse } from "vue/compiler-sfc";

const require = createRequire(import.meta.url);
const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const vueRequire = createRequire(require.resolve("vue/package.json"));
const { renderToString } = vueRequire("@vue/server-renderer");
const { parse: parseTemplate } = vueRequire("@vue/compiler-dom");
const jsxRequire = createRequire(require.resolve("@vitejs/plugin-vue-jsx"));
const babel = jsxRequire("@babel/core");
const vueJsx = jsxRequire("@vue/babel-plugin-jsx");
const transformTs = jsxRequire("@babel/plugin-transform-typescript");
const ElementPlus = require("element-plus");
const icons = require("@element-plus/icons-vue");
const pages = [
  "system/user/index.vue",
  "system/role/index.vue",
  "system/menu/index.vue",
  "system/dept/index.vue",
  "system/post/index.vue",
  "system/dict/index.vue",
  "system/dict/data.vue",
  "system/config/index.vue",
  "system/notice/index.vue",
  "system/role/authUser.vue",
  "system/user/authRole.vue",
  "monitor/online/index.vue",
  "monitor/operlog/index.vue",
  "monitor/logininfor/index.vue",
  "monitor/job/index.vue",
  "monitor/job/log.vue",
  "tool/gen/index.vue",
  "system/role/selectUser.vue",
  "system/notice/ReadUsers.vue",
  "tool/gen/importTable.vue"
];

function walk(node, callback) {
  callback(node);
  for (const child of node.children || []) walk(child, callback);
}

/** 检查改写后的列插槽和操作入口，防止模板可编译但单元格或刷新按钮失效。 */
test("业务列表均使用 Geeker ProTable，列插槽与操作绑定有效", () => {
  for (const page of pages) {
    const filename = path.join(projectRoot, "src/views", page);
    const { descriptor, errors } = parse(readFileSync(filename, "utf8"));
    assert.equal(errors.length, 0, page);
    const script = compileScript(descriptor, { id: page });
    const template = compileTemplate({ source: descriptor.template.content, filename, id: page });
    assert.equal(template.errors.length, 0, page);
    const ast = parseTemplate(descriptor.template.content);
    let table;
    walk(ast, node => {
      if (node.type === 1 && node.tag === "ProTable") table ||= node;
      if (node.type !== 1) return;
      for (const prop of node.props) {
        if (prop.type !== 7 || !prop.exp) continue;
        const isEvent = prop.name === "on";
        const isIcon = prop.name === "bind" && prop.arg?.content === "icon";
        if ((isEvent || isIcon) && /^[a-zA-Z_]\w*$/.test(prop.exp.content)) {
          assert.ok(prop.exp.content in script.bindings, `${page}: 未声明的操作或图标 ${prop.exp.content}`);
        }
      }
    });
    assert.ok(table, `${page}: 缺少 Geeker 表格`);
    const slots = table.children.flatMap(node =>
      node.type === 1 ? node.props.filter(prop => prop.type === 7 && prop.name === "slot").map(prop => prop.arg.content) : []
    );
    const columnSource = ts.createSourceFile(filename, descriptor.scriptSetup.content, ts.ScriptTarget.Latest, true);
    let columns;
    function findColumns(node) {
      if (ts.isVariableDeclaration(node) && node.name.getText(columnSource) === "geekerColumns") columns = node.initializer;
      ts.forEachChild(node, findColumns);
    }
    findColumns(columnSource);
    assert.ok(columns && ts.isArrayLiteralExpression(columns), `${page}: 缺少原生列配置`);
    const props = columns.elements.flatMap(node =>
      node.properties
        .filter(prop => prop.name?.getText(columnSource) === "prop")
        .map(prop => prop.initializer.text.split(".").at(-1))
    );
    for (const slot of slots.filter(slot => !["search", "tableHeader", "toolButton", "pagination"].includes(slot))) {
      assert.ok(props.includes(slot), `${page}: 单元格插槽 ${slot} 没有对应列`);
    }
  }
});

const globalState = { assemblySize: "default", primary: "#009688", isDark: false };
const userState = { userInfo: {}, roles: ["admin"], permissions: ["*:*:*"] };
const modal = { msgSuccess() {}, msgError() {}, loading() {}, closeLoading() {}, confirm: () => Promise.resolve() };
const authState = { breadcrumbListGet: {} };
let navigationRoute = { params: {}, query: {}, meta: {}, path: "/", matched: [] };

const apiResponse = {
  code: 200,
  msg: "操作成功",
  data: [],
  rows: [],
  total: 0,
  roles: [],
  posts: [],
  user: {},
  checkedKeys: [],
  menus: []
};
const request = () => Promise.resolve({ ...apiResponse });
const stub = defineComponent({ setup: () => () => h("div") });
const cache = new Map();

/** 仅替换网络和浏览器状态，使用实际 Geeker 表格及 Element 组件渲染业务页。 */
function loadModule(filename) {
  if (cache.has(filename)) return cache.get(filename);
  let source = readFileSync(filename, "utf8");
  if (filename.endsWith(".vue")) {
    const { descriptor } = parse(source, { filename });
    source = compileScript(descriptor, { id: filename, inlineTemplate: true }).content;
    if (descriptor.scriptSetup?.lang === "tsx") {
      source = babel.transformSync(source, {
        filename: filename + ".tsx",
        plugins: [[transformTs, { isTSX: true, allExtensions: true }], vueJsx]
      }).code;
    }
  }
  source = source.replace(/import\.meta\.glob\([^)]*\)/g, "({})");
  source = source.replaceAll(
    "import.meta.env",
    '({ VITE_ROUTER_MODE: "hash", VITE_API_URL: "/dev-api", VITE_GLOB_APP_TITLE: "Geeker Admin" })'
  );
  const compiled = ts.transpileModule(source, {
    compilerOptions: {
      module: ts.ModuleKind.CommonJS,
      target: ts.ScriptTarget.ES2022,
      jsx: ts.JsxEmit.Preserve,
      esModuleInterop: true
    }
  }).outputText;
  const module = { exports: {} };
  cache.set(filename, module.exports);
  const localRequire = name => {
    if (name === "@/stores/modules/auth") return { useAuthStore: () => authState };
    if (name === "@/stores/modules/global") return { useGlobalStore: () => globalState };
    if (name === "@/stores/modules/user") return { useUserStore: () => userState };
    if (name === "@/api/monitor/druid") return { getDatabasePoolInfo: request, getDatabaseTables: request };
    if (name === "@/utils/request") return { __esModule: true, default: request, download() {} };
    if (name === "@/utils/dict") return { useDict: (...names) => Object.fromEntries(names.map(key => [key, ref([])])) };
    if (name === "@/utils/ruoyi") return loadModule(path.join(projectRoot, "src/utils/ruoyi-helpers.js"));
    if (name === "@/utils/auth") return { getToken: () => "" };
    if (name === "@/components/WangEditor/index.vue") return { __esModule: true, default: stub };
    if (name === "vue-router") return { useRoute: () => navigationRoute, useRouter: () => ({ push() {} }) };
    if (/\.(svg|png|gif|css|scss)$/.test(name)) return { __esModule: true, default: "/asset" };
    if (!name.startsWith("@/") && !name.startsWith(".")) return require(name);
    let target = name.startsWith("@/")
      ? path.join(projectRoot, "src", name.slice(2))
      : path.resolve(path.dirname(filename), name);
    if (!existsSync(target) || statSync(target).isDirectory())
      target = [".ts", ".js", ".vue", "/index.ts", "/index.vue"]
        .map(suffix => target + suffix)
        .find(candidate => existsSync(candidate) && statSync(candidate).isFile());
    assert.ok(target, `无法加载组件依赖 ${name}`);
    return loadModule(target);
  };
  new Function("require", "module", "exports", compiled)(localRequire, module, module.exports);
  cache.set(filename, module.exports);
  return module.exports;
}

test("主要业务页使用实际 Geeker 组件完成服务端渲染", async () => {
  for (const page of pages.slice(0, 17)) {
    const component = loadModule(path.join(projectRoot, "src/views", page)).default;
    const app = createSSRApp(component);
    app.use(ElementPlus);
    app.provide(ElementPlus.ID_INJECTION_KEY, { prefix: 1000, current: 0 });
    app.provide(ElementPlus.ZINDEX_INJECTION_KEY, { current: 0 });
    for (const [name, icon] of Object.entries(icons)) app.component(name, icon);
    app.component("DictTag", loadModule(path.join(projectRoot, "src/components/DictTag/index.vue")).default);
    app.component("Pagination", loadModule(path.join(projectRoot, "src/components/Pagination/index.vue")).default);
    app.component("Editor", stub);
    app.component("SvgIcon", stub);
    for (const name of ["hasPermi", "hasRole", "auth", "copy"]) app.directive(name, { getSSRProps: () => ({}) });
    app.config.warnHandler = message => {
      if (message.includes("Failed to resolve") || message.includes("not defined on instance"))
        throw new Error(`${page}: ${message}`);
    };
    Object.assign(app.config.globalProperties, {
      $modal: modal,
      $tab: {},
      download() {},
      parseTime: value => value || "",
      resetForm() {},
      getConfigKey: () => Promise.resolve({ msg: "" }),
      addDateRange: value => value,
      handleTree: value => value
    });
    const html = await renderToString(app);
    assert.ok(html.includes("table-main"), `${page}: 未渲染 Geeker 表格主体`);
  }
});

/** 开发模式保留注释，需要验证实际编译根节点，生产构建无法单独覆盖该故障。 */
test("监控页面保持单根节点，避免开发模式的根注释片段阻塞路由离场动画", () => {
  for (const page of ["monitor/server/index.vue", "monitor/cache/index.vue"]) {
    const filename = path.join(projectRoot, "src/views", page);
    const { descriptor } = parse(readFileSync(filename, "utf8"));
    const compile = source => compileTemplate({ source, filename, id: page, isProd: false });
    const actual = compile(descriptor.template.content);
    assert.equal(actual.errors.length, 0, page);
    assert.equal(actual.ast.codegenNode.tag, '"div"', `${page}: 路由页面必须由真实根元素承接切换动画`);
    // 显式覆盖故障输入：开发模式保留根注释，会编译为 DEV_ROOT_FRAGMENT。
    const reproduction = compile(`<!-- root comment -->${descriptor.template.content}`);
    assert.equal(reproduction.ast.codegenNode.tag.description, "Fragment");
  }
});

/** 数据库监控采用实际 Geeker 组件渲染，防止退回不兼容 Laravel 的 iframe。 */
test("数据库监控使用 Geeker 表格和监控卡片，不再加载 Druid iframe", async () => {
  const Druid = loadModule(path.join(projectRoot, "src/views/monitor/druid/index.vue")).default;
  const app = createSSRApp(Druid);
  app.use(ElementPlus);
  const html = await renderToString(app);
  assert.ok(html.includes("数据库连接池监控"));
  assert.ok(html.includes("数据表监控"));
  assert.ok(html.includes("table-main"));
  assert.ok(html.includes("请输入表名称"));
  assert.ok(!html.includes("<iframe"));
});

/** Element 表格会用 $index=-1 的空行探测列结构，不能触发真实行的交互控件。 */
test("列结构探测不渲染业务插槽或自定义控件，真实行仍完整传递", async () => {
  const TableColumn = loadModule(path.join(projectRoot, "src/components/ProTable/components/TableColumn.vue")).default;
  const fixture = { userId: 2, userName: "test_user", status: "0" };
  for (const mode of ["slot", "render"]) {
    const receivedRows = [];
    const renderCell = scope => {
      receivedRows.push(scope.row);
      return h("span", scope.row.userName);
    };
    const ProbeColumn = defineComponent({
      name: "ElTableColumn",
      setup(_props, { slots }) {
        return () =>
          h("div", [
            slots.default?.({ row: {}, column: {}, $index: -1 }),
            slots.default?.({ row: fixture, column: {}, $index: 0 })
          ]);
      }
    });
    const column = { prop: "status", label: "状态", isShow: true, ...(mode === "render" ? { render: renderCell } : {}) };
    const app = createSSRApp({ setup: () => () => h(TableColumn, { column }, mode === "slot" ? { status: renderCell } : {}) });
    app.component("ElTableColumn", ProbeColumn);
    const html = await renderToString(app);
    assert.deepEqual(receivedRows, [fixture], `${mode}: 空占位行进入了业务渲染`);
    assert.ok(html.includes("test_user"));
  }
});

/** 非菜单页也会显示页头，必须用实际组件覆盖空菜单的面包屑计算。 */
test("个人中心和授权详情在菜单为空时仍能渲染面包屑", async () => {
  const originalRoute = navigationRoute;
  const Breadcrumb = loadModule(path.join(projectRoot, "src/layouts/components/Header/components/Breadcrumb.vue")).default;
  try {
    for (const route of [
      { path: "/user/profile", matched: [{ path: "/user/profile/:activeTab?" }], meta: { title: "个人中心" } },
      {
        path: "/system/user-auth/role/2",
        matched: [{ path: "/system/user-auth/role/:userId" }],
        meta: { title: "分配角色", activeMenu: "/system/user" }
      },
      { path: "/user/profile", matched: [], meta: { title: "个人中心" } }
    ]) {
      navigationRoute = { params: {}, query: {}, ...route };
      const app = createSSRApp(Breadcrumb);
      app.use(ElementPlus);
      const html = await renderToString(app);
      assert.ok(html.includes("首页"));
      assert.ok(html.includes(route.meta.title));
    }
  } finally {
    navigationRoute = originalRoute;
  }
});
