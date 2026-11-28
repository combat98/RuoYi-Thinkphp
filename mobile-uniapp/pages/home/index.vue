<template>
  <wd-config-provider :theme-vars="themeVars">
    <view class="home-page">
      <!-- ==================== [wd-search] 顶部吸顶搜索栏 ==================== -->
      <view class="search-sticky">
        <wd-search
          v-model="searchKeyword"
          placeholder="搜索功能或内容"
          placeholder-left
          hide-cancel
          custom-class="home-wd-search"
          @search="handleSearch"
        />
      </view>

      <!-- ==================== 首页主内容容器 ==================== -->
      <view class="home-body">
        <!-- ==================== [wd-swiper] 轮播主视觉位 ==================== -->
        <!-- [业务插槽] 二次开发时可将 bannerList 替换为后端接口返回的轮播图或活动数据 -->
        <view class="swiper-section">
          <wd-swiper
            v-model:current="swiperCurrent"
            :list="bannerList"
            height="280rpx"
            :autoplay="true"
            :indicator="false"
            custom-class="home-wd-swiper"
            @click="handleBannerClick"
          >
            <template #default="{ item }">
              <view class="banner-card">
                <view class="banner-card__circle-lg"></view>
                <view class="banner-card__circle-sm"></view>
                <view class="banner-card__badge">{{ item.badge }}</view>
                <view class="banner-card__content">
                  <view class="banner-card__title">{{ item.title }}</view>
                  <view class="banner-card__desc">{{ item.desc }}</view>
                </view>
                <!-- 1:1 还原右下角胶囊指示点 -->
                <view class="banner-card__dots">
                  <view
                    v-for="(_, dotIdx) in bannerList"
                    :key="dotIdx"
                    :class="['banner-dot', swiperCurrent === dotIdx ? 'is-active' : '']"
                  ></view>
                </view>
              </view>
            </template>
          </wd-swiper>
        </view>

        <!-- ==================== [wd-notice-bar] 轻提示通告栏 ==================== -->
        <!-- [业务插槽] 二次开发时绑定系统公告列表，点击可跳转公告详情页 -->
        <view class="notice-section">
          <wd-notice-bar
            text="这是一条全局公告提示信息（wd-notice-bar）"
            prefix="sound"
            color="#4D80F0"
            background-color="#EEF3FE"
            :scrollable="false"
            custom-class="home-wd-notice"
            @click="handleNoticeClick"
          >
            <template #suffix>
              <wd-icon name="chevron-right" size="28rpx" color="#4D80F0" custom-style="opacity: 0.7;" />
            </template>
          </wd-notice-bar>
        </view>

        <!-- ==================== [wd-grid] 4 列宫格快捷入口 ==================== -->
        <!-- [业务插槽] 二次开发时修改 gridItems 的 url 或点击逻辑即可扩展金刚区导航 -->
        <view class="wd-surface-card grid-section">
          <wd-grid :column="4" clickable>
            <wd-grid-item
              v-for="(nav, idx) in gridItems"
              :key="idx"
              use-icon-slot
              :text="nav.text"
              custom-class="home-grid-item"
              @itemclick="handleGridClick(nav)"
            >
              <template #icon>
                <view class="grid-icon-box" :style="{ backgroundColor: nav.bg }">
                  <wd-icon :name="nav.icon" size="40rpx" :color="nav.color" />
                </view>
              </template>
            </wd-grid-item>
          </wd-grid>
        </view>

        <!-- ==================== [wd-tabs + 业务列表插槽] ==================== -->
        <view class="wd-surface-card list-card">
          <wd-tabs
            v-model="activeTab"
            :slidable-num="10"
            color="#262626"
            inactive-color="#595959"
            :line-width="20"
            :line-height="3"
            custom-class="home-wd-tabs"
          >
            <wd-tab
              v-for="(tab, tabIdx) in tabCategories"
              :key="tabIdx"
              :title="tab.title"
              :name="tab.name"
            >
              <!-- [业务列表插槽] 二开直接循环渲染此结构或替换为分页列表组件 -->
              <view class="biz-list">
                <view
                  v-for="(item, index) in filteredList"
                  :key="item.id || index"
                  class="biz-item"
                  @click="handleItemClick(item)"
                >
                  <view class="biz-item__main">
                    <view class="biz-item__header">
                      <text class="biz-item__title">{{ item.title }}</text>
                      <wd-tag
                        color="#8C8C8C"
                        bg-color="#F5F6FA"
                        custom-class="biz-item__sub-tag"
                      >
                        {{ item.tag }}
                      </wd-tag>
                    </view>
                    <view class="biz-item__desc">{{ item.desc }}</view>
                  </view>

                  <!-- 右侧状态标签 (wd-tag 圆角胶囊) -->
                  <wd-tag
                    round
                    :color="item.color"
                    :bg-color="item.bg"
                    custom-class="biz-item__status-tag"
                  >
                    {{ item.status }}
                  </wd-tag>
                </view>
              </view>
            </wd-tab>
          </wd-tabs>
        </view>
      </view>

      <!-- ==================== [wd-toast] 全局轻提示 ==================== -->
      <wd-toast />
    </view>
  </wd-config-provider>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { useToast } from '@/uni_modules/wot-design-uni'

