<template>
  <!-- ruoyi: 前缀走 SVG；其余按 Element 名或旧若依短名解析 -->
  <SvgIcon v-if="name?.startsWith('ruoyi:')" :icon-class="name.slice(6)" />
  <component :is="elementIcon" v-else-if="elementIcon" />
</template>

<script setup lang="ts">
import * as Icons from "@element-plus/icons-vue";
import { computed } from "vue";

import SvgIcon from "@/components/SvgIcon/index.vue";
import { resolveMenuIcon } from "@/utils/ruoyi-router";

const props = defineProps<{ name?: string }>();
const iconMap = Icons as Record<string, any>;

const elementIcon = computed(() => {
  const name = props.name || "";
  if (!name || name.startsWith("ruoyi:"))
    return null;
  if (iconMap[name])
    return iconMap[name];
  return iconMap[resolveMenuIcon(name)] || Icons.Menu;
});
</script>
