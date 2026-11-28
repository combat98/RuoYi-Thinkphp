import { defineStore } from "pinia";
import { computed, ref } from "vue";

import { listAccessibleModules } from "@/api/system/module";
import { clearModuleCode, getModuleCode, setModuleCode } from "@/utils/module";

export interface BizModule {
  moduleId: number;
  moduleName: string;
  moduleCode: string;
  icon?: string;
  homePath?: string;
  status?: string;
}

export const useModuleStore = defineStore("geeker-module", () => {
  const modules = ref<BizModule[]>([]);
  const currentCode = ref(getModuleCode());
  const ready = ref(false);

  const currentModule = computed(
    () => modules.value.find(item => item.moduleCode === currentCode.value) || modules.value[0] || null
  );

  /** 无记忆模块时优先 system，避免首页快捷入口落到业务模块后 404 */
  function pickDefaultCode(codes: string[], preferred = ""): string {
    if (preferred && codes.includes(preferred)) return preferred;
    if (codes.includes("system")) return "system";
    return codes[0] || "";
  }

  async function loadModules() {
    const res = await listAccessibleModules();
    modules.value = Array.isArray(res.data) ? res.data : [];
    const codes = modules.value.map(item => item.moduleCode);
    if (!currentCode.value || !codes.includes(currentCode.value)) {
      currentCode.value = pickDefaultCode(codes);
      setModuleCode(currentCode.value);
    }
    ready.value = true;
    return modules.value;
  }

  function setCurrent(code: string) {
    currentCode.value = code || "";
    setModuleCode(currentCode.value);
  }

  function reset() {
    modules.value = [];
    currentCode.value = "";
    ready.value = false;
    clearModuleCode();
  }

  return {
    modules,
    currentCode,
    currentModule,
    ready,
    loadModules,
    setCurrent,
    reset
  };
});
