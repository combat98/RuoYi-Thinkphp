import { isLoggedIn } from './utils/auth'

App<IAppOption>({
  globalData: {},
  onLaunch() {
    // 已登录则直接进首页；未登录停留在登录页（pages 首项）
    if (isLoggedIn()) {
      wx.switchTab({ url: '/pages/home/index' })
    }
  },
})
