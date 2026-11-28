import { ref, toRefs } from "vue";

import { getDicts } from "@/api/modules/system";

import { useDictStore } from "@/stores/modules/dict";

/**
 * @description 获取若依字典数据 Hook
 * @param args 字典类型名称列表，例如 useDict('sys_user_sex', 'sys_normal_disable')
 */
export function useDict(...args: string[]) {
  const dictStore = useDictStore();
  const res = ref<{ [key: string]: any[] }>({});

  args.forEach(dictType => {
    res.value[dictType] = [];
    if (dictStore.getDict(dictType)) {
      res.value[dictType] = dictStore.getDict(dictType);
    } else {
      getDicts(dictType)
        .then((resp: any) => {
          const list = resp?.data || resp || [];
          res.value[dictType] = Array.isArray(list)
            ? list.map((p: any) => ({
                label: p.dictLabel,
                value: p.dictValue,
                elTagType: p.listClass,
                elTagClass: p.cssClass
              }))
            : [];
          dictStore.setDict(dictType, res.value[dictType]);
        })
        .catch(error => {
          console.error(`加载字典 ${dictType} 失败`, error);
          res.value[dictType] = [];
        });
    }
  });

  return toRefs(res.value);
}

/**
 * @description 性别字典
 */
export const genderType = [
  { label: "男", value: 1 },
  { label: "女", value: 2 }
];

/**
 * @description 用户状态字典
 */
export const userStatus = [
  { label: "启用", value: 1, tagType: "success" },
  { label: "禁用", value: 0, tagType: "danger" }
];
