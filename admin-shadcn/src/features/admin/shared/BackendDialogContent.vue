<script setup lang="ts">
import type { HTMLAttributes } from 'vue'

import { DialogContent } from '@/components/ui/dialog'
import { cn } from '@/lib/utils'

defineOptions({ inheritAttrs: false })
const props = withDefaults(
  defineProps<{
    class?: HTMLAttributes['class']
    bodyLabel?: string
    bodyTabindex?: number
  }>(),
  { bodyLabel: '弹窗正文' },
)
</script>

<template>
  <!-- 关闭按钮属于外层 DialogContent；禁止外层滚动，所有长内容统一放进正文滚动区。 -->
  <DialogContent
    v-bind="$attrs"
    :class="
      cn(
        'max-h-[90dvh]',
        props.class,
        'flex flex-col gap-0 overflow-hidden p-0',
      )
    "
  >
    <div data-slot="dialog-fixed-header" class="shrink-0 border-b p-6 pr-16">
      <slot name="header" />
    </div>
    <div
      data-slot="dialog-scroll-body"
      role="region"
      :aria-label="bodyLabel"
      :tabindex="bodyTabindex"
      class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-6"
    >
      <slot />
    </div>
    <div
      v-if="$slots.footer"
      data-slot="dialog-fixed-footer"
      class="shrink-0 border-t px-6 py-4"
    >
      <slot name="footer" />
    </div>
  </DialogContent>
</template>
