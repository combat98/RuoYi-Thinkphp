import { request } from '@/services/api/http.api'

/** 缓存分类列表。 */
export function fetchCacheNames() {
  return request('/monitor/cache/getNames')
}

/** 某分类下的缓存键。 */
export function fetchCacheKeys(cacheName: string) {
  return request(`/monitor/cache/getKeys/${encodeURIComponent(cacheName)}`)
}

/** 读取缓存值。 */
export function fetchCacheValue(cacheName: string, cacheKey: string) {
  return request(
    `/monitor/cache/getValue/${encodeURIComponent(cacheName)}/${encodeURIComponent(cacheKey)}`,
  )
}

/** 清理缓存：全部 / 分类 / 单键。 */
export function clearCache(
  kind: 'all' | 'name' | 'key',
  value = '',
) {
  const action
    = kind === 'all'
      ? 'clearCacheAll'
      : kind === 'name'
        ? 'clearCacheName'
        : 'clearCacheKey'
  return request(
    `/monitor/cache/${action}${kind === 'all' ? '' : `/${encodeURIComponent(value)}`}`,
    'DELETE',
  )
}