const toast = useToast()

// Wot Design Uni 主题变量配置
const themeVars = reactive({
  colorTheme: '#4D80F0',
  searchInputBg: '#F5F6FA',
  searchInputHeight: '68rpx',
  searchInputRadius: '999rpx',
  searchPlaceholderColor: '#BFBFBF',
  noticeBarBorderRadius: '20rpx',
  tabsNavLineBgColor: '#4D80F0',
  tabsNavFs: '28rpx',
  gridItemPadding: '16rpx 0'
})

// 搜索关键词
const searchKeyword = ref('')

// 轮播图当前索引与数据源
const swiperCurrent = ref(0)
const bannerList = ref([
  {
    badge: 'wd-swiper 轮播插槽',
    title: '核心业务展示区',
    desc: '简洁清透的 Wot 视觉风格，适合快速二次开发'
  },
  {
    badge: 'wd-swiper 轮播插槽',
    title: '开箱即用小程序底座',
    desc: '标准 Vue 3 + Wot Design Uni 组件化架构'
  },
  {
    badge: 'wd-swiper 轮播插槽',
    title: '全局主题轻松定制',
    desc: '通过 CSS 变量与 ConfigProvider 一键换肤'
  }
])

// 4 列宫格快捷入口配置
const gridItems = ref([
  { text: '功能一', toastText: '入口一', icon: 'app', color: '#4D80F0', bg: '#EEF3FE' },
  { text: '功能二', toastText: '入口二', icon: 'calendar', color: '#34D19D', bg: '#EBFBF5' },
  { text: '功能三', toastText: '入口三', icon: 'file', color: '#F0883A', bg: '#FEF3EB' },
  { text: '功能四', toastText: '入口四', icon: 'star', color: '#FA4350', bg: '#FFF0F1' }
])

// Tabs 分类定义
const activeTab = ref(0)
const tabCategories = [
  { title: '全部', name: 0 },
  { title: '分类一', name: 1 },
  { title: '分类二', name: 2 }
]

// 首页列表插槽数据（二开直接替换为接口返回数据）
const listData = ref([
  {
    id: 1,
    title: '业务卡片项一',
    tag: '标签',
    desc: '副标题或摘要说明文案，支持单行截断展示',
    status: '进行中',
    color: '#4D80F0',
    bg: '#EEF3FE'
  },
  {
    id: 2,
    title: '业务卡片项二',
    tag: '推荐',
    desc: '基于 Wot Design Uni 风格的通用列表项模板',
    status: '已完成',
    color: '#34D19D',
    bg: '#EBFBF5'
  },
  {
    id: 3,
    title: '业务卡片项三',
    tag: '待办',
    desc: '点击整行可跳转对应二级详情页或弹出操作层',
    status: '待处理',
    color: '#F0883A',
    bg: '#FEF3EB'
  }
])

// 根据当前选中的 Tab 过滤列表数据
const filteredList = computed(() => {
  const idx = Number(activeTab.value)
  if (idx === 0) return listData.value
  return [listData.value[(idx - 1) % listData.value.length]]
})

/**
 * 搜索触发回调
 * [业务插槽] 二次开发时在此跳转搜索结果页或筛选当前列表
 */
function handleSearch({ value }) {
  const kw = value || searchKeyword.value
  toast.show(`搜索：${kw}`)
}

/**
 * 点击轮播图回调
 */
function handleBannerClick({ index }) {
  const current = bannerList.value[index]
  if (current) {
    toast.show(current.title)
  }
}

/**
 * 点击通告栏回调
 */
function handleNoticeClick() {
  toast.show('点击了通告栏')
}

/**
 * 点击宫格导航项回调
 */
function handleGridClick(nav) {
  toast.show(nav.toastText)
}

/**
 * 点击业务列表项回调
 * [业务插槽] 二次开发时可使用 uni.navigateTo 跳转详情页
 */
function handleItemClick(item) {
  toast.show(`点击了「${item.title}」`)
}
</script>

