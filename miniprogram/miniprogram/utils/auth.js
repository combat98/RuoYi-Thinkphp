const config = require('./config')
const { http, clearLocalSession, readToken } = require('./request')

/**
 * 手机号脱敏
 */
function maskPhone(phone = '') {
  const clean = String(phone).trim()
  if (/^1\d{10}$/.test(clean)) {
    return clean.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')
  }
  return clean
}

/**
 * 相对路径头像拼上 API 根地址
 */
function resolveAssetUrl(url = '') {
  if (!url) return ''
  if (/^https?:\/\//i.test(url) || url.startsWith('data:')) return url
  if (url.startsWith('/')) return config.baseUrl + url
  return url
}

/**
 * 将后端 mp_user 映射为页面展示模型
 */
function mapMpUser(raw = {}) {
  const nickName = raw.nickName || raw.nick_name || '微信用户'
  const phone = raw.phonenumber || raw.phone || ''
  const avatar = raw.avatar || raw.avatarUrl || ''
  return {
    mpUserId: raw.mpUserId ?? raw.mp_user_id ?? 0,
    nickName,
    name: nickName,
    avatar: resolveAssetUrl(avatar),
    avatarUrl: resolveAssetUrl(avatar),
    avatarText: String(nickName).slice(0, 1) || '微',
    openid: raw.openid || raw.openId || '',
    phonenumber: phone,
    phoneRaw: phone,
    phone: maskPhone(phone) || '未绑定手机号',
    tag: phone ? '已认证' : '普通会员',
    sex: raw.sex ?? '2',
    status: raw.status ?? '0'
  }
}

function getToken() {
  return readToken()
}

function getCachedUser() {
  return wx.getStorageSync(config.userKey) || null
}

function isLoggedIn() {
  return Boolean(getToken())
}

function setSession(token, user) {
  wx.setStorageSync(config.tokenKey, token)
  wx.setStorageSync(config.userKey, user)
}

function clearSession() {
  clearLocalSession()
}

/**
 * 微信登录：wx.login code → POST /mp/login
 * @param {{nickName?:string, avatarUrl?:string}} [profile]
 */
function wxLogin(profile = {}) {
  return new Promise((resolve, reject) => {
    wx.login({
      success: async (res) => {
        if (!res.code) {
          reject(new Error('登录失败，未获取到 code'))
          return
        }
        try {
          const body = await http.post(
            '/mp/login',
            {
              code: res.code,
              ...(profile.nickName ? { nickName: profile.nickName } : {}),
              ...(profile.avatarUrl ? { avatarUrl: profile.avatarUrl } : {})
            },
            false
          )
          const token = body.token || ''
          if (!token) {
            reject(new Error(body.msg || '登录失败：未返回 token'))
            return
          }
          const user = mapMpUser(body.user)
          setSession(token, user)
          resolve({ token, user })
        } catch (err) {
          reject(err instanceof Error ? err : new Error(String(err && err.message ? err.message : err)))
        }
      },
      fail: (err) => reject(new Error(err.errMsg || '微信登录失败'))
    })
  })
}

/** GET /mp/user/info */
async function fetchUserInfo() {
  const body = await http.get('/mp/user/info')
  const user = mapMpUser(body.user)
  const token = getToken()
  if (token) setSession(token, user)
  return user
}

/** PUT /mp/user/profile */
async function updateProfile(payload = {}) {
  const body = await http.put('/mp/user/profile', payload)
  const user = mapMpUser(body.user || body.data)
  const token = getToken()
  if (token) setSession(token, user)
  return user
}

/** POST /mp/user/avatar */
function uploadAvatar(filePath) {
  const token = getToken()
  return new Promise((resolve, reject) => {
    wx.uploadFile({
      url: config.baseUrl + '/mp/user/avatar',
      filePath,
      name: 'file',
      header: token ? { Authorization: `Bearer ${token}` } : {},
      success(res) {
        const raw = typeof res.data === 'string' ? res.data : ''
        if (!raw || raw.trim().startsWith('<')) {
          reject(new Error('头像上传失败：服务端异常'))
          return
        }
        try {
          const body = JSON.parse(raw)
          if (Number(body.code) === 401) {
            clearSession()
            wx.reLaunch({ url: '/pages/login/login' })
            reject(new Error(body.msg || '登录已失效'))
            return
          }
          if (Number(body.code) !== 200) {
            reject(new Error(body.msg || '头像上传失败'))
            return
          }
          const user = mapMpUser(body.user)
          if (token) setSession(token, user)
          resolve(user)
        } catch (e) {
          reject(new Error('头像上传失败：响应格式错误'))
        }
      },
      fail(err) {
        reject(new Error(err.errMsg || '头像上传失败'))
      }
    })
  })
}

/** POST /mp/user/phone：getPhoneNumber 返回的 code */
async function bindPhone(code) {
  const body = await http.post('/mp/user/phone', { code })
  const user = mapMpUser(body.user || body.data)
  const token = getToken()
  if (token) setSession(token, user)
  return user
}

/** POST /mp/logout */
async function logout() {
  try {
    if (getToken()) {
      await http.post('/mp/logout')
    }
  } catch (e) {
    // 网络失败仍清理本地
  } finally {
    clearSession()
  }
}

module.exports = {
  maskPhone,
  mapMpUser,
  getToken,
  getCachedUser,
  isLoggedIn,
  setSession,
  clearSession,
  wxLogin,
  fetchUserInfo,
  updateProfile,
  uploadAvatar,
  bindPhone,
  logout
}
