import Toast from 'tdesign-miniprogram/toast/index'

const app = getApp()

Page({
  data: {
    isLoggedIn: false,
    userInfo: {
      name: '微信用户',
      phone: '未绑定手机号',
      phoneRaw: '',
      tag: '游客',
      avatarText: '游',
      avatarUrl: ''
    },
    stats: {
      favorites: 12,
      todos: 5,
      history: 28
    },
    notifyEnabled: true,
    logoutLoading: false
  },

  onShow() {
    this.syncAuthState()
    if (app.globalData.isLoggedIn) {
      app.refreshProfile()
        .then(() => this.syncAuthState())
        .catch(() => this.syncAuthState())
    }
  },

  syncAuthState() {
    const { isLoggedIn, userInfo, stats } = app.globalData
    this.setData({
      isLoggedIn: Boolean(isLoggedIn),
      userInfo: { ...userInfo },
      stats: { ...stats }
    })
  },

  showToast(message) {
    Toast({
      context: this,
      selector: '#t-toast',
      message,
      duration: 1800
    })
  },

  ensureLogin() {
    if (this.data.isLoggedIn) return true
    this.onGoLogin()
    return false
  },

  onGoLogin() {
    wx.navigateTo({
      url: '/pages/login/login',
      fail: () => {
        wx.reLaunch({ url: '/pages/login/login' })
      }
    })
  },

  onStatTap(e) {
    const title = e?.currentTarget?.dataset?.title || '查看详情'
    this.showToast(title)
  },

  onCellClick(e) {
    if (!this.ensureLogin()) return
    const title = e?.currentTarget?.dataset?.title || '打开功能'
    this.showToast(title)
  },

  onNotifyChange(e) {
    const checked = Boolean(e?.detail?.value)
    this.setData({ notifyEnabled: checked })
    this.showToast(checked ? '已开启通知' : '已关闭通知')
  },

  /**
   * 微信手机号授权 → POST /mp/user/phone
   */
  async onGetPhoneNumber(e) {
    if (!this.ensureLogin()) return
    const detail = e?.detail || {}
    if (detail.errMsg && !String(detail.errMsg).includes('ok')) {
      this.showToast('已取消手机号授权')
      return
    }
    const code = detail.code
    if (!code) {
      this.showToast('未获取到手机号凭证，请使用真机')
      return
    }
    try {
      await app.bindPhone(code)
      this.syncAuthState()
      this.showToast('手机号绑定成功')
    } catch (err) {
      this.showToast(err?.message || '绑定失败')
    }
  },

  /**
   * 选择头像 → POST /mp/user/avatar
   */
  async onChooseAvatar(e) {
    if (!this.ensureLogin()) return
    const filePath = e?.detail?.avatarUrl
    if (!filePath) {
      this.showToast('未获取到头像')
      return
    }
    try {
      await app.uploadAvatar(filePath)
      this.syncAuthState()
      this.showToast('头像已更新')
    } catch (err) {
      this.showToast(err?.message || '头像上传失败')
    }
  },

  async onAuthAction() {
    if (!this.data.isLoggedIn) {
      this.onGoLogin()
      return
    }
    if (this.data.logoutLoading) return
    this.setData({ logoutLoading: true })
    try {
      await app.logout()
      this.syncAuthState()
      this.showToast('已退出登录')
      setTimeout(() => this.onGoLogin(), 300)
    } catch (err) {
      this.showToast(err?.message || '退出失败')
    } finally {
      this.setData({ logoutLoading: false })
    }
  }
})
