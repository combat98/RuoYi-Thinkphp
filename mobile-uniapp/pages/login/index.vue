<template>
  <wd-config-provider :theme-vars="themeVars">
    <view class="login-page">
      <!-- ==================== 品牌展示区 ==================== -->
      <view class="brand-section">
        <view class="brand-logo">
          <wd-icon name="layers" size="56rpx" color="#FFFFFF" />
        </view>
        <view class="brand-title">欢迎登录</view>
        <view class="brand-subtitle">Wot Design Uni 风格小程序基础底座</view>
      </view>

      <!-- ==================== [wd-tabs] 登录方式切换 ==================== -->
      <view class="login-tabs-wrap">
        <wd-tabs
          v-model="loginMode"
          :slidable-num="10"
          color="#262626"
          inactive-color="#595959"
          :line-width="20"
          :line-height="3"
          custom-class="login-wd-tabs"
        >
          <!-- 方式 1：微信快捷登录（对接后台 /mp/login） -->
          <wd-tab title="微信登录" name="wx">
            <view class="mode-wx">
              <wd-button
                type="success"
                block
                round
                :loading="wxLoading"
                custom-class="btn-wechat"
                @click="handleWxLogin"
              >
                <view class="btn-inner">
                  <wd-icon name="mobile" size="32rpx" color="#FFFFFF" />
                  <text>微信一键登录</text>
                </view>
              </wd-button>
              <view class="mode-wx-tip">首次登录将自动创建小程序账号，可稍后绑定手机号</view>
            </view>
          </wd-tab>

          <!-- 方式 2：手机号登录（后台暂未开放短信通道） -->
          <wd-tab title="验证码登录" name="sms">
            <view class="mode-sms">
              <view class="mode-wx-tip" style="margin: 48rpx 0 24rpx; text-align: center;">
                短信登录暂未对接，请使用微信一键登录
              </view>
              <view class="sms-submit-wrap">
                <wd-button type="primary" block round custom-class="btn-primary" @click="loginMode = 'wx'">
                  切换到微信登录
                </wd-button>
              </view>
            </view>
          </wd-tab>
        </wd-tabs>
      </view>

      <!-- ==================== [wd-checkbox] 协议勾选 ==================== -->
      <view class="agreement-row">
        <wd-checkbox
          v-model="agreed"
          shape="circle"
          checked-color="#4D80F0"
        >
          <view class="agreement-text">
            <text>我已阅读并同意 </text>
            <text class="agreement-link" @click.stop="showAgreement('《用户协议》')">《用户协议》</text>
            <text> 和 </text>
            <text class="agreement-link" @click.stop="showAgreement('《隐私政策》')">《隐私政策》</text>
          </view>
        </wd-checkbox>
      </view>

      <!-- ==================== 底部游客模式 ==================== -->
      <view class="guest-footer">
        <view class="guest-btn" @click="goHomeAsGuest">
          <text class="guest-btn__text">暂不登录，先体验</text>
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
  colorDanger: '#FA4350',
  tabsNavLineBgColor: '#4D80F0',
  tabsNavFs: '28rpx'
})

// 登录方式：'wx' | 'sms'
const loginMode = ref('wx')

// 协议勾选状态
const agreed = ref(true)
const wxLoading = ref(false)

onShow(() => {
  if (userStore.isLoggedIn) {
    uni.switchTab({ url: '/pages/home/index' })
  }
})

/**
 * 校验用户协议勾选
 */
