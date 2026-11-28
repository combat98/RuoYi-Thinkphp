<template>
  <iframe v-if="source" :src="source" :title="String(route.meta.title || '内嵌页面')" class="ruoyi-frame" />
  <el-empty v-else description="未配置有效的内嵌页面地址" />
</template>

<script setup lang="ts">
import { computed } from "vue";
import { useRoute } from "vue-router";

import { isExternalLink } from "@/utils/ruoyi-router";

const route = useRoute();
const source = computed(() => {
  const value = String(route.meta.iframeSrc || "");
  return isExternalLink(value) ? value : "";
});
</script>

<style scoped>
.ruoyi-frame {
  width: 100%;
  height: 100%;
  min-height: 70vh;
  border: 0;
}
</style>
