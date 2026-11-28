import {
  bindPhone,
  getUser,
  logout,
  refreshUserInfo,
  requireLogin,
  updateProfile,
  uploadAvatar,
} from '../../utils/auth'

Page({
  data: {
    user: {
      nickName: '',
      avatarUrl: '',
      openId: '',
      phonenumber: '',
    },
    draftNickName: '',
    saving: false,
    menus: [
      { title: '账号与安全', icon: 'secured', color: '#2f6bdf' },
      { title: '消息通知', icon: 'notification', color: '#e6a23c' },
      { title: '关于系统', icon: 'info-circle', color: '#1fb86a', extra: 'v1.0.0' },
    ],
    logoutVisible: false,
  },

  async onShow() {
    if (!requireLogin()) return
    const tabBar = this.getTabBar?.()
    tabBar?.setData?.({ selected: 1 })
    const cached = getUser()
    if (cached) {
      this.setData({
        user: cached,
        draftNickName: cached.nickName || '',
      })
    }
    try {
      const user = await refreshUserInfo()
      this.setData({
        user,
        draftNickName: user.nickName || '',
      })
    } catch {
      // ignore
    }
  },

  onNickInput(e: WechatMiniprogram.Input) {
    this.setData({ draftNickName: e.detail.value || '' })
  },

  async onNickBlur(e: WechatMiniprogram.Input) {
    const nickName = String(e.detail.value || this.data.draftNickName || '').trim()
    this.setData({ draftNickName: nickName })
    if (!nickName || nickName === this.data.user.nickName || this.data.saving) {
      return
    }
    this.setData({ saving: true })
    try {
      const user = await updateProfile({ nickName })
      this.setData({ user, draftNickName: user.nickName })
      wx.showToast({ title: '昵称已保存', icon: 'success' })
    } catch (err: any) {
      wx.showToast({ title: err?.message || '昵称保存失败', icon: 'none' })
    } finally {
      this.setData({ saving: false })
    }
  },

  async onChooseAvatar(e: WechatMiniprogram.CustomEvent) {
    const avatarUrl = e.detail?.avatarUrl as string
    if (!avatarUrl || this.data.saving) return
    this.setData({ saving: true })
    wx.showLoading({ title: '上传中', mask: true })
    try {
      const user = await uploadAvatar(avatarUrl)
      wx.hideLoading()
      this.setData({ user, saving: false })
      wx.showToast({ title: '头像已更新', icon: 'success' })
    } catch (err: any) {
      wx.hideLoading()
      this.setData({ saving: false })
      wx.showToast({ title: err?.message || '头像更新失败', icon: 'none' })
    }
  },

  async onGetPhoneNumber(e: WechatMiniprogram.ButtonGetPhoneNumber) {
    const detail = e.detail || ({} as WechatMiniprogram.ButtonGetPhoneNumber['detail'])
    if (detail.errMsg && !detail.errMsg.includes(':ok')) {
      wx.showToast({ title: '已取消授权', icon: 'none' })
      return
    }
    const code = detail.code
    if (!code) {
      wx.showToast({ title: '未获取到手机号凭证', icon: 'none' })
      return
    }
    if (this.data.saving) return
    this.setData({ saving: true })
    wx.showLoading({ title: '绑定中', mask: true })
    try {
      const user = await bindPhone(code)
      wx.hideLoading()
      this.setData({ user, saving: false })
      wx.showToast({ title: '手机号已绑定', icon: 'success' })
    } catch (err: any) {
      wx.hideLoading()
      this.setData({ saving: false })
      wx.showToast({ title: err?.message || '绑定失败', icon: 'none' })
    }
  },

  onSoon() {
    wx.showToast({ title: '功能开发中', icon: 'none' })
  },

  onLogout() {
    this.setData({ logoutVisible: true })
  },

  onLogoutCancel() {
    this.setData({ logoutVisible: false })
  },

  async onLogoutConfirm() {
    this.setData({ logoutVisible: false })
    await logout()
    wx.reLaunch({ url: '/pages/login/index' })
  },
})
