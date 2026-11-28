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
      <svg-icon :icon-class="item.icon || 'component'" class="module-nav__icon" />
      <span class="module-nav__name">{{ item.moduleName }}</span>
    </div>
  </div>
</template>

<script setup>
import useModuleStore from '@/store/modules/module'
import usePermissionStore from '@/store/modules/permission'
import useTagsViewStore from '@/store/modules/tagsView'
import router from '@/router'
import { isHttp } from '@/utils/validate'

const moduleStore = useModuleStore()
const permissionStore = usePermissionStore()
const tagsViewStore = useTagsViewStore()

async function handleSwitch(code) {
  if (!code || code === moduleStore.currentCode) return
  moduleStore.setCurrent(code)
  // 按模块隔离标签与动态路由，避免跨模块状态串扰
  tagsViewStore.delAllViews()
  const accessRoutes = await permissionStore.generateRoutes()
  accessRoutes.forEach(route => {
    if (!isHttp(route.path)) {
      router.addRoute(route)
    }
  })
  const home = moduleStore.currentModule?.homePath || '/index'
  router.replace(home.startsWith('/') ? home : '/' + home)
}
</script>

<style scoped>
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
  color: var(--navbar-text, #5a5e66);
  background: transparent;
  transition: color 0.2s ease;
}

.module-nav__item:hover {
  color: var(--el-color-primary);
  background: transparent;
}

.module-nav__item.active {
  color: var(--el-color-primary);
  font-weight: 600;
  background: transparent;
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
