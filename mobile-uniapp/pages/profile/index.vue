<template>
  <wd-config-provider :theme-vars="themeVars">
    <view class="profile-page">
      <!-- ==================== 用户头部信息（区分已登录 / 未登录态） ==================== -->
      <!-- 已登录态 -->
      <view
        v-if="userStore.isLoggedIn"
        class="profile-header"
        @click="handleMenuClick('进入个人资料')"
      >
        <view class="avatar-ring">
          <image
            v-if="userStore.user.avatar"
            class="avatar-logged avatar-logged--img"
            :src="userStore.user.avatar"
            mode="aspectFill"
          />
          <view v-else class="avatar-logged">
            <text>{{ userStore.user.avatarText || '微' }}</text>
          </view>
        </view>
        <view class="user-meta">
          <view class="user-meta__top">
            <text class="user-meta__name">{{ userStore.user.name || '微信用户' }}</text>
            <view class="user-meta__role">{{ userStore.user.role }}</view>
          </view>
          <view class="user-meta__phone">
            {{ userStore.user.phone || '未绑定手机号' }}
          </view>
        </view>
        <wd-icon name="chevron-right" size="32rpx" color="#BFBFBF" />
      </view>

      <!-- 未登录态 -->
      <view v-else class="profile-header" @click="goToLogin">
        <view class="avatar-guest">
          <wd-icon name="user" size="56rpx" color="#BFBFBF" />
        </view>
        <view class="user-meta">
          <view class="user-meta__name">点击登录 / 注册</view>
          <view class="user-meta__phone">登录后体验完整功能</view>
        </view>
        <view @click.stop="goToLogin">
          <wd-button
            type="primary"
            size="small"
            round
            custom-class="btn-goto-login"
          >
            去登录
          </wd-button>
        </view>
      </view>

      <!-- ==================== 主体卡片区 ==================== -->
      <view class="profile-body">
        <!-- ==================== 数据概览卡 ==================== -->
        <!-- [业务插槽] 二次开发时将 stats 替换为后端返回的用户统计数据 -->
        <view class="wd-surface-card stats-card">
          <view
            v-for="(stat, idx) in statsList"
            :key="idx"
            class="stat-item"
            @click="handleMenuClick(stat.toastText)"
          >
            <view class="stat-item__num">
              {{ userStore.isLoggedIn ? stat.value : '--' }}
            </view>
            <view class="stat-item__label">{{ stat.label }}</view>
          </view>
        </view>

        <!-- ==================== [wd-cell-group] 圆角分组列表 1 ==================== -->
        <!-- [业务插槽] 二次开发时可在 wd-cell 上配置 to="/pages/xxx/index" 实现页面跳转 -->
        <view class="cell-card">
          <wd-cell-group border>
            <wd-cell
              title="个人资料"
              :value="userStore.isLoggedIn ? '已同步' : '请先登录'"
              is-link
              center
              @click="handleProfileClick"
            >
              <template #icon>
                <view class="cell-icon">
                  <wd-icon name="user" size="36rpx" color="#4D80F0" />
                </view>
              </template>
            </wd-cell>

            <wd-cell
              title="绑定手机号"
              :value="userStore.isLoggedIn ? (userStore.user.phone || '去绑定') : '请先登录'"
              :is-link="!(userStore.isLoggedIn && !userStore.user.phoneRaw)"
              center
              @click="handleBindPhoneHint"
            >
              <template #icon>
                <view class="cell-icon">
                  <wd-icon name="mobile" size="36rpx" color="#07C160" />
                </view>
              </template>
              <template v-if="userStore.isLoggedIn && !userStore.user.phoneRaw" #right-icon>
                <button
                  class="phone-bind-btn"
                  open-type="getPhoneNumber"
                  @getphonenumber="onGetPhoneNumber"
                >
                  授权
                </button>
              </template>
            </wd-cell>

            <wd-cell
              title="我的记录"
              is-link
              center
              @click="handleMenuClick('进入我的订单/记录')"
            >
              <template #icon>
                <view class="cell-icon">
                  <wd-icon name="list" size="36rpx" color="#34D19D" />
                </view>
              </template>
            </wd-cell>

            <wd-cell
              title="联系客服"
              is-link
              center
              @click="handleMenuClick('接入在线客服')"
            >
              <template #icon>
                <view class="cell-icon">
                  <wd-icon name="service" size="36rpx" color="#F0883A" />
                </view>
              </template>
            </wd-cell>
          </wd-cell-group>
        </view>

        <!-- ==================== [wd-cell-group] 圆角分组列表 2 ==================== -->
        <view class="cell-card">
          <wd-cell-group border>
            <wd-cell title="消息通知" center custom-value-class="cell-switch-value">
              <template #icon>
                <view class="cell-icon">
                  <wd-icon name="notification" size="36rpx" color="#8C8C8C" />
                </view>
              </template>
              <wd-switch
                v-model="notifyEnabled"
                size="40rpx"
                active-color="#4D80F0"
                inactive-color="#E5E5E5"
                @change="handleNotifyChange"
              />
            </wd-cell>

            <wd-cell
              title="关于与协议"
              value="v1.0.0"
              is-link
              center
              @click="handleMenuClick('查看协议与版本信息')"
            >
              <template #icon>
                <view class="cell-icon">
                  <wd-icon name="secured" size="36rpx" color="#8C8C8C" />
                </view>
              </template>
            </wd-cell>
          </wd-cell-group>
        </view>

        <!-- ==================== 登录 / 退出登录按钮 ==================== -->
        <view class="auth-action-wrap">
          <wd-button
            v-if="userStore.isLoggedIn"
            type="default"
            block
            round
            custom-class="btn-logout"
            @click="handleAuthButton"
          >
            退出登录
          </wd-button>

          <wd-button
            v-else
            type="primary"
            block
            round
            custom-class="btn-login-now"
            @click="handleAuthButton"
          >
            立即登录
          </wd-button>
        </view>
      </view>

      <!-- ==================== [wd-toast] 全局轻提示 ==================== -->
      <wd-toast />
    </view>
  </wd-config-provider>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { useToast } from '@/uni_modules/wot-design-uni'
