import {
  ActivityIcon,
  BellIcon,
  BookOpenIcon,
  BriefcaseIcon,
  Building2Icon,
  CalendarIcon,
  ChartColumnIcon,
  ClipboardListIcon,
  ClockIcon,
  CodeIcon,
  DatabaseIcon,
  DownloadIcon,
  FileCodeIcon,
  FileTextIcon,
  FolderIcon,
  GlobeIcon,
  ImageIcon,
  KeyIcon,
  LayersIcon,
  LayoutDashboardIcon,
  LinkIcon,
  ListTreeIcon,
  LockIcon,
  LogInIcon,
  MailIcon,
  MonitorIcon,
  NetworkIcon,
  PackageIcon,
  ScrollTextIcon,
  SearchIcon,
  ServerIcon,
  SettingsIcon,
  ShieldIcon,
  SlidersHorizontalIcon,
  SquareTerminalIcon,
  UploadIcon,
  UserIcon,
  UsersIcon,
  WrenchIcon,
} from '@lucide/vue'

import { additionalMenuIcons } from './additional-menu-icons'

/** 标识沿用后端已保存约定，展示统一使用现有 Lucide 线性图标，无需迁移历史菜单。 */
const commonMenuIcons = [
  {
    value: 'system',
    label: '系统设置',
    component: SettingsIcon,
    keywords: 'settings setting',
  },
  {
    value: 'monitor',
    label: '系统监控',
    component: MonitorIcon,
    keywords: 'desktop display',
  },
  {
    value: 'tool',
    label: '系统工具',
    component: WrenchIcon,
    keywords: 'tools wrench',
  },
  {
    value: 'dashboard',
    label: '工作台',
    component: LayoutDashboardIcon,
    keywords: 'home 首页',
  },
  {
    value: 'user',
    label: '用户',
    component: UserIcon,
    keywords: 'account person 账号',
  },
  {
    value: 'peoples',
    label: '用户组',
    component: UsersIcon,
    keywords: 'users group 角色 团队',
  },
  {
    value: 'shield',
    label: '角色权限',
    component: ShieldIcon,
    keywords: 'role security 安全',
  },
  {
    value: 'tree-table',
    label: '菜单树',
    component: ListTreeIcon,
    keywords: 'menu list-tree 导航',
  },
  {
    value: 'tree',
    label: '部门组织',
    component: NetworkIcon,
    keywords: 'department network 组织架构',
  },
  {
    value: 'post',
    label: '岗位',
    component: BriefcaseIcon,
    keywords: 'briefcase job 职位',
  },
  {
    value: 'dict',
    label: '字典',
    component: BookOpenIcon,
    keywords: 'book dictionary',
  },
  {
    value: 'edit',
    label: '参数配置',
    component: SlidersHorizontalIcon,
    keywords: 'config sliders 配置',
  },
  {
    value: 'message',
    label: '通知公告',
    component: BellIcon,
    keywords: 'notice bell 消息',
  },
  {
    value: 'log',
    label: '操作日志',
    component: ScrollTextIcon,
    keywords: 'logs history 历史',
  },
  {
    value: 'logininfor',
    label: '登录日志',
    component: LogInIcon,
    keywords: 'login 登录',
  },
  {
    value: 'online',
    label: '在线状态',
    component: ActivityIcon,
    keywords: 'activity online',
  },
  {
    value: 'job',
    label: '定时任务',
    component: ClockIcon,
    keywords: 'clock timer schedule 时钟',
  },
  {
    value: 'druid',
    label: '数据库',
    component: DatabaseIcon,
    keywords: 'database sql 数据监控',
  },
  {
    value: 'server',
    label: '服务器',
    component: ServerIcon,
    keywords: 'service 服务',
  },
  {
    value: 'redis',
    label: '缓存监控',
    component: LayersIcon,
    keywords: 'cache layers 缓存',
  },
  {
    value: 'redis-list',
    label: '缓存列表',
    component: ClipboardListIcon,
    keywords: 'cache-list 缓存键',
  },
  {
    value: 'build',
    label: '表单构建',
    component: LayoutDashboardIcon,
    keywords: 'form layout 表单',
  },
  {
    value: 'code',
    label: '代码生成',
    component: FileCodeIcon,
    keywords: 'generator file-code',
  },
  {
    value: 'swagger',
    label: '接口文档',
    component: CodeIcon,
    keywords: 'api docs 接口',
  },
  {
    value: 'guide',
    label: '网站链接',
    component: GlobeIcon,
    keywords: 'website globe 外链 官网',
  },
  {
    value: 'folder',
    label: '文件目录',
    component: FolderIcon,
    keywords: 'directory 目录',
  },
  {
    value: 'chart',
    label: '统计图表',
    component: ChartColumnIcon,
    keywords: 'chart report 报表',
  },
  {
    value: 'search',
    label: '搜索',
    component: SearchIcon,
    keywords: 'find 查找',
  },
  { value: 'email', label: '邮件', component: MailIcon, keywords: 'mail 邮箱' },
  {
    value: 'document',
    label: '文档',
    component: FileTextIcon,
    keywords: 'file 文件',
  },
  {
    value: 'image',
    label: '图片',
    component: ImageIcon,
    keywords: 'picture photo 相册',
  },
  { value: 'link', label: '链接', component: LinkIcon, keywords: 'url 地址' },
  {
    value: 'lock',
    label: '锁定',
    component: LockIcon,
    keywords: 'locked password 密码',
  },
  {
    value: 'key',
    label: '密钥',
    component: KeyIcon,
    keywords: 'permission auth 授权',
  },
  {
    value: 'building',
    label: '企业',
    component: Building2Icon,
    keywords: 'company 公司',
  },
  {
    value: 'calendar',
    label: '日历',
    component: CalendarIcon,
    keywords: 'date 日期',
  },
  {
    value: 'package',
    label: '应用模块',
    component: PackageIcon,
    keywords: 'app module 应用',
  },
  {
    value: 'terminal',
    label: '终端',
    component: SquareTerminalIcon,
    keywords: 'console 控制台',
  },
  {
    value: 'download',
    label: '下载',
    component: DownloadIcon,
    keywords: 'export 导出',
  },
  {
    value: 'upload',
    label: '上传',
    component: UploadIcon,
    keywords: 'import 导入',
  },
]

