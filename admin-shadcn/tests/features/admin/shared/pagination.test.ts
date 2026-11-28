// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import { nextTick } from 'vue'

import BackendPagination from '@/features/admin/shared/BackendPagination.vue'

const mounted: ReturnType<typeof mount>[] = []
afterEach(() => {
  mounted.forEach(wrapper => wrapper.unmount())
  mounted.length = 0
  document.body.innerHTML = ''
})

describe('后台通用分页组件 BackendPagination', () => {
  it('正确展示总条数、页码按钮，并在点击页码时触发更新', async () => {
    const wrapper = mount(BackendPagination, {
      props: {
        total: 45,
        pageNum: 1,
        pageSize: 10,
      },
    })
    mounted.push(wrapper)
    await flushPromises()

    expect(wrapper.text()).toContain('共 45 条')
    expect(wrapper.text()).toContain('第 1 / 5 页')

    // 应该渲染 1, 2, 3, 4, 5 个页码按钮
    const buttons = wrapper.findAll('button')
    const page2Btn = buttons.find(b => b.text() === '2')
    expect(page2Btn).toBeDefined()

    await page2Btn!.trigger('click')
    await nextTick()

    expect(wrapper.emitted('update:pageNum')).toEqual([[2]])
    expect(wrapper.emitted('change')).toBeDefined()
  })

  it('支持输入页码快速跳转 (Jumper) 并对越界数值自动限制', async () => {
    const wrapper = mount(BackendPagination, {
      props: {
        total: 50,
        pageNum: 1,
        pageSize: 10,
      },
    })
    mounted.push(wrapper)
    await flushPromises()

    const input = wrapper.find('input[type="number"]')
    expect(input.exists()).toBe(true)

    // 输入第 4 页并按回车
    await input.setValue('4')
    await input.trigger('keydown.enter')
    await nextTick()

    expect(wrapper.emitted('update:pageNum')?.[0]).toEqual([4])

    // 输入超出最大页数 99，限制为最后一页 5
    await input.setValue('99')
    await input.trigger('keydown.enter')
    await nextTick()

    expect(wrapper.emitted('update:pageNum')?.[1]).toEqual([5])
  })

  it('上一页和下一页按钮在边界时正确禁用', async () => {
    const wrapper = mount(BackendPagination, {
      props: {
        total: 4,
        pageNum: 1,
        pageSize: 10,
      },
    })
    mounted.push(wrapper)
    await flushPromises()

    const prevBtn = wrapper.findAll('button').find(b => b.text() === '上一页')
    const nextBtn = wrapper.findAll('button').find(b => b.text() === '下一页')

    expect(prevBtn?.attributes('disabled')).toBeDefined()
    expect(nextBtn?.attributes('disabled')).toBeDefined()
  })
})
