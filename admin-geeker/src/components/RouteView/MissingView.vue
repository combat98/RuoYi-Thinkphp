<template>
  <el-result icon="warning" title="菜单组件尚未配置" :sub-title="`请检查后台菜单的组件路径：${route.meta.componentPath || ''}`" />
</template>

<script setup lang="ts">
import { useRoute } from "vue-router";
const route = useRoute();
</script>
