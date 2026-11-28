<template>
  <span class="dict-tags">
    <template v-for="item in matchedOptions" :key="String(item.value)">
      <span v-if="!item.elTagType || item.elTagType === 'default'" :class="item.elTagClass">{{ item.label }}</span>
      <el-tag
        v-else
        :type="item.elTagType === 'primary' ? 'primary' : item.elTagType"
        :class="item.elTagClass"
        :disable-transitions="true"
        >{{ item.label }}</el-tag
      >
    </template>
    <span v-if="showValue && unmatchedValues.length">{{ unmatchedValues.join(separator) }}</span>
  </span>
</template>

<script setup lang="ts">
import { computed } from "vue";

interface DictOption {
  label: string;
  value: string | number;
  elTagType?: "primary" | "success" | "warning" | "info" | "danger" | "default" | "";
  elTagClass?: string;
}
const props = withDefaults(
  defineProps<{
    options?: DictOption[] | null;
    value?: string | number | (string | number)[] | null;
    showValue?: boolean;
    separator?: string;
  }>(),
  { options: () => [], showValue: true, separator: "," }
);

// 后端字典值通常为字符串，表单也可能传入数字；统一比较，保留无法匹配的原始值。
const values = computed(() => {
  if (props.value === null || props.value === undefined || props.value === "") return [];
  return (Array.isArray(props.value) ? props.value : String(props.value).split(props.separator)).map(String);
});
const matchedOptions = computed(() => (props.options || []).filter(item => values.value.includes(String(item.value))));
const unmatchedValues = computed(() =>
  values.value.filter(value => !(props.options || []).some(item => String(item.value) === value))
);
</script>

<style scoped>
.dict-tags {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 6px;
  align-items: center;
}
</style>
