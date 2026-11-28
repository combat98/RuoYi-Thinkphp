// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'

import {
  backendAssetUrl,
  safeNoticeHtml,
  withMenuAncestors,
} from '@/features/admin/config/content'
import {
  componentPages,
  flattenMenus,
  menuBreadcrumbs,
} from '@/features/admin/config/navigation'
import { displayValue, resources, visibleTree } from '@/features/admin/config/resources'

describe('业务配置与树数据', () => {
  it('后端菜单组件均有真实页面或明确的专用实现', () => {
    for (const page of Object.values(componentPages)) {
      expect(
        resources[page]
        || [
          'server',
          'cache',
          'database',
          'cache-list',
          'generator',
          'form-builder',
          'api-docs',
        ].includes(page),
      ).toBeTruthy()
    }
    expect(resources.users.path).toBe('/system/user')
    expect(resources.users.id).toBe('userId')
    expect(resources.departments.paginated).toBe(false)
    expect(resources['login-logs'].readonly).toBe(true)
    expect(
      displayValue(
        {
          name: 'status',
          label: '状态',
          options: [{ value: '0', label: '正常' }],
        },
        0,
      ),
    ).toBe('正常')
  })
  it('菜单保留嵌套路径、隐藏详情和内嵌地址，格式错误不回退演示菜单', () => {
    const menus = flattenMenus([
      {
        path: '/system',
        component: 'Layout',
        children: [
          {
            path: 'user',
            component: 'system/user/index',
            meta: { title: '用户管理' },
            children: [
              { path: 'detail', hidden: true, component: 'system/user/view' },
            ],
          },
        ],
      },
      {
        path: '/frame',
        component: 'InnerLink',
        meta: { link: 'https://example.com' },
      },
    ])
    expect(menus[1].path).toBe('/system/user')
    expect(menus[2].hidden).toBe(true)
    expect(menus[3].link).toBe('https://example.com')
    expect(() => flattenMenus(null as never)).toThrow('菜单接口')
    expect(flattenMenus([])).toEqual([])
  })
  it('面包屑保留后端目录层级，无业务组件的目录不生成跳转链接', () => {
    const menus = [
      {
        path: '/system',
        component: 'Layout',
        meta: { title: '系统管理' },
        children: [
          {
            path: 'log',
            component: 'ParentView',
            meta: { title: '日志管理' },
            children: [
              {
                path: 'login',
                component: 'monitor/logininfor/index',
                meta: { title: '登录日志' },
              },
            ],
          },
        ],
      },
    ]
    expect(menuBreadcrumbs(menus, '/system/log/login/')).toEqual([
      { title: '首页', path: '/dashboard' },
      { title: '系统管理', path: undefined },
      { title: '日志管理', path: undefined },
      { title: '登录日志', path: undefined },
    ])
    expect(menuBreadcrumbs(menus, '/system-other')).toEqual([
      { title: '首页', path: '/dashboard' },
    ])
  })
  it('首页不重复显示，个人中心通过用户菜单进入时仍有明确位置', () => {
    expect(menuBreadcrumbs([], '/dashboard')).toEqual([
      { title: '首页', path: '/dashboard' },
    ])
    expect(menuBreadcrumbs([], '/profile')).toEqual([
      { title: '首页', path: '/dashboard' },
      { title: '个人中心' },
    ])
  })
  it('部门默认折叠，筛选缺失父节点可见，循环结构不会递归崩溃', () => {
    const rows = [
      { deptId: 1, parentId: 0 },
      { deptId: 2, parentId: 1 },
    ]
    expect(
      visibleTree(rows, 'deptId', new Set()).map(item => item.row.deptId),
    ).toEqual([1])
    expect(
      visibleTree(rows, 'deptId', new Set(['1'])).map(item => item.depth),
    ).toEqual([0, 1])
    expect(
      visibleTree([{ deptId: 2, parentId: 99 }], 'deptId', new Set()),
    ).toHaveLength(1)
    expect(
      visibleTree(
        [
          { deptId: 1, parentId: 2 },
          { deptId: 2, parentId: 1 },
        ],
        'deptId',
        new Set(['1', '2']),
      ),
    ).toEqual([])
  })
  it('菜单授权补齐必要目录，不给未选择的兄弟菜单授权', () => {
    const nodes = [
      { id: 1, children: [{ id: 2, children: [{ id: 3 }] }, { id: 4 }] },
    ]
    expect(withMenuAncestors(nodes, [3]).sort()).toEqual([1, 2, 3])
    expect(withMenuAncestors(nodes, [])).toEqual([])
  })
  it('正文保留颜色图片链接，清除脚本与可执行属性，附件前缀不会重复', () => {
    expect(backendAssetUrl('/storage/a.png')).toBe('/dev-api/storage/a.png')
    expect(backendAssetUrl('/dev-api/storage/a.png')).toBe(
      '/dev-api/storage/a.png',
    )
    const html = safeNoticeHtml(
      '<p style="color:red">正文</p><img src="/storage/a.png" onerror="alert(1)"><a href="javascript:alert(1)">链接</a><script>alert(1)</script>',
    )
    expect(html).toContain('正文')
    expect(html).toContain('/dev-api/storage/a.png')
    expect(html).toContain('color:red')
    expect(html).not.toMatch(/script|onerror|javascript:/i)
    expect(
      safeNoticeHtml(
        '<a href="java&#10;script:alert(1)">链接</a><svg><a href="javascript:alert(1)">危险</a></svg>',
      ),
    ).toBe('<a>链接</a>')
  })
})
