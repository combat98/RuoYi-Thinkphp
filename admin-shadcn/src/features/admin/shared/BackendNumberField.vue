<script setup lang="ts">
import { computed } from 'vue'

import {
  NumberField,
  NumberFieldContent,
  NumberFieldDecrement,
  NumberFieldIncrement,
  NumberFieldInput,
} from '@/components/ui/number-field'

const props = defineProps<{ modelValue?: string | number }>()
const emit = defineEmits<{ 'update:modelValue': [value: number | ''] }>()
const number = computed(() =>
  props.modelValue === '' || props.modelValue == null
    ? undefined
    : Number(props.modelValue),
)

/** 清空输入保留空值交给必填校验，不将空排序或无效输入悄悄保存为 0。 */
function update(value: number | undefined) {
  emit('update:modelValue', value !== undefined && Number.isFinite(value) ? value : '')
}
</script>

<template>
  <NumberField
    :model-value="number"
    :format-options="{ useGrouping: false }"
    @update:model-value="update"
  >
    <NumberFieldContent>
      <NumberFieldDecrement />
      <NumberFieldInput />
      <NumberFieldIncrement />
    </NumberFieldContent>
  </NumberField>
</template>
