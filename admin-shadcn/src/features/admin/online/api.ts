import { request } from '@/services/api/http.api'

/** 强退在线会话。 */
export function forceLogout(tokenId: string) {
  return request(
    `/monitor/online/${encodeURIComponent(tokenId)}`,
    'DELETE',
  )
}
