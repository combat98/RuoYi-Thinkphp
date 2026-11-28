import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { createRequire } from 'node:module'
import test from 'node:test'
import { runInNewContext } from 'node:vm'
import { parse, compileScript } from '@vue/compiler-sfc'
import { renderToString } from '@vue/server-renderer'
import { transform } from 'esbuild'
import { ref, computed, nextTick } from 'vue'

const require = createRequire(import.meta.url)
const source = await readFile(new URL('./index.vue', import.meta.url), 'utf8')
const { descriptor } = parse(source)
const script = compileScript(descriptor, { id: 'excel-import-security-test' })
const { code } = await transform(script.content, { format: 'cjs', loader: 'js' })

function importResult(response) {
  let alert
  const module = { exports: {} }
  runInNewContext(code, {
    module,
    exports: module.exports,
    require: name => name === '@/utils/auth' ? { getToken: () => 'test-token' } : require(name),
    ref,
    computed,
    nextTick,
    getCurrentInstance: () => ({ proxy: { $alert: (message, title, options) => { alert = { message, title, options } } } })
  })
  const component = module.exports.default
  const setup = component.setup({ action: '/system/user/importData' }, { expose: () => {}, emit: () => {} })
  setup.handleSuccess(response)
  return alert
}

for (const payload of [
  '<img src=x onerror=alert(1)>',
  '<script>alert(1)</script>',
  '</div><svg onload=alert(1)>',
  '<a href="javascript:alert(1)">open</a>'
]) {
  test('renders imported content as text: ' + payload, async () => {
    const alert = importResult({ code: 500, msg: '导入失败\n1、账号 ' + payload })
    const html = await renderToString(alert.message)

    assert.equal(alert.options.dangerouslyUseHTMLString, false)
    assert.equal(alert.message.children, '导入失败\n1、账号 ' + payload)
    assert.ok(html.includes('&lt;'))
    assert.ok(!html.includes(payload))
    assert.ok(!/<(?:img|script|svg|a)\b/i.test(html))
  })
}

test('preserves Chinese text and line breaks in successful results', async () => {
  const alert = importResult({ code: 200, msg: '导入成功\n1、账号 张三 导入成功' })
  const html = await renderToString(alert.message)

  assert.ok(html.includes('导入成功\n1、账号 张三 导入成功'))
  assert.equal(alert.message.props.style.whiteSpace, 'pre-wrap')
})

test('handles a missing result message without interpreting HTML', async () => {
  const alert = importResult({ code: 500 })
  assert.equal(alert.message.children, '')
  assert.equal(alert.options.dangerouslyUseHTMLString, false)
  await renderToString(alert.message)
})

