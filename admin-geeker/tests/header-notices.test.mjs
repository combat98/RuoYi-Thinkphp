import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import test from "node:test";
import ts from "typescript";
const require = createRequire(import.meta.url);

/** 执行实际通知逻辑，只替换网络接口，不写真实公告阅读记录。 */
function createNotices(api) {
  const source = readFileSync(
    new URL("../src/layouts/components/Header/components/useHeaderNotices.ts", import.meta.url),
    "utf8"
  );
  const compiled = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 }
  }).outputText;
  const module = { exports: {} };
  new Function("require", "module", "exports", compiled)(
    name => (name === "@/api/modules/notifications" ? api : require(name)),
    module,
    module.exports
  );
  return module.exports.useHeaderNotices();
}
const rows = () => [
  { noticeId: 1, noticeTitle: "通知", noticeType: "1", isRead: false },
  { noticeId: 2, noticeTitle: "公告", noticeType: "2", isRead: "0" }
];

test("顶部通知采用真实未读总数，单条阅读仅在后端保存成功后更新", async () => {
  let fail = true;
  const ids = [];
  const state = createNotices({
    listHeaderNotices: async () => ({ data: rows(), unreadCount: 15 }),
    getHeaderNotice: async id => ({ data: { noticeId: id, noticeContent: "正文" } }),
    readHeaderNotice: async id => {
      ids.push(id);
      if (fail) throw new Error("offline");
    }
  });
  await state.load();
  assert.equal(state.unread.value, 15);
  assert.equal(state.unreadLoaded.value.length, 2);
  const row = state.notices.value[0];
  assert.equal((await state.preview(row)).noticeContent, "正文");
  assert.equal(row.isRead, false);
  assert.equal(state.unread.value, 15);
  assert.ok(state.error.value);
  fail = false;
  await state.preview(row);
  assert.equal(row.isRead, true);
  assert.equal(state.unread.value, 14);
  await state.preview(row);
  assert.deepEqual(ids, [1, 1]);
});

test("本页已读不清零服务端总数，批量操作失败仍保留未读状态", async () => {
  let fail = true;
  const ids = [];
  const state = createNotices({
    listHeaderNotices: async () => ({ data: rows(), unreadCount: 15 }),
    readLoadedNotices: async values => {
      ids.push(values);
      if (fail) throw new Error("offline");
    }
  });
  await state.load();
  await state.markLoadedRead();
  assert.equal(state.unreadLoaded.value.length, 2);
  assert.equal(state.unread.value, 15);
  fail = false;
  await state.markLoadedRead();
  assert.equal(state.unread.value, 13);
  assert.equal(state.unreadLoaded.value.length, 0);
  assert.deepEqual(ids, [
    [1, 2],
    [1, 2]
  ]);
});

test("通知加载和详情失败可重试，重复请求不会并发覆盖阅读状态", async () => {
  let resolve;
  let calls = 0;
  let fail = false;
  const state = createNotices({
    listHeaderNotices: () => {
      calls++;
      if (fail) throw new Error("offline");
      return new Promise(done => {
        resolve = done;
      });
    },
    getHeaderNotice: async () => {
      throw new Error("not found");
    }
  });
  const pending = state.load();
  await state.load();
  assert.equal(calls, 1);
  resolve({ data: rows() });
  await pending;
  assert.equal(state.unread.value, 2);
  assert.equal(await state.preview(state.notices.value[0]), null);
  assert.equal(state.unread.value, 2);
  assert.equal(state.busy.value, false);
  fail = true;
  await state.load();
  assert.equal(state.notices.value.length, 2);
  assert.ok(state.error.value);
  assert.equal(state.busy.value, false);
});
