<script setup lang="ts">
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import MonitorPage from '../shared/MonitorPage.vue'
import DatabaseTables from './DatabaseTables.vue'
import {
  fetchDatabaseMonitor,
  type DatabaseMonitorData,
} from './api'

function poolMetrics(data: DatabaseMonitorData) {
  return {
    最大连接数: data.maxOpenConnections,
    当前连接数: data.openConnections,
    使用中: data.inUse,
    空闲: data.idle,
    累计连接: data.totalConnections,
    历史最大连接: data.maxIdleClosed,
    中断连接: data.waitCount,
    慢查询: data.slowQueries,
  }
}
</script>

<template>
  <MonitorPage title="数据库监控" :load="fetchDatabaseMonitor">
    <template #default="{ data }">
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center gap-3">
            数据库连接池
            <Badge
              :variant="(data as DatabaseMonitorData).healthy ? 'secondary' : 'destructive'"
            >
              {{ (data as DatabaseMonitorData).healthy ? '正常' : '异常' }}
            </Badge>
          </CardTitle>
          <p class="text-sm text-muted-foreground">
            {{ (data as DatabaseMonitorData).name }} ·
            {{ (data as DatabaseMonitorData).driver }}
          </p>
        </CardHeader>
        <CardContent class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div
            v-for="(value, key) in poolMetrics(data as DatabaseMonitorData)"
            :key="key"
            class="rounded-md bg-muted/40 p-4"
          >
            <p class="text-sm text-muted-foreground">
              {{ key }}
            </p>
            <p class="mt-2 text-xl font-semibold">
              {{ value ?? '—' }}
            </p>
          </div>
        </CardContent>
      </Card>
      <Card class="mt-4">
        <CardHeader>
          <CardTitle>数据表监控</CardTitle>
        </CardHeader>
        <CardContent>
          <DatabaseTables />
        </CardContent>
      </Card>
    </template>
  </MonitorPage>
</template>
