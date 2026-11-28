<script setup lang="ts">
import { computed } from 'vue'

import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { cn } from '@/lib/utils'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    modelValue?: string | number | null
    options: { value: string | number, label: string }[]
    placeholder?: string
    disabled?: boolean
  }>(),
  { placeholder: '请选择' },
)
const emit = defineEmits<{ 'update:modelValue': [value: string | number] }>()

// Reka 的选项值不能是空字符串，以索引映射保留“全部”的空值及数字类型。
const selected = computed(() => {
  const index = props.options.findIndex(
    option => String(option.value) === String(props.modelValue ?? ''),
  )
  return index < 0 ? undefined : `option:${index}`
})

/** 还原选项的原始值，分页条数和父节点 ID 不因组件切换变成错误类型。 */
function update(value: unknown) {
  const option = props.options.find((_, index) => `option:${index}` === value)
  if (option)
    emit('update:modelValue', option.value)
}
</script>

<template>
  <Select
    :model-value="selected"
    :disabled="disabled"
    @update:model-value="update"
  >
    <SelectTrigger v-bind="$attrs" :class="cn('w-full min-w-32', ($attrs.class as string))">
      <SelectValue :placeholder="placeholder" />
    </SelectTrigger>
    <SelectContent>
      <SelectItem
        v-for="(option, index) in options"
        :key="`option:${index}`"
        :value="`option:${index}`"
      >
        {{ option.label }}
      </SelectItem>
    </SelectContent>
  </Select>
</template>
