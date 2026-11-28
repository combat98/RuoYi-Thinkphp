import { reactive } from 'vue'

import {
  bindPhone as apiBindPhone,
  fetchUserInfo,
  getCachedUser,
  getToken,
  isLoggedIn as hasToken,
  logout as apiLogout,
  mapMpUser,
  setSession,
  uploadAvatar as apiUploadAvatar,
  updateProfile as apiUpdateProfile,
  wxLogin as apiWxLogin
} from '@/api/mp/auth'
import { clearLocalSession } from '@/utils/request'

const guestUser = {
  mpUserId: 0,
  nickName: '',
  name: '',
  avatar: '',
  avatarText: '游',
  phone: '',
  phoneRaw: '',
  phonenumber: '',
  role: '游客',
  openid: '',
  sex: '2',
  status: '0'
}

function loadPersistedUser() {
  const token = getToken()
  const cached = getCachedUser()
  if (token && cached) {
    return mapMpUser(cached)
  }
  return { ...guestUser }
}

const initialUser = loadPersistedUser()

export const userStore = reactive({
  token: getToken() || '',
  isLoggedIn: Boolean(getToken()),
  user: initialUser,

  /** 用服务端用户刷新本地展示态 */
  applyUser(user) {
    this.user = mapMpUser(user || {})
    this.isLoggedIn = Boolean(this.token)
    if (this.token) {
      setSession(this.token, this.user)
    }
  },

  /**
   * 微信 code 登录并落库会话
   * @param {object} [profile]
   */
  async loginWithWechat(profile = {}) {
    const { token, user } = await apiWxLogin(profile)
    this.token = token
    this.isLoggedIn = true
    this.applyUser(user)
    return this.user
  },

  /** 拉取 /mp/user/info */
  async refreshProfile() {
    if (!hasToken()) {
      this.resetGuest()
      return null
    }
    const user = await fetchUserInfo()
    this.token = getToken()
    this.isLoggedIn = true
    this.applyUser(user)
    return this.user
  },

  /** 更新昵称等资料 */
  async updateProfile(payload) {
    const user = await apiUpdateProfile(payload)
    this.applyUser(user)
    return this.user
  },

  /** 上传头像临时文件 */
  async uploadAvatar(filePath) {
    const user = await apiUploadAvatar(filePath)
    this.applyUser(user)
    return this.user
  },

  /** 绑定微信手机号 */
  async bindPhone(code) {
    const user = await apiBindPhone(code)
    this.applyUser(user)
    return this.user
  },

  /** 退出登录 */
  async logout() {
    try {
      await apiLogout()
    } finally {
      this.resetGuest()
    }
  },

  resetGuest() {
    this.token = ''
    this.isLoggedIn = false
    this.user = { ...guestUser }
    clearLocalSession()
  }
})

export function useUserStore() {
  return userStore
}

export default userStore
