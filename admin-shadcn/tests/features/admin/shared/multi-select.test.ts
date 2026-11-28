// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import BackendMultiSelect from '@/features/admin/shared/BackendMultiSelect.vue'

describe('角色与岗位下拉多选', () => {
  it('回显已有选项，选择返回后端 ID 数组并保留数字类型', async () => {
    const wrapper = mount(BackendMultiSelect, {
      props: {
        modelValue: [1],
        options: [
          { value: 1, label: '超级管理员' },
          { value: 2, label: '普通角色' },
        ],
      },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('超级管理员')
    wrapper
      .findComponent({ name: 'Combobox' })
      .vm
      .$emit('update:modelValue', ['1', '2', '2'])
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')).toEqual([[[1, 2]]])
    wrapper.unmount()
  })

  it('选项列表缺少历史授权时仍保留原 ID，取消选中可提交空数组', async () => {
    const wrapper = mount(BackendMultiSelect, {
      props: { modelValue: [99], options: [{ value: '2', label: '普通角色' }] },
    })
    const combobox = wrapper.findComponent({ name: 'Combobox' })
    combobox.vm.$emit('update:modelValue', ['99', '2'])
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([[99, '2']])
    combobox.vm.$emit('update:modelValue', [])
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([[]])
    wrapper.unmount()
  })
})
