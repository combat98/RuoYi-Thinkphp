// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

import OnlinePage from '@/features/admin/online/index.vue'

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

describe('在线用户强退', () => {
  it('页面入口可触发会话强退请求', async () => {
    transport.mockImplementation(async (path: string, method = 'GET') => {
      if (method === 'GET') {
        return {
          rows: [
            {
              tokenId: 'token-1',
              userName: 'admin',
              deptName: '总部',
              ipaddr: '127.0.0.1',
              browser: 'Chrome',
              os: 'macOS',
              loginTime: '2026-10-20 08:00:00',
            },
          ],
          total: 1,
        }
      }
      return {}
    })
    const wrapper = mount(OnlinePage, { attachTo: document.body })
    mounted.push(wrapper)
    await flushPromises()
    const forceButton = wrapper
      .findAll('button')
      .find(button => button.text().includes('强退'))
    expect(forceButton).toBeTruthy()
    await forceButton!.trigger('click')
    await flushPromises()
    // 确认对话框中的“确定”走真实页面入口链路
    const okButton = [...document.body.querySelectorAll('button')].find(
      button => button.textContent?.trim() === '确定',
    )
    expect(okButton).toBeTruthy()
    okButton!.dispatchEvent(new MouseEvent('click', { bubbles: true }))
    await flushPromises()
    expect(transport).toHaveBeenCalledWith(
      '/monitor/online/token-1',
      'DELETE',
    )
  })
})
