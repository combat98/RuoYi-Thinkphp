import { describe, expect, it } from 'vitest'

import {
  getMenuIcon,
  menuIconCategories,
  menuIcons,
  searchMenuIcons,
} from '@/features/admin/config/menu-icons'

describe('菜单图标', () => {
  it('保留原有标识，不同业务使用不同图标，未知历史标识安全回退', () => {
    expect(getMenuIcon('system')).toBeTruthy()
    expect(getMenuIcon('system')).not.toBe(getMenuIcon('monitor'))
    expect(getMenuIcon('settings')).toBe(getMenuIcon('system'))
    expect(getMenuIcon('未收录的历史图标')).toBeTruthy()
    expect(getMenuIcon('#')).toBeUndefined()
    expect(getMenuIcon('')).toBeUndefined()
    expect(new Set(menuIcons.map(icon => icon.value)).size).toBe(
      menuIcons.length,
    )
  })

  it('中文名称、英文关键词、历史标识都可以搜索，无结果返回空列表', () => {
    expect(searchMenuIcons('用户').some(icon => icon.value === 'user')).toBe(
      true,
    )
    expect(searchMenuIcons('DATABASE').map(icon => icon.value)).toContain(
      'druid',
    )
    expect(searchMenuIcons('redis-list').map(icon => icon.value)).toEqual([
      'redis-list',
    ])
    expect(searchMenuIcons('不存在的图标名称')).toEqual([])
    expect(searchMenuIcons('   ')).toHaveLength(menuIcons.length)
  })
  it('扩展库覆盖常用业务类别，新增标识能够正确回显，筛选不影响旧菜单', () => {
    expect(menuIcons.length).toBeGreaterThanOrEqual(300)
    for (const category of menuIconCategories.filter(
      item => item.value !== 'all',
    )) {
      const icons = searchMenuIcons('', category.value)
      expect(icons.length).toBeGreaterThan(0)
      expect(icons.every(icon => icon.category === category.value)).toBe(true)
    }
    const bank = searchMenuIcons('银行卡', '业务管理')[0]
    expect(bank.value).toBe('credit-card')
    expect(getMenuIcon(bank.value)).toBe(bank.component)
    expect(searchMenuIcons('credit-card', '文件文档')).toEqual([])
    expect(getMenuIcon(' # ')).toBeUndefined()
    expect(menuIcons.slice(0, 4).map(icon => icon.value)).toEqual([
      'system',
      'monitor',
      'tool',
      'dashboard',
    ])
  })
})
