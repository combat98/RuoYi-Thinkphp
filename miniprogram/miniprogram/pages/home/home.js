import Toast from 'tdesign-miniprogram/toast/index';

/**
 * 构建 TDesign 品牌渐变轮播 SVG Data URI（无需外部图片依赖即可 1:1 还原主视觉轮播位）
 */
function createBannerSvg(tagText, title, subtitle, fromColor = '#0052D9', toColor = '#266FE8') {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 343 142" width="686" height="284">
    <defs>
      <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
        <stop offset="0%" stop-color="${fromColor}" />
        <stop offset="100%" stop-color="${toColor}" />
      </linearGradient>
    </defs>
    <rect width="343" height="142" rx="12" fill="url(#g)" />
    <circle cx="311" cy="110" r="72" fill="#FFFFFF" fill-opacity="0.1" />
    <rect x="16" y="16" width="110" height="22" rx="4" fill="#FFFFFF" fill-opacity="0.2" />
    <text x="26" y="31" fill="#FFFFFF" font-size="11" font-family="-apple-system, PingFang SC, sans-serif">${tagText}</text>
    <text x="16" y="102" fill="#FFFFFF" font-size="17" font-weight="bold" font-family="-apple-system, PingFang SC, sans-serif">${title}</text>
    <text x="16" y="122" fill="#FFFFFF" fill-opacity="0.82" font-size="12" font-family="-apple-system, PingFang SC, sans-serif">${subtitle}</text>
  </svg>`;
  return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`;
}

// [SLOT] 首页业务列表基础数据源（二开可直接替换为后端 API 数据）
const LIST_DATA = [
  {
    title: '业务列表项一',
    tag: '标签',
    desc: '副标题或摘要信息，支持单行截断展示',
    status: '进行中',
    tagTheme: 'primary'
  },
  {
    title: '业务列表项二',
    tag: '推荐',
    desc: '符合 TDesign 移动端列表与 t-tag 浅色标签规范',
    status: '已完成',
    tagTheme: 'success'
  },
  {
    title: '业务列表项三',
    tag: '待办',
    desc: '点击整行可跳转二级详情页或唤起底部抽屉',
    status: '待处理',
    tagTheme: 'warning'
  }
];

Page({
  data: {
    searchKeyword: '',
    swiperCurrent: 0,
    swiperList: [
      {
        value: createBannerSvg('t-swiper 轮播插槽', '核心业务主视觉位', '腾讯 TDesign 规范底座 · 开箱即用便于二开'),
        ariaLabel: '核心业务主视觉位'
      },
      {
        value: createBannerSvg('t-swiper 轮播插槽', '模块化业务扩展架构', '统一视觉 Token 与标准原生组件封装', '#003CAB', '#0052D9'),
        ariaLabel: '模块化业务扩展架构'
      },
      {
        value: createBannerSvg('t-swiper 轮播插槽', '多场景高频组件开箱即用', '支持一键换肤、脱敏会话管理与二开插槽', '#0052D9', '#366EF4'),
        ariaLabel: '多场景高频组件开箱即用'
      }
    ],
    gridList: [
      { text: '功能一', icon: 'view-module', color: '#0052D9', bg: '#F2F3FF', toast: '功能入口一' },
      { text: '功能二', icon: 'calendar', color: '#2BA471', bg: '#E3F9E9', toast: '功能入口二' },
      { text: '功能三', icon: 'file', color: '#E37318', bg: '#FFF1E9', toast: '功能入口三' },
      { text: '功能四', icon: 'app', color: '#D54941', bg: '#FFF0ED', toast: '功能入口四' }
    ],
    activeTab: 0,
    filteredList: LIST_DATA
  },

  showToast(message) {
    Toast({
      context: this,
      selector: '#t-toast',
      message,
      duration: 1800
    });
  },

  /**
   * 顶部搜索栏输入与提交
   */
  onSearchChange(e) {
    this.setData({ searchKeyword: e?.detail?.value || '' });
  },

  onSearchSubmit(e) {
    const keyword = (e?.detail?.value || this.data.searchKeyword || '').trim();
    this.showToast(`搜索：${keyword || '全部'}`);
  },

  /**
   * 轮播图切换与点击
   */
  onSwiperChange(e) {
    this.setData({ swiperCurrent: Number(e?.detail?.current || 0) });
  },

  onSwiperClick(e) {
    const index = Number(e?.detail?.index || 0) + 1;
    this.showToast(`点击了轮播图第 ${index} 项`);
  },

  /**
   * 通告栏点击
   */
  onNoticeClick() {
    this.showToast('查看系统公告详情');
  },

  /**
   * 金刚区点击
   */
  onGridItemClick(e) {
    const title = e?.currentTarget?.dataset?.title || '功能入口';
    this.showToast(title);
  },

  /**
   * 业务列表分类 Tab 切换
   */
  onTabChange(e) {
    const idx = Number(e?.detail?.value || 0);
    const filteredList = idx === 0
      ? LIST_DATA
      : [LIST_DATA[(idx - 1) % LIST_DATA.length]];

    this.setData({
      activeTab: idx,
      filteredList
    });
  },

  /**
   * 业务列表项点击
   */
  onListItemTap(e) {
    const title = e?.currentTarget?.dataset?.title || '';
    this.showToast(`点击了「${title}」`);
  }
});
