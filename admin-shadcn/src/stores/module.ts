import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import { request } from '@/services/api/http.api'

export interface BizModule {
  moduleId: number
  moduleName: string
  moduleCode: string
  icon?: string
  description?: string
  homePath?: string
  orderNum?: number
  status?: string
}

const STORAGE_KEY = 'Admin-Module-Code'

export const useModuleStore = defineStore('biz-module', () => {
  const modules = ref<BizModule[]>([])
  const currentCode = ref(localStorage.getItem(STORAGE_KEY) || '')
  const ready = ref(false)

  const currentModule = computed(
    () => modules.value.find(item => item.moduleCode === currentCode.value) || modules.value[0] || null,
  )

  function persist(code: string) {
    currentCode.value = code
    if (code)
      localStorage.setItem(STORAGE_KEY, code)
    else localStorage.removeItem(STORAGE_KEY)
  }

  async function loadModules() {
    const res = await request<BizModule[]>('/getModules')
    modules.value = Array.isArray(res.data) ? res.data : []
    const codes = modules.value.map(item => item.moduleCode)
    // 无记忆模块时优先 system，避免系统监控等入口在业务模块下 404
    if (!currentCode.value || !codes.includes(currentCode.value))
      persist(codes.includes('system') ? 'system' : (codes[0] || ''))
    ready.value = true
    return modules.value
  }

  function setCurrent(code: string) {
    persist(code)
  }

  function reset() {
    modules.value = []
    ready.value = false
    persist('')
  }

  return {
    modules,
    currentCode,
    currentModule,
    ready,
    loadModules,
    setCurrent,
    reset,
  }
})
