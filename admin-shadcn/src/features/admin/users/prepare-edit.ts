import {
  fetchUserCreateOptions,
  fetchUserDeptTree,
} from './api'

interface ParentOption { id: any, label: string }

/** 将部门树压平为下拉选项。 */
function flatten(
  nodes: Record<string, any>[],
  id: string,
  label: string,
  depth = 0,
): ParentOption[] {
  return nodes.flatMap(node => [
    { id: node[id], label: `${'　'.repeat(depth)}${node[label]}` },
    ...flatten(node.children || [], id, label, depth + 1),
  ])
}

export interface UserFormOptions {
  parentOptions: ParentOption[]
  roleOptions: Record<string, any>[]
  postOptions: Record<string, any>[]
  formPatch: Record<string, any>
}

/**
 * 打开用户编辑表单前加载部门、角色、岗位，并补齐角色/岗位选中值。
 */
export async function prepareUserEdit(ctx: {
  editing: boolean
  row?: Record<string, any>
  response?: Record<string, any>
}): Promise<UserFormOptions> {
  let roleOptions: Record<string, any>[] = []
  let postOptions: Record<string, any>[] = []
  const formPatch: Record<string, any> = {
    roleIds: [],
    postIds: [],
  }
  if (ctx.editing && ctx.response) {
    formPatch.roleIds = ctx.response.roleIds || []
    formPatch.postIds = ctx.response.postIds || []
    roleOptions = ctx.response.roles || []
    postOptions = ctx.response.posts || []
  }
  const [tree, options] = await Promise.all([
    fetchUserDeptTree(),
    fetchUserCreateOptions(),
  ])
  return {
    parentOptions: flatten(tree.data || [], 'id', 'label'),
    roleOptions: options.roles || roleOptions,
    postOptions: options.posts || postOptions,
    formPatch,
  }
}
