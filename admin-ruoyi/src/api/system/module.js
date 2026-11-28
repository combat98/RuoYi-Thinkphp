import request from '@/utils/request'

export function listModule(query) {
  return request({
    url: '/system/module/list',
    method: 'get',
    params: query
  })
}

export function getModule(moduleId) {
  return request({
    url: '/system/module/' + moduleId,
    method: 'get'
  })
}

export function addModule(data) {
  return request({
    url: '/system/module',
    method: 'post',
    data: data
  })
}

export function updateModule(data) {
  return request({
    url: '/system/module',
    method: 'put',
    data: data
  })
}

export function changeModuleStatus(moduleId, status) {
  return request({
    url: '/system/module/changeStatus',
    method: 'put',
    data: { moduleId, status }
  })
}

export function delModule(moduleId) {
  return request({
    url: '/system/module/' + moduleId,
    method: 'delete'
  })
}

/** 当前用户可访问模块 */
export function listAccessibleModules() {
  return request({
    url: '/getModules',
    method: 'get'
  })
}
