import { request } from '@/services/api/http.api'

/** 立即执行一次定时任务。 */
export function runJob(jobId: string | number, jobGroup: string) {
  return request('/monitor/job/run', 'PUT', { jobId, jobGroup })
}
