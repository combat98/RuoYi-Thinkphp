import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import type { BackendMenu } from '@/services/types/backend'

import { flattenMenus } from '@/features/admin/config/navigation'
import { getSessionToken, saveSessionToken } from '@/lib/session'
import { request } from '@/services/api/http.api'
import { useModuleStore } from '@/stores/module'

export const useAuthStore = defineStore('user', () => {
  const token = ref(getSessionToken())
  const isLogin = ref(!!token.value)
  const user = ref<Record<string, any>>({})
  const roles = ref<string[]>([])
  const permissions = ref<string[]>([])
  const menus = ref<BackendMenu[]>([])
  const ready = ref(false)
  const entries = computed(() => flattenMenus(menus.value))
  let initializing: Promise<void> | undefined

  function can(permission: string) {
    return (
      permissions.value.includes('*:*:*')
      || permissions.value.includes(permission)
    )
  }
  function reset() {
    token.value = ''
    isLogin.value = false
    user.value = {}
    roles.value = []
    permissions.value = []
    menus.value = []
    ready.value = false
    saveSessionToken('')
    useModuleStore().reset()
  }
  function setToken(value: string) {
    token.value = value
    isLogin.value = !!value
    saveSessionToken(value)
  }
  /** 菜单维护后单独刷新导航；按当前业务模块过滤路由。 */
  async function refreshMenus() {
    const moduleStore = useModuleStore()
    const code = moduleStore.currentCode
    const response = await request<BackendMenu[]>(
      '/getRouters',
      'GET',
      code ? { moduleCode: code } : undefined,
    )
    if (!Array.isArray(response.data))
      throw new Error('菜单接口返回格式错误')
    menus.value = response.data
  }
  /** 页面刷新后重新校验用户和菜单，不能仅凭本地布尔值视为已登录。 */
  async function initialize() {
    if (ready.value)
      return
    if (initializing)
      return initializing
    initializing = (async () => {
      try {
        const info = await request('/getInfo')
        if (!info.user || !Array.isArray(info.permissions))
          throw new Error('用户信息返回格式错误')
        user.value = info.user
        roles.value = info.roles || []
        permissions.value = info.permissions
        await useModuleStore().loadModules()
        await refreshMenus()
        ready.value = true
        isLogin.value = true
        saveSessionToken(token.value)
      }
      catch (error) {
        reset()
        throw error
      }
    })().finally(() => {
      initializing = undefined
    })
    return initializing
  }
  return {
    token,
    isLogin,
    user,
    roles,
    permissions,
    menus,
    entries,
    ready,
    can,
    reset,
    setToken,
    initialize,
    refreshMenus,
  }
})
