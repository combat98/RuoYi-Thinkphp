import { API_BASE_URL } from '@/constants/app-config'

/** 附件可以是完整地址、代理地址或后台相对路径，不重复添加代理前缀。 */
export function backendAssetUrl(value?: string) {
  if (!value)
    return '/avatars/shadcn.jpg'
  if (/^(?:https?:|data:image\/|blob:)/i.test(value))
    return value
  const base = API_BASE_URL.replace(/\/+$/, '')
  if (base && value.startsWith(`${base}/`))
    return value
  return `${base}/${value.replace(/^\/+/, '')}`
}

/** 公告展示保留正文格式，删除可执行标签、事件属性和 javascript 链接。 */
export function safeNoticeHtml(html?: string) {
  if (!html)
    return ''
  if (typeof document === 'undefined')
    return html
  const container = document.createElement('div')
  container.innerHTML = html
  container
    .querySelectorAll(
      'script,iframe,object,embed,form,style,link,meta,svg,math,input,button',
    )
    .forEach(node => node.remove())
  container.querySelectorAll('*').forEach((node) => {
    for (const attribute of Array.from(node.attributes)) {
      // 浏览器会忽略协议中的换行和制表符，过滤时同步规范化，防止混淆协议绕过。
      const name = attribute.name.toLowerCase()
      const value = attribute.value.replace(/\s/g, '')
      if (
        name.startsWith('on')
        || (['href', 'src', 'xlink:href'].includes(name)
          && (/^(?:javascript|vbscript):/i.test(value)
            || (/^data:/i.test(value)
              && !(
                node.tagName === 'IMG'
                && name === 'src'
                && /^data:image\//i.test(value)
              ))))
      ) {
        node.removeAttribute(attribute.name)
      }
    }
    if (node.tagName === 'IMG') {
      const src = node.getAttribute('src')
      if (src && !/^(?:https?:|data:|blob:)/i.test(src))
        node.setAttribute('src', backendAssetUrl(src))
    }
  })
  return container.innerHTML
}

/** 菜单授权须包含选中节点的祖先目录，防止授权了按钮却无法生成父菜单。 */
export function withMenuAncestors(
  nodes: Record<string, any>[],
  checked: number[],
) {
  const selected = new Set(checked)
  function visit(node: Record<string, any>): boolean {
    const childStates = (node.children || []).map(visit)
    if (selected.has(Number(node.id)) || childStates.some(Boolean)) {
      selected.add(Number(node.id))
      return true
    }
    return false
  }
  nodes.forEach(visit)
  return [...selected]
}
