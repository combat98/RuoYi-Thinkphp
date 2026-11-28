import { request } from '@/services/api/http.api'

export type CacheMonitorData = {
  info: Record<string, string>
  dbSize: number
  commandStats: { name: string; value: string }[]
}

/** 拉取缓存监控快照。 */
export function fetchCacheMonitor() {
  return request<CacheMonitorData>('/monitor/cache')
}
