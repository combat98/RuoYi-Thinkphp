<script setup lang="ts">
import AuthTitle from './components/auth-title.vue'
import LoginForm from './components/login-form.vue'
</script>

<template>
  <div class="flex min-h-screen min-w-screen items-center justify-center p-4">
    <!-- 固定登录区宽度，避免验证码显隐时卡片随内容变窄 -->
    <main class="flex w-full max-w-sm flex-col gap-4">
      <AuthTitle />
      <LoginForm />
    </main>
  </div>
</template>
