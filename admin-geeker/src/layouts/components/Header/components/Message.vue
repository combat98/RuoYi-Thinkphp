<template>
  <div class="message">
    <el-popover v-model:visible="visible" placement="bottom-end" :width="320" trigger="click" @show="load">
      <template #reference>
        <el-badge :value="unread" :hidden="unread === 0" :max="99" class="item">
          <button class="message-trigger" aria-label="通知公告">
            <i class="iconfont icon-xiaoxi toolBar-icon"></i>
          </button>
        </el-badge>
      </template>
      <div class="message-actions">
        <strong>通知公告</strong>
        <div>
          <el-button link type="primary" :disabled="busy || !unreadLoaded.length" @click="markLoadedRead">本页已读</el-button>
          <el-button link type="primary" :disabled="busy" @click="load">刷新</el-button>
        </div>
      </div>
      <el-alert v-if="error" :title="error" type="error" :closable="false" show-icon />
      <div v-if="loading && !notices.length" class="message-empty">正在加载通知…</div>
      <div v-else-if="notices.length" class="message-list" :aria-busy="busy">
        <button
          v-for="item in notices"
          :key="item.noticeId"
          class="message-item"
          :class="{ 'is-read': item.isRead }"
          :disabled="busy"
          @click="openNotice(item)"
        >
          <el-tag size="small" :type="String(item.noticeType) === '1' ? 'warning' : 'success'">
            {{ String(item.noticeType) === "1" ? "通知" : "公告" }}
          </el-tag>
          <span class="message-content">
            <span class="message-title">{{ item.noticeTitle }}</span>
            <span class="message-date">{{ item.createTime || "—" }}</span>
          </span>
          <span v-if="!item.isRead" class="unread-dot" aria-label="未读" />
        </button>
      </div>
      <div v-else class="message-empty">
        <img src="@/assets/images/notData.png" alt="" />
        <div>暂无通知公告</div>
      </div>
    </el-popover>
    <NoticeDetail ref="detailRef" />
  </div>
</template>

<script setup lang="ts">
import { onMounted, onUnmounted, ref } from "vue";

import type { HeaderNotice } from "@/api/modules/notifications";
import NoticeDetail from "@/components/NoticeDetail/index.vue";

import { useHeaderNotices } from "./useHeaderNotices";

const visible = ref(false);
const detailRef = ref<InstanceType<typeof NoticeDetail>>();
const { notices, unread, loading, busy, error, unreadLoaded, load, preview, markLoadedRead } = useHeaderNotices();
let timer: ReturnType<typeof setInterval> | undefined;

/** 详情沿用 Geeker 抽屉；获取成功后才收起通知面板。 */
async function openNotice(item: HeaderNotice) {
  const detail = await preview(item);
  if (!detail) return;
  visible.value = false;
  detailRef.value?.open(detail);
}

onMounted(() => {
  void load();
  // 打开面板会立即刷新；后台仅每分钟同步红点，隐藏浏览器页不继续轮询。
  timer = setInterval(() => {
    if (!document.hidden) void load();
  }, 60_000);
});
onUnmounted(() => {
  if (timer !== undefined) clearInterval(timer);
});
</script>

<style scoped lang="scss">
.message-trigger {
  padding: 0;
  color: inherit;
  cursor: pointer;
  background: transparent;
  border: none;
}
.message-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--el-border-color-light);
}
.unread-dot {
  flex-shrink: 0;
  width: 6px;
  height: 6px;
  margin-left: auto;
  background: var(--el-color-danger);
  border-radius: 50%;
}
.is-read .message-title {
  color: var(--el-text-color-secondary);
}
.message-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 260px;
  line-height: 45px;
}
.message-list {
  display: flex;
  flex-direction: column;
  max-height: 420px;
  overflow-y: auto;
  .message-item {
    display: flex;
    gap: 10px;
    align-items: center;
    width: 100%;
    padding: 14px 0;
    font: inherit;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: none;
    border-bottom: 1px solid var(--el-border-color-light);
    &:last-child {
      border: none;
    }
    .el-tag {
      flex-shrink: 0;
    }
    .message-content {
      display: flex;
      flex: 1;
      flex-direction: column;
      min-width: 0;
      .message-title {
        margin-bottom: 5px;
        overflow-wrap: anywhere;
      }
      .message-date {
        font-size: 12px;
        color: var(--el-text-color-secondary);
      }
    }
  }
}
</style>
