import { download, request } from '@/services/api/http.api'

/** 加载资源列表（分页或全量）。 */
export function listRecords(
  path: string,
  query: Record<string, unknown> = {},
) {
  return request(`${path}/list`, 'GET', query)
}

/** 读取单条资源详情。 */
export function getRecord(path: string, id: string | number) {
  return request(`${path}/${id}`)
}

/** 新增资源。 */
export function createRecord(path: string, payload: Record<string, unknown>) {
  return request(path, 'POST', payload)
}

/** 更新资源。 */
export function updateRecord(path: string, payload: Record<string, unknown>) {
  return request(path, 'PUT', payload)
}

/** 按主键批量删除。 */
export function deleteRecords(path: string, ids: Array<string | number>) {
  return request(
    `${path}/${ids.map(id => encodeURIComponent(String(id))).join(',')}`,
    'DELETE',
  )
}

/** 导出资源列表。 */
export function exportRecords(
  path: string,
  title: string,
  query: Record<string, unknown> = {},
) {
  return download(`${path}/export`, `${title}.xlsx`, query)
}

/** 清空只读日志类资源。 */
export function cleanRecords(path: string) {
  return request(`${path}/clean`, 'DELETE')
}

/** 切换启用/停用状态。 */
export function changeRecordStatus(
  path: string,
  idKey: string,
  id: string | number,
  status: string,
) {
  return request(`${path}/changeStatus`, 'PUT', {
    [idKey]: id,
    status,
  })
}

/** 刷新字典/参数等缓存。 */
export function refreshRecordCache(path: string) {
  return request(`${path}/refreshCache`, 'DELETE')
}
