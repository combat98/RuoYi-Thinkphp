// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

import RolesPage from '@/features/admin/roles/index.vue'

const transport = vi.hoisted(() => vi.fn())
vi.mock('@/services/api/http.api', () => ({
  request: transport,
  messageOf: (error: Error) => error.message,
}))
vi.mock('vue-sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))
vi.mock('@/stores/auth', () => ({
  useAuthStore: () => ({ can: () => true }),
}))

const mounted: ReturnType<typeof mount>[] = []
afterEach(() => {
  mounted.forEach(wrapper => wrapper.unmount())
  mounted.length = 0
  document.body.innerHTML = ''
  transport.mockReset()
})

describe('角色管理页面', () => {
  it('页面目录持有权限与分配用户入口，并请求角色列表', async () => {
    transport.mockImplementation(async (path: string) => {
      if (path.includes('/system/role/list')) {
        return {
          rows: [
            {
              roleId: 2,
              roleName: '普通角色',
              roleKey: 'common',
              roleSort: 2,
              status: '0',
              createTime: '2026-10-20 08:00:00',
            },
          ],
          total: 1,
        }
      }
      return {}
    })
    const wrapper = mount(RolesPage, { attachTo: document.body })
    mounted.push(wrapper)
    await flushPromises()
    expect(transport).toHaveBeenCalledWith(
      '/system/role/list',
      'GET',
      expect.objectContaining({ pageNum: 1, pageSize: 10 }),
    )
    expect(wrapper.text()).toContain('普通角色')
    expect(wrapper.text()).toContain('菜单权限')
    expect(wrapper.text()).toContain('数据权限')
    expect(wrapper.text()).toContain('分配用户')
  })
})
