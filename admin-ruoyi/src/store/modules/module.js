import { listAccessibleModules } from '@/api/system/module'
import { getModuleCode, setModuleCode, clearModuleCode } from '@/utils/module'

const useModuleStore = defineStore('module', {
  state: () => ({
    modules: [],
    currentCode: getModuleCode(),
    ready: false
  }),
  getters: {
    currentModule(state) {
      return state.modules.find(item => item.moduleCode === state.currentCode) || state.modules[0] || null
    }
  },
  actions: {
    async loadModules() {
      const res = await listAccessibleModules()
      this.modules = Array.isArray(res.data) ? res.data : []
      const codes = this.modules.map(item => item.moduleCode)
      // 无记忆模块时优先 system，避免系统监控等入口在业务模块下 404
      if (!this.currentCode || !codes.includes(this.currentCode)) {
        this.currentCode = codes.includes('system') ? 'system' : (codes[0] || '')
        setModuleCode(this.currentCode)
      }
      this.ready = true
      return this.modules
    },
    setCurrent(code) {
      this.currentCode = code || ''
      setModuleCode(this.currentCode)
    },
    reset() {
      this.modules = []
      this.currentCode = ''
      this.ready = false
      clearModuleCode()
    }
  }
})

export default useModuleStore
