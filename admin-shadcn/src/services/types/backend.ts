/** 后端统一响应：保留顶层分页与认证字段，不转换成演示接口格式。 */
export interface ApiResult<T = unknown> {
  code: number
  msg: string
  data: T
  rows?: Record<string, any>[]
  total?: number
  token?: string
  user?: Record<string, any>
  roles?: any[]
  permissions?: string[]
  unreadCount?: number
  [key: string]: any
}
export interface BackendMenu {
  path: string
  name?: string
  component?: string
  hidden?: boolean
  redirect?: string
  meta?: { title?: string, icon?: string, link?: string, noCache?: boolean }
  children?: BackendMenu[]
}
export interface MenuEntry {
  icon?: string
  path: string
  title: string
  component: string
  hidden: boolean
  link?: string
}
