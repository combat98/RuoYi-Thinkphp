<script setup lang="ts">
import { computed } from 'vue'

import { getMenuIcon, menuIcons } from '@/features/admin/config/menu-icons'

const props = defineProps<{ value?: string | null }>()
const icon = computed(() => getMenuIcon(props.value || ''))
const description = computed(() => {
  const name = menuIcons.find(item => item.value === props.value)?.label
  return name ? `${name}（${props.value}）` : props.value || '无图标'
})
</script>

<template>
  <!-- 标识仅用于悬停提示和辅助阅读，列表单元格始终渲染图形，不显示后端标识文本。 -->
  <span
    v-if="icon"
    role="img"
    :aria-label="description"
    :title="description"
    class="inline-flex items-center justify-center align-middle"
  >
    <component
      :is="icon"
      class="size-5 shrink-0 text-foreground/75"
      :stroke-width="1.7"
      aria-hidden="true"
    />
  </span>
  <span v-else class="text-muted-foreground" title="无图标">—</span>
</template>
