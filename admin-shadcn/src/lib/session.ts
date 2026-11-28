const TOKEN_KEY = 'shadcn.admin.token'

export function getSessionToken() {
  return typeof sessionStorage === 'undefined'
    ? ''
    : sessionStorage.getItem(TOKEN_KEY) || ''
}

/** iframe 不经过请求拦截器，仅在同源文档路径同步认证 Cookie，退出时一并清除。 */
export function saveSessionToken(token: string) {
  if (typeof sessionStorage === 'undefined' || typeof document === 'undefined')
    return
  if (token)
    sessionStorage.setItem(TOKEN_KEY, token)
  else sessionStorage.removeItem(TOKEN_KEY)
  const base = new URL(
    import.meta.env.VITE_API_BASE || '/dev-api',
    location.origin,
  )
  if (base.origin !== location.origin)
    return
  const path = base.pathname.replace(/\/+$/, '') || '/'
  document.cookie = `Admin-Token=${encodeURIComponent(token)}; Path=${path}; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}${token ? '' : '; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT'}`
}
