import { defineStore } from "pinia";
import { ref } from "vue";

/** 管理若依字典缓存，字典编辑或刷新缓存后可立即失效。 */
export const useDictStore = defineStore("geeker-dict", () => {
  const dict = ref<Record<string, any[]>>({});
  const getDict = (key: string) => dict.value[key];
  const setDict = (key: string, value: any[]) => {
    dict.value[key] = value;
  };
  const removeDict = (key: string) => {
    delete dict.value[key];
  };
  const cleanDict = () => {
    dict.value = {};
  };
  return { dict, getDict, setDict, removeDict, cleanDict };
});
export default useDictStore;
