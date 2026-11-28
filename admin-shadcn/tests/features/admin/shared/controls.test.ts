// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import { nextTick } from 'vue'

import BackendDatePicker from '@/features/admin/shared/BackendDatePicker.vue'
import BackendNumberField from '@/features/admin/shared/BackendNumberField.vue'
import BackendSelect from '@/features/admin/shared/BackendSelect.vue'
import MenuIconPreview from '@/features/admin/shared/MenuIconPreview.vue'

const mounted: ReturnType<typeof mount>[] = []
afterEach(() => {
  mounted.forEach(wrapper => wrapper.unmount())
  mounted.length = 0
  document.body.innerHTML = ''
})

describe('后台框架控件', () => {
  it('空值“全部”可以正常回显，数字枚举同样匹配，不依赖原生下拉弹层', async () => {
    const wrapper = mount(BackendSelect, {
      attachTo: document.body,
      props: {
        modelValue: '',
        options: [
          { value: '', label: '全部' },
          { value: '0', label: '正常' },
        ],
      },
    })
    mounted.push(wrapper)
    await flushPromises()
    expect(wrapper.get('[role="combobox"]').text()).toContain('全部')
    // Reka 会渲染隐藏 select 支持表单提交，用户实际操作的是框架 combobox。
    expect(wrapper.get('[role="combobox"]').element.tagName).toBe('BUTTON')
    await wrapper.setProps({ modelValue: 0 })
    await flushPromises()
    expect(wrapper.get('[role="combobox"]').text()).toContain('正常')
  })

  it('框架选择器返回原始数字类型，分页与父节点参数保持兼容', async () => {
    const wrapper = mount(BackendSelect, {
      props: {
        modelValue: 10,
        options: [
          { value: 10, label: '10 条' },
          { value: 20, label: '20 条' },
        ],
      },
    })
    mounted.push(wrapper)
    wrapper
      .findComponent({ name: 'Select' })
      .vm
      .$emit('update:modelValue', 'option:1')
    await nextTick()
    expect(wrapper.emitted('update:modelValue')).toEqual([[20]])
  })

  it('排序使用框架数字输入，合法 0 和清空值分别处理', async () => {
    const wrapper = mount(BackendNumberField, { props: { modelValue: 0 } })
    mounted.push(wrapper)
    expect(wrapper.find('input[type="number"]').exists()).toBe(false)
    const field = wrapper.findComponent({ name: 'NumberField' })
    field.vm.$emit('update:modelValue', 1)
    await nextTick()
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([1])
    field.vm.$emit('update:modelValue', Number.NaN)
    await nextTick()
    expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([''])
  })

  it('菜单列表显示实际 SVG 图标，后端标识不作为可见文本输出', () => {
    const wrapper = mount(MenuIconPreview, { props: { value: 'system' } })
    mounted.push(wrapper)
    expect(wrapper.find('svg').exists()).toBe(true)
    expect(wrapper.text()).toBe('')
    expect(wrapper.get('[role="img"]').attributes('title')).toContain(
      '系统设置',
    )
    const empty = mount(MenuIconPreview, { props: { value: '#' } })
    mounted.push(empty)
    expect(empty.find('svg').exists()).toBe(false)
    expect(empty.text()).toBe('—')
  })

  it('日期格式错误不白屏，合法本地日期直接回显且不转换时区', async () => {
    const wrapper = mount(BackendDatePicker, {
      props: { modelValue: '无效日期' },
    })
    mounted.push(wrapper)
    expect(wrapper.get('button').text()).toContain('选择日期')
    await wrapper.setProps({ modelValue: '2026-11-02' })
    expect(wrapper.get('button').text()).toContain('2026-11-02')
    expect(wrapper.find('input[type="date"]').exists()).toBe(false)
  })
})
