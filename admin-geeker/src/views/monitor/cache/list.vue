<template>
  <div class="geeker-page cache-list-layout">
    <div class="table-box">
      <ProTable
        :columns="nameColumns"
        :data="cacheNames"
        :loading="loading"
        :pagination="false"
        row-key="cacheName"
        highlight-current-row
        @row-click="getCacheKeys"
        @refresh="refreshCacheNames"
      >
        <template #tableHeader><strong>缓存列表</strong></template>
        <template #cacheName="scope">{{ nameFormatter(scope.row) }}</template>
        <template #operation="scope"
          ><el-button link type="primary" icon="Delete" @click.stop="handleClearCacheName(scope.row)">清理</el-button></template
        >
      </ProTable>
    </div>
    <div class="table-box">
      <ProTable
        :columns="keyColumns"
        :data="cacheKeyRows"
        :loading="subLoading"
        :pagination="false"
        row-key="cacheKey"
        highlight-current-row
        @row-click="row => handleCacheValue(row.cacheKey)"
        @refresh="refreshCacheKeys"
      >
        <template #tableHeader><strong>缓存键名</strong></template>
        <template #cacheKey="scope">{{ keyFormatter(scope.row.cacheKey) }}</template>
        <template #operation="scope"
          ><el-button link type="primary" icon="Delete" @click.stop="handleClearCacheKey(scope.row.cacheKey)"
            >清理</el-button
          ></template
        >
      </ProTable>
    </div>
    <section class="card cache-value">
      <div class="geeker-panel-heading">
        缓存内容 <el-button type="danger" plain icon="Delete" @click="handleClearCacheAll">清理全部</el-button>
      </div>
      <el-form :model="cacheForm" label-width="90px" label-suffix=" :">
        <el-form-item label="缓存名称"><el-input :model-value="cacheForm.cacheName" readonly /></el-form-item>
        <el-form-item label="缓存键名"><el-input :model-value="cacheForm.cacheKey" readonly /></el-form-item>
        <el-form-item label="缓存内容"
          ><el-input :model-value="cacheForm.cacheValue" type="textarea" :rows="14" readonly
        /></el-form-item>
      </el-form>
    </section>
  </div>
</template>

<script setup name="CacheList">
import { ref, computed, getCurrentInstance } from "vue";

import ProTable from "@/components/ProTable/index.vue";

import { listCacheName, listCacheKey, getCacheValue, clearCacheName, clearCacheKey, clearCacheAll } from "@/api/monitor/cache";

const { proxy } = getCurrentInstance();

const cacheNames = ref([]);
const cacheKeys = ref([]);
const cacheForm = ref({});
const loading = ref(true);
const subLoading = ref(false);
const nowCacheName = ref("");
// 字符串键列表转换为稳定行对象，让 Geeker 表格的行标识与列配置保持一致。
const cacheKeyRows = computed(() => cacheKeys.value.map(cacheKey => ({ cacheKey })));
const nameColumns = [
  { type: "index", label: "序号", width: 65 },
  { prop: "cacheName", label: "缓存名称", minWidth: 150 },
  { prop: "remark", label: "备注", minWidth: 130 },
  { prop: "operation", label: "操作", width: 85, fixed: "right" }
];
const keyColumns = [
  { type: "index", label: "序号", width: 65 },
  { prop: "cacheKey", label: "缓存键名", minWidth: 180 },
  { prop: "operation", label: "操作", width: 85, fixed: "right" }
];

/** 查询缓存名称列表 */
function getCacheNames() {
  loading.value = true;
  listCacheName()
    .then(response => {
      cacheNames.value = response.data;
    })
    .catch(error => {
      console.error("加载缓存列表失败", error);
    })
    .finally(() => {
      loading.value = false;
    });
}

/** 刷新缓存名称列表 */
function refreshCacheNames() {
  getCacheNames();
}

/** 清理指定名称缓存 */
function handleClearCacheName(row) {
  clearCacheName(row.cacheName).then(() => {
    proxy.$modal.msgSuccess("清理缓存名称[" + row.cacheName + "]成功");
    getCacheKeys();
  });
}

/** 查询缓存键名列表 */
function getCacheKeys(row) {
  const cacheName = row !== undefined ? row.cacheName : nowCacheName.value;
  if (cacheName === "") {
    return;
  }
  subLoading.value = true;
  listCacheKey(cacheName)
    .then(response => {
      cacheKeys.value = response.data;
      nowCacheName.value = cacheName;
    })
    .catch(error => {
      console.error("加载缓存键名失败", error);
    })
    .finally(() => {
      subLoading.value = false;
    });
}

/** 刷新缓存键名列表 */
function refreshCacheKeys() {
  getCacheKeys();
}

/** 清理指定键名缓存 */
function handleClearCacheKey(cacheKey) {
  clearCacheKey(cacheKey).then(() => {
    proxy.$modal.msgSuccess("清理缓存键名[" + cacheKey + "]成功");
    getCacheKeys();
  });
}

/** 列表前缀去除 */
function nameFormatter(row) {
  return row.cacheName.replace(":", "");
}

/** 键名前缀去除 */
function keyFormatter(cacheKey) {
  return cacheKey.replace(nowCacheName.value, "");
}

/** 查询缓存内容详细 */
function handleCacheValue(cacheKey) {
  getCacheValue(nowCacheName.value, cacheKey).then(response => {
    cacheForm.value = response.data;
  });
}

/** 清理全部缓存 */
function handleClearCacheAll() {
  clearCacheAll().then(() => {
    proxy.$modal.msgSuccess("清理全部缓存成功");
  });
}

getCacheNames();
</script>

<style scoped lang="scss">
.cache-list-layout {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  height: 100%;
}
.cache-value {
  overflow: auto;
}

@media (width <= 1200px) {
  .cache-list-layout {
    grid-template-columns: minmax(0, 1fr);
    height: auto;
  }
  .cache-list-layout > .table-box {
    height: 380px;
  }
}
</style>
