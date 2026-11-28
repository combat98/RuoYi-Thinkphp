import { request } from '@/services/api/http.api'

export type DatabaseMonitorData = Record<string, string | number | boolean>

export type DatabaseTable = {
  tableName: string
  tableComment?: string
  engine?: string
  tableRows?: number
  dataLength?: number
  indexLength?: number
  totalLength?: number
  tableCollation?: string
  createTime?: string
  updateTime?: string
}

export type DatabaseTablesPayload = {
  tables: DatabaseTable[]
  database?: string
  tableCount?: number
  totalRows?: number
  dataSize?: number
  indexSize?: number
  totalSize?: number
}

/** 拉取数据库连接池监控快照。 */
export function fetchDatabaseMonitor() {
  return request<DatabaseMonitorData>('/monitor/druid')
}

/** 拉取数据库表统计列表。 */
export function fetchDatabaseTables(tableName = '') {
  return request<DatabaseTablesPayload>('/monitor/druid/tables', 'GET', {
    tableName,
  })
}
