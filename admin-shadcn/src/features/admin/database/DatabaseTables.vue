<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { messageOf } from '@/services/api/http.api'
import {
  fetchDatabaseTables,
  type DatabaseTablesPayload,
} from './api'

function bytes(value: unknown) {
  const size = Number(value)
  if (!Number.isFinite(size) || size < 1)
    return '0 B'
  const index = Math.min(4, Math.floor(Math.log(size) / Math.log(1024)))
  return `${(size / 1024 ** index).toFixed(index ? 2 : 0)} ${['B', 'KB', 'MB', 'GB', 'TB'][index]}`
}

const tableState = ref<DatabaseTablesPayload>({ tables: [] })
const tableName = ref('')
const page = ref(1)
const limit = 10
const tableLoading = ref(false)

const summary = computed(() => ({
  表数量: tableState.value.tableCount,
  总行数: tableState.value.totalRows,
  数据大小: bytes(tableState.value.dataSize),
  索引大小: bytes(tableState.value.indexSize),
  总占用: bytes(tableState.value.totalSize),
}))

const pagedTables = computed(() =>
  (tableState.value.tables || []).slice(
    (page.value - 1) * limit,
    page.value * limit,
  ),
)

/** 按表名筛选并刷新表统计。 */
async function loadTables() {
  tableLoading.value = true
  try {
    const result = await fetchDatabaseTables(tableName.value.trim())
    tableState.value = result.data || { tables: [] }
    page.value = 1
  }
  catch (failure) {
    toast.error(messageOf(failure))
  }
  finally {
    tableLoading.value = false
  }
}

onMounted(() => {
  void loadTables()
})

defineExpose({ loadTables })
</script>

<template>
  <div class="space-y-4">
    <div class="grid gap-3 sm:grid-cols-5">
      <div
        v-for="(value, key) in summary"
        :key="key"
        class="rounded-md border p-3"
      >
        <p class="text-sm text-muted-foreground">
          {{ key }}
        </p>
        <p class="mt-1 font-semibold">
          {{ value ?? '—' }}
        </p>
      </div>
    </div>
    <form class="flex flex-wrap gap-2" @submit.prevent="loadTables">
      <Input
        v-model="tableName"
        placeholder="搜索表名称"
        class="w-64"
      />
      <Button :disabled="tableLoading">
        搜索
      </Button>
      <Button
        type="button"
        variant="outline"
        @click="
          () => {
            tableName = ''
            loadTables()
          }
        "
      >
        重置
      </Button>
    </form>
    <div class="overflow-x-auto">
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>表名称</TableHead>
            <TableHead>表注释</TableHead>
            <TableHead>引擎</TableHead>
            <TableHead>行数</TableHead>
            <TableHead>数据大小</TableHead>
            <TableHead>索引大小</TableHead>
            <TableHead>总大小</TableHead>
            <TableHead>字符集</TableHead>
            <TableHead>创建时间</TableHead>
            <TableHead>更新时间</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow
            v-for="table in pagedTables"
            :key="table.tableName"
          >
            <TableCell>{{ table.tableName }}</TableCell>
            <TableCell>{{ table.tableComment }}</TableCell>
            <TableCell>{{ table.engine }}</TableCell>
            <TableCell>{{ table.tableRows }}</TableCell>
            <TableCell>{{ bytes(table.dataLength) }}</TableCell>
            <TableCell>{{ bytes(table.indexLength) }}</TableCell>
            <TableCell>{{ bytes(table.totalLength) }}</TableCell>
            <TableCell>{{ table.tableCollation }}</TableCell>
            <TableCell>{{ table.createTime }}</TableCell>
            <TableCell>{{ table.updateTime }}</TableCell>
          </TableRow>
        </TableBody>
      </Table>
    </div>
    <div class="flex items-center justify-between text-sm">
      <span>
        共 {{ tableState.tables?.length || 0 }} 张表，统计随筛选更新
      </span>
      <div class="flex gap-2">
        <Button
          variant="outline"
          size="sm"
          :disabled="page <= 1"
          @click="page--"
        >
          上一页
        </Button>
        <Button
          variant="outline"
          size="sm"
          :disabled="page * limit >= (tableState.tables?.length || 0)"
          @click="page++"
        >
          下一页
        </Button>
      </div>
    </div>
  </div>
</template>
