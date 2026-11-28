import { LayoutDashboardIcon } from '@lucide/vue'
import { computed } from 'vue'

import type { NavGroup, NavSubItem } from '@/components/app-sidebar/types'
import type { BackendMenu } from '@/services/types/backend'

import { getMenuIcon } from '@/features/admin/config/menu-icons'
import { useAuthStore } from '@/stores/auth'

/** 目录组件：侧栏应保留为可展开分组，而不是展平成叶子。 */
const DIRECTORY_COMPONENTS = new Set(['Layout', 'ParentView', ''])

function resolvePath(menu: BackendMenu, parent: string): string {
  if (/^https?:\/\//i.test(menu.path))
    return menu.path
  if (menu.path.startsWith('/'))
    return menu.path
  return `${parent}/${menu.path}`.replace(/\/+/g, '/')
}

/**
 * 按后端菜单树构建侧栏节点：保留 ParentView 等中间目录（如「日志管理」），
 * 不再把所有后代叶子拍平到同一层。
 */
function toNavItems(menus: BackendMenu[], parent = ''): NavSubItem[] {
  const items: NavSubItem[] = []
  for (const menu of menus) {
    if (menu.hidden)
      continue
    const external = /^https?:\/\//i.test(menu.path)
    const path = resolvePath(menu, parent)
    const component = menu.component || ''
    const isDirectory = DIRECTORY_COMPONENTS.has(component)
    const childMenus = menu.children || []

    if (isDirectory && childMenus.length) {
      const children = toNavItems(childMenus, external ? '' : path)
      if (!children.length)
        continue
      items.push({
        title: menu.meta?.title || menu.name || path,
        icon: getMenuIcon(menu.meta?.icon),
        items: children,
      })
      continue
    }

    items.push({
      title: menu.meta?.title || menu.name || path,
      url: path,
      icon: getMenuIcon(menu.meta?.icon),
    })
  }
  return items
}

/** 使用服务端目录组织侧栏；个人中心通过用户菜单进入，不额外插入业务导航。 */
export function useBackendNavigation() {
  const auth = useAuthStore()
  return computed<NavGroup[]>(() => [
    {
      title: '后台管理',
      items: [
        { title: '工作台', url: '/dashboard', icon: LayoutDashboardIcon },
        ...auth.menus
          .filter(menu => !menu.hidden)
          .map((menu) => {
            const path = resolvePath(menu, '')
            const children = toNavItems(menu.children || [], path)
            return children.length
              ? {
                  title: menu.meta?.title || menu.name || path,
                  icon: getMenuIcon(menu.meta?.icon),
                  items: children,
                }
              : {
                  title: menu.meta?.title || menu.name || path,
                  url: path,
                  icon: getMenuIcon(menu.meta?.icon),
                }
          }),
      ],
    },
  ])
}
