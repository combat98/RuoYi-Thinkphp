import type { ApiResult } from '@/services/types/backend'

import { apiFetch } from '@/lib/api-client'

/** 业务共用请求封装：GET 走 query，其余方法走 JSON body，可附带额外 query。 */
export function request<T = any>(
  url: string,
  method: 'GET' | 'POST' | 'PUT' | 'DELETE' = 'GET',
  data?: any,
  query?: Record<string, any>,
) {
  return apiFetch<ApiResult<T>>(url, {
    method,
    ...(method === 'GET' ? { query: data } : { body: data, query }),
  })
}

/** 下载保留后端文件名，JSON 错误不能当作可下载文件保存。 */
export async function download(
  url: string,
  name: string,
  data: Record<string, any> = {},
  method: 'GET' | 'POST' = 'POST',
) {
  const response = await apiFetch.raw<Blob, 'blob'>(url, {
    method,
    responseType: 'blob',
    ...(method === 'GET' ? { query: data } : { body: data }),
  })
  const blob = response._data!
  if (blob.type.includes('json'))
    throw new Error(JSON.parse(await blob.text()).msg || '下载失败')
  const header = response.headers.get('content-disposition') || ''
  const utf8 = /filename\*=UTF-8''([^;]+)/i.exec(header)?.[1]
  const plain = /filename="?([^";]+)"?/i.exec(header)?.[1]
  const filename = utf8 ? decodeURIComponent(utf8) : plain || name
  const href = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = href
  link.download = filename.split(/[\\/]/).pop() || name
  link.click()
  setTimeout(() => URL.revokeObjectURL(href), 1000)
}
export function messageOf(error: unknown) {
  const failure = error as { data?: { msg?: string }, message?: string }
  return failure?.data?.msg || failure?.message || '操作失败，请稍后重试'
}
