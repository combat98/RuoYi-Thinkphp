import http from "@/api";

export interface DatabasePool {
  name: string;
  driver: string;
  healthy: boolean;
  maxOpenConnections: number;
  openConnections: number;
  inUse: number;
  idle: number;
  totalConnections: number;
  maxLifetimeClosed: number;
  waitCount: number;
  slowQueries: number;
}

export interface DatabaseTable {
  tableName: string;
  tableComment: string;
  engine: string;
  tableRows: number;
  dataLength: number;
  indexLength: number;
  totalLength: number;
  tableCollation: string;
  createTime: string;
  updateTime: string;
}

export interface DatabaseTableMonitor {
  database: string;
  tableCount: number;
  totalRows: number;
  totalSize: number;
  dataSize: number;
  indexSize: number;
  tables: DatabaseTable[];
}

/** 连接状态定时查询不锁屏，失败信息由页面呈现。 */
export function getDatabasePoolInfo() {
  return http.get<DatabasePool>("/monitor/druid", {}, { loading: false });
}

/** 后端按表名筛选并返回完整统计，前端只负责分页展示。 */
export function getDatabaseTables(tableName?: string) {
  return http.get<DatabaseTableMonitor>("/monitor/druid/tables", { tableName });
}
