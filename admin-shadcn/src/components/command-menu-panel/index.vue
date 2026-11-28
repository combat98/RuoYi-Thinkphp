<script setup lang="ts">
import { MenuIcon, SearchIcon } from '@lucide/vue'
import { useEventListener } from '@vueuse/core'

import { Button } from '@/components/ui/button'
import {
  CommandDialog,
  CommandEmpty,
  CommandInput,
  CommandList,
  CommandSeparator,
} from '@/components/ui/command'
import {
  Empty,
  EmptyDescription,
  EmptyHeader,
  EmptyMedia,
  EmptyTitle,
} from '@/components/ui/empty'

import CommandChangeTheme from './command-change-theme.vue'
import CommandToPage from './command-to-page.vue'

const open = shallowRef(false)

useEventListener('keydown', (event: KeyboardEvent) => {
  if (event.key === 'k' && (event.metaKey || event.ctrlKey)) {
    event.preventDefault()
    handleOpenChange()
  }
})

function handleOpenChange() {
  open.value = !open.value
}

const firstKey = computed(() =>
  navigator?.userAgent.includes('Mac OS') ? '⌘' : 'Ctrl',
)
</script>

<template>
  <div>
    <Button
      variant="ghost"
      size="icon"
      aria-label="搜索菜单"
      :title="`搜索菜单（${firstKey} K）`"
      @click="handleOpenChange"
    >
      <SearchIcon class="size-4" />
    </Button>

    <CommandDialog v-model:open="open">
      <CommandInput placeholder="搜索功能或主题…" />
      <CommandList>
        <CommandEmpty>
          <Empty>
            <EmptyHeader>
              <EmptyMedia variant="icon">
                <MenuIcon />
              </EmptyMedia>
              <EmptyTitle>未找到匹配功能</EmptyTitle>
              <EmptyDescription>
                试试其他功能名称或检查输入内容。
              </EmptyDescription>
            </EmptyHeader>
          </Empty>
        </CommandEmpty>

        <CommandToPage @click="handleOpenChange" />
        <CommandSeparator />
        <CommandChangeTheme @click="handleOpenChange" />
      </CommandList>
    </CommandDialog>
  </div>
</template>
