import type { ResourceDefinition } from '@/features/admin/config/resources'

/** 小程序用户权限前缀。 */
export const MP_USERS_PERMISSION_PREFIX = 'mp:user'

/** 小程序用户字段与接口；用户由端上注册，后台仅查询、修改与删除。 */
export const mpUsersResource: ResourceDefinition = {
  title: '小程序用户',
  description: '管理微信小程序注册用户，支持资料维护、启停与删除。',
  path: '/mp/user',
  id: 'mpUserId',
  paginated: true,
  readonly: false,
  tree: false,
  fields: [
    { name: 'nickName', label: '昵称', type: 'text', required: true, search: true },
    { name: 'avatar', label: '头像', control: 'avatar', required: false },
    {
      name: 'openid',
      label: 'OpenID',
      type: 'text',
      search: true,
      disabled: true,
      required: false,
    },
    { name: 'phonenumber', label: '手机号', type: 'text', search: true },
    {
      name: 'sex',
      label: '性别',
      formOnly: true,
      options: [
        { value: '0', label: '男' },
        { value: '1', label: '女' },
        { value: '2', label: '未知' },
      ],
    },
    {
      name: 'status',
      label: '状态',
      filter: true,
      options: [
        { value: '0', label: '正常' },
        { value: '1', label: '停用' },
      ],
    },
    { name: 'loginDate', label: '最后登录', readonly: true },
    { name: 'createTime', label: '注册时间', readonly: true },
    { name: 'remark', label: '备注', type: 'textarea', formOnly: true },
  ],
}
