import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import test from "node:test";
import ts from "typescript";
const require = createRequire(import.meta.url);
const { ref, shallowRef, nextTick, effectScope, watch } = require("vue");

/** 运行实际双向绑定逻辑；HTML 兼容性另由真实浏览器加载旧版富文本验证。 */
function loadBinding() {
  const source = readFileSync(new URL("../src/components/WangEditor/useEditorValue.ts", import.meta.url), "utf8");
  const compiled = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 }
  }).outputText;
  const module = { exports: {} };
  new Function("require", "module", "exports", compiled)(
    name => (name === "./normalizeEditorHtml" ? { normalizeEditorHtml: html => html } : require(name)),
    module,
    module.exports
  );
  return module.exports.useEditorValue;
}
const useEditorValue = loadBinding();

test("用户输入回显不重建正文，外部替换先清除旧选区再通知编辑器", async () => {
  const source = ref("<p>原文</p>");
  let current = source.value;
  let deselections = 0;
  const editor = shallowRef({
    getHtml: () => current,
    isEmpty: () => false,
    deselect: () => {
      deselections++;
    }
  });
  const scope = effectScope();
  const binding = scope.run(() =>
    useEditorValue(
      () => source.value,
      editor,
      value => {
        source.value = value;
      }
    )
  );
  current = "<p>新输入</p>";
  binding.handleChange(current);
  await nextTick();
  assert.equal(source.value, current);
  assert.equal(binding.valueHtml.value, current);
  assert.equal(deselections, 0);
  const stop = watch(binding.valueHtml, () => assert.equal(deselections, 1), { flush: "sync" });
  source.value = "<p>另一篇正文</p>";
  await nextTick();
  assert.equal(binding.valueHtml.value, source.value);
  assert.equal(deselections, 1);
  stop();
  scope.stop();
});

test("空段落规范化和编辑器尚未建立时的输入均不会触发无效选区访问", async () => {
  const source = ref("内容");
  let empty = false;
  let deselections = 0;
  const editor = shallowRef({
    getHtml: () => "<p><br></p>",
    isEmpty: () => empty,
    deselect: () => {
      deselections++;
    }
  });
  const scope = effectScope();
  const binding = scope.run(() =>
    useEditorValue(
      () => source.value,
      editor,
      value => {
        source.value = value;
      }
    )
  );
  empty = true;
  binding.handleChange("<p><br></p>");
  await nextTick();
  assert.equal(source.value, "");
  assert.equal(binding.valueHtml.value, "<p><br></p>");
  assert.equal(deselections, 0);
  editor.value = undefined;
  binding.handleChange("<p>初始化内容</p>");
  await nextTick();
  assert.equal(source.value, "<p>初始化内容</p>");
  scope.stop();
});
