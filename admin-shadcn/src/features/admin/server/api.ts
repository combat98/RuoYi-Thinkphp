import { request } from '@/services/api/http.api'

type Values = Record<string, string | number | boolean>

export type ServerMonitorData = {
  cpu: Values
  mem: Values
  jvm: Values
  sys: Values
  sysFiles: Values[]
}

/** 拉取服务监控快照。 */
export function fetchServerMonitor() {
  return request<ServerMonitorData>('/monitor/server')
}
