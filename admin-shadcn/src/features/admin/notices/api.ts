import { request } from '@/services/api/http.api'

/** 顶栏公告列表。 */
export function fetchNoticeInbox() {
  return request('/system/notice/listTop')
}

/** 公告详情。 */
export function fetchNoticeDetail(noticeId: string | number) {
  return request(`/system/notice/top/${noticeId}`)
}

/** 标记单条已读。 */
export function markNoticeRead(noticeId: string | number) {
  return request('/system/notice/markRead', 'POST', undefined, { noticeId })
}

/** 批量标记已读。 */
export function markNoticesReadAll(ids: Array<string | number>) {
  return request('/system/notice/markReadAll', 'POST', undefined, {
    ids: ids.join(','),
  })
}
