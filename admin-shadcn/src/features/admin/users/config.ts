import type { ResourceDefinition } from '@/features/admin/config/resources'

/** 用户管理权限前缀。 */
export const USERS_PERMISSION_PREFIX = 'system:user'

/** 用户管理字段与接口，由页面目录持有。 */
export const usersResource: ResourceDefinition = {
  title: '用户管理',
  description: '管理系统用户、账号状态与所属部门。',
  path: '/system/user',
  id: 'userId',
  paginated: true,
  readonly: false,
  tree: false,
  fields: [
    { name: 'userName', label: '用户名称', type: 'text', required: true, search: true },
    { name: 'nickName', label: '用户昵称', type: 'text', required: true },
    { name: 'email', label: '邮箱', type: 'email' },
    { name: 'phonenumber', label: '手机号码', type: 'text', search: true },
    { name: 'deptId', label: '所属部门', type: 'number', required: true },
    { name: 'password', label: '初始密码', type: 'text', formOnly: true },
    {
      name: 'status',
      label: '状态',
      filter: true,
      options: [
        { value: '0', label: '正常' },
        { value: '1', label: '停用' },
      ],
    },
    { name: 'sex', label: '性别', formOnly: true, options: [
      { value: '0', label: '男' },
      { value: '1', label: '女' },
      { value: '2', label: '未知' },
    ] },
    { name: 'remark', label: '备注', type: 'textarea', formOnly: true },
    { name: 'createTime', label: '创建时间', readonly: true },
  ],
}
