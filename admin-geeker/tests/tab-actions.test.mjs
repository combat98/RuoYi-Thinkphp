import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import test from "node:test";
import ts from "typescript";
const require = createRequire(import.meta.url);
const source = readFileSync(new URL("../src/layouts/components/Tabs/tabActions.ts", import.meta.url), "utf8");
const compiled = ts.transpileModule(source, {
  compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 }
}).outputText;
const module = { exports: {} };
new Function("require", "module", "exports", compiled)(
  name => (name === "@/config" ? { HOME_URL: "/home/index" } : require(name)),
  module,
  module.exports
);
const { createTabActions } = module.exports;

/** 用轻量仓库验证实际菜单调度逻辑，路由和缓存动作均记录下来以检查操作对象。 */
function createActions(current = "/c") {
  const events = [];
  let path = current;
  const tabs = {
    tabsMenuList: [
      { path: "/home/index", close: false },
      ...["/a", "/b", "/c"].map(path => ({ path, close: true, isKeepAlive: true }))
    ],
    async removeTabs(target, isCurrent) {
      events.push(["remove", target, isCurrent]);
      this.tabsMenuList = this.tabsMenuList.filter(t => t.path !== target);
    },
    async closeTabsOnSide(target, side) {
      const index = this.tabsMenuList.findIndex(t => t.path === target);
      this.tabsMenuList = this.tabsMenuList.filter((t, i) => !t.close || (side === "left" ? i >= index : i <= index));
    },
    async closeMultipleTab(target) {
      this.tabsMenuList = this.tabsMenuList.filter(t => !t.close || t.path === target);
    }
  };
  const run = createTabActions({
    tabs,
    currentPath: () => path,
    navigate: async target => {
      events.push(["navigate", target]);
      path = target;
    },
    removeCache: target => events.push(["removeCache", target]),
    addCache: target => events.push(["addCache", target]),
    refreshPage: show => events.push(["show", show]),
    maximizePage: () => events.push(["maximize"])
  });
  return { run, tabs, events, current: () => path };
}

test("右击非当前标签刷新和最大化，操作目标与缓存路径保持一致", async () => {
  const { run, events } = createActions();
  await run("refresh", "/b");
  assert.deepEqual(events, [
    ["removeCache", "/b"],
    ["navigate", "/b"],
    ["show", false],
    ["addCache", "/b"],
    ["show", true]
  ]);
  const max = createActions();
  await max.run("maximize", "/a");
  assert.deepEqual(max.events, [["navigate", "/a"], ["maximize"]]);
});

test("关闭当前指向右击标签，首页和已移除标签不可被关闭", async () => {
  const { run, events } = createActions();
  await run("closeCurrent", "/b");
  assert.deepEqual(events, [["remove", "/b", false]]);
  await run("closeCurrent", "/home/index");
  await run("closeCurrent", "/missing");
  assert.equal(events.length, 1);
  const active = createActions("/b");
  await active.run("closeCurrent", "/b");
  assert.deepEqual(active.events, [["remove", "/b", true]]);
});

test("批量关闭保留首页；当前页被关闭时跳转到目标标签或首页", async () => {
  for (const [action, expected, current] of [
    ["closeLeft", ["/home/index", "/b", "/c"], "/c"],
    ["closeRight", ["/home/index", "/a", "/b"], "/b"],
    ["closeOther", ["/home/index", "/b"], "/b"],
    ["closeAll", ["/home/index"], "/home/index"]
  ]) {
    const state = createActions();
    await state.run(action, "/b");
    assert.deepEqual(
      state.tabs.tabsMenuList.map(t => t.path),
      expected
    );
    assert.equal(state.current(), current);
  }
});
