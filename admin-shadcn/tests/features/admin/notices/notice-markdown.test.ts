// @vitest-environment jsdom
import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'

import {
  noticeToMarkdown,
  renderNoticeContent,
} from '@/features/admin/config/notice-markdown'
import MarkdownEditor from '@/features/admin/shared/MarkdownEditor.vue'

const uploadRequest = vi.hoisted(() => vi.fn())
vi.mock('@/services/api/http.api', () => ({
  request: uploadRequest,
  messageOf: (error: Error) => error.message,
}))

describe('markdown 公告正文', () => {
  it('渲染标题、列表、表格、代码块与任务状态，详情不会显示 Markdown 源码', () => {
    const html = renderNoticeContent(
      '# 公告\n\n**重点**\n\n- [x] 已发布\n- [ ] 待处理\n\n| 名称 | 状态 |\n| --- | --- |\n| 系统 | 正常 |\n\n```js\nconst ready = true\n```',
    )
    expect(html).toContain('<h1>公告</h1>')
    expect(html).toContain('<strong>重点</strong>')
    expect(html).toContain('<table>')
    expect(html).toContain('<pre><code')
    expect(html).toContain('☑')
    expect(html).toContain('☐')
  })

  it('保留历史 HTML 的显示效果，编辑时转换正文、链接、图片和表格，不改变普通 Markdown', () => {
    const original
      = '<h2>项目介绍</h2><p><strong>说明</strong>：<a href="https://example.com">官网</a></p><img src="/storage/logo.png" alt="图片"><table><tr><td>旧表格</td></tr></table>'
    const markdown = noticeToMarkdown(original)
    expect(markdown).toContain('## 项目介绍')
    expect(markdown).toContain('**说明**')
    expect(markdown).toContain('[官网](https://example.com)')
    expect(markdown).toContain('/dev-api/storage/logo.png')
    expect(markdown).toContain('<table>')
    expect(renderNoticeContent(original)).toContain('<strong>说明</strong>')
    expect(noticeToMarkdown('## 标题\n\n`<div>`')).toBe('## 标题\n\n`<div>`')
  })

  it('markdown 和 HTML 中的脚本、危险链接与事件被过滤，代码示例仍保留', () => {
    const html = renderNoticeContent(
      '<script>alert(1)</script>\n\n[链接](javascript:alert(1))\n\n<img src="/storage/a.png" onerror="alert(1)">\n\n```html\n<script>示例</script>\n```',
    )
    expect(html).not.toMatch(/<script|onerror=|href="javascript:/i)
    expect(html).toContain('&lt;script&gt;示例&lt;/script&gt;')
    expect(html).toContain('/dev-api/storage/a.png')
    expect(renderNoticeContent('')).toBe('')
    expect(renderNoticeContent(null)).toBe('')
  })

  it('打开旧公告不会自动改写正文，用户编辑后才提交 Markdown，并支持工具栏选区操作', async () => {
    const wrapper = mount(MarkdownEditor, {
      props: { modelValue: '<p><strong>历史正文</strong></p>' },
    })
    await flushPromises()
    expect((wrapper.get('textarea').element as HTMLTextAreaElement).value).toBe(
      '**历史正文**',
    )
    expect(wrapper.emitted('update:modelValue')).toBeUndefined()
    await wrapper.setProps({ modelValue: '正文' })
    const input = wrapper.get('textarea').element as HTMLTextAreaElement
    input.setSelectionRange(0, 2)
    await wrapper.get('button[aria-label="加粗"]').trigger('click')
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual(['**正文**'])
    wrapper.unmount()
  })
  it('在标题前上传图片时自动分隔段落，不破坏后续 Markdown 标题', async () => {
    uploadRequest.mockResolvedValueOnce({ url: '/storage/test.png' })
    const wrapper = mount(MarkdownEditor, { props: { modelValue: '# 原标题' } })
    const input = wrapper.get('textarea').element as HTMLTextAreaElement
    input.setSelectionRange(0, 0)
    const fileInput = wrapper.get('input[type="file"]')
    Object.defineProperty(fileInput.element, 'files', {
      value: [new File(['image'], 'a.png', { type: 'image/png' })],
    })
    await fileInput.trigger('change')
    await flushPromises()
    const content = wrapper.emitted('update:modelValue')?.at(-1)?.[0] as string
    expect(content).toContain('![a.png](</dev-api/storage/test.png>)')
    expect(renderNoticeContent(content)).toContain('<h1>原标题</h1>')
    expect(uploadRequest.mock.calls[0].slice(0, 2)).toEqual([
      '/common/upload',
      'POST',
    ])
    wrapper.unmount()
  })
})
