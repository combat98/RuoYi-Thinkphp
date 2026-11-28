import request from '@/utils/request'

export function getDatabasePoolInfo() {
  return request({
    url: '/monitor/druid',
    method: 'get'
  })
}

export function getDatabaseTables(query) {
  return request({
    url: '/monitor/druid/tables',
    method: 'get',
    params: query
  })
}
