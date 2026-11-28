<script setup lang="ts">
import { ChevronRightIcon, LayoutListIcon } from '@lucide/vue'
import { storeToRefs } from 'pinia'

import type { NavigationMode } from '@/stores/sidebar-config'

import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import { useSidebarConfigStore } from '@/stores/sidebar-config'

const sidebarConfigStore = useSidebarConfigStore()
const { navigationMode } = storeToRefs(sidebarConfigStore)

const menuStyles: Array<{
  value: NavigationMode
  label: string
  icon: any
  description: string
}> = [
  {
    value: 'collapsible',
    label: '可折叠',
    icon: LayoutListIcon,
    description: '传统可折叠侧边菜单',
  },
  {
    value: 'vercel',
    label: 'Vercel 风格',
    icon: ChevronRightIcon,
    description: '点击进入下一级导航',
  },
]

function handleMenuStyleChange(style: NavigationMode) {
  sidebarConfigStore.setNavigationMode(style)
}
</script>

<template>
  <div class="space-y-1.5 pt-6">
    <Label for="menu-style" class="text-xs">
      菜单样式
    </Label>
    <div class="grid grid-cols-2 gap-2 py-1.5">
      <Button
        v-for="style in menuStyles"
        :key="style.value"
        variant="outline"
        class="justify-center h-8 px-3"
        :class="navigationMode === style.value ? 'border-foreground border-2' : ''"
        :title="style.description"
        @click="handleMenuStyleChange(style.value)"
      >
        <component :is="style.icon" class="w-4 h-4" />
        {{ style.label }}
      </Button>
    </div>
  </div>
</template>
