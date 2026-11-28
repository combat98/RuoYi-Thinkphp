<script>
import { useUserStore } from '@/stores/user'

export default {
  onLaunch() {
    const userStore = useUserStore()
    // 有本地 token 时静默拉一次资料，失效则 request 层会清会话并跳登录
    if (userStore.isLoggedIn) {
      userStore.refreshProfile().catch(() => {})
    }
  },
  onShow() {},
  onHide() {}
}
</script>

<style lang="scss">
/* =====================================================
   Wot Design Uni 全局主题 CSS 变量（二开改这里即可全局换肤）
   ===================================================== */
page {
  --wot-color-theme: #4D80F0;           /* Wot 经典主色 */
  --wot-color-theme-light: #EEF3FE;     /* 主色浅底 */
  --wot-color-success: #34D19D;         /* 成功绿 */
  --wot-color-wechat: #07C160;          /* 微信绿 */
  --wot-color-warning: #F0883A;         /* 警告橙 */
  --wot-color-danger: #FA4350;          /* 危险红 */
  --wot-color-bg: #F7F8FA;              /* 页面背景 */
  --wot-color-white: #FFFFFF;           /* 卡片表面 */
  --wot-color-title: #262626;           /* 主文字 rgba(0,0,0,0.85) */
  --wot-color-content: #595959;         /* 常规文字 */
  --wot-color-secondary: #8C8C8C;       /* 次要/提示文字 */
  --wot-color-border: #F0F0F0;          /* 细分割线 */
  --wot-radius-card: 24rpx;             /* 卡片圆角 12px = 24rpx */

  background-color: var(--wot-color-bg);
  color: var(--wot-color-title);
  font-family: -apple-system, BlinkMacSystemFont, 'PingFang SC', 'Helvetica Neue', Arial, sans-serif;
  box-sizing: border-box;
  -webkit-tap-highlight-color: transparent;
}

view,
text,
button,
input,
scroll-view {
  box-sizing: border-box;
}

/* Wot 风格通用圆角卡片 */
.wd-surface-card {
  background: var(--wot-color-white);
  border-radius: var(--wot-radius-card);
  box-shadow: 0 4rpx 24rpx rgba(0, 0, 0, 0.025);
}
</style>
