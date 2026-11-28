<template>
  <div class="geeker-page geeker-page-scroll druid-page">
    <section class="card pool-panel" :aria-busy="poolLoading">
      <div class="geeker-panel-heading">
        <el-icon><Coin /></el-icon>数据库连接池监控
        <el-button :icon="Refresh" :disabled="poolLoading" circle aria-label="刷新连接池" @click="loadPool" />
      </div>
      <div class="monitor-subtitle">
        <template v-if="pool">
          数据源 {{ pool.name }} · {{ pool.driver }}
          <el-tag :type="poolError ? 'warning' : pool.healthy ? 'success' : 'danger'" size="small">
            {{ poolError ? "待更新" : pool.healthy ? "正常" : "异常" }}
          </el-tag>
          · 更新于 {{ updatedAt }}
        </template>
        <template v-else>实时查看数据库连接使用情况</template>
        <span>（每 10 秒自动刷新）</span>
      </div>
      <el-alert v-if="poolError" :title="poolError" type="error" show-icon :closable="false" />
      <el-descriptions v-if="pool" :column="2" border class="pool-metrics">
        <el-descriptions-item v-for="item in poolMetrics" :key="item.label" :label="item.label">
          {{ item.value }}
        </el-descriptions-item>
      </el-descriptions>
      <el-empty v-else :description="poolLoading ? '正在获取连接池信息' : '暂无连接池数据'" />
    </section>
    <section class="card table-overview">
      <div class="geeker-panel-heading">
        <el-icon><DataAnalysis /></el-icon>数据表监控
      </div>
      <div class="monitor-subtitle">当前库 {{ monitor?.database || "—" }} · 以下统计随表名筛选更新</div>
      <div class="table-summary">
        <div v-for="item in summary" :key="item.label" class="summary-item">
          <span>{{ item.label }}</span
          ><strong>{{ item.value }}</strong>
        </div>
      </div>
    </section>
    <div class="table-box database-tables" :aria-busy="tableLoading">
      <ProTable
        :columns="columns"
        :data="pagedTables"
        :pagination="false"
        row-key="tableName"
        :tool-button="['refresh', 'setting', 'search']"
        @refresh="loadTables"
      >
        <template #search>
          <!-- 表单直接复用业务搜索布局，避免嵌套表单规则把每个按钮拉成整行。 -->
          <el-form class="card table-search geeker-query" label-suffix=" :" inline @submit.prevent="searchTables">
            <el-form-item label="表名称">
              <el-input v-model="tableName" placeholder="请输入表名称" clearable :disabled="tableLoading" />
            </el-form-item>
            <el-form-item class="geeker-query-actions">
              <el-button type="primary" :icon="Search" :disabled="tableLoading" native-type="submit">搜索</el-button>
              <el-button :icon="Refresh" :disabled="tableLoading" @click="resetSearch">重置</el-button>
            </el-form-item>
          </el-form>
        </template>
        <template #tableHeader><strong>数据表列表</strong></template>
        <template #append><el-alert v-if="tableError" :title="tableError" type="error" show-icon :closable="false" /></template>
        <template #rowNumber="{ $index }">{{ (page - 1) * limit + $index + 1 }}</template>
        <template #tableRows="{ row }">{{ formatNumber(row.tableRows) }}</template>
        <template #dataLength="{ row }">{{ formatBytes(row.dataLength) }}</template>
        <template #indexLength="{ row }">{{ formatBytes(row.indexLength) }}</template>
        <template #totalLength="{ row }">{{ formatBytes(row.totalLength) }}</template>
        <template #pagination><Pagination v-model:page="page" v-model:limit="limit" :total="tables.length" /></template>
      </ProTable>
    </div>
  </div>
</template>

<script setup lang="ts" name="Druid">
import { Coin, DataAnalysis, Refresh, Search } from "@element-plus/icons-vue";
import { computed } from "vue";

import Pagination from "@/components/Pagination/index.vue";
import ProTable from "@/components/ProTable/index.vue";
import type { ColumnProps } from "@/components/ProTable/interface";

import { formatBytes, formatNumber, useDatabaseMonitor } from "./useDatabaseMonitor";

const {
  pool,
  poolLoading,
  poolError,
  updatedAt,
  monitor,
  tableLoading,
  tableError,
  tableName,
  page,
  limit,
  tables,
  pagedTables,
  loadPool,
  loadTables,
  searchTables,
  resetSearch
} = useDatabaseMonitor();

const poolMetrics = computed(() => [
  { label: "最大连接数", value: pool.value?.maxOpenConnections ?? "—" },
  { label: "当前连接数", value: pool.value?.openConnections ?? "—" },
  { label: "使用中", value: pool.value?.inUse ?? "—" },
  { label: "空闲", value: pool.value?.idle ?? "—" },
  { label: "累计连接次数", value: pool.value?.totalConnections ?? "—" },
  { label: "历史最大连接", value: pool.value?.maxLifetimeClosed ?? "—" },
  { label: "中断连接", value: pool.value?.waitCount ?? "—" },
  { label: "慢查询", value: pool.value?.slowQueries ?? "—" }
]);
const summary = computed(() => [
  { label: "表数量", value: formatNumber(monitor.value?.tableCount) },
  { label: "总行数", value: formatNumber(monitor.value?.totalRows) },
  { label: "数据大小", value: formatBytes(monitor.value?.dataSize) },
  { label: "索引大小", value: formatBytes(monitor.value?.indexSize) },
  { label: "总占用", value: formatBytes(monitor.value?.totalSize) }
]);
const columns: ColumnProps[] = [
  { prop: "rowNumber", label: "序号", width: 70 },
  { prop: "tableName", label: "表名称", minWidth: 180 },
  { prop: "tableComment", label: "表注释", minWidth: 160 },
  { prop: "engine", label: "引擎", width: 100 },
  { prop: "tableRows", label: "行数", minWidth: 100 },
  { prop: "dataLength", label: "数据大小", minWidth: 110 },
  { prop: "indexLength", label: "索引大小", minWidth: 110 },
  { prop: "totalLength", label: "总大小", minWidth: 110 },
  { prop: "tableCollation", label: "字符集", minWidth: 180 },
  { prop: "createTime", label: "创建时间", minWidth: 180 },
  { prop: "updateTime", label: "更新时间", minWidth: 180 }
];
</script>

<style scoped lang="scss">
.pool-panel,
.table-overview {
  margin-bottom: 10px;
}
.monitor-subtitle {
  margin-bottom: 16px;
  font-size: 13px;
  line-height: 24px;
  color: var(--el-text-color-secondary);
}
.pool-metrics {
  margin-top: 16px;
}
.table-summary {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
  gap: 12px;
}
.summary-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px;
  background: var(--el-fill-color-light);
  border-radius: 6px;
  span {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }
  strong {
    font-size: 22px;
    color: var(--el-text-color-primary);
  }
}
.database-tables {
  min-height: 540px;
}
</style>
