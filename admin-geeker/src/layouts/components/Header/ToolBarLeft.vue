<template>
  <div class="tool-bar-lf">
    <CollapseIcon id="collapseIcon" />
    <!-- 用横向模块列表替代面包屑，对齐小诺多应用顶栏 -->
    <ModuleSwitcher id="moduleSwitcher" />
  </div>
</template>

<script setup lang="ts">
import CollapseIcon from "./components/CollapseIcon.vue";
import ModuleSwitcher from "./components/ModuleSwitcher.vue";
</script>

<style scoped lang="scss">
.tool-bar-lf {
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  white-space: nowrap;
}
</style>
