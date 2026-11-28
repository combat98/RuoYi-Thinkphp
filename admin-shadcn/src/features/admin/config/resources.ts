import {
  LOGIN_LOGS_PERMISSION_PREFIX,
  loginLogsResource,
} from '@/features/admin/login-logs/config'
import {
  MP_USERS_PERMISSION_PREFIX,
  mpUsersResource,
} from '@/features/admin/mp-users/config'
import {
  USERS_PERMISSION_PREFIX,
  usersResource,
} from '@/features/admin/users/config'

import definitions from './resources.json'

export interface ResourceField {
  name: string
  label: string
  type?: string
  required?: boolean
  formOnly?: boolean
  readonly?: boolean
  /** 表单内只读展示（如小程序 OpenID）。 */
  disabled?: boolean
  search?: boolean
  filter?: boolean
  /** 表单中占满整行。 */
  wide?: boolean
  /** 自定义控件类型，避免共享层按页面名特判。 */
  control?: 'markdown' | 'menu-icon' | 'avatar'
  options?: { value: string, label: string }[]
}
export interface ResourceDefinition {
  title: string
  description: string
  path: string
  id: string
  paginated: boolean
  readonly?: boolean
  tree?: boolean
  fields: ResourceField[]
}
export const resources = definitions as Record<string, ResourceDefinition>
// 登录日志 / 用户管理规则迁入各自目录，共享配置仅做注册。
resources['login-logs'] = loginLogsResource
resources.users = usersResource
resources['mp-users'] = mpUsersResource
resources['dictionary-data'] = {
  title: '字典数据',
  description: '维护字典标签、值和显示顺序。',
  path: '/system/dict/data',
  id: 'dictCode',
  paginated: true,
  fields: [
    { name: 'dictLabel', label: '字典标签', required: true, search: true },
    { name: 'dictValue', label: '字典值', required: true },
    { name: 'dictSort', label: '排序', type: 'number', required: true },
    {
      name: 'status',
      label: '状态',
      filter: true,
      options: [
        { value: '0', label: '正常' },
        { value: '1', label: '停用' },
      ],
    },
    { name: 'cssClass', label: '样式类' },
    { name: 'listClass', label: '回显样式' },
    { name: 'remark', label: '备注', type: 'textarea' },
  ],
}
// 补充编辑页专用字段；不将这些字段重复加入列表列，保持原模板表格密度。
// 用户管理字段已在 users/config.ts 完整定义。
resources.modules = {
  title: '模块管理',
  description: '维护业务模块名称、编码、首页与启停状态。',
  path: '/system/module',
  id: 'moduleId',
  paginated: true,
  fields: [
    { name: 'moduleName', label: '模块名称', required: true, search: true },
    { name: 'moduleCode', label: '模块编码', required: true, search: true },
    { name: 'icon', label: '图标', control: 'menu-icon', formOnly: true },
    { name: 'homePath', label: '默认首页' },
    { name: 'orderNum', label: '排序', type: 'number', required: true },
    {
      name: 'status',
      label: '状态',
      filter: true,
      options: [
        { value: '0', label: '正常' },
        { value: '1', label: '停用' },
      ],
    },
    { name: 'description', label: '描述', type: 'textarea', formOnly: true },
    { name: 'remark', label: '备注', type: 'textarea', formOnly: true },
  ],
}
resources.menus.fields.push(
  { name: 'query', label: '路由参数', formOnly: true },
  { name: 'routeName', label: '路由名称', formOnly: true },
  {
    name: 'moduleId',
    label: '所属模块',
    formOnly: true,
    // 菜单页挂载后按业务模块填充选项
    options: [],
  },
  {
    name: 'isFrame',
    label: '是否外链',
    formOnly: true,
    options: [
      { value: '0', label: '是' },
      { value: '1', label: '否' },
    ],
  },
  {
    name: 'isCache',
    label: '是否缓存',
    formOnly: true,
    options: [
      { value: '0', label: '缓存' },
      { value: '1', label: '不缓存' },
    ],
  },
)
// 菜单/参数/公告字段控件与宽度由资源声明，共享表单不再按页面名判断。
for (const field of resources.menus.fields) {
  if (field.name === 'icon')
    field.control = 'menu-icon'
  if (['path', 'perms', 'component', 'icon'].includes(field.name))
    field.wide = true
}
for (const field of resources.parameters.fields) {
  if (field.name === 'configValue')
    field.wide = true
}
for (const field of resources.notices.fields) {
  if (field.name === 'noticeContent') {
    field.control = 'markdown'
    field.wide = true
  }
}
resources.jobs.fields.push({
  name: 'concurrent',
  label: '允许并发执行',
  formOnly: true,
  options: [
    { value: '0', label: '允许' },
    { value: '1', label: '禁止' },
  ],
})
for (const page of ['roles', 'posts', 'jobs']) {
  resources[page].fields.push({
    name: 'remark',
    label: '备注',
    type: 'textarea',
    formOnly: true,
  })
}

export const permissionPrefixes: Record<string, string> = {
  'users': USERS_PERMISSION_PREFIX,
  'roles': 'system:role',
  'menus': 'system:menu',
  'departments': 'system:dept',
  'posts': 'system:post',
  'modules': 'system:module',
  'dictionaries': 'system:dict',
  'dictionary-data': 'system:dict',
  'parameters': 'system:config',
  'notices': 'system:notice',
  'operation-logs': 'monitor:operlog',
  'login-logs': LOGIN_LOGS_PERMISSION_PREFIX,
  'mp-users': MP_USERS_PERMISSION_PREFIX,
  'online': 'monitor:online',
  'jobs': 'monitor:job',
  'job-logs': 'monitor:job',
  'generator': 'tool:gen',
}

/** 展示值保持后端枚举语义；缺失字段与合法的数字 0 分开处理。 */
export function displayValue(field: ResourceField, value: unknown) {
  if (value === null || value === undefined || value === '')
    return '—'
  return (
    field.options?.find(option => option.value === String(value))?.label
    || String(value)
  )
}

/** 树查询可能只返回筛选命中的节点，父节点缺失时仍作为根行显示，并防止循环父级导致死循环。 */
export function visibleTree(
  rows: Record<string, any>[],
  id: string,
  expanded: Set<string>,
) {
  const ids = new Set(rows.map(row => String(row[id])))
  const result: {
    row: Record<string, any>
    depth: number
    hasChildren: boolean
  }[] = []
  const visited = new Set<string>()
  function visit(row: Record<string, any>, depth: number) {
    const key = String(row[id])
    if (visited.has(key))
      return
    visited.add(key)
    const children = rows.filter(
      item => String(item.parentId) === key && String(item[id]) !== key,
    )
    result.push({ row, depth, hasChildren: !!children.length })
    if (expanded.has(key))
      children.forEach(child => visit(child, depth + 1))
  }
  rows
    .filter(
      row => !ids.has(String(row.parentId)) || Number(row.parentId) === 0,
    )
    .forEach(row => visit(row, 0))
  return result
}
