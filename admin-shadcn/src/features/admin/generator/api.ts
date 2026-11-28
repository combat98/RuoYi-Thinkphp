import { download, request } from '@/services/api/http.api'

/** 已导入的代码生成表列表。 */
export function listGeneratorTables(query: Record<string, unknown>) {
  return request('/tool/gen/list', 'GET', query)
}

/** 可导入的数据库表列表。 */
export function listDatabaseTables(query: Record<string, unknown>) {
  return request('/tool/gen/db/list', 'GET', query)
}

/** 导入数据库表到代码生成。 */
export function importGeneratorTables(tables: string) {
  return request('/tool/gen/importTable', 'POST', undefined, { tables })
}

/** 预览生成代码。 */
export function previewGeneratorTable(tableId: string | number) {
  return request(`/tool/gen/preview/${tableId}`)
}

/** 读取生成配置详情。 */
export function getGeneratorTable(tableId: string | number) {
  return request(`/tool/gen/${tableId}`)
}

/** 保存生成配置。 */
export function saveGeneratorTable(payload: Record<string, unknown>) {
  return request('/tool/gen', 'PUT', payload)
}

/** 删除生成配置。 */
export function deleteGeneratorTable(tableId: string | number) {
  return request(`/tool/gen/${tableId}`, 'DELETE')
}

/** 同步数据库表结构。 */
export function syncGeneratorTable(tableName: string) {
  return request(`/tool/gen/synchDb/${tableName}`)
}

/** 下载生成代码包。 */
export function downloadGeneratorCode(tableName: string) {
  return download(
    '/tool/gen/batchGenCode',
    `${tableName}.zip`,
    { tables: tableName },
    'GET',
  )
}
