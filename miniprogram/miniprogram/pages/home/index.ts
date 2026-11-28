import { getUser, refreshUserInfo, requireLogin } from '../../utils/auth'

Page({
  data: {
    user: {
      nickName: '',
      avatarUrl: '',
    },
    stats: [
      { key: 'todo', label: '待办', value: 12, color: '#2f6bdf' },
      { key: 'done', label: '已完成', value: 38, color: '#1fb86a' },
      { key: 'msg', label: '消息', value: 6, color: '#e6a23c' },
    ],
    entries: [
      { title: '我的任务', note: '查看进行中事项', icon: 'file', color: '#2f6bdf' },
      { title: '数据看板', note: '业务数据概览', icon: 'chart-bar', color: '#1fb86a' },
      { title: '系统设置', note: '偏好与通知', icon: 'setting', color: '#6b7cff' },
    ],
  },

  async onShow() {
    if (!requireLogin()) return
    const tabBar = this.getTabBar?.()
    tabBar?.setData?.({ selected: 0 })
    this.setData({ user: getUser() || this.data.user })
    try {
      const user = await refreshUserInfo()
      this.setData({ user })
    } catch {
      // 本地缓存已展示，网络失败时不打断
    }
  },

  onEntryTap(e: WechatMiniprogram.TouchEvent) {
    const title = e.currentTarget.dataset.title as string
    wx.showToast({ title: `${title}开发中`, icon: 'none' })
  },
})
