// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

import CacheListPage from '@/features/admin/cache-list/index.vue'
import BackendSelect from '@/features/admin/shared/BackendSelect.vue'

const transport = vi.hoisted(() => vi.fn())
vi.mock('@/services/api/http.api', () => ({
  request: transport,
  messageOf: (error: Error) => error.message,
}))
vi.mock('@/stores/auth', () => ({ useAuthStore: () => ({ can: () => true }) }))
const mounted: ReturnType<typeof mount>[] = []
afterEach(() => {
  mounted.forEach(wrapper => wrapper.unmount())
  mounted.length = 0
  document.body.innerHTML = ''
  transport.mockReset()
})
const names = [
  { cacheName: 'config:', remark: '参数配置' },
  { cacheName: 'dict:', remark: '数据字典' },
]
function deferred() {
  let resolve!: (value: unknown) => void
  const promise = new Promise((done) => {
    resolve = done
  })
  return { promise, resolve }
}

describe('缓存表格', () => {
  it('自动选择分类，以表格展示缓存键，搜索在本地完成且不预读缓存值', async () => {
    transport.mockImplementation(async (path: string) =>
      path.includes('getNames')
        ? { data: names }
        : { data: ['config:alpha', 'config:beta'] },
    )
    const wrapper = mount(CacheListPage)
    mounted.push(wrapper)
    await flushPromises()
    expect(wrapper.get('table').text()).toContain('config:alpha')
    expect(wrapper.get('table').text()).toContain('config:beta')
    await wrapper.get('input[aria-label="搜索缓存键名"]').setValue('BETA')
    expect(wrapper.get('table').text()).not.toContain('config:alpha')
    expect(wrapper.get('table').text()).toContain('config:beta')
    expect(transport).toHaveBeenCalledTimes(2)
  })

  it('快速切换分类时，慢请求不能覆盖最后一次选择的表格数据', async () => {
    const slow = deferred()
    transport.mockImplementation((path: string) => {
      if (path.includes('getNames'))
        return Promise.resolve({ data: names })
      if (path.includes('dict%3A'))
        return slow.promise
      return Promise.resolve({ data: ['config:alpha'] })
    })
    const wrapper = mount(CacheListPage)
    mounted.push(wrapper)
    await flushPromises()
    const select = wrapper.findComponent(BackendSelect)
    select.vm.$emit('update:modelValue', 'dict:')
    await flushPromises()
    select.vm.$emit('update:modelValue', 'config:')
    await flushPromises()
    slow.resolve({ data: ['dict:old'] })
    await flushPromises()
    expect(wrapper.get('table').text()).toContain('config:alpha')
    expect(wrapper.get('table').text()).not.toContain('dict:old')
  })

  it('快速查看不同键只显示最后一个值，false 不作为空值丢失', async () => {
    const slow = deferred()
    transport.mockImplementation((path: string) => {
      if (path.includes('getNames'))
        return Promise.resolve({ data: names })
      if (path.includes('getKeys'))
        return Promise.resolve({ data: ['config:first', 'config:second'] })
      return path.includes('first')
        ? slow.promise
        : Promise.resolve({ data: { cacheValue: false } })
    })
    const wrapper = mount(CacheListPage, { attachTo: document.body })
    mounted.push(wrapper)
    await flushPromises()
    await wrapper
      .get('button[aria-label="查看缓存键 config:first"]')
      .trigger('click')
    await wrapper
      .get('button[aria-label="查看缓存键 config:second"]')
      .trigger('click')
    await flushPromises()
    slow.resolve({ data: { cacheValue: '旧值' } })
    await flushPromises()
    expect(
      (document.querySelector('#cache-value') as HTMLTextAreaElement).value,
    ).toBe('false')
  })
})
