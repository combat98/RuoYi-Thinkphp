// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

import LoginLogsPage from '@/features/admin/login-logs/index.vue'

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

describe('登录日志页面', () => {
  it('页面目录持有清空与解锁入口，并请求登录日志列表', async () => {
    transport.mockResolvedValue({
      rows: [
        {
          infoId: 1,
          userName: 'admin',
          ipaddr: '127.0.0.1',
          status: '0',
          loginTime: '2026-10-20 08:00:00',
        },
      ],
      total: 1,
    })
    const wrapper = mount(LoginLogsPage, { attachTo: document.body })
    mounted.push(wrapper)
    await flushPromises()
    expect(transport).toHaveBeenCalledWith(
      '/monitor/logininfor/list',
      'GET',
      expect.objectContaining({ pageNum: 1, pageSize: 10 }),
    )
    expect(wrapper.text()).toContain('admin')
    expect(wrapper.text()).toContain('清空日志')
    expect(wrapper.text()).toContain('解锁')
  })
})
