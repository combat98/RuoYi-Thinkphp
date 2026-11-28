<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useAuth } from '@/composables/use-auth'
import { messageOf, request } from '@/services/api/http.api'

const { login, loading } = useAuth()
const form = reactive({ username: '', password: '', code: '', uuid: '' })
const captcha = ref('')
const enabled = ref(false)
const captchaLoading = ref(false)
const captchaReady = ref(false)
async function refreshCaptcha() {
  captchaLoading.value = true
  captchaReady.value = false
  try {
    const result = await request('/captchaImage')
    enabled.value = result.captchaEnabled !== false
    captcha.value = result.img ? `data:image/png;base64,${result.img}` : ''
    form.uuid = result.uuid || ''
    form.code = ''
    captchaReady.value = true
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    captchaLoading.value = false
  }
}
async function submit() {
  // 验证码配置未加载成功前禁止提交，避免网络失败时绕过验证码交互。
  if (!captchaReady.value)
    return
  if (
    !form.username.trim()
    || !form.password
    || (enabled.value && !form.code.trim())
  ) {
    toast.error(enabled.value ? '请填写账号、密码和验证码' : '请填写账号和密码')
    return
  }
  try {
    await login({ ...form, username: form.username.trim() })
  }
  catch (error) {
    toast.error(messageOf(error))
    await refreshCaptcha()
  }
}
onMounted(refreshCaptcha)
</script>

<template>
  <Card class="w-full">
    <CardHeader>
      <CardTitle class="text-2xl">
        登录管理后台
      </CardTitle>
      <CardDescription>
        {{ enabled ? '使用后台账号与验证码登录' : '使用后台账号登录' }}
      </CardDescription>
    </CardHeader>
    <CardContent>
      <form class="grid gap-4" @submit.prevent="submit">
        <div class="grid gap-2">
          <Label for="username">账号</Label>
          <Input
            id="username"
            v-model="form.username"
            autocomplete="username"
            required
            placeholder="请输入账号"
          />
        </div>
        <div class="grid gap-2">
          <Label for="password">密码</Label>
          <Input
            id="password"
            v-model="form.password"
            type="password"
            autocomplete="current-password"
            required
            placeholder="请输入密码"
          />
        </div>
        <div v-if="enabled" class="grid gap-2">
          <Label for="captcha">验证码</Label>
          <div class="flex gap-2">
            <Input
              id="captcha"
              v-model="form.code"
              autocomplete="off"
              required
              placeholder="验证码"
            />
            <Button
              type="button"
              variant="outline"
              class="h-10 w-32 shrink-0 p-0"
              :disabled="captchaLoading"
              @click="refreshCaptcha"
            >
              <img
                v-if="captcha"
                :src="captcha"
                alt="点击刷新验证码"
                class="h-full w-full object-contain"
              >
              <span v-else>刷新验证码</span>
            </Button>
          </div>
        </div>
        <Button
          v-if="!captchaReady && !captchaLoading"
          type="button"
          variant="outline"
          @click="refreshCaptcha"
        >
          重试加载验证码配置
        </Button>
        <Button
          type="submit"
          :disabled="loading || captchaLoading || !captchaReady"
        >
          {{ loading ? '正在登录…' : '登录' }}
        </Button>
      </form>
    </CardContent>
  </Card>
</template>
