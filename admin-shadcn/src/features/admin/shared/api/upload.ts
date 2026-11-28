import { request } from '@/services/api/http.api'

/** 通用附件上传（头像、公告图片等）。 */
export function uploadFile(data: FormData) {
  return request('/common/upload', 'POST', data)
}
