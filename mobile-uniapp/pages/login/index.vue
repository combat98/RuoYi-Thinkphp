<template>
  <wd-config-provider :theme-vars="themeVars">
    <view class="login-page">
      <!-- 顶部环境装饰光晕 -->
      <view class="bg-orb bg-orb--primary"></view>
      <view class="bg-orb bg-orb--secondary"></view>

      <!-- ==================== [SLOT] 品牌视觉主区 ==================== -->
      <view class="hero-section">
        <view class="logo-ring">
          <view class="brand-logo">
            <wd-icon name="layers" size="60rpx" color="#FFFFFF" />
          </view>
        </view>

        <view class="brand-badge">
          <wd-icon name="secured" size="26rpx" color="#4D80F0" />
          <text>RuoYi-ThinkPHP 官方小程序</text>
        </view>

        <view class="brand-title">欢迎使用轻舟</view>
        <view class="brand-subtitle">安全便捷的数字化移动工作台，一键开启高效协同</view>
      </view>

      <!-- ==================== [SLOT] 核心亮点特性背书卡片 ==================== -->
      <view class="feature-card">
        <view class="feature-item">
          <view class="feature-icon feature-icon--blue">
            <wd-icon name="secured" size="38rpx" color="#4D80F0" />
          </view>
          <view class="feature-title">微信安全认证</view>
          <view class="feature-desc">官方通道加密授权</view>
        </view>

        <view class="feature-divider"></view>

        <view class="feature-item">
          <view class="feature-icon feature-icon--green">
            <wd-icon name="check-circle-filled" size="38rpx" color="#2BA471" />
          </view>
          <view class="feature-title">免密极速登录</view>
          <view class="feature-desc">告别繁琐短信验证码</view>
        </view>

        <view class="feature-divider"></view>

        <view class="feature-item">
          <view class="feature-icon feature-icon--orange">
            <wd-icon name="cloud" size="38rpx" color="#F0883A" />
          </view>
          <view class="feature-title">多端实时同步</view>
          <view class="feature-desc">业务数据无缝衔接</view>
        </view>
      </view>

      <!-- ==================== [SLOT] 微信一键登录主操作区 ==================== -->
      <view class="action-card">
        <wd-button
          type="success"
          block
          round
          :loading="wxLoading"
          :disabled="wxLoading"
          custom-class="btn-wechat"
          @click="handleWxLogin"
        >
          <view class="btn-inner">
            <wd-icon name="chat1" size="36rpx" color="#FFFFFF" />
            <text>微信一键登录</text>
          </view>
        </wd-button>

        <view class="login-tip">首次登录将自动创建账号，可稍后在「我的」绑定手机号</view>

        <!-- 协议单行水平居中对齐 -->
        <view class="agreement-row">
          <view class="agreement-box" @click="toggleAgree">
            <view class="checkbox-box" :class="{ 'checkbox-box--checked': agreed }">
              <wd-icon v-if="agreed" name="check-bold" size="20rpx" color="#FFFFFF" />
            </view>
            <view class="agreement-text">
              <text>已阅读并同意</text>
              <text class="agreement-link" @click.stop="showAgreement('《用户协议》')">《用户协议》</text>
              <text>与</text>
              <text class="agreement-link" @click.stop="showAgreement('《隐私政策》')">《隐私政策》</text>
            </view>
          </view>
        </view>
      </view>

      <!-- ==================== 底部游客免登录体验入口 ==================== -->
      <view class="guest-footer">
        <view class="guest-btn" @click="goHomeAsGuest">
          <text class="guest-btn__text">暂不登录，先去首页逛逛</text>
          <wd-icon name="chevron-right" size="28rpx" color="#8C8C8C" />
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

// Wot Design Uni 主题变量映射
const themeVars = reactive({
  colorTheme: '#4D80F0',
  colorSuccess: '#07C160',
  colorWarning: '#F0883A',
  colorDanger: '#FA4350'
})

// 协议勾选与加载状态
const agreed = ref(true)
const wxLoading = ref(false)

onShow(() => {
  if (userStore.isLoggedIn) {
    uni.switchTab({ url: '/pages/home/index' })
  }
})

/**
 * 切换用户协议勾选
 */
function toggleAgree() {
  agreed.value = !agreed.value
}

/**
 * 校验用户协议勾选
 */
function checkAgree() {
  if (!agreed.value) {
    toast.show('请先阅读并勾选用户协议与隐私政策')
    return false
  }
  return true
}

/**
 * 微信一键登录：uni.login → /mp/login
 */
async function handleWxLogin() {
  if (!checkAgree() || wxLoading.value) return
  wxLoading.value = true
  try {
    await userStore.loginWithWechat()
    toast.show('登录成功')
    setTimeout(() => {
      uni.switchTab({ url: '/pages/home/index' })
    }, 300)
  } catch (err) {
    toast.show(err?.message || '登录失败')
  } finally {
    wxLoading.value = false
  }
}

/**
 * 查看协议内容
 */
function showAgreement(title) {
  toast.show(`查看${title}`)
}

/**
 * 暂不登录，游客模式进入首页
 */
function goHomeAsGuest() {
  uni.switchTab({ url: '/pages/home/index' })
}
</script>

