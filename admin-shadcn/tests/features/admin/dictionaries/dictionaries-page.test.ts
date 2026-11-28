// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

import DictionariesPage from '@/features/admin/dictionaries/index.vue'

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

describe('字典管理页面', () => {
  it('页面目录持有字典数据入口，并请求字典类型列表', async () => {
    transport.mockImplementation(async (path: string) => {
      if (path.includes('/system/dict/type/list')) {
        return {
          rows: [
            {
              dictId: 1,
              dictName: '用户性别',
              dictType: 'sys_user_sex',
              status: '0',
              createTime: '2026-10-20 08:00:00',
            },
          ],
          total: 1,
        }
      }
      if (path.includes('/system/dict/data/list')) {
        return {
          rows: [
            {
              dictCode: 1,
              dictLabel: '男',
              dictValue: '0',
              dictSort: 1,
              status: '0',
            },
          ],
          total: 1,
        }
      }
      return {}
    })
    const wrapper = mount(DictionariesPage, { attachTo: document.body })
    mounted.push(wrapper)
    await flushPromises()
    expect(transport).toHaveBeenCalledWith(
      '/system/dict/type/list',
      'GET',
      expect.objectContaining({ pageNum: 1, pageSize: 10 }),
    )
    expect(wrapper.text()).toContain('用户性别')
    expect(wrapper.text()).toContain('字典数据')
    expect(wrapper.text()).toContain('刷新缓存')
    const dataButton = wrapper
      .findAll('button')
      .find(button => button.text().includes('字典数据'))
    expect(dataButton).toBeTruthy()
    await dataButton!.trigger('click')
    await flushPromises()
    expect(transport).toHaveBeenCalledWith(
      '/system/dict/data/list',
      'GET',
      expect.objectContaining({ dictType: 'sys_user_sex' }),
    )
  })
})
