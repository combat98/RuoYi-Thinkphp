import DOMPurify from 'dompurify'
import { Marked } from 'marked'
import TurndownService from 'turndown'

import { safeNoticeHtml } from './content'

// 独立实例避免修改全局 Markdown 配置；任务列表转成符号，展示时无需保留可交互的表单控件。
const markdown = new Marked({
  gfm: true,
  breaks: true,
  renderer: { checkbox: ({ checked }) => (checked ? '☑ ' : '☐ ') },
})
const converter = new TurndownService({
  headingStyle: 'atx',
  codeBlockStyle: 'fenced',
  bulletListMarker: '-',
})
converter.keep(['table'])
converter.addRule('strikethrough', {
  filter: node => ['DEL', 'S', 'STRIKE'].includes(node.nodeName),
  replacement: content => `~~${content}~~`,
})

/** 旧公告编辑时转换正文；只有用户修改内容才写回转换结果，打开或取消不会改写历史数据。 */
export function noticeToMarkdown(content: string | null = '') {
  const source = content ?? ''
  const legacyHtml
    = /^\s*(?:<!--[\s\S]*?-->\s*)*<(?:p|div|h[1-6]|ul|ol|table|blockquote|pre|font|span|img|br)(?:\s|\/?>)/i.test(
      source,
    )
  if (!legacyHtml)
    return source
  return converter.turndown(
    safeNoticeHtml(
      DOMPurify.sanitize(source, { USE_PROFILES: { html: true } }),
    ),
  )
}

/** 新 Markdown 与历史 HTML 统一渲染，先过滤不安全内容，再处理后端附件相对地址。 */
export function renderNoticeContent(content: string | null = '') {
  const source = content ?? ''
  if (!source.trim())
    return ''
  const html = markdown.parse(source, { async: false })
  return safeNoticeHtml(
    DOMPurify.sanitize(html, { USE_PROFILES: { html: true } }),
  )
}
