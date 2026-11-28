import { beforeEach, describe, expect, it, vi } from 'vitest'

import { prepareUserEdit } from '@/features/admin/users/prepare-edit'

const fetchUserDeptTree = vi.hoisted(() => vi.fn())
const fetchUserCreateOptions = vi.hoisted(() => vi.fn())

vi.mock('@/features/admin/users/api', () => ({
  fetchUserDeptTree,
  fetchUserCreateOptions,
}))

describe('用户编辑表单准备', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    fetchUserDeptTree.mockResolvedValue({
      data: [
        {
          id: 100,
          label: '总部',
          children: [{ id: 101, label: '研发' }],
        },
      ],
    })
    fetchUserCreateOptions.mockResolvedValue({
      roles: [{ roleId: 2, roleName: '普通角色' }],
      posts: [{ postId: 3, postName: '工程师' }],
    })
  })

  it('新增时加载部门与角色岗位选项', async () => {
    const result = await prepareUserEdit({ editing: false })
    expect(result.parentOptions).toEqual([
      { id: 100, label: '总部' },
      { id: 101, label: '　研发' },
    ])
    expect(result.roleOptions).toEqual([{ roleId: 2, roleName: '普通角色' }])
    expect(result.postOptions).toEqual([{ postId: 3, postName: '工程师' }])
    expect(result.formPatch).toEqual({ roleIds: [], postIds: [] })
  })

  it('编辑时合并详情中的角色岗位选中值', async () => {
    const result = await prepareUserEdit({
      editing: true,
      response: {
        roleIds: [2],
        postIds: [3],
        roles: [{ roleId: 2, roleName: '普通角色' }],
        posts: [{ postId: 3, postName: '工程师' }],
      },
    })
    expect(result.formPatch).toEqual({ roleIds: [2], postIds: [3] })
    expect(result.roleOptions).toEqual([{ roleId: 2, roleName: '普通角色' }])
  })
})
