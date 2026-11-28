<script setup lang="ts">
import { ChevronsUpDownIcon, ComponentIcon, GalleryVerticalEndIcon } from '@lucide/vue'
import { computed } from 'vue'
import { useRouter } from 'vue-router'

import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuShortcut, DropdownMenuTrigger } from '@/components/ui/dropdown-menu'
import { SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/components/ui/sidebar'
import { useAuthStore } from '@/stores/auth'
import { useModuleStore } from '@/stores/module'

const moduleStore = useModuleStore()
const auth = useAuthStore()
const router = useRouter()
const { isMobile } = useSidebar()

const active = computed(() => moduleStore.currentModule)

async function switchModule(code: string) {
  if (!code || code === moduleStore.currentCode)
    return
  moduleStore.setCurrent(code)
  // 清空 Vercel 侧栏钻取路径，避免切模块后仍停在旧目录层级
  sessionStorage.removeItem('sidebar-nav-path')
  await auth.refreshMenus()
  const home = moduleStore.currentModule?.homePath || '/dashboard'
  await router.replace(home.startsWith('/') ? home : `/${home}`)
}
</script>

<template>
  <SidebarMenu>
    <SidebarMenuItem>
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <SidebarMenuButton
            size="lg"
            class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
          >
            <div
              class="flex items-center justify-center rounded-lg aspect-square size-8 bg-sidebar-primary text-sidebar-primary-foreground"
            >
              <ComponentIcon v-if="active" class="size-4" />
              <GalleryVerticalEndIcon v-else class="size-4" />
            </div>
            <div class="grid flex-1 text-sm leading-tight text-left">
              <span class="font-semibold truncate">{{ active?.moduleName || '选择模块' }}</span>
            </div>
            <ChevronsUpDownIcon class="ml-auto" />
          </SidebarMenuButton>
        </DropdownMenuTrigger>
        <DropdownMenuContent
          class="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
          align="start"
          :side="isMobile ? 'bottom' : 'right'"
          :side-offset="4"
        >
          <DropdownMenuLabel class="text-xs text-muted-foreground">
            模块
          </DropdownMenuLabel>
          <DropdownMenuItem
            v-for="(item, index) in moduleStore.modules"
            :key="item.moduleCode"
            class="gap-2 p-2"
            @click="switchModule(item.moduleCode)"
          >
            <div class="flex items-center justify-center border rounded-sm size-6">
              <ComponentIcon class="size-4 shrink-0" />
            </div>
            {{ item.moduleName }}
            <DropdownMenuShortcut>⌘{{ index + 1 }}</DropdownMenuShortcut>
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </SidebarMenuItem>
  </SidebarMenu>
</template>
