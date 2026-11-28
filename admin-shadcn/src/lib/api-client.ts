import { ofetch } from 'ofetch'
import { toast } from 'vue-sonner'

import { API_BASE_URL } from '@/constants/app-config'
import { getSessionToken } from '@/lib/session'

let expiring: Promise<void> | undefined

/** 仅清除当前后台会话；延迟导入避免路由、页面与请求层循环依赖。 */
async function handleUnauthorized() {
  if (expiring)
    return expiring
  expiring = (async () => {
    const [{ default: router }, { useAuthStore }, { default: pinia }]
      = await Promise.all([
        import('@/router'),
        import('@/stores/auth'),
        import('@/plugins/pinia/setup'),
      ])
    const auth = useAuthStore(pinia)
    if (!auth.isLogin && !auth.token)
      return
    auth.reset()
    toast.error('登录状态已过期，请重新登录')
    if (!router.currentRoute.value.path.startsWith('/auth/')) {
      await router.replace({
        path: '/auth/sign-in',
        query: { redirect: router.currentRoute.value.fullPath },
      })
    }
  })().finally(() => {
    expiring = undefined
  })
  return expiring
}

export const apiFetch = ofetch.create({
  baseURL: API_BASE_URL,
  timeout: 20000,
  retry: 1,
  onRequest({ options }) {
    if (options.method && options.method !== 'GET')
      options.retry = 0
    const token = getSessionToken()
    if (token)
      options.headers.set('Authorization', `Bearer ${token}`)
  },
  async onResponse({ response }) {
    const body = response._data
    if (
      body
      && typeof body === 'object'
      && 'code' in body
      && Number(body.code) !== 200
    ) {
      if (Number(body.code) === 401)
        await handleUnauthorized()
      throw new Error(body.msg || '请求失败')
    }
  },
  async onResponseError({ response }) {
    if (response.status === 401)
      await handleUnauthorized()
  },
})
