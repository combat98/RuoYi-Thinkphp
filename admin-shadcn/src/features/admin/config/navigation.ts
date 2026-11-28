import type { BackendMenu, MenuEntry } from '@/services/types/backend'

/** 目录可以多层嵌套；按钮不作为路由，外链只允许 http(s)，不为失败菜单回退演示权限。 */
export function flattenMenus(menus: BackendMenu[], parent = ''): MenuEntry[] {
  if (!Array.isArray(menus))
    throw new Error('菜单接口返回格式错误')
  return menus.flatMap((menu) => {
    const external = /^https?:\/\//i.test(menu.path)
    const path = external
      ? menu.path
      : (menu.path.startsWith('/')
          ? menu.path
          : `${parent}/${menu.path}`
        ).replace(/\/+/g, '/')
    const entry: MenuEntry = {
      path,
      icon: menu.meta?.icon,
      title: menu.meta?.title || menu.name || path,
      component: menu.component || '',
      hidden: !!menu.hidden,
      link: external ? path : menu.meta?.link,
    }
    return [entry, ...flattenMenus(menu.children || [], external ? '' : path)]
  })
}

export const componentPages: Record<string, string> = {
  'system/user/index': 'users',
  'system/role/index': 'roles',
  'system/menu/index': 'menus',
  'system/dept/index': 'departments',
  'system/post/index': 'posts',
  'system/module/index': 'modules',
  'system/dict/index': 'dictionaries',
  'system/config/index': 'parameters',
  'system/notice/index': 'notices',
  'monitor/operlog/index': 'operation-logs',
  'monitor/logininfor/index': 'login-logs',
  'monitor/online/index': 'online',
  'monitor/job/index': 'jobs',
  'monitor/job/log': 'job-logs',
  'monitor/server/index': 'server',
  'monitor/cache/index': 'cache',
  'monitor/cache/list': 'cache-list',
  'monitor/druid/index': 'database',
  'tool/gen/index': 'generator',
  'tool/build/index': 'form-builder',
  'tool/swagger/index': 'api-docs',
  'mp/user/index': 'mp-users',
}

export interface MenuBreadcrumb {
  title: string
  path?: string
}

/** 按后端菜单树查找完整层级；目录没有业务页面，只展示名称，避免点击后进入无效路由。 */
export function menuBreadcrumbs(
  menus: BackendMenu[],
  currentPath: string,
): MenuBreadcrumb[] {
  const path = currentPath.replace(/\/+$/, '') || '/'
  const home = { title: '首页', path: '/dashboard' }
  if (path === '/' || path === '/dashboard')
    return [home]
  if (path === '/profile')
    return [home, { title: '个人中心' }]

  function find(nodes: BackendMenu[], parent = ''): MenuEntry[] {
    for (const menu of nodes) {
      const [entry] = flattenMenus([{ ...menu, children: [] }], parent)
      if (entry.path.replace(/\/+$/, '') === path)
        return [entry]
      const children = find(menu.children || [], entry.path)
      if (children.length)
        return [entry, ...children]
    }
    return []
  }

  const trail = find(menus)
  return [
    home,
    ...trail.map((entry, index) => ({
      title: entry.title,
      path:
        index < trail.length - 1
        && !entry.link
        && !['Layout', 'ParentView', ''].includes(entry.component)
          ? entry.path
          : undefined,
    })),
  ]
}
