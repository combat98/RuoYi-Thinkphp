<script setup lang="ts">
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import MonitorPage from '../shared/MonitorPage.vue'
import { fetchCacheMonitor, type CacheMonitorData } from './api'
</script>

<template>
  <MonitorPage title="缓存监控" :load="fetchCacheMonitor">
    <template #default="{ data }">
      <div class="grid gap-4 md:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle>缓存信息</CardTitle>
          </CardHeader>
          <CardContent>
            <dl class="grid gap-3 text-sm">
              <div
                v-for="(value, key) in (data as CacheMonitorData).info || {}"
                :key="key"
                class="flex justify-between gap-3 border-b pb-2"
              >
                <dt class="text-muted-foreground">
                  {{ key }}
                </dt>
                <dd class="break-all">
                  {{ value }}
                </dd>
              </div>
            </dl>
          </CardContent>
        </Card>
        <div class="space-y-4">
          <Card>
            <CardHeader>
              <CardTitle>缓存概况</CardTitle>
            </CardHeader>
            <CardContent class="space-y-3">
              <p>键数量：{{ (data as CacheMonitorData).dbSize ?? '—' }}</p>
              <p>
                内存使用：{{
                  (data as CacheMonitorData).info?.used_memory_human ?? '—'
                }}
              </p>
              <p>
                内存峰值：{{
                  (data as CacheMonitorData).info?.used_memory_peak_human ?? '—'
                }}
              </p>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>命令统计</CardTitle>
            </CardHeader>
            <CardContent>
              <div
                v-for="command in (data as CacheMonitorData).commandStats || []"
                :key="command.name"
                class="flex justify-between py-2 text-sm"
              >
                <span>{{ command.name }}</span>
                <Badge variant="secondary">
                  {{ command.value }}
                </Badge>
              </div>
              <p
                v-if="!(data as CacheMonitorData).commandStats?.length"
                class="text-muted-foreground"
              >
                暂无命令统计
              </p>
            </CardContent>
          </Card>
        </div>
      </div>
    </template>
  </MonitorPage>
</template>
