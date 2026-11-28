import { config } from './config'
import { http } from './request'

const TOKEN_KEY = 'gf_token'
const USER_KEY = 'gf_user'

export type AuthUser = {
  userId?: number
  userName?: string
  nickName: string
  avatarUrl: string
  openId: string
  phonenumber?: string
}

function resolveAvatar(url: string): string {
  if (!url) return '/assets/default-avatar.png'
  if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('/assets/')) {
    return url
  }
  if (url.startsWith('/')) {
    return config.baseUrl + url
  }
  return url
}

function mapUser(raw: any): AuthUser {
  return {
    userId: raw?.mpUserId ?? raw?.userId ?? raw?.user_id,
    userName: raw?.nickName || raw?.nick_name || raw?.userName,
    nickName: raw?.nickName || raw?.nick_name || '微信用户',
    avatarUrl: resolveAvatar(raw?.avatar || raw?.avatarUrl || ''),
    openId: raw?.openid || raw?.openId || '',
    phonenumber: raw?.phonenumber || '',
  }
}

function persistUser(user: AuthUser) {
  const token = getToken()
  if (token) {
    setSession(token, user)
  }
  return user
}

export function getToken(): string {
  return wx.getStorageSync(TOKEN_KEY) || ''
}

export function isLoggedIn(): boolean {
  return !!getToken()
}

export function getUser(): AuthUser | null {
  return (wx.getStorageSync(USER_KEY) as AuthUser) || null
}

export function setSession(token: string, user: AuthUser) {
  wx.setStorageSync(TOKEN_KEY, token)
  wx.setStorageSync(USER_KEY, user)
}

export function clearSession() {
  wx.removeStorageSync(TOKEN_KEY)
  wx.removeStorageSync(USER_KEY)
}

/** 微信一键登录：wx.login code → 后端 /mp/login 换 JWT */
export function wxOneClickLogin(): Promise<AuthUser> {
  return new Promise((resolve, reject) => {
    wx.login({
      success: async (res) => {
        if (!res.code) {
          reject(new Error('登录失败，未获取到 code'))
          return
        }
        try {
          const body = await http.post('/mp/login', { code: res.code }, false)
          const token = body.token || ''
          if (!token) {
            reject(new Error(body.msg || '登录失败：未返回 token'))
            return
          }
          const user = mapUser(body.user)
          setSession(token, user)
          resolve(user)
        } catch (err: any) {
          reject(err instanceof Error ? err : new Error(String(err?.message || err)))
        }
      },
      fail: (err) => reject(err),
    })
  })
}

/** 拉取服务端用户信息并刷新本地缓存 */
export async function refreshUserInfo(): Promise<AuthUser> {
  const body = await http.get('/mp/user/info')
  return persistUser(mapUser(body.user))
}

/** 更新昵称等资料 */
export async function updateProfile(payload: { nickName?: string; avatarUrl?: string }): Promise<AuthUser> {
  const body = await http.put('/mp/user/profile', payload)
  return persistUser(mapUser(body.user || body.data))
}

/** 上传微信 chooseAvatar 临时文件并落库 */
export function uploadAvatar(tempFilePath: string): Promise<AuthUser> {
  const token = getToken()
  return new Promise((resolve, reject) => {
    wx.uploadFile({
      url: config.baseUrl + '/mp/user/avatar',
      filePath: tempFilePath,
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
            wx.reLaunch({ url: '/pages/login/index' })
            reject(new Error(body.msg || '登录已失效'))
            return
          }
          if (Number(body.code) !== 200) {
            reject(new Error(body.msg || '头像上传失败'))
            return
          }
          resolve(persistUser(mapUser(body.user)))
        } catch {
          reject(new Error('头像上传失败：响应格式错误'))
        }
      },
      fail(err) {
        reject(new Error(err.errMsg || '头像上传失败'))
      },
    })
  })
}

/** 用 getPhoneNumber 返回的 code 绑定手机号 */
export async function bindPhone(code: string): Promise<AuthUser> {
  const body = await http.post('/mp/user/phone', { code })
  return persistUser(mapUser(body.user || body.data))
}

/** 退出登录（尽量通知服务端作废会话） */
export async function logout(): Promise<void> {
  try {
    if (getToken()) {
      await http.post('/mp/logout')
    }
  } catch {
    // 忽略网络错误，本地仍清理
  } finally {
    clearSession()
  }
}

export function requireLogin() {
  if (!isLoggedIn()) {
    wx.reLaunch({ url: '/pages/login/index' })
    return false
  }
  return true
}
