import { download, request } from '@/services/api/http.api'

/** 用户编辑页部门树。 */
export function fetchUserDeptTree() {
  return request('/system/user/deptTree')
}

/** 新增用户页角色/岗位选项（勿带尾斜杠，否则 ThinkPHP 路由匹配失败）。 */
export function fetchUserCreateOptions() {
  return request('/system/user')
}

/** 查询用户已授权角色。 */
export function fetchUserAuthRoles(userId: string | number) {
  return request(`/system/user/authRole/${userId}`)
}

/** 保存用户角色授权。 */
export function saveUserAuthRoles(userId: string | number, roleIds: string) {
  return request('/system/user/authRole', 'PUT', undefined, {
    userId,
    roleIds,
  })
}

/** 重置用户密码。 */
export function resetUserPassword(userId: string | number, password: string) {
  return request('/system/user/resetPwd', 'PUT', { userId, password })
}

/** 导入用户 Excel。 */
export function importUsers(data: FormData) {
  return request('/system/user/importData', 'POST', data)
}

/** 下载用户导入模板。 */
export function downloadUserImportTemplate() {
  return download('/system/user/importTemplate', '用户导入模板.xlsx')
}
