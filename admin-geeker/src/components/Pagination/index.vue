<template>
  <GeekerPagination
    v-show="!hidden"
    :pageable="pageable"
    :handle-size-change="handleSizeChange"
    :handle-current-change="handleCurrentChange"
  />
</template>

<script setup lang="ts">
import { computed } from "vue";

import GeekerPagination from "@/components/ProTable/components/Pagination.vue";

// 若依分页字段仅在入口转换，视觉和交互直接复用 Geeker 原生分页组件。
const props = withDefaults(defineProps<{ total: number; page?: number; limit?: number; hidden?: boolean }>(), {
  page: 1,
  limit: 10,
  hidden: false
});
const emit = defineEmits<{
  "update:page": [page: number];
  "update:limit": [limit: number];
  pagination: [pageable: { page: number; limit: number }];
}>();
const pageable = computed(() => ({ pageNum: props.page, pageSize: props.limit, total: props.total }));

/** 改变每页条数后回到第一页，避免后端查询落在不存在的页码。 */
function handleSizeChange(limit: number) {
  emit("update:page", 1);
  emit("update:limit", limit);
  emit("pagination", { page: 1, limit });
}

function handleCurrentChange(page: number) {
  emit("update:page", page);
  emit("pagination", { page, limit: props.limit });
}
</script>
