<template>
  <!-- 小诺式顶栏横向模块：直接展示多个模块，点击切换 -->
  <div v-if="moduleStore.modules.length" class="module-nav">
    <div
      v-for="item in moduleStore.modules"
      :key="item.moduleCode"
      class="module-nav__item"
      :class="{ active: item.moduleCode === moduleStore.currentCode }"
      @click="handleSwitch(item.moduleCode)"
    >
      <el-icon class="module-nav__icon">
        <MenuIcon :name="item.icon || 'Menu'" />
      </el-icon>
      <span class="module-nav__name">{{ item.moduleName }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useRouter } from "vue-router";

import MenuIcon from "@/components/MenuIcon/index.vue";
import { HOME_URL } from "@/config";
import { clearDynamicRoutes, initDynamicRouter } from "@/routers/modules/dynamicRouter";
import { useKeepAliveStore } from "@/stores/modules/keepAlive";
import { useModuleStore } from "@/stores/modules/module";
import { useTabsStore } from "@/stores/modules/tabs";

const moduleStore = useModuleStore();
const tabsStore = useTabsStore();
const keepAliveStore = useKeepAliveStore();
const router = useRouter();

async function handleSwitch(code: string) {
  if (!code || code === moduleStore.currentCode) return;
  moduleStore.setCurrent(code);
  // 按模块隔离标签与 KeepAlive，避免跨模块页面状态污染
  tabsStore.setTabs([]);
  keepAliveStore.setKeepAliveName([]);
  clearDynamicRoutes();
  await initDynamicRouter();
  const home = moduleStore.currentModule?.homePath || HOME_URL;
  await router.replace(home.startsWith("/") ? home : `/${home}`);
}
</script>

<style scoped lang="scss">
.module-nav {
  display: flex;
  align-items: center;
  height: 100%;
  margin-left: 4px;
  overflow-x: auto;
  white-space: nowrap;
}

.module-nav__item {
  display: inline-flex;
  align-items: center;
  height: 36px;
  padding: 0 10px;
  margin-right: 2px;
  border-radius: 0;
  cursor: pointer;
  color: var(--el-header-text-color, var(--el-text-color-regular));
  background: transparent;
  transition: color 0.2s ease;

  &:hover {
    color: var(--el-color-primary);
    background: transparent;
  }

  &.active {
    color: var(--el-color-primary);
    font-weight: 600;
    background: transparent;
  }
}

.module-nav__icon {
  width: 16px;
  height: 16px;
  margin-right: 6px;
  flex-shrink: 0;
}

.module-nav__name {
  font-size: 14px;
}
</style>