<style lang="scss" scoped>
.login-page {
  position: relative;
  min-height: calc(100vh - var(--window-top, 0px) - var(--window-bottom, 0px));
  box-sizing: border-box;
  padding: 56rpx 48rpx calc(56rpx + env(safe-area-inset-bottom));
  display: flex;
  flex-direction: column;
  background: linear-gradient(180deg, #EEF3FF 0%, #F7F9FF 38%, #FFFFFF 76%);
  overflow: hidden;
}

/* 顶部环境装饰光晕 */
.bg-orb {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  z-index: 0;
}

.bg-orb--primary {
  width: 420rpx;
  height: 420rpx;
  top: -140rpx;
  right: -120rpx;
  background: radial-gradient(circle, rgba(77, 128, 240, 0.14) 0%, rgba(77, 128, 240, 0) 70%);
}

.bg-orb--secondary {
  width: 340rpx;
  height: 340rpx;
  top: 120rpx;
  left: -140rpx;
  background: radial-gradient(circle, rgba(52, 209, 157, 0.1) 0%, rgba(52, 209, 157, 0) 70%);
}

/* 品牌主视觉区 */
.hero-section {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  margin-top: 24rpx;
}

.logo-ring {
  padding: 14rpx;
  border-radius: 44rpx;
  background: rgba(77, 128, 240, 0.08);
  margin-bottom: 32rpx;
}

.brand-logo {
  width: 124rpx;
  height: 124rpx;
  border-radius: 32rpx;
  background: linear-gradient(135deg, #4D80F0 0%, #6B9AFF 100%);
  box-shadow: 0 16rpx 36rpx rgba(77, 128, 240, 0.28);
  display: flex;
  align-items: center;
  justify-content: center;
}

.brand-badge {
  display: inline-flex;
  align-items: center;
  gap: 10rpx;
  padding: 8rpx 24rpx;
  border-radius: 999rpx;
  background-color: rgba(77, 128, 240, 0.1);
  color: #4D80F0;
  font-size: 22rpx;
  font-weight: 600;
  margin-bottom: 20rpx;
}

.brand-title {
  font-size: 48rpx;
  font-weight: 700;
  color: #262626;
  letter-spacing: 0.5rpx;
  line-height: 1.3;
}

.brand-subtitle {
  font-size: 26rpx;
  color: #8C8C8C;
  margin-top: 12rpx;
  max-width: 560rpx;
  line-height: 1.5;
}

/* 三列核心特性背书卡 */
.feature-card {
  position: relative;
  z-index: 1;
  margin-top: 56rpx;
  padding: 32rpx 20rpx;
  border-radius: 28rpx;
  background: rgba(255, 255, 255, 0.94);
  border: 2rpx solid rgba(77, 128, 240, 0.08);
  box-shadow: 0 12rpx 36rpx rgba(25, 62, 140, 0.05);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.feature-item {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.feature-divider {
  width: 2rpx;
  height: 72rpx;
  background-color: #EEF1F6;
}

.feature-icon {
  width: 76rpx;
  height: 76rpx;
  border-radius: 22rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 14rpx;

  &--blue {
    background-color: #EEF3FF;
  }

  &--green {
    background-color: #E3F9E9;
  }

  &--orange {
    background-color: #FFF4EC;
  }
}

.feature-title {
  font-size: 24rpx;
  font-weight: 600;
  color: #262626;
}

.feature-desc {
  font-size: 20rpx;
  color: #8C8C8C;
  margin-top: 4rpx;
}

/* 微信登录主操作区 */
.action-card {
  position: relative;
  z-index: 1;
  margin-top: 64rpx;
}

.btn-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 14rpx;
}

:deep(.btn-wechat) {
  height: 96rpx !important;
  line-height: 96rpx !important;
  font-size: 32rpx !important;
  font-weight: 600 !important;
  background: #07C160 !important;
  border-color: #07C160 !important;
  box-shadow: 0 12rpx 32rpx rgba(7, 193, 96, 0.25);
}

.login-tip {
  margin-top: 24rpx;
  font-size: 24rpx;
  color: #8C8C8C;
  text-align: center;
}

/* 协议单行水平居中对齐 */
.agreement-row {
  margin-top: 40rpx;
  display: flex;
  justify-content: center;
}

.agreement-box {
  display: inline-flex;
  align-items: center;
  gap: 14rpx;
  padding: 8rpx 12rpx;
}

.checkbox-box {
  width: 32rpx;
  height: 32rpx;
  border-radius: 8rpx;
  border: 2rpx solid #C5CAD5;
  background-color: #FFFFFF;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.18s ease;

  &--checked {
    background-color: #4D80F0;
    border-color: #4D80F0;
  }
}

.agreement-text {
  display: flex;
  align-items: center;
  flex-wrap: nowrap;
  white-space: nowrap;
  font-size: 24rpx;
  line-height: 32rpx;
  color: #595959;
}

.agreement-link {
  color: #4D80F0;
  font-weight: 500;
  margin: 0 2rpx;
}

/* 底部游客模式 */
.guest-footer {
  position: relative;
  z-index: 1;
  margin-top: auto;
  padding-top: 48rpx;
  display: flex;
  justify-content: center;
}

.guest-btn {
  display: inline-flex;
  align-items: center;
  gap: 6rpx;
  padding: 16rpx 36rpx;
  border-radius: 999rpx;
  background-color: #F7F8FA;

  &__text {
    font-size: 26rpx;
    color: #595959;
  }

  &:active {
    background-color: #EEF1F6;

    .guest-btn__text {
      color: #262626;
    }
  }
}
</style>
