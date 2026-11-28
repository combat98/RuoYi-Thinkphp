Component({
  options: {
    styleIsolation: 'shared',
  },
  data: {
    selected: 0,
    list: [
      {
        value: 0,
        text: '首页',
        icon: 'home',
        iconActive: 'home-filled',
        path: '/pages/home/index',
      },
      {
        value: 1,
        text: '我的',
        icon: 'user',
        iconActive: 'user-filled',
        path: '/pages/mine/index',
      },
    ],
  },

  methods: {
    onChange(e: WechatMiniprogram.CustomEvent) {
      const value = Number(e.detail?.value)
      const item = this.data.list.find((i) => i.value === value)
      if (!item) return
      this.setData({ selected: value })
      wx.switchTab({ url: item.path })
    },
  },
})
