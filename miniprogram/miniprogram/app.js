const auth = require('./utils/auth')

const DEFAULT_USER = {
  name: '微信用户',
  phone: '未绑定手机号',
  phoneRaw: '',
  tag: '游客',
  avatarText: '游',
  avatarUrl: '',
  avatar: ''
}

App({
  globalData: {
    isLoggedIn: false,
    token: '',
    userInfo: { ...DEFAULT_USER },
    stats: {
      favorites: 12,
      todos: 5,
      history: 28
    }
  },

  onLaunch() {
    this.restoreSession()
    if (this.globalData.isLoggedIn) {
      // 有 token 时静默刷新资料；失败由 request 层处理 401
      this.refreshProfile().catch(() => {})
    }
  },

  /** 从本地缓存恢复登录态 */
  restoreSession() {
    try {
      const token = auth.getToken()
      const cached = auth.getCachedUser()
      if (token && cached) {
        this.globalData.isLoggedIn = true
        this.globalData.token = token
        this.globalData.userInfo = auth.mapMpUser(cached)
      } else {
        this.resetGuest()
      }
    } catch (e) {
      console.warn('[App] restoreSession failed:', e)
      this.resetGuest()
    }
  },

  /** 应用服务端用户到全局态 */
  applyUser(user, token) {
    const mapped = auth.mapMpUser(user || {})
    if (token) {
      this.globalData.token = token
      auth.setSession(token, mapped)
    } else if (this.globalData.token) {
      auth.setSession(this.globalData.token, mapped)
    }
    this.globalData.isLoggedIn = Boolean(this.globalData.token || auth.getToken())
    this.globalData.userInfo = mapped
    return mapped
  },

  /**
   * 微信 code 登录对接 /mp/login
   * @param {{nickName?:string, avatarUrl?:string}} [profile]
   */
  async loginWithWechat(profile = {}) {
    const { token, user } = await auth.wxLogin(profile)
    this.globalData.token = token
    this.globalData.isLoggedIn = true
    return this.applyUser(user, token)
  },

  /** 拉取 /mp/user/info */
  async refreshProfile() {
    if (!auth.isLoggedIn()) {
      this.resetGuest()
      return null
    }
    const user = await auth.fetchUserInfo()
    this.globalData.token = auth.getToken()
    this.globalData.isLoggedIn = true
    return this.applyUser(user)
  },

  /** 绑定手机号 */
  async bindPhone(code) {
    const user = await auth.bindPhone(code)
    return this.applyUser(user)
  },

  /** 上传头像 */
  async uploadAvatar(filePath) {
    const user = await auth.uploadAvatar(filePath)
    return this.applyUser(user)
  },

  /** 退出登录 */
  async logout() {
    try {
      await auth.logout()
    } finally {
      this.resetGuest()
    }
  },

  resetGuest() {
    this.globalData.isLoggedIn = false
    this.globalData.token = ''
    this.globalData.userInfo = { ...DEFAULT_USER }
    auth.clearSession()
  },

  maskPhone: auth.maskPhone
})