import { useUserStore } from '@/stores/user'

const toast = useToast()
const userStore = useUserStore()

// Wot Design Uni 主题变量（注意：cellWrapperPadding 在组件内部用于 4 值 padding 简写，必须传单值）
const themeVars = reactive({
  colorTheme: '#4D80F0',
  cellPadding: '32rpx',
  cellWrapperPadding: '28rpx',
  cellLineHeight: '40rpx',
  cellTitleFs: '28rpx',
  cellTitleColor: '#262626',
  cellValueFs: '24rpx',
  cellValueColor: '#8C8C8C',
  cellArrowSize: '32rpx',
  cellArrowColor: '#BFBFBF'
})

// 数据概览统计项（业务数据暂用占位）
const statsList = ref([
  { label: '我的收藏', value: 12, toastText: '数据项一' },
  { label: '待办事项', value: 5, toastText: '数据项二' },
  { label: '历史记录', value: 28, toastText: '数据项三' }
])

const notifyEnabled = ref(true)
const logoutLoading = ref(false)

onShow(() => {
  if (userStore.isLoggedIn) {
    userStore.refreshProfile().catch(() => {})
  }
})

function handleMenuClick(msg) {
  toast.show(msg)
}

function handleNotifyChange({ value }) {
  toast.show(value ? '已开启通知' : '已关闭通知')
}

function ensureLogin() {
  if (userStore.isLoggedIn) return true
  goToLogin()
  return false
}

function handleProfileClick() {
  if (!ensureLogin()) return
  toast.show('资料已与后台同步')
}

function handleBindPhoneHint() {
  if (!ensureLogin()) return
  if (userStore.user.phoneRaw) {
    toast.show(`已绑定 ${userStore.user.phone}`)
  }
}

/**
 * 微信手机号授权 → POST /mp/user/phone
 */
async function onGetPhoneNumber(e) {
  if (!ensureLogin()) return
  const detail = e?.detail || {}
  if (detail.errMsg && !String(detail.errMsg).includes('ok')) {
    toast.show('已取消手机号授权')
    return
  }
  const code = detail.code
  if (!code) {
    toast.show('未获取到手机号凭证，请使用真机并开通权限')
    return
  }
  try {
    await userStore.bindPhone(code)
    toast.show('手机号绑定成功')
  } catch (err) {
    toast.show(err?.message || '绑定失败')
  }
}

function goToLogin() {
  uni.navigateTo({
    url: '/pages/login/index',
    fail: () => {
      uni.reLaunch({ url: '/pages/login/index' })
    }
  })
}

async function handleAuthButton() {
  if (!userStore.isLoggedIn) {
    goToLogin()
    return
  }
  if (logoutLoading.value) return
  logoutLoading.value = true
  try {
    await userStore.logout()
    toast.show('已退出登录')
    setTimeout(() => goToLogin(), 300)
  } catch (err) {
    toast.show(err?.message || '退出失败')
  } finally {
    logoutLoading.value = false
  }
}
</script>

