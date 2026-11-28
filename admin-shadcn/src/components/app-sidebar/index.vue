<script setup lang="ts">
import { computed } from 'vue'

import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarRail,
} from '@/components/ui/sidebar'
import { useBackendNavigation } from '@/composables/use-backend-navigation'
import { backendAssetUrl } from '@/features/admin/config/content'
import { useAuthStore } from '@/stores/auth'
import { useModuleStore } from '@/stores/module'

import NavFooter from './nav-footer.vue'
import NavTeam from './nav-team.vue'
import TeamSwitcher from './team-switcher.vue'

const auth = useAuthStore()
const moduleStore = useModuleStore()
const navMain = useBackendNavigation()
/** 模块切换后强制重建侧栏，让目录按默认展开状态重新挂载 */
const navKey = computed(() => moduleStore.currentCode || 'default')
const sidebarData = computed(() => ({
  navMain: navMain.value,
  user: {
    name: auth.user.nickName || auth.user.userName || '用户',
    email: auth.user.email || auth.user.userName || '',
    avatar: backendAssetUrl(auth.user.avatar),
  },
}))
</script>

<template>
  <Sidebar collapsible="icon" class="z-50">
    <SidebarHeader
      class="border-b h-14 py-1 group-data-[collapsible=icon]:justify-center"
    >
      <TeamSwitcher />
    </SidebarHeader>

    <SidebarContent>
      <NavTeam :key="navKey" :nav-main="sidebarData.navMain" />
    </SidebarContent>

    <SidebarFooter
      class="border-t h-14 py-1 group-data-[collapsible=icon]:justify-center"
    >
      <NavFooter :user="sidebarData.user" />
    </SidebarFooter>

    <SidebarRail />
  </Sidebar>
</template>
