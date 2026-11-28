import config from '@/config'

/**
 * 统一请求封装：自动携带 Bearer Token，按若依 code 约定处理业务错误与 401。
 * @param {object} options
 * @param {string} options.url 相对路径，如 /mp/login
 * @param {'GET'|'POST'|'PUT'|'DELETE'} [options.method]
 * @param {object} [options.data]
 * @param {boolean} [options.auth=true] 是否附带登录令牌
 * @param {Record<string, string>} [options.header]
 */
export function request(options = {}) {
  const { url, method = 'GET', data, auth = true, header = {} } = options
  const token = uni.getStorageSync(config.tokenKey) || ''

  return new Promise((resolve, reject) => {
    uni.request({
      url: config.baseUrl + url,
      method,
      data,
      timeout: config.timeout,
      header: {
        'Content-Type': 'application/json',
        ...(auth && token ? { Authorization: `Bearer ${token}` } : {}),
        ...header
      },
      success(res) {
        const body = res.data || {}
        const code = Number(body.code ?? res.statusCode)

        if (code === 401) {
          clearLocalSession()
          uni.reLaunch({ url: '/pages/login/index' })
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
      }
    })
  })
}

/** 清理本地会话（不请求后端） */
export function clearLocalSession() {
  try {
    uni.removeStorageSync(config.tokenKey)
    uni.removeStorageSync(config.userKey)
  } catch (e) {
    console.warn('[request] 清理本地会话失败', e)
  }
}

export const http = {
  get: (url, data, auth = true) => request({ url, method: 'GET', data, auth }),
  post: (url, data, auth = true) => request({ url, method: 'POST', data, auth }),
  put: (url, data, auth = true) => request({ url, method: 'PUT', data, auth }),
  del: (url, data, auth = true) => request({ url, method: 'DELETE', data, auth })
}

export default http
