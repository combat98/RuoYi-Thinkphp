import request from '@/utils/request'
import { getModuleCode } from '@/utils/module'

// 获取路由（按当前业务模块过滤）
export const getRouters = (moduleCode) => {
  const code = moduleCode || getModuleCode()
  return request({
    url: '/getRouters',
    method: 'get',
    params: code ? { moduleCode: code } : undefined
  })
}