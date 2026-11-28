import type { Router } from 'vue-router'

import pinia from '@/plugins/pinia/setup'
import { useAuthStore } from '@/stores/auth'

/** 授权以后台菜单为准；未在菜单中的路径一律拒绝访问。 */
export function setupAuthGuard(router: Router) {
  router.beforeEach(async (to) => {
    const auth = useAuthStore(pinia)
    if (to.path === '/auth/sign-in') {
      return auth.token ? '/dashboard' : true
    }
    if (to.path.startsWith('/errors/'))
      return true
    if (!auth.token)
      return { path: '/auth/sign-in', query: { redirect: to.fullPath } }
    try {
      await auth.initialize()
    }
    catch {
      return { path: '/auth/sign-in', query: { redirect: to.fullPath } }
    }
    // 若依约定首页 /index；shadcn 统一落到仪表盘
    if (['/index', '/index/'].includes(to.path))
      return '/dashboard'
    if (
      ['/', '/dashboard', '/dashboard/', '/profile', '/profile/'].includes(
        to.path,
      )
    ) {
      return true
    }
    const path = to.path.replace(/\/$/, '')
    if (
      !auth.entries.some(
        entry => entry.path.replace(/\/$/, '') === path && (!entry.link || entry.component === 'InnerLink'),
      )
    ) {
      return '/errors/403'
    }
  })
}
