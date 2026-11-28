import { config } from './config'

const TOKEN_KEY = 'gf_token'
const USER_KEY = 'gf_user'

export type ApiResult<T = any> = {
  code: number
  msg: string
  token?: string
  user?: T
  data?: T
  [key: string]: any
}

type RequestOptions = {
  url: string
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE'
  data?: WechatMiniprogram.IAnyObject | string | ArrayBuffer
  auth?: boolean
  header?: Record<string, string>
}

function readToken(): string {
  return wx.getStorageSync(TOKEN_KEY) || ''
}

function clearLocalSession() {
  wx.removeStorageSync(TOKEN_KEY)
  wx.removeStorageSync(USER_KEY)
}

export function request<T = any>(options: RequestOptions): Promise<ApiResult<T>> {
  const { url, method = 'GET', data, auth = true, header = {} } = options
  const token = readToken()

  return new Promise((resolve, reject) => {
    wx.request({
      url: config.baseUrl + url,
      method,
      data,
      timeout: config.timeout,
      header: {
        'Content-Type': 'application/json',
        ...(auth && token ? { Authorization: `Bearer ${token}` } : {}),
        ...header,
      },
      success(res) {
        const body = (res.data || {}) as ApiResult<T>
        const code = Number(body.code ?? res.statusCode)

        if (code === 401) {
          clearLocalSession()
          wx.reLaunch({ url: '/pages/login/index' })
          reject(new Error(body.msg || '登录已失效'))
          return
        }

        if (code !== 200) {
          reject(new Error(body.msg || '请求失败'))
          return
        }

        resolve(body)
      },
      fail(err) {
        reject(new Error(err.errMsg || '网络异常'))
      },
    })
  })
}

export const http = {
  get: <T = any>(url: string, data?: WechatMiniprogram.IAnyObject, auth = true) =>
    request<T>({ url, method: 'GET', data, auth }),
  post: <T = any>(url: string, data?: WechatMiniprogram.IAnyObject, auth = true) =>
    request<T>({ url, method: 'POST', data, auth }),
  put: <T = any>(url: string, data?: WechatMiniprogram.IAnyObject, auth = true) =>
    request<T>({ url, method: 'PUT', data, auth }),
  del: <T = any>(url: string, data?: WechatMiniprogram.IAnyObject, auth = true) =>
    request<T>({ url, method: 'DELETE', data, auth }),
}
