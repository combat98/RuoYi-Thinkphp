import { request } from '@/services/api/http.api'

/** 角色菜单权限树及已选节点。 */
export function fetchRoleMenuTree(roleId: string | number) {
  return request(`/system/menu/roleMenuTreeselect/${roleId}`)
}

/** 角色数据权限部门树及已选节点。 */
export function fetchRoleDeptTree(roleId: string | number) {
  return request(`/system/role/deptTree/${roleId}`)
}

/** 保存角色菜单权限。 */
export function saveRoleMenus(payload: Record<string, unknown>) {
  return request('/system/role', 'PUT', payload)
}

/** 保存角色数据范围。 */
export function saveRoleDataScope(payload: Record<string, unknown>) {
  return request('/system/role/dataScope', 'PUT', payload)
}

/** 已分配/未分配用户列表。 */
export function fetchRoleAuthUsers(
  view: 'allocated' | 'unallocated',
  query: Record<string, unknown>,
) {
  return request(
    `/system/role/authUser/${view === 'unallocated' ? 'unallocatedList' : 'allocatedList'}`,
    'GET',
    query,
  )
}

/** 批量分配或取消角色用户。 */
export function mutateRoleAuthUsers(
  allocating: boolean,
  roleId: string | number,
  userIds: string,
) {
  return request(
    `/system/role/authUser/${allocating ? 'selectAll' : 'cancelAll'}`,
    'PUT',
    undefined,
    { roleId, userIds },
  )
}
