<script setup lang="ts">
import { ChevronRightIcon, ExternalLinkIcon } from '@lucide/vue'
import { useRoute } from 'vue-router'

import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible'
import { SidebarMenuSub, SidebarMenuSubButton, SidebarMenuSubItem } from '@/components/ui/sidebar'
import { isExternalUrl } from '@/utils/is-external-url'

import type { NavSubItem } from './types'

defineOptions({ name: 'NavSubTree' })

const { items } = defineProps<{
  items: NavSubItem[]
}>()

const route = useRoute()

function containsPath(item: NavSubItem, path: string): boolean {
  if (item.url === path)
    return true
  return !!item.items?.some(child => containsPath(child, path))
}

function isActive(item: NavSubItem): boolean {
  if (item.url)
    return route.path === item.url
  return containsPath(item, route.path)
}
</script>

<template>
  <SidebarMenuSub>
    <template v-for="item in items" :key="item.title">
      <!-- 中间目录：继续嵌套展开，例如「日志管理」 -->
      <SidebarMenuSubItem v-if="item.items?.length">
        <Collapsible
          as-child
          :default-open="containsPath(item, route.path)"
          class="group/nav-sub"
        >
          <div>
            <CollapsibleTrigger as-child>
              <SidebarMenuSubButton class="cursor-pointer">
                <component :is="item.icon" v-if="item.icon" />
                <span>{{ item.title }}</span>
                <ChevronRightIcon
                  class="ml-auto size-4 transition-transform duration-200 group-data-[state=open]/nav-sub:rotate-90"
                />
              </SidebarMenuSubButton>
            </CollapsibleTrigger>
            <CollapsibleContent>
              <NavSubTree :items="item.items" />
            </CollapsibleContent>
          </div>
        </Collapsible>
      </SidebarMenuSubItem>

      <!-- 叶子菜单 -->
      <SidebarMenuSubItem v-else>
        <SidebarMenuSubButton as-child :is-active="isActive(item)">
          <a
            v-if="isExternalUrl(item.url)"
            :href="item.url"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center gap-2"
          >
            <component :is="item.icon" v-if="item.icon" />
            <span>{{ item.title }}</span>
            <ExternalLinkIcon class="ml-auto size-4" />
          </a>
          <router-link v-else :to="item.url || '/'">
            <component :is="item.icon" v-if="item.icon" />
            <span>{{ item.title }}</span>
          </router-link>
        </SidebarMenuSubButton>
      </SidebarMenuSubItem>
    </template>
  </SidebarMenuSub>
</template>
