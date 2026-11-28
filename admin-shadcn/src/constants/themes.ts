import { MoveHorizontalIcon, UnfoldHorizontalIcon } from '@lucide/vue'

export const THEMES = ['zinc', 'red', 'rose', 'orange', 'green', 'blue', 'yellow', 'violet'] as const
export type Theme = typeof THEMES[number]

export const THEME_PRIMARY_COLORS: { theme: Theme, label: string, primaryColor: string }[] = [
  { theme: 'zinc', label: '锌灰', primaryColor: 'oklch(44.2% 0.017 285.786)' },
  { theme: 'red', label: '红色', primaryColor: 'oklch(57.7% 0.245 27.325)' },
  { theme: 'rose', label: '玫红', primaryColor: 'oklch(0.645 0.246 16.439)' },
  { theme: 'orange', label: '橙色', primaryColor: 'oklch(0.705 0.213 47.604)' },
  { theme: 'green', label: '绿色', primaryColor: 'oklch(0.723 0.219 149.579)' },
  { theme: 'blue', label: '蓝色', primaryColor: 'oklch(48.8% 0.243 264.376)' },
  { theme: 'yellow', label: '黄色', primaryColor: 'oklch(68.1% 0.162 75.834)' },
  { theme: 'violet', label: '紫色', primaryColor: 'oklch(0.606 0.25 292.717)' },
] as const

export type Radius = typeof RADIUS[number]
export const RADIUS = [0, 0.25, 0.5, 0.75, 1] as const

export type ContentLayout = 'full' | 'centered'
export const CONTENT_LAYOUTS = [
  { label: '全宽', value: 'full', icon: UnfoldHorizontalIcon },
  { label: '居中', value: 'centered', icon: MoveHorizontalIcon },
] as const
