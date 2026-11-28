import Toast from 'tdesign-miniprogram/toast/index'

const app = getApp()

Page({
  data: {
    loginMode: 'wx',
    agreed: true,
    wxLoading: false
  },

  onShow() {
    if (app.globalData.isLoggedIn) {
      wx.switchTab({ url: '/pages/home/home' })
    }
  },

  showToast(message) {
    Toast({
      context: this,
      selector: '#t-toast',
      message,
      duration: 1800
    })
  },

  onTabChange(e) {
    this.setData({ loginMode: e?.detail?.value || 'wx' })
  },

  onAgreeChange(e) {
    this.setData({ agreed: Boolean(e?.detail?.checked) })
  },

  checkAgreement() {
    if (!this.data.agreed) {
      this.showToast('请先阅读并勾选用户协议')
      return false
    }
    return true
  },

  onViewProtocol(e) {
    const name = e?.currentTarget?.dataset?.name || '服务协议'
    this.showToast(`查看${name}`)
  },

  /**
   * 微信一键登录：wx.login → POST /mp/login
   */
  async onWxLogin() {
    if (!this.checkAgreement() || this.data.wxLoading) return
    this.setData({ wxLoading: true })
    try {
      await app.loginWithWechat()
      this.showToast('登录成功')
      setTimeout(() => {
        wx.switchTab({ url: '/pages/home/home' })
      }, 300)
    } catch (err) {
      this.showToast(err?.message || '登录失败')
    } finally {
      this.setData({ wxLoading: false })
    }
  },

  onSwitchToWx() {
    this.setData({ loginMode: 'wx' })
  },

  onSkipLogin() {
    wx.switchTab({ url: '/pages/home/home' })
  }
})
