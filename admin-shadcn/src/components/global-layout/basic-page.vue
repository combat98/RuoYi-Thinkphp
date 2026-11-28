<script setup lang="ts">
import type { LayoutHeaderProps } from './types'

// 保留原页面参数兼容性；所有页面统一直接展示内容，不再生成标题说明栏及预留高度。
defineProps<LayoutHeaderProps>()
</script>

<template>
  <section class="min-w-0">
    <div v-if="$slots.actions" class="mb-4 flex flex-wrap items-center gap-2">
      <slot name="actions" />
    </div>
    <slot />
  </section>
</template>