<style lang="scss" scoped>
.home-page {
  min-height: calc(100vh - var(--window-top, 0px) - var(--window-bottom, 0px));
  box-sizing: border-box;
  background-color: var(--wot-color-bg);
  padding-bottom: 48rpx;
}

/* 顶部吸顶搜索栏 */
.search-sticky {
  position: sticky;
  top: 0;
  z-index: 20;
  background: #FFFFFF;
  padding: 8rpx 32rpx 24rpx;

  :deep(.home-wd-search) {
    padding: 0 !important;
    background: #FFFFFF !important;
  }
}

/* 主体内容区 */
.home-body {
  padding: 24rpx 32rpx 0;
  display: flex;
  flex-direction: column;
  gap: 28rpx;
}

/* 轮播卡片 */
.swiper-section {
  border-radius: 24rpx;
  overflow: hidden;
  box-shadow: 0 12rpx 36rpx rgba(77, 128, 240, 0.22);
}

.banner-card {
  position: relative;
  width: 100%;
  height: 280rpx;
  border-radius: 24rpx;
  overflow: hidden;
  background: linear-gradient(135deg, #4D80F0 0%, #5E8DF5 50%, #7AA5FF 100%);
  padding: 32rpx;
  color: #FFFFFF;
  display: flex;
  flex-direction: column;
  justify-content: space-between;

  &__circle-lg {
    position: absolute;
    right: -48rpx;
    bottom: -64rpx;
    width: 288rpx;
    height: 288rpx;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.15);
    pointer-events: none;
  }

  &__circle-sm {
    position: absolute;
    right: 80rpx;
    top: -48rpx;
    width: 160rpx;
    height: 160rpx;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    pointer-events: none;
  }

  &__badge {
    position: relative;
    z-index: 2;
    align-self: flex-start;
    font-size: 22rpx;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(8px);
    padding: 6rpx 20rpx;
    border-radius: 999rpx;
  }

  &__content {
    position: relative;
    z-index: 2;
  }

  &__title {
    font-size: 34rpx;
    font-weight: 700;
    letter-spacing: -0.5rpx;
  }

  &__desc {
    font-size: 24rpx;
    color: rgba(255, 255, 255, 0.85);
    margin-top: 6rpx;
  }

  &__dots {
    position: absolute;
    right: 32rpx;
    bottom: 24rpx;
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 12rpx;
  }
}

.banner-dot {
  width: 12rpx;
  height: 12rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.45);
  transition: all 0.25s ease;

  &.is-active {
    width: 32rpx;
    background: #FFFFFF;
  }
}

/* 通告栏 */
.notice-section {
  :deep(.home-wd-notice) {
    border-radius: 20rpx !important;
    padding: 20rpx 28rpx !important;
  }
}

/* 4 列宫格快捷入口 */
.grid-section {
  padding: 16rpx 8rpx;

  :deep(.wd-grid-item__text) {
    margin-top: 12rpx;
    font-size: 24rpx;
    color: #595959;
  }
}

.grid-icon-box {
  width: 88rpx;
  height: 88rpx;
  border-radius: 32rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
}

/* 业务列表卡片 */
.list-card {
  overflow: hidden;

  :deep(.home-wd-tabs) {
    .wd-tabs__nav {
      border-bottom: 2rpx solid #F0F0F0;
      padding: 0 12rpx;
    }

    .wd-tabs__nav-container {
      justify-content: flex-start;
    }

    .wd-tabs__nav-item {
      flex: 0 0 auto;
      padding: 0 24rpx;
    }
  }
}

.biz-list {
  display: flex;
  flex-direction: column;
}

.biz-item {
  padding: 28rpx 32rpx;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24rpx;
  border-bottom: 2rpx solid #F0F0F0;
  transition: background-color 0.15s;

  &:last-child {
    border-bottom: none;
  }

  &:active {
    background-color: #FAFAFA;
  }

  &__main {
    flex: 1;
    min-width: 0;
  }

  &__header {
    display: flex;
    align-items: center;
    gap: 16rpx;
  }

  &__title {
    font-size: 28rpx;
    font-weight: 500;
    color: #262626;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__desc {
    font-size: 24rpx;
    color: #8C8C8C;
    margin-top: 8rpx;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

:deep(.biz-item__sub-tag) {
  font-size: 20rpx !important;
  padding: 4rpx 12rpx !important;
  border-radius: 8rpx !important;
  flex-shrink: 0;
}

:deep(.biz-item__status-tag) {
  font-size: 22rpx !important;
  font-weight: 500 !important;
  padding: 8rpx 20rpx !important;
  border-radius: 999rpx !important;
  flex-shrink: 0;
}
</style>
