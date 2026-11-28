<template>
  <div class="app-container">
    <el-card shadow="never" v-loading="poolLoading" class="mb16">
      <template #header>
        <div class="pool-card-header">
          <div>
            <strong>数据库连接池监控</strong>
            <span class="pool-subtitle" v-if="pool">
              数据源 {{ pool.name }} · {{ pool.driver }} ·
              <el-tag size="small" :type="pool.healthy ? 'success' : 'danger'" class="pool-status-tag">
                {{ pool.healthy ? '正常' : '异常' }}
              </el-tag>
              · 更新于 {{ poolUpdatedAt }}
            </span>
            <span class="pool-subtitle" v-else>实时查看数据库连接使用情况</span>
          </div>
          <el-button icon="Refresh" :loading="poolLoading" @click="loadPoolInfo">刷新</el-button>
        </div>
      </template>

      <el-alert v-if="poolError" :title="poolError" type="error" show-icon :closable="false" class="pool-alert" />

      <div v-if="pool" class="pool-metric-table">
        <table cellspacing="0">
          <tbody>
            <tr v-for="(row, index) in poolPairRows" :key="index">
              <td class="metric-label">{{ row.left.label }}</td>
              <td class="metric-value">{{ row.left.value }}</td>
              <td class="metric-label">{{ row.right?.label || '' }}</td>
              <td class="metric-value">{{ row.right?.value ?? '' }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <el-empty v-else-if="!poolLoading && !poolError" description="暂无连接池数据" />
    </el-card>

    <el-card shadow="never" v-loading="tableLoading">
      <template #header>
        <div class="table-monitor-header">
          <div class="table-monitor-title">
            <strong>数据表监控</strong>
            <span class="pool-subtitle">
              当前库 {{ tableMonitor.database || '-' }}，共 {{ tableMonitor.tableCount || 0 }} 张表
            </span>
          </div>
          <div class="table-monitor-stats">
            <div v-for="item in tableSummary" :key="item.label" class="summary-item">
              <div class="pool-stat-label">{{ item.label }}</div>
              <div class="pool-stat-value">{{ item.value }}</div>
            </div>
            <el-button icon="Refresh" :loading="tableLoading" @click="getList">刷新</el-button>
          </div>
        </div>
      </template>

      <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" class="table-search">
        <el-form-item label="表名称" prop="tableName">
          <el-input
            v-model="queryParams.tableName"
            placeholder="请输入表名称"
            clearable
            style="width: 200px"
            @keyup.enter="handleQuery"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
          <el-button icon="Refresh" @click="resetQuery">重置</el-button>
        </el-form-item>
      </el-form>

      <el-row :gutter="10" class="mb8">
        <right-toolbar v-model:showSearch="showSearch" @queryTable="getList"></right-toolbar>
      </el-row>

      <el-table :data="pagedTables" style="width: 100%;">
        <el-table-column label="序号" width="55" type="index" align="center">
          <template #default="scope">
            <span>{{ (pageNum - 1) * pageSize + scope.$index + 1 }}</span>
          </template>
        </el-table-column>
        <el-table-column label="表名称" align="center" prop="tableName" :show-overflow-tooltip="true" min-width="160" />
        <el-table-column label="表注释" align="center" prop="tableComment" :show-overflow-tooltip="true" min-width="140" />
        <el-table-column label="引擎" align="center" prop="engine" width="90" />
        <el-table-column label="行数" align="center" prop="tableRows" width="100">
          <template #default="scope">
            <span>{{ formatNumber(scope.row.tableRows) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="数据大小" align="center" prop="dataLength" width="110">
          <template #default="scope">
            <span>{{ formatBytes(scope.row.dataLength) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="索引大小" align="center" prop="indexLength" width="110">
          <template #default="scope">
            <span>{{ formatBytes(scope.row.indexLength) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="总大小" align="center" prop="totalLength" width="110">
          <template #default="scope">
            <span>{{ formatBytes(scope.row.totalLength) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="字符集" align="center" prop="tableCollation" :show-overflow-tooltip="true" min-width="150" />
        <el-table-column label="创建时间" align="center" prop="createTime" width="180" />
        <el-table-column label="更新时间" align="center" prop="updateTime" width="180" />
      </el-table>

      <pagination
        v-show="total > 0"
        :total="total"
        v-model:page="pageNum"
        v-model:limit="pageSize"
      />
    </el-card>
  </div>
</template>

<script setup name="Druid">
import { getDatabasePoolInfo, getDatabaseTables } from '@/api/monitor/druid'

const { proxy } = getCurrentInstance()

const pool = ref(null)
const poolLoading = ref(false)
const poolError = ref('')
const poolUpdatedAt = ref('')
let refreshTimer

const tableLoading = ref(false)
const showSearch = ref(true)
const tableList = ref([])
const total = ref(0)
const pageNum = ref(1)
const pageSize = ref(10)
const tableMonitor = ref({
  database: '',
  tableCount: 0,
  totalRows: 0,
  totalSize: 0,
  dataSize: 0,
  indexSize: 0
})
const queryParams = reactive({
  tableName: undefined
})

const poolMetrics = computed(() => [
  { label: '最大连接数', value: pool.value?.maxOpenConnections ?? '-' },
  { label: '当前连接数', value: pool.value?.openConnections ?? '-' },
  { label: '使用中', value: pool.value?.inUse ?? '-' },
  { label: '空闲', value: pool.value?.idle ?? '-' },
  { label: '累计连接次数', value: pool.value?.totalConnections ?? 0 },
  { label: '历史最大连接', value: pool.value?.maxLifetimeClosed ?? 0 },
  { label: '中断连接', value: pool.value?.waitCount ?? 0 },
  { label: '慢查询', value: pool.value?.slowQueries ?? 0 }
])

const poolPairRows = computed(() => {
  const rows = []
  const list = poolMetrics.value
  for (let i = 0; i < list.length; i += 2) {
    rows.push({
      left: list[i],
      right: list[i + 1] || null
    })
  }
  return rows
})

const tableSummary = computed(() => [
  { label: '表数量', value: tableMonitor.value.tableCount ?? 0 },
  { label: '总行数', value: formatNumber(tableMonitor.value.totalRows) },
  { label: '数据大小', value: formatBytes(tableMonitor.value.dataSize) },
  { label: '总占用', value: formatBytes(tableMonitor.value.totalSize) }
])

const pagedTables = computed(() =>
  tableList.value.slice((pageNum.value - 1) * pageSize.value, pageNum.value * pageSize.value)
)

function formatNumber(value) {
  const num = Number(value || 0)
  return Number.isFinite(num) ? num.toLocaleString('zh-CN') : '0'
}

function formatBytes(bytes) {
  const size = Number(bytes || 0)
  if (!Number.isFinite(size) || size <= 0) return '0 B'
  const units = ['B', 'KB', 'MB', 'GB', 'TB']
  const index = Math.min(Math.floor(Math.log(size) / Math.log(1024)), units.length - 1)
  const value = size / Math.pow(1024, index)
  return `${value.toFixed(index === 0 ? 0 : 2)} ${units[index]}`
}

async function loadPoolInfo() {
  if (poolLoading.value) return
  poolLoading.value = true
  try {
    const response = await getDatabasePoolInfo()
    pool.value = response.data
    poolUpdatedAt.value = new Date().toLocaleString('zh-CN')
    poolError.value = ''
  } catch (err) {
    poolError.value = '获取数据库连接池信息失败，请稍后重试'
  } finally {
    poolLoading.value = false
  }
}

async function getList() {
  tableLoading.value = true
  try {
    const response = await getDatabaseTables({ tableName: queryParams.tableName })
    const data = response.data || {}
    tableMonitor.value = {
      database: data.database || '',
      tableCount: data.tableCount || 0,
      totalRows: data.totalRows || 0,
      totalSize: data.totalSize || 0,
      dataSize: data.dataSize || 0,
      indexSize: data.indexSize || 0
    }
    tableList.value = data.tables || []
    total.value = tableList.value.length
  } catch (err) {
    tableList.value = []
    total.value = 0
    proxy.$modal.msgError('获取数据表监控信息失败')
  } finally {
    tableLoading.value = false
  }
}

function handleQuery() {
  pageNum.value = 1
  getList()
}

function resetQuery() {
  proxy.resetForm('queryRef')
  queryParams.tableName = undefined
  handleQuery()
}

onMounted(() => {
  loadPoolInfo()
  getList()
  refreshTimer = window.setInterval(loadPoolInfo, 10000)
})

onUnmounted(() => window.clearInterval(refreshTimer))
</script>

<style scoped>
.mb16 { margin-bottom: 16px; }
.pool-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}
.pool-subtitle { display: block; margin-top: 6px; color: var(--el-text-color-secondary); font-size: 13px; }
.pool-status-tag { vertical-align: middle; margin: 0 2px; }
.pool-alert { margin-bottom: 12px; }
.pool-metric-table {
  width: 100%;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 4px;
  overflow: hidden;
}
.pool-metric-table table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
.pool-metric-table td {
  padding: 10px 12px;
  border-right: 1px solid var(--el-border-color-lighter);
  border-bottom: 1px solid var(--el-border-color-lighter);
  font-size: 13px;
  line-height: 1.3;
}
.pool-metric-table tr:last-child td {
  border-bottom: none;
}
.pool-metric-table td:last-child {
  border-right: none;
}
.pool-metric-table .metric-label {
  width: 22%;
  color: var(--el-text-color-regular);
  background: var(--el-fill-color-light);
}
.pool-metric-table .metric-value {
  width: 28%;
  color: var(--el-text-color-primary);
}
.pool-stat-label { color: var(--el-text-color-secondary); font-size: 13px; }
.pool-stat-value { margin-top: 4px; font-size: 20px; font-weight: 600; line-height: 1.2; }
.table-monitor-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}
.table-monitor-title { min-width: 220px; }
.table-monitor-stats {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  flex: 1;
  justify-content: flex-end;
}
.summary-item {
  min-width: 110px;
  padding: 8px 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 4px;
  background: var(--el-fill-color-blank);
  text-align: center;
}
.table-search { margin-bottom: 8px; }
</style>