/** 保留原有 40 项的顺序和标识，扩展项按业务类别追加，历史菜单无需修改。 */
export const menuIcons = [
  ...commonMenuIcons.map(icon => ({ ...icon, category: '常用' })),
  ...additionalMenuIcons,
]

export const menuIconCategories = [
  { value: 'all', label: '全部图标' },
  ...Array.from(new Set(menuIcons.map(icon => icon.category))).map(
    category => ({ value: category, label: category }),
  ),
]

/** 兼容少量常见别名；未知历史标识保留数据，仅使用通用图标展示。 */
export function getMenuIcon(value?: string) {
  const key = (value || '').trim().toLowerCase()
  if (!key || key === '#')
    return undefined
  const aliases: Record<string, string> = {
    settings: 'system',
    users: 'peoples',
    menu: 'tree-table',
    dept: 'tree',
    config: 'edit',
    notice: 'message',
    cache: 'redis',
    database: 'druid',
    form: 'build',
    home: 'dashboard',
    tools: 'tool',
    documentation: 'document',
    // 若依小程序目录常用 wechat 标识。
    wechat: 'smartphone',
  }
  return (
    menuIcons.find(icon => icon.value === (aliases[key] || key))?.component
    || FolderIcon
  )
}

/** 支持中文业务名称、历史标识及英文关键词检索，避免要求用户记忆图标名称。 */
export function searchMenuIcons(keyword: string, category = 'all') {
  const words = keyword.trim().toLowerCase().split(/\s+/).filter(Boolean)
  return menuIcons.filter(
    icon =>
      (category === 'all' || icon.category === category)
      && words.every(word =>
        `${icon.value} ${icon.label} ${icon.keywords}`
          .toLowerCase()
          .includes(word),
      ),
  )
}
