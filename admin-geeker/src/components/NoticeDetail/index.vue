<template>
  <el-drawer v-model="visible" title="公告详情" size="min(760px, 100vw)" class="geeker-form-drawer" :before-close="handleClose">
    <div v-loading="loading">
      <template v-if="detail">
        <h2 class="notice-title">{{ detail.noticeTitle }}</h2>
        <el-descriptions :column="2" border>
          <el-descriptions-item label="公告类型">{{ detail.noticeType === "1" ? "通知" : "公告" }}</el-descriptions-item>
          <el-descriptions-item label="发布状态"
            ><el-tag :type="isStatusNormal ? 'success' : 'info'">{{
              isStatusNormal ? "正常" : "关闭"
            }}</el-tag></el-descriptions-item
          >
          <el-descriptions-item label="创建者">{{ detail.createBy || "—" }}</el-descriptions-item>
          <el-descriptions-item label="创建时间">{{ detail.createTime || "—" }}</el-descriptions-item>
        </el-descriptions>
        <article v-if="hasContent" class="notice-content" v-html="detail.noticeContent" />
        <el-empty v-else description="暂无公告内容" />
      </template>
      <el-empty v-else-if="!loading" description="暂无公告数据" />
    </div>
    <template #footer><el-button @click="handleClose">关闭</el-button></template>
  </el-drawer>
</template>

<script setup>
import { ref, computed } from "vue";
import { getNotice } from "@/api/system/notice";

const visible = ref(false);
const loading = ref(false);
const detail = ref(null);

const isStatusNormal = computed(() => {
  const status = detail.value && detail.value.status;
  return status === "0" || status === 0;
});

const hasContent = computed(() => {
  const content = detail.value && detail.value.noticeContent;
  return content != null && String(content).trim() !== "";
});

function open(payload) {
  let id = null;
  let preset = null;
  if (payload != null && typeof payload === "object") {
    id = payload.noticeId;
    if (payload.noticeContent != null) {
      preset = payload;
    }
  } else {
    id = payload;
  }
  visible.value = true;
  if (preset) {
    detail.value = preset;
    return;
  }
  if (id == null || id === "") {
    detail.value = null;
    return;
  }
  loading.value = true;
  detail.value = null;
  getNotice(id)
    .then(res => {
      detail.value = res.data;
    })
    .catch(() => {
      detail.value = null;
    })
    .finally(() => {
      loading.value = false;
    });
}

function handleClose() {
  visible.value = false;
  detail.value = null;
  loading.value = false;
}

defineExpose({
  open
});
</script>

<style scoped lang="scss">
.notice-title {
  margin: 0 0 22px;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.notice-content {
  margin-top: 24px;
  line-height: 1.8;
  color: var(--el-text-color-regular);
  overflow-wrap: anywhere;
}
.notice-content :deep(img) {
  max-width: 100%;
  height: auto;
}
.notice-content :deep(table) {
  width: 100%;
  border-collapse: collapse;
}
.notice-content :deep(th),
.notice-content :deep(td) {
  padding: 10px;
  border: 1px solid var(--el-border-color);
}
.notice-content :deep(a) {
  color: var(--el-color-primary);
}
</style>