function checkAgree() {
  if (!agreed.value) {
    toast.show('请先阅读并勾选用户协议')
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
  height: calc(100vh - var(--window-top, 0px) - var(--window-bottom, 0px));
  max-height: calc(100vh - var(--window-top, 0px) - var(--window-bottom, 0px));
  overflow: hidden;
  box-sizing: border-box;
  padding: 48rpx 56rpx calc(48rpx + env(safe-area-inset-bottom));
  display: flex;
  flex-direction: column;
  background:
    radial-gradient(circle at 88% 6%, rgba(77, 128, 240, 0.14) 0%, transparent 42%),
    radial-gradient(circle at 10% 18%, rgba(52, 209, 157, 0.08) 0%, transparent 38%),
    #FFFFFF;
}

/* 品牌区 */
.brand-section {
  margin-top: 16rpx;
}

.brand-logo {
  width: 112rpx;
  height: 112rpx;
  border-radius: 32rpx;
  background: linear-gradient(135deg, #4D80F0 0%, #6B9AFF 100%);
  box-shadow: 0 16rpx 40rpx rgba(77, 128, 240, 0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 40rpx;
}

.brand-title {
  font-size: 48rpx;
  font-weight: 700;
  color: #262626;
  letter-spacing: -0.5rpx;
  line-height: 1.3;
}

.brand-subtitle {
  font-size: 26rpx;
  color: #8C8C8C;
  margin-top: 8rpx;
}

/* 登录方式切换 Tabs */
.login-tabs-wrap {
  margin-top: 64rpx;

  :deep(.login-wd-tabs) {
    background: transparent !important;

    .wd-tabs__nav {
      background: transparent !important;
      border-bottom: 2rpx solid #F0F0F0;
    }

    .wd-tabs__nav-container {
      justify-content: flex-start;
    }

    .wd-tabs__nav-item {
      flex: 0 0 auto;
      padding: 0 24rpx 0 0;
      margin-right: 32rpx;
    }
  }
}

/* 微信登录面板 */
.mode-wx {
  margin-top: 64rpx;
}

.btn-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16rpx;
}

:deep(.btn-wechat) {
  height: 92rpx !important;
  line-height: 92rpx !important;
  font-size: 30rpx !important;
  font-weight: 500 !important;
  background: #07C160 !important;
  border-color: #07C160 !important;
  box-shadow: 0 12rpx 32rpx rgba(7, 193, 96, 0.24);
}

.mode-wx-tip {
  margin-top: 28rpx;
  font-size: 24rpx;
  color: #8C8C8C;
  text-align: center;
}

/* 验证码登录面板 */
.mode-sms {
  margin-top: 48rpx;
}

.input-row {
  padding: 12rpx 0;
  border-bottom: 2rpx solid #EBEBEB;
  margin-bottom: 32rpx;
  transition: border-color 0.2s;

  &:focus-within {
    border-bottom-color: #4D80F0;
  }

  :deep(.sms-wd-input) {
    background: transparent !important;
    padding: 0 !important;
  }
}

.phone-prefix {
  display: flex;
  align-items: center;
  gap: 20rpx;
  margin-right: 12rpx;

  &__code {
    font-size: 28rpx;
    font-weight: 500;
    color: #262626;
  }

  &__divider {
    width: 2rpx;
    height: 28rpx;
    background: #E5E5E5;
  }
}

.code-action {
  padding-left: 16rpx;

  &__text {
    font-size: 26rpx;
    font-weight: 500;
    color: #4D80F0;
  }
}

.sms-submit-wrap {
  margin-top: 44rpx;
}

:deep(.btn-primary) {
  height: 92rpx !important;
  line-height: 92rpx !important;
  font-size: 30rpx !important;
  font-weight: 500 !important;
  background: #4D80F0 !important;
  border-color: #4D80F0 !important;
  box-shadow: 0 12rpx 32rpx rgba(77, 128, 240, 0.28);
}

/* 协议勾选 */
.agreement-row {
  margin-top: 56rpx;
}

.agreement-text {
  font-size: 24rpx;
  color: #8C8C8C;
  line-height: 1.5;
}

.agreement-link {
  color: #4D80F0;
}

/* 底部游客模式 */
.guest-footer {
  margin-top: auto;
  padding-top: 24rpx;
  text-align: center;
}

.guest-btn {
  display: inline-flex;
  align-items: center;
  gap: 4rpx;
  padding: 12rpx 24rpx;

  &__text {
    font-size: 26rpx;
    color: #8C8C8C;
  }

  &:active .guest-btn__text {
    color: #262626;
  }
}

/* 微信手机号授权弹窗 */
.wx-auth-sheet {
  padding: 40rpx 40rpx 24rpx;
  background: #FFFFFF;

  &__header {
    display: flex;
    align-items: center;
    gap: 16rpx;
    margin-bottom: 20rpx;
  }

  &__logo {
    width: 48rpx;
    height: 48rpx;
    border-radius: 12rpx;
    background: #4D80F0;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  &__app {
    font-size: 26rpx;
    font-weight: 500;
    color: #262626;
  }

  &__apply {
    font-size: 24rpx;
    color: #8C8C8C;
  }

  &__title {
    font-size: 34rpx;
    font-weight: 600;
    color: #262626;
    margin-bottom: 32rpx;
  }

  &__phone-row {
    padding: 28rpx 0;
    border-top: 2rpx solid #F0F0F0;
    border-bottom: 2rpx solid #F0F0F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 40rpx;
  }

  &__phone {
    font-size: 30rpx;
    font-weight: 600;
    color: #262626;
  }

  &__phone-sub {
    font-size: 24rpx;
    color: #8C8C8C;
    margin-top: 4rpx;
  }

  &__actions {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 24rpx;
    padding-bottom: 16rpx;
  }
}

:deep(.sheet-btn-reject) {
  height: 80rpx !important;
  line-height: 80rpx !important;
  font-size: 28rpx !important;
  font-weight: 500 !important;
  background: #F5F6FA !important;
  border-color: #F5F6FA !important;
  color: #595959 !important;
}

:deep(.sheet-btn-allow) {
  height: 80rpx !important;
  line-height: 80rpx !important;
  font-size: 28rpx !important;
  font-weight: 500 !important;
  background: #07C160 !important;
  border-color: #07C160 !important;
  color: #FFFFFF !important;
}
</style>
