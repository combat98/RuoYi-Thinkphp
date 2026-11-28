import type { ResourceDefinition } from '@/features/admin/config/resources'

/** 登录日志权限前缀。 */
export const LOGIN_LOGS_PERMISSION_PREFIX = 'monitor:logininfor'

/** 登录日志页面字段与接口规则，由页面目录持有。 */
export const loginLogsResource: ResourceDefinition = {
  title: '登录日志',
  description: '查询账号登录时间、地点和登录结果。',
  path: '/monitor/logininfor',
  id: 'infoId',
  paginated: true,
  readonly: true,
  tree: false,
  fields: [
    {
      name: 'userName',
      label: '用户名称',
      type: 'text',
      required: true,
      search: true,
    },
    {
      name: 'ipaddr',
      label: '登录地址',
      type: 'text',
      required: true,
      search: true,
    },
    {
      name: 'loginLocation',
      label: '登录地点',
      type: 'text',
      required: true,
    },
    {
      name: 'browser',
      label: '浏览器',
      type: 'text',
      required: true,
    },
    {
      name: 'os',
      label: '操作系统',
      type: 'text',
      required: true,
    },
    {
      name: 'status',
      label: '登录状态',
      type: 'text',
      required: true,
      readonly: true,
      filter: true,
      options: [
        { value: '0', label: '成功' },
        { value: '1', label: '失败' },
      ],
    },
    {
      name: 'loginTime',
      label: '登录时间',
      type: 'text',
      required: true,
      readonly: true,
    },
  ],
}
