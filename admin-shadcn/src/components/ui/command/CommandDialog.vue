<script setup lang="ts">
import type { DialogRootEmits, DialogRootProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { reactiveOmit } from "@vueuse/core"
import { useForwardPropsEmits } from "reka-ui"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { cn } from "@/lib/utils"
import Command from "./Command.vue"

const props = withDefaults(defineProps<DialogRootProps & {
  title?: string
  description?: string
  showCloseButton?: boolean
  class?: HTMLAttributes["class"]
}>(), {
  title: "命令面板",
  description: "搜索功能或主题...",
  showCloseButton: true,
})
const emits = defineEmits<DialogRootEmits>()

const rootProps = reactiveOmit(props, "title", "description", "showCloseButton", "class")
const forwarded = useForwardPropsEmits(rootProps, emits)
</script>

<template>
  <Dialog v-slot="slotProps" v-bind="forwarded">
    <DialogContent
      :class="
        cn(
          'overflow-hidden p-0 gap-0 shadow-lg',
          // 确保右上角关闭按钮精准居中于顶部高度为 h-12（48px）的搜索栏中
          '[&>[data-slot=dialog-close]]:!top-0 [&>[data-slot=dialog-close]]:!right-3 [&>[data-slot=dialog-close]]:!bottom-auto [&>[data-slot=dialog-close]]:!flex [&>[data-slot=dialog-close]]:!h-12 [&>[data-slot=dialog-close]]:!w-8 [&>[data-slot=dialog-close]]:!items-center [&>[data-slot=dialog-close]]:!justify-center [&>[data-slot=dialog-close]]:!rounded-md [&>[data-slot=dialog-close]]:hover:!bg-accent',
          props.class,
        )
      "
      :show-close-button="showCloseButton"
    >
      <DialogHeader class="sr-only">
        <DialogTitle>{{ title }}</DialogTitle>
        <DialogDescription>{{ description }}</DialogDescription>
      </DialogHeader>
      <Command
        class="[&_[data-slot=command-input-wrapper]]:h-12 [&_[data-slot=command-input]]:h-12 [&_[data-slot=command-input]]:pr-12"
      >
        <slot v-bind="slotProps" />
      </Command>
    </DialogContent>
  </Dialog>
</template>