<style lang="scss" scoped>
.profile-page {
  min-height: calc(100vh - var(--window-top, 0px) - var(--window-bottom, 0px));
  box-sizing: border-box;
  background: linear-gradient(180deg, #E8F0FE 0%, #F7F8FA 100%);
  padding-bottom: 48rpx;
}

/* 用户头部信息 */
.profile-header {
  padding: 32rpx 40rpx 40rpx;
  display: flex;
  align-items: center;
  gap: 28rpx;
}

.avatar-ring {
  width: 112rpx;
  height: 112rpx;
  border-radius: 50%;
  background: #FFFFFF;
  padding: 4rpx;
  box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
  flex-shrink: 0;
}

.avatar-logged {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: #EEF3FE;
  color: #4D80F0;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 36rpx;
  font-weight: 700;

  &--img {
    display: block;
    background: #F5F5F5;
  }
}

.phone-bind-btn {
  margin: 0;
  padding: 0 20rpx;
  height: 48rpx;
  line-height: 48rpx;
  font-size: 22rpx;
  color: #07C160;
  background: rgba(7, 193, 96, 0.1);
  border: none;
  border-radius: 999rpx;

  &::after {
    border: none;
  }
}

.avatar-guest {
  width: 112rpx;
  height: 112rpx;
  border-radius: 50%;
  background: #FFFFFF;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
  flex-shrink: 0;
}

.user-meta {
  flex: 1;
  min-width: 0;

  &__top {
    display: flex;
    align-items: center;
    gap: 16rpx;
  }

  &__name {
    font-size: 36rpx;
    font-weight: 700;
    color: #262626;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__role {
    font-size: 20rpx;
    font-weight: 500;
    padding: 4rpx 16rpx;
    border-radius: 999rpx;
    background: rgba(77, 128, 240, 0.1);
    color: #4D80F0;
    flex-shrink: 0;
  }

  &__phone {
    font-size: 24rpx;
    color: #8C8C8C;
    margin-top: 6rpx;
  }
}

:deep(.btn-goto-login) {
  padding: 0 32rpx !important;
  height: 56rpx !important;
  line-height: 56rpx !important;
  font-size: 24rpx !important;
  font-weight: 500 !important;
  background: #4D80F0 !important;
  border-color: #4D80F0 !important;
  box-shadow: 0 2rpx 8rpx rgba(77, 128, 240, 0.25);
}

/* 主体内容容器 */
.profile-body {
  padding: 0 32rpx;
  display: flex;
  flex-direction: column;
  gap: 28rpx;
}

/* 数据概览卡 */
.stats-card {
  padding: 32rpx 0;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  text-align: center;
}

.stat-item {
  position: relative;
  padding: 0 16rpx;

  &:not(:last-child)::after {
    content: '';
    position: absolute;
    right: 0;
    top: 8rpx;
    bottom: 8rpx;
    width: 2rpx;
    background: #F0F0F0;
  }

  &__num {
    font-size: 36rpx;
    font-weight: 700;
    color: #262626;
    line-height: 1.3;
  }

  &__label {
    font-size: 24rpx;
    color: #8C8C8C;
    margin-top: 6rpx;
  }
}

/* 圆角分组列表容器 */
.cell-card {
  border-radius: 24rpx;
  overflow: hidden;
  background: #FFFFFF;
  box-shadow: 0 4rpx 24rpx rgba(0, 0, 0, 0.025);

  :deep(.wd-cell) {
    padding-left: 32rpx;
  }

  :deep(.wd-cell__wrapper) {
    padding: 28rpx 32rpx 28rpx 0 !important;
    align-items: center !important;
  }

  :deep(.wd-cell__left) {
    align-items: center !important;
    margin-right: 24rpx;
  }

  :deep(.wd-cell__right) {
    flex: 0 0 auto;
  }

  :deep(.wd-cell__body) {
    align-items: center !important;
    justify-content: flex-end;
  }

  :deep(.wd-cell__value) {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    text-align: right;
  }

  :deep(.wd-cell__arrow-right) {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    margin-left: 8rpx;
  }
}

.cell-icon {
  width: 40rpx;
  height: 40rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 24rpx;
  flex-shrink: 0;
}

/* 底部登录/退出按钮 */
.auth-action-wrap {
  margin-top: 4rpx;
}

:deep(.btn-logout) {
  height: 88rpx !important;
  line-height: 88rpx !important;
  background: #FFFFFF !important;
  border: none !important;
  color: #FA4350 !important;
  font-size: 28rpx !important;
  font-weight: 500 !important;
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.025) !important;

  &:active {
    background: #FFF5F5 !important;
  }
}

:deep(.btn-login-now) {
  height: 88rpx !important;
  line-height: 88rpx !important;
  background: #4D80F0 !important;
  border-color: #4D80F0 !important;
  color: #FFFFFF !important;
  font-size: 28rpx !important;
  font-weight: 500 !important;
  box-shadow: 0 12rpx 32rpx rgba(77, 128, 240, 0.28) !important;
}
</style>
