import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import test from "node:test";
import ts from "typescript";
import * as vue from "vue";

const require = createRequire(import.meta.url);

/** 运行实际 TS 模块，定时器替身让测试可验证缓存页退出后的请求行为。 */
function loadSource(filename, mocks, timers = {}) {
  const source = readFileSync(new URL(`../src/${filename}`, import.meta.url), "utf8");
  const compiled = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 }
  }).outputText;
  const module = { exports: {} };
  new Function("require", "module", "exports", "setInterval", "clearInterval", compiled)(
    name => mocks[name] ?? require(name),
    module,
    module.exports,
    timers.setInterval ?? setInterval,
    timers.clearInterval ?? clearInterval
  );
  return module.exports;
}

const flush = () => new Promise(resolve => setImmediate(resolve));

function createMonitor(api) {
  const hooks = {};
  const timers = new Map();
  let nextTimer = 0;
  const module = loadSource(
    "views/monitor/druid/useDatabaseMonitor.ts",
    {
      vue: {
        ...vue,
        ...Object.fromEntries(
          ["onMounted", "onActivated", "onDeactivated", "onUnmounted"].map(name => [
            name,
            fn => {
              hooks[name] = fn;
            }
          ])
        )
      },
      "@/api/monitor/druid": api
    },
    {
      setInterval(fn, milliseconds) {
        assert.equal(milliseconds, 10_000);
        timers.set(++nextTimer, fn);
        return nextTimer;
      },
      clearInterval(id) {
        timers.delete(id);
      }
    }
  );
  return { ...module, state: module.useDatabaseMonitor(), hooks, timers };
}

const tableData = count => ({
  database: "test",
  tableCount: count,
  totalRows: count * 2,
  tables: Array.from({ length: count }, (_, i) => ({ tableName: `table_${i}` }))
});

test("数据库监控按实际接口查询；自动刷新不锁屏", async () => {
  const calls = [];
  const api = loadSource("api/monitor/druid.ts", {
    "@/api": {
      default: {
        get: (...args) => {
          calls.push(args);
          return Promise.resolve();
        }
      }
    }
  });
  await api.getDatabasePoolInfo();
  await api.getDatabaseTables("sys_user");
  assert.deepEqual(calls, [
    ["/monitor/druid", {}, { loading: false }],
    ["/monitor/druid/tables", { tableName: "sys_user" }]
  ]);
});

test("连接池轮询不重复，离开页面停止；表搜索、分页和重置保持一致", async () => {
  let poolCalls = 0;
  let count = 23;
  const names = [];
  const { state, hooks, timers } = createMonitor({
    getDatabasePoolInfo: async () => {
      poolCalls++;
      return { data: { name: "test", healthy: true } };
    },
    getDatabaseTables: async name => {
      names.push(name);
      return { data: tableData(count) };
    }
  });
  hooks.onMounted();
  hooks.onActivated();
  await flush();
  assert.equal(poolCalls, 1);
  assert.equal(timers.size, 1);
  assert.deepEqual(names, [undefined]);
  state.page.value = 3;
  assert.equal(state.pagedTables.value.length, 3);
  count = 2;
  state.tableName.value = "  sys_user  ";
  await state.searchTables();
  assert.equal(names.at(-1), "sys_user");
  assert.equal(state.page.value, 1);
  assert.equal(state.tables.value.length, 2);
  await state.resetSearch();
  assert.equal(state.tableName.value, "");
  assert.equal(names.at(-1), undefined);
  hooks.onDeactivated();
  assert.equal(timers.size, 0);
  hooks.onActivated();
  await flush();
  assert.equal(poolCalls, 2);
  assert.equal(timers.size, 1);
  hooks.onUnmounted();
  assert.equal(timers.size, 0);
});

test("重复请求会被阻止，失败保留旧监控并显示错误，数值格式覆盖边界", async () => {
  let resolvePool;
  let fail = false;
  let calls = 0;
  const { state, formatBytes, formatNumber } = createMonitor({
    getDatabasePoolInfo: () => {
      calls++;
      if (fail) return Promise.reject(new Error("offline"));
      return new Promise(resolve => {
        resolvePool = resolve;
      });
    },
    getDatabaseTables: async () => {
      if (fail) throw new Error("offline");
      return { data: tableData(1) };
    }
  });
  const pending = state.loadPool();
  await state.loadPool();
  assert.equal(calls, 1);
  resolvePool({ data: { healthy: true } });
  await pending;
  await state.loadTables();
  fail = true;
  await state.loadPool();
  await state.loadTables();
  assert.equal(state.pool.value.healthy, true);
  assert.equal(state.tables.value.length, 1);
  assert.ok(state.poolError.value);
  assert.ok(state.tableError.value);
  assert.equal(state.poolLoading.value, false);
  assert.equal(state.tableLoading.value, false);
  assert.equal(formatBytes(1024), "1.00 KB");
  assert.equal(formatBytes(1024 ** 5), "1024.00 TB");
  for (const value of [undefined, -1, Infinity, "invalid", 0.1]) assert.equal(formatBytes(value), "0 B");
  assert.equal(formatNumber("1234"), "1,234");
  assert.equal(formatNumber(undefined), "0");
});
