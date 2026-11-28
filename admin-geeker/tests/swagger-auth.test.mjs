import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import test from "node:test";
import ts from "typescript";

const require = createRequire(import.meta.url);
// 与下方编译模块共用 CommonJS 实例，避免 ESM/CJS 各自维护一份 activePinia。
const { createPinia, setActivePinia } = require("pinia");

/** 编译真实认证代码，浏览器存储由替身提供，测试不写入真实会话。 */
function loadSource(filename, mocks = {}) {
  const source = readFileSync(new URL(`../src/${filename}`, import.meta.url), "utf8").replaceAll(
    "import.meta.env.VITE_API_URL",
    '"/dev-api"'
  );
  const compiled = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 }
  }).outputText;
  const module = { exports: {} };
  new Function("require", "module", "exports", "localStorage", compiled)(
    name => mocks[name] ?? require(name),
    module,
    module.exports,
    {}
  );
  return module.exports;
}

const { createSwaggerAuthCookie } = loadSource("utils/swagger-auth.ts");

test("Swagger Cookie 只覆盖同源 API 路径，令牌编码且退出时删除，HTTPS 下启用 Secure", () => {
  assert.equal(
    createSwaggerAuthCookie("test+/=", "/dev-api/", "http://localhost:8848"),
    "Admin-Token=test%2B%2F%3D; Path=/dev-api; SameSite=Lax"
  );
  assert.equal(
    createSwaggerAuthCookie("", "/dev-api", "http://localhost:8848"),
    "Admin-Token=; Path=/dev-api; SameSite=Lax; Max-Age=0"
  );
  assert.equal(
    createSwaggerAuthCookie("test", "/api", "https://admin.example.com"),
    "Admin-Token=test; Path=/api; SameSite=Lax; Secure"
  );
  assert.equal(createSwaggerAuthCookie("test", "", "http://localhost:8848"), "Admin-Token=test; Path=/; SameSite=Lax");
  assert.equal(createSwaggerAuthCookie("test", "https://other.example.com/api", "http://localhost:8848"), undefined);
});

test("登录、持久化会话恢复和失效重置同步 Cookie，不必等待下一次页面更新", () => {
  setActivePinia(createPinia());
  const synchronized = [];
  const { useUserStore } = loadSource("stores/modules/user.ts", {
    "@/utils/avatar": { resolveAvatarUrl: value => value },
    "@/utils/swagger-auth": { syncSwaggerAuthCookie: token => synchronized.push(token) }
  });
  const store = useUserStore();
  assert.deepEqual(synchronized, [""]);
  store.setToken("login-token");
  assert.equal(synchronized.at(-1), "login-token");
  store.$patch({ token: "restored-token" });
  assert.equal(synchronized.at(-1), "restored-token");
  store.resetUser();
  assert.equal(synchronized.at(-1), "");
  store.$dispose();
});
