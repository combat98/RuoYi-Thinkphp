<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Progress } from '@/components/ui/progress'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import MonitorPage from '../shared/MonitorPage.vue'
import { fetchServerMonitor, type ServerMonitorData } from './api'

function percent(value: unknown) {
  return Math.min(100, Math.max(0, Number(value) || 0))
}

/** 将服务监控快照整理为信息卡片。 */
function serverCards(data: ServerMonitorData) {
  return [
    {
      title: 'CPU',
      items: {
        核心数: data.cpu?.cpuNum,
        用户使用率: `${data.cpu?.used ?? '—'}%`,
        系统使用率: `${data.cpu?.sys ?? '—'}%`,
        空闲率: `${data.cpu?.free ?? '—'}%`,
      },
    },
    {
      title: '内存',
      items: {
        总内存: `${data.mem?.total ?? '—'} GB`,
        已用内存: `${data.mem?.used ?? '—'} GB`,
        剩余内存: `${data.mem?.free ?? '—'} GB`,
        使用率: `${data.mem?.usage ?? '—'}%`,
      },
    },
    {
      title: '服务器信息',
      items: {
        服务器名称: data.sys?.computerName,
        服务器地址: data.sys?.computerIp,
        操作系统: data.sys?.osName,
        系统架构: data.sys?.osArch,
      },
    },
    {
      title: '运行环境',
      items: {
        环境名称: data.jvm?.name,
        版本: data.jvm?.version,
        启动时间: data.jvm?.startTime,
        运行时长: data.jvm?.runTime,
        项目目录: data.sys?.userDir,
        安装目录: data.jvm?.home,
        启动参数: data.jvm?.inputArgs,
      },
    },
  ]
}
</script>

<template>
  <MonitorPage title="服务监控" :load="fetchServerMonitor">
    <template #default="{ data }">
      <div class="grid gap-4 md:grid-cols-2">
        <Card
          v-for="card in serverCards(data as ServerMonitorData)"
          :key="card.title"
        >
          <CardHeader>
            <CardTitle>{{ card.title }}</CardTitle>
          </CardHeader>
          <CardContent>
            <dl class="grid gap-3 text-sm">
              <div
                v-for="(value, key) in card.items"
                :key="key"
                class="grid grid-cols-[110px_1fr] gap-3 border-b pb-2 last:border-0"
              >
                <dt class="text-muted-foreground">
                  {{ key }}
                </dt>
                <dd class="break-all">
                  {{ value ?? '—' }}
                </dd>
              </div>
            </dl>
          </CardContent>
        </Card>
      </div>
      <Card class="mt-4">
        <CardHeader>
          <CardTitle>磁盘信息</CardTitle>
        </CardHeader>
        <CardContent class="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>盘符路径</TableHead>
                <TableHead>文件系统</TableHead>
                <TableHead>类型</TableHead>
                <TableHead>总容量</TableHead>
                <TableHead>已用</TableHead>
                <TableHead>可用</TableHead>
                <TableHead>使用率</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow
                v-for="disk in (data as ServerMonitorData).sysFiles || []"
                :key="String(disk.dirName)"
              >
                <TableCell>{{ disk.dirName }}</TableCell>
                <TableCell>{{ disk.sysTypeName }}</TableCell>
                <TableCell>{{ disk.typeName }}</TableCell>
                <TableCell>{{ disk.total }}</TableCell>
                <TableCell>{{ disk.used }}</TableCell>
                <TableCell>{{ disk.free }}</TableCell>
                <TableCell>
                  <Progress :model-value="percent(disk.usage)" />
                  {{ disk.usage }}%
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </CardContent>
      </Card>
    </template>
  </MonitorPage>
</template>
