// @vitest-environment happy-dom
import { setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import { useBackendNavigation } from '@/composables/use-backend-navigation'
import { getMenuIcon } from '@/features/admin/config/menu-icons'
import pinia from '@/plugins/pinia/setup'
import { setupAuthGuard } from '@/router/guard/auth-guard'
import { useAuthStore } from '@/stores/auth'

const transport = vi.hoisted(() => vi.fn())
vi.mock('@/services/api/http.api', () => ({ request: transport }))
const auth = useAuthStore(pinia)
const menu = [
  {
    path: '/system',
    component: 'Layout',
    children: [
      {
        path: 'user',
        component: 'system/user/index',
        meta: { title: '用户管理' },
      },
    ],
  },
]
function responses() {
  transport.mockImplementation(async (path: string) =>
    path === '/getInfo'
      ? {
          user: { userId: 2, userName: 'reader' },
          roles: ['staff'],
          permissions: ['system:user:list'],
        }
      : { data: menu },
  )
}
describe('真实后台认证与菜单守卫', () => {
  beforeEach(() => {
    auth.reset()
    transport.mockReset()
    responses()
  })
  it('侧栏只保留工作台和后端菜单，不追加个人中心入口', () => {
    setActivePinia(pinia)
    auth.menus = menu
    const items = useBackendNavigation().value.flatMap(group => group.items)
    expect(items.map(item => item.title)).toContain('工作台')
    expect(
      items.flatMap(item => item.items || []).map(item => item.url),
    ).toContain('/system/user')
    expect(items.map(item => item.url)).not.toContain('/profile')
  })
  it('菜单图标从后端透传，保存后重新加载导航，不清除当前登录', async () => {
    setActivePinia(pinia)
    auth.setToken('test-token')
    await auth.initialize()
    transport.mockResolvedValueOnce({
      data: [
        {
          ...menu[0],
          meta: { icon: 'system' },
          children: [
            {
              ...menu[0].children[0],
              meta: { title: '用户管理', icon: 'user' },
            },
          ],
        },
      ],
    })
    await auth.refreshMenus()
    const system = useBackendNavigation().value[0].items[1]
    expect(system.icon).toBe(getMenuIcon('system'))
    expect(system.items?.[0].icon).toBe(getMenuIcon('user'))
    expect(auth.token).toBe('test-token')
  })
  it('校验信息与菜单后才完成登录，并发初始化只请求一次', async () => {
    auth.setToken('test-token')
    await Promise.all([auth.initialize(), auth.initialize()])
    expect(transport).toHaveBeenCalledTimes(2)
    expect(auth.ready).toBe(true)
    expect(auth.can('system:user:list')).toBe(true)
    expect(auth.can('system:user:remove')).toBe(false)
    expect(
      auth.entries.find(item => item.path === '/system/user')?.component,
    ).toBe('system/user/index')
    expect(sessionStorage.getItem('shadcn.admin.token')).toBe('test-token')
  })
  it('菜单或用户信息失败清理 Token，不能进入假登录状态', async () => {
    auth.setToken('bad-token')
    transport.mockRejectedValue(new Error('unauthorized'))
    await expect(auth.initialize()).rejects.toThrow('unauthorized')
    expect(auth.ready).toBe(false)
    expect(auth.token).toBe('')
    expect(auth.isLogin).toBe(false)
    expect(sessionStorage.getItem('shadcn.admin.token')).toBeNull()
  })
  it('未登录保留返回地址，已登录也拒绝未授权的模板演示页', async () => {
    let guard: any
    setupAuthGuard({
      beforeEach: (fn: any) => {
        guard = fn
      },
    } as any)
    expect(
      await guard({ path: '/system/user', fullPath: '/system/user?page=2' }),
    ).toEqual({
      path: '/auth/sign-in',
      query: { redirect: '/system/user?page=2' },
    })
    auth.setToken('test-token')
    await auth.initialize()
    expect(
      await guard({ path: '/system/user', fullPath: '/system/user' }),
    ).toBeUndefined()
    expect(await guard({ path: '/demo', fullPath: '/demo' })).toBe(
      '/errors/403',
    )
    expect(await guard({ path: '/profile', fullPath: '/profile' })).toBe(true)
  })
})
