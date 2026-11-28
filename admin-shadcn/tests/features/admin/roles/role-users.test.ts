// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import { Tabs } from '@/components/ui/tabs'
import RoleUsersDialog from '@/features/admin/shared/RoleUsersDialog.vue'

const transport = vi.hoisted(() => vi.fn())
vi.mock('@/services/api/http.api', () => ({
  request: transport,
  messageOf: (error: Error) => error.message,
}))
const mounted: ReturnType<typeof mount>[] = []
const users = [
  { userId: 1, userName: 'admin', nickName: '管理员' },
  { userId: 2, userName: 'reader', nickName: '普通用户' },
]
let assigned: Set<number>
beforeEach(() => {
  assigned = new Set([1])
  transport.mockImplementation(
    async (
      path: string,
      _method: string,
      _body: unknown,
      query?: { userIds: string },
    ) => {
      if (path.endsWith('/selectAll'))
        query?.userIds.split(',').forEach(id => assigned.add(Number(id)))
      if (path.endsWith('/cancelAll'))
        query?.userIds.split(',').forEach(id => assigned.delete(Number(id)))
      if (
        path.endsWith('/allocatedList')
        || path.endsWith('/unallocatedList')
      ) {
        const rows = users.filter(
          user =>
            assigned.has(user.userId) === path.endsWith('/allocatedList'),
        )
        return { rows, total: rows.length }
      }
      return { code: 200 }
    },
  )
})
afterEach(() => {
  mounted.forEach(wrapper => wrapper.unmount())
  mounted.length = 0
  document.body.innerHTML = ''
  transport.mockReset()
})
function create() {
  const wrapper = mount(RoleUsersDialog, { attachTo: document.body })
  mounted.push(wrapper)
  return wrapper
}
function selectUser(name: string) {
  const checkbox = document.querySelector<HTMLButtonElement>(`button[role="checkbox"][aria-label="选择用户 ${name}"]`)
  expect(checkbox).not.toBeNull()
  checkbox!.click()
}
function action(text: string) {
  const button = Array.from(document.querySelectorAll('button')).find(
    button => button.textContent?.trim() === text,
  )
  expect(button).toBeDefined()
  button!.click()
}

describe('角色分配用户的授权与勾选区分', () => {
  it('未授权页签排在首位且默认打开，切换时清空勾选', async () => {
    const wrapper = create()
    await wrapper.vm.open({ roleId: 10, roleName: '测试角色' })
    await flushPromises()
    const firstTab = document.querySelector('[role="tab"]')
    expect(firstTab?.textContent).toContain('未授权用户')
    expect(firstTab?.getAttribute('aria-selected')).toBe('true')
    expect(document.querySelector('tbody')?.textContent).toContain('reader')
    expect(document.querySelector('tbody')?.textContent).not.toContain('admin')
    selectUser('reader')
    await flushPromises()
    expect(document.querySelector('tbody tr')?.getAttribute('data-state')).toBe('selected')
    wrapper.findComponent(Tabs).vm.$emit('update:modelValue', 'allocated')
    await flushPromises()
    expect(document.body.textContent).toContain('已勾选 0 位用户')
    expect(document.querySelector('[data-state="active"][role="tabpanel"] tbody')?.textContent).toContain('admin')
    expect(document.querySelector('[data-state="active"][role="tabpanel"] tbody')?.textContent).toContain('已授权')
  })

  it('分配后用户从未授权移至已授权，接口使用明确的角色和用户 ID', async () => {
    const wrapper = create()
    await wrapper.vm.open({ roleId: 10, roleName: '测试角色' })
    wrapper.findComponent(Tabs).vm.$emit('update:modelValue', 'unallocated')
    await flushPromises()
    selectUser('reader')
    await flushPromises()
    action('分配选中用户')
    await flushPromises()
    expect(transport).toHaveBeenCalledWith(
      '/system/role/authUser/selectAll',
      'PUT',
      undefined,
      { roleId: 10, userIds: '2' },
    )
    expect(assigned.has(2)).toBe(true)
    expect(document.body.textContent).toContain('暂无符合条件的未授权用户')
    wrapper.findComponent(Tabs).vm.$emit('update:modelValue', 'allocated')
    await flushPromises()
    expect(
      document.querySelector('[data-state="active"][role="tabpanel"] tbody')
        ?.textContent,
    ).toContain('reader')
  })

  it('取消授权仅调用取消接口，并刷新已授权列表', async () => {
    const wrapper = create()
    await wrapper.vm.open({ roleId: 10, roleName: '测试角色' })
    wrapper.findComponent(Tabs).vm.$emit('update:modelValue', 'allocated')
    await flushPromises()
    selectUser('admin')
    await flushPromises()
    action('取消选中授权')
    await flushPromises()
    expect(transport).toHaveBeenCalledWith(
      '/system/role/authUser/cancelAll',
      'PUT',
      undefined,
      { roleId: 10, userIds: '1' },
    )
    expect(assigned.has(1)).toBe(false)
    expect(document.body.textContent).toContain('暂无符合条件的已授权用户')
  })

  it('未授权慢响应不覆盖最新的已授权页签', async () => {
    let resolve!: (value: unknown) => void
    const slow = new Promise((done) => {
      resolve = done
    })
    transport.mockImplementation(async (path: string) =>
      path.endsWith('/unallocatedList') ? slow : { rows: [users[0]], total: 1 },
    )
    const wrapper = create()
    const opening = wrapper.vm.open({ roleId: 10, roleName: '测试角色' })
    await flushPromises()
    wrapper.findComponent(Tabs).vm.$emit('update:modelValue', 'allocated')
    await flushPromises()
    resolve({ rows: [users[1]], total: 1 })
    await opening
    await flushPromises()
    const body = document.querySelector(
      '[data-state="active"][role="tabpanel"] tbody',
    )?.textContent
    expect(body).toContain('admin')
    expect(body).not.toContain('reader')
  })
})
