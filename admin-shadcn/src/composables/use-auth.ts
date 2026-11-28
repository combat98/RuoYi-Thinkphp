import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'

import { messageOf, request } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

/** 登录只接受服务端 Token，初始化权限失败时清理会话，绝不进入演示登录状态。 */
export function useAuth() {
  const router = useRouter()
  const auth = useAuthStore()
  const loading = ref(false)
  async function login(form: Record<string, any> = {}) {
    loading.value = true
    try {
      const result = await request('/login', 'POST', form)
      if (!result.token)
        throw new Error('登录未返回有效 Token')
      auth.setToken(result.token)
      await auth.initialize()
      const redirect = router.currentRoute.value.query.redirect
      await router.replace(
        typeof redirect === 'string'
        && redirect.startsWith('/')
        && !redirect.startsWith('//')
          ? redirect
          : '/dashboard',
      )
    }
    finally {
      loading.value = false
    }
  }
  async function logout() {
    try {
      await request('/logout', 'POST')
    }
    catch (error) {
      toast.error(messageOf(error))
    }
    finally {
      auth.reset()
      await router.replace('/auth/sign-in')
    }
  }
  return { loading, login, logout }
}
