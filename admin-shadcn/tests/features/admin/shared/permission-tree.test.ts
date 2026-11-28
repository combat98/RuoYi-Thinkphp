// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import { Checkbox } from '@/components/ui/checkbox'
import PermissionTree from '@/features/admin/shared/PermissionTree.vue'

const nodes = [
  {
    id: 1,
    label: '系统管理',
    children: [
      { id: 2, label: '用户管理', children: [{ id: 3, label: '用户查询' }] },
    ],
  },
]

describe('菜单权限折叠树', () => {
  it('每一级默认折叠，箭头展开不改变已勾选权限', async () => {
    const wrapper = mount(PermissionTree, {
      props: { nodes, modelValue: [3], defaultExpanded: false },
    })
    expect(wrapper.text()).toContain('系统管理')
    expect(wrapper.text()).not.toContain('用户管理')
    await wrapper.get('button[aria-label="展开系统管理"]').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('用户管理')
    expect(wrapper.text()).not.toContain('用户查询')
    await wrapper.get('button[aria-label="展开用户管理"]').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('用户查询')
    expect(wrapper.emitted('update:modelValue')).toBeUndefined()
    wrapper.unmount()
  })

  it('目录收起时仍联动完整子树，取消勾选也包含隐藏的子项', async () => {
    const wrapper = mount(PermissionTree, {
      props: { nodes, modelValue: [3], defaultExpanded: false },
    })
    expect(wrapper.findComponent(Checkbox).props('modelValue')).toBe(
      'indeterminate',
    )
    wrapper.findComponent(Checkbox).vm.$emit('update:modelValue', true)
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([[3, 1, 2]])
    await wrapper.setProps({ modelValue: [1, 2, 3] })
    wrapper.findComponent(Checkbox).vm.$emit('update:modelValue', false)
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([[]])
    wrapper.unmount()
  })
})
