<script setup lang="ts">
import type { DateValue } from '@internationalized/date'

import { parseDate } from '@internationalized/date'
import { CalendarIcon } from '@lucide/vue'
import { computed, ref } from 'vue'

import { Button } from '@/components/ui/button'
import { Calendar } from '@/components/ui/calendar'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'

defineOptions({ inheritAttrs: false })
const props = defineProps<{
  modelValue?: string | number
  placeholder?: string
  required?: boolean
}>()
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()
const open = ref(false)
const selected = computed(() => {
  if (!props.modelValue)
    return undefined
  try {
    return parseDate(String(props.modelValue).slice(0, 10))
  }
  catch {
    // 历史查询值无效时保持未选择，不让日期解析异常破坏整页渲染。
    return undefined
  }
})

/** 只传递本地日历日期，避免转换 UTC 导致筛选范围偏移一天。 */
function update(value?: DateValue) {
  emit('update:modelValue', value?.toString() || '')
  open.value = false
}
</script>

<template>
  <Popover v-model:open="open">
    <PopoverTrigger as-child>
      <Button
        v-bind="$attrs"
        type="button"
        variant="outline"
        class="min-w-40 justify-start font-normal"
      >
        <CalendarIcon class="size-4" />
        <span :class="selected ? '' : 'text-muted-foreground'">{{
          selected?.toString() || placeholder || '选择日期'
        }}</span>
      </Button>
    </PopoverTrigger>
    <PopoverContent class="w-auto p-0" align="start">
      <Calendar
        :model-value="selected"
        locale="zh-CN"
        initial-focus
        @update:model-value="update"
      />
      <div class="border-t p-2">
        <Button type="button" variant="ghost" class="w-full" @click="update()">
          清除日期
        </Button>
      </div>
    </PopoverContent>
  </Popover>
</template>
