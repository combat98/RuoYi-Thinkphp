<template>
  <Teleport to="body">
    <div
      v-if="visible"
      ref="menuRef"
      class="tab-context-menu"
      role="menu"
      aria-label="标签页操作"
      :style="{ left: `${position.x}px`, top: `${position.y}px` }"
      @contextmenu.prevent
      @keydown="handleKeydown"
    >
      <button
        v-for="item in items"
        :key="item.action"
        role="menuitem"
        class="tab-context-item"
        :class="{ 'has-divider': item.divider }"
        :disabled="item.disabled || running"
        @click="execute(item.action)"
      >
        <el-icon><component :is="item.icon" /></el-icon>{{ $t(`tabs.${item.action}`) }}
      </button>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { CircleClose, DArrowLeft, DArrowRight, FolderDelete, FullScreen, Refresh, Remove } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";
import { computed, inject, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";

import { useGlobalStore } from "@/stores/modules/global";
import { useKeepAliveStore } from "@/stores/modules/keepAlive";
import { useTabsStore } from "@/stores/modules/tabs";

import { createTabActions, type TabAction } from "../tabActions";

const route = useRoute();
const router = useRouter();
const tabs = useTabsStore();
const globalStore = useGlobalStore();
const keepAlive = useKeepAliveStore();
const refreshPage = inject<(visible: boolean) => void>("refresh");
const visible = ref(false);
const running = ref(false);
const targetPath = ref("");
const position = ref({ x: 0, y: 0 });
const menuRef = ref<HTMLElement>();
const targetIndex = computed(() => tabs.tabsMenuList.findIndex(item => item.path === targetPath.value));
const target = computed(() => tabs.tabsMenuList[targetIndex.value]);
const items = computed(() => [
  { action: "refresh" as const, icon: Refresh },
  { action: "maximize" as const, icon: FullScreen },
  { action: "closeCurrent" as const, icon: Remove, divider: true, disabled: !target.value?.close },
  {
    action: "closeLeft" as const,
    icon: DArrowLeft,
    disabled: !tabs.tabsMenuList.slice(0, targetIndex.value).some(item => item.close)
  },
  {
    action: "closeRight" as const,
    icon: DArrowRight,
    disabled: !tabs.tabsMenuList.slice(targetIndex.value + 1).some(item => item.close)
  },
  {
    action: "closeOther" as const,
    icon: CircleClose,
    divider: true,
    disabled: !tabs.tabsMenuList.some(item => item.close && item.path !== targetPath.value)
  },
  { action: "closeAll" as const, icon: FolderDelete, disabled: !tabs.tabsMenuList.some(item => item.close) }
]);
const runAction = createTabActions({
  tabs,
  currentPath: () => route.fullPath,
  navigate: path => router.push(path),
  removeCache: keepAlive.removeKeepAliveName,
  addCache: keepAlive.addKeepAliveName,
  refreshPage: value => refreshPage?.(value),
  maximizePage: () => globalStore.setGlobalState("maximize", true)
});

/** 使用视口坐标定位，靠近右边缘或底部时把菜单收回屏幕内。 */
async function open(event: MouseEvent, path: string) {
  if (running.value || !tabs.tabsMenuList.some(item => item.path === path)) return;
  targetPath.value = path;
  position.value = { x: event.clientX, y: event.clientY };
  visible.value = true;
  await nextTick();
  if (!menuRef.value) return;
  const { width, height } = menuRef.value.getBoundingClientRect();
  position.value = {
    x: Math.max(8, Math.min(event.clientX, window.innerWidth - width - 8)),
    y: Math.max(8, Math.min(event.clientY, window.innerHeight - height - 8))
  };
  menuRef.value.querySelector<HTMLButtonElement>("button:not(:disabled)")?.focus();
}

function close() {
  visible.value = false;
}

async function execute(action: TabAction) {
  if (running.value) return;
  const path = targetPath.value;
  close();
  running.value = true;
  try {
    await runAction(action, path);
  } catch (error) {
    console.error("标签页操作失败", error);
    ElMessage.error("标签页操作失败，请重试");
  } finally {
    running.value = false;
  }
}

function handleOutside(event: Event) {
  if (visible.value && !menuRef.value?.contains(event.target as Node)) close();
}

/** 方向键在可用菜单项间移动；Escape、Tab 或页面滚动时收起菜单。 */
function handleKeydown(event: KeyboardEvent) {
  if (event.key === "Escape" || event.key === "Tab") {
    close();
    return;
  }
  if (!["ArrowDown", "ArrowUp"].includes(event.key)) return;
  event.preventDefault();
  const buttons = Array.from(menuRef.value?.querySelectorAll<HTMLButtonElement>("button:not(:disabled)") ?? []);
  if (!buttons.length) return;
  const index = buttons.indexOf(document.activeElement as HTMLButtonElement);
  buttons[(index + (event.key === "ArrowDown" ? 1 : -1) + buttons.length) % buttons.length].focus();
}

watch(() => route.fullPath, close);
onMounted(() => {
  document.addEventListener("pointerdown", handleOutside, true);
  document.addEventListener("scroll", handleOutside, true);
  window.addEventListener("resize", close);
});
onUnmounted(() => {
  document.removeEventListener("pointerdown", handleOutside, true);
  document.removeEventListener("scroll", handleOutside, true);
  window.removeEventListener("resize", close);
});
defineExpose({ open });
</script>

<style scoped lang="scss">
.tab-context-menu {
  position: fixed;
  z-index: 3000;
  min-width: 150px;
  padding: 5px 0;
  background: var(--el-bg-color-overlay);
  border: 1px solid var(--el-border-color-light);
  border-radius: 6px;
  box-shadow: var(--el-box-shadow-light);
}
.tab-context-item {
  display: flex;
  gap: 8px;
  align-items: center;
  width: 100%;
  padding: 9px 16px;
  font: inherit;
  font-size: 14px;
  color: var(--el-text-color-regular);
  text-align: left;
  cursor: pointer;
  background: transparent;
  border: none;
  &:hover,
  &:focus-visible {
    color: var(--el-color-primary);
    outline: none;
    background: var(--el-color-primary-light-9);
  }
  &:disabled {
    color: var(--el-text-color-disabled);
    cursor: not-allowed;
    background: transparent;
  }
  &.has-divider {
    border-top: 1px solid var(--el-border-color-lighter);
  }
}
</style>
