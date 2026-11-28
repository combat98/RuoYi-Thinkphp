<script setup lang="ts">
import { ChevronRightIcon } from '@lucide/vue'
import { useRoute } from 'vue-router'

import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible'
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu'
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/components/ui/sidebar'
import { isExternalUrl } from '@/utils/is-external-url'

import type { NavGroup, NavItem, NavSubItem } from './types'

import MenuButton from './menu-button.vue'
import NavSubTree from './nav-sub-tree.vue'

const { navMain } = defineProps<{
  navMain: NavGroup[]
}>()

const route = useRoute()
const { state, isMobile } = useSidebar()

function containsPath(item: NavSubItem | NavItem, path: string): boolean {
  if ('url' in item && item.url === path)
    return true
  return !!item.items?.some(child => containsPath(child, path))
}

function isActive(menu: NavItem | NavSubItem): boolean {
  if ('url' in menu && menu.url)
    return route.path === menu.url
  return containsPath(menu, route.path)
}

/** 收集目录下全部叶子，供侧栏收起时的下拉使用 */
function flattenLeaves(items: NavSubItem[] = []): NavSubItem[] {
  return items.flatMap(item =>
    item.items?.length ? flattenLeaves(item.items) : [item],
  )
}
</script>

<template>
  <SidebarGroup v-for="group in navMain" :key="group.title">
    <SidebarGroupLabel>{{ group.title }}</SidebarGroupLabel>
    <SidebarMenu>
      <template v-for="menu in group.items" :key="menu.title">
        <SidebarMenuItem v-if="!menu.items">
          <MenuButton
            :is-active="isActive(menu)"
            :tooltip="menu.title"
            :is-external-url="isExternalUrl(menu.url)"
            :menu="menu as NavItem"
          />
        </SidebarMenuItem>

        <SidebarMenuItem v-else>
          <!-- sidebar expanded：保留多层目录（如系统管理 → 日志管理 → 操作日志） -->
          <Collapsible
            v-if="state !== 'collapsed' || isMobile"
            as-child
            :default-open="containsPath(menu, route.path)"
            class="group/collapsible"
          >
            <SidebarMenuItem>
              <CollapsibleTrigger as-child>
                <SidebarMenuButton :tooltip="menu.title">
                  <component :is="menu.icon" v-if="menu.icon" />
                  <span>{{ menu.title }}</span>
                  <ChevronRightIcon
                    class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                  />
                </SidebarMenuButton>
              </CollapsibleTrigger>
            </SidebarMenuItem>
            <CollapsibleContent>
              <NavSubTree :items="menu.items" />
            </CollapsibleContent>
          </Collapsible>

          <!-- sidebar collapsed：下拉仍展示全部叶子入口 -->
          <DropdownMenu v-else>
            <DropdownMenuTrigger as-child>
              <SidebarMenuButton :tooltip="menu.title">
                <component :is="menu.icon" v-if="menu.icon" />
                <span>{{ menu.title }}</span>
              </SidebarMenuButton>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" side="right">
              <DropdownMenuLabel>{{ menu.title }}</DropdownMenuLabel>
              <DropdownMenuSeparator />
              <DropdownMenuItem
                v-for="subItem in flattenLeaves(menu.items)"
                :key="`${subItem.title}-${subItem.url}`"
                as-child
              >
                <MenuButton
                  :is-active="isActive(subItem)"
                  :tooltip="subItem.title"
                  :is-external-url="isExternalUrl(subItem?.url)"
                  :menu="subItem as NavItem"
                />
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </SidebarMenuItem>
      </template>
    </SidebarMenu>
  </SidebarGroup>
</template>
