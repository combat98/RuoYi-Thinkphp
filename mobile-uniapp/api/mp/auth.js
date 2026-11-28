import config from '@/config'
import { clearLocalSession, http } from '@/utils/request'

/**
 * 将后端 mp_user 映射为前端展示模型（兼容 camelCase / snake_case）
 */
export function mapMpUser(raw = {}) {
  const nickName = raw.nickName || raw.nick_name || '微信用户'
  const avatar = raw.avatar || raw.avatarUrl || ''
  const phone = raw.phonenumber || raw.phone || ''
  return {
    mpUserId: raw.mpUserId ?? raw.mp_user_id ?? 0,
    nickName,
    avatar: resolveAssetUrl(avatar),
    openid: raw.openid || raw.openId || '',
    phonenumber: phone,
    sex: raw.sex ?? '2',
    status: raw.status ?? '0',
    // 页面兼容字段
    name: nickName,
    phone: maskPhone(phone),
    phoneRaw: phone,
    role: '普通会员',
    avatarText: String(nickName).slice(0, 1) || '微'
  }
}

/** 相对路径头像拼上 API 根地址 */
export function resolveAssetUrl(url = '') {
  if (!url) return ''
  if (/^https?:\/\//i.test(url) || url.startsWith('data:')) return url
  if (url.startsWith('/')) return config.baseUrl + url
  return url
}

/** 手机号脱敏 */
export function maskPhone(phone = '') {
  const clean = String(phone).trim()
  if (/^1\d{10}$/.test(clean)) {
    return clean.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')
  }
  return clean
}

export function getToken() {
  return uni.getStorageSync(config.tokenKey) || ''
}

export function getCachedUser() {
  return uni.getStorageSync(config.userKey) || null
}

export function isLoggedIn() {
  return Boolean(getToken())
}

export function setSession(token, user) {
  uni.setStorageSync(config.tokenKey, token)
  uni.setStorageSync(config.userKey, user)
}

export function clearSession() {
  clearLocalSession()
}

/**
 * 微信登录：uni.login 取 code → POST /mp/login 换 JWT
 * @param {object} [profile] 可选 nickName / avatarUrl
 */
export function wxLogin(profile = {}) {
  return new Promise((resolve, reject) => {
    uni.login({
      provider: 'weixin',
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
          reject(err instanceof Error ? err : new Error(String(err?.message || err)))
        }
      },
      fail: (err) => reject(new Error(err.errMsg || '微信登录失败'))
    })
  })
}

/** GET /mp/user/info */
export async function fetchUserInfo() {
  const body = await http.get('/mp/user/info')
  const user = mapMpUser(body.user)
  const token = getToken()
  if (token) setSession(token, user)
  return user
}

/** PUT /mp/user/profile */
export async function updateProfile(payload = {}) {
  const body = await http.put('/mp/user/profile', payload)
  const user = mapMpUser(body.user || body.data)
  const token = getToken()
  if (token) setSession(token, user)
  return user
}

/** POST /mp/user/avatar（multipart） */
export function uploadAvatar(filePath) {
  const token = getToken()
  return new Promise((resolve, reject) => {
    uni.uploadFile({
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
            uni.reLaunch({ url: '/pages/login/index' })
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
        } catch {
          reject(new Error('头像上传失败：响应格式错误'))
        }
      },
      fail(err) {
        reject(new Error(err.errMsg || '头像上传失败'))
      }
    })
  })
}

/** POST /mp/user/phone：微信 getPhoneNumber 返回的 code */
export async function bindPhone(code) {
  const body = await http.post('/mp/user/phone', { code })
  const user = mapMpUser(body.user || body.data)
  const token = getToken()
  if (token) setSession(token, user)
  return user
}

/** POST /mp/logout，并清理本地会话 */
export async function logout() {
  try {
    if (getToken()) {
      await http.post('/mp/logout')
    }
  } catch {
    // 网络失败仍清理本地
  } finally {
    clearSession()
  }
}

export default {
  wxLogin,
  fetchUserInfo,
  updateProfile,
  uploadAvatar,
  bindPhone,
  logout,
  getToken,
  getCachedUser,
  isLoggedIn,
  mapMpUser
}
