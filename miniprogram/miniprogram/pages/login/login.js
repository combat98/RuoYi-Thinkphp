import Toast from 'tdesign-miniprogram/toast/index'

const app = getApp()

Page({
  data: {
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

  /**
   * 切换用户协议勾选状态
   */
  onToggleAgree() {
    this.setData({ agreed: !this.data.agreed })
  },

  checkAgreement() {
    if (!this.data.agreed) {
      this.showToast('请先阅读并勾选用户协议与隐私政策')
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

  /**
   * 游客暂不登录，跳转首页
   */
  onSkipLogin() {
    wx.switchTab({ url: '/pages/home/home' })
  }
})
