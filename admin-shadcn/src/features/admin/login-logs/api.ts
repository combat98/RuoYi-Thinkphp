import { cleanRecords } from '@/features/admin/shared/api'
import { request } from '@/services/api/http.api'

import { loginLogsResource } from './config'

/** 解除登录锁定。 */
export function unlockLoginUser(userName: string) {
  return request(`/monitor/logininfor/unlock/${encodeURIComponent(userName)}`)
}

/** 清空全部登录日志。 */
export function clearLoginLogs() {
  return cleanRecords(loginLogsResource.path)
}
