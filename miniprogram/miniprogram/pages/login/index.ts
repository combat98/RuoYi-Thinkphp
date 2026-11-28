import { isLoggedIn, wxOneClickLogin } from '../../utils/auth'

Page({
  data: {
    loading: false,
    agreed: true,
    ready: false,
  },

  onLoad() {
    setTimeout(() => this.setData({ ready: true }), 40)
  },

  onShow() {
    if (isLoggedIn()) {
      wx.switchTab({ url: '/pages/home/index' })
    }
  },

  onToggleAgree() {
    this.setData({ agreed: !this.data.agreed })
  },

  onAgreeChange(e: WechatMiniprogram.CustomEvent) {
    this.setData({ agreed: !!e.detail?.checked })
  },

  onOpenAgreement() {
    wx.showToast({ title: '用户协议示例', icon: 'none' })
  },

  onOpenPrivacy() {
    wx.showToast({ title: '隐私政策示例', icon: 'none' })
  },

  async onWxLogin() {
    if (!this.data.agreed) {
      wx.showToast({ title: '请先同意协议', icon: 'none' })
      return
    }
    if (this.data.loading) return

    this.setData({ loading: true })
    try {
      await wxOneClickLogin()
      wx.showToast({ title: '登录成功', icon: 'success' })
      setTimeout(() => {
        wx.switchTab({ url: '/pages/home/index' })
      }, 350)
    } catch (err: any) {
      wx.showToast({ title: err?.errMsg || err?.message || '登录失败', icon: 'none' })
    } finally {
      this.setData({ loading: false })
    }
  },
})
