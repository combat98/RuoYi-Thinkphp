const config = require('./config')

function readToken() {
  return wx.getStorageSync(config.tokenKey) || ''
}

function clearLocalSession() {
  try {
    wx.removeStorageSync(config.tokenKey)
    wx.removeStorageSync(config.userKey)
  } catch (e) {
    console.warn('[request] clearLocalSession', e)
  }
}

/**
 * 统一请求：自动带 Bearer Token，按若依 code 处理业务错误与 401
 * @param {{url:string, method?:string, data?:any, auth?:boolean, header?:object}} options
 */
function request(options = {}) {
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
        ...header
      },
      success(res) {
        const body = res.data || {}
        const code = Number(body.code ?? res.statusCode)

        if (code === 401) {
          clearLocalSession()
          const app = getApp()
          if (app && typeof app.resetGuest === 'function') {
            app.resetGuest()
          }
          wx.reLaunch({ url: '/pages/login/login' })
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

const http = {
  get: (url, data, auth = true) => request({ url, method: 'GET', data, auth }),
  post: (url, data, auth = true) => request({ url, method: 'POST', data, auth }),
  put: (url, data, auth = true) => request({ url, method: 'PUT', data, auth }),
  del: (url, data, auth = true) => request({ url, method: 'DELETE', data, auth })
}

module.exports = {
  request,
  http,
  clearLocalSession,
  readToken
}
