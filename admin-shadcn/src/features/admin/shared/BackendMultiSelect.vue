<script setup lang="ts">
import { CheckIcon, ChevronsUpDownIcon } from '@lucide/vue'
import { computed, ref } from 'vue'

import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  Combobox,
  ComboboxAnchor,
  ComboboxEmpty,
  ComboboxGroup,
  ComboboxInput,
  ComboboxItem,
  ComboboxList,
  ComboboxTrigger,
  ComboboxViewport,
} from '@/components/ui/combobox'

defineOptions({ inheritAttrs: false })
const props = withDefaults(
  defineProps<{
    modelValue?: (string | number)[]
    options: { value: string | number, label: string }[]
    placeholder?: string
  }>(),
  { modelValue: () => [], placeholder: '请选择' },
)
const emit = defineEmits<{
  'update:modelValue': [value: (string | number)[]]
}>()
const open = ref(false)
const selectedValues = computed(() => [
  ...new Set(props.modelValue.map(String)),
])
const selectedLabels = computed(() =>
  selectedValues.value.map(
    value =>
      props.options.find(option => String(option.value) === value)?.label
      || `#${value}`,
  ),
)

/** 组件内部按字符串比对 ID，提交时还原后端原始类型；缺失选项的历史授权也保留，不静默丢失。 */
function update(value: unknown) {
  if (!Array.isArray(value))
    return
  const ids = [...new Set(value.map(String))]
  emit(
    'update:modelValue',
    ids.map(
      id =>
        props.options.find(option => String(option.value) === id)?.value
        ?? props.modelValue.find(value => String(value) === id)
        ?? id,
    ),
  )
}
</script>

<template>
  <Combobox
    v-model:open="open"
    :model-value="selectedValues"
    multiple
    @update:model-value="update"
  >
    <ComboboxAnchor as-child class="w-full">
      <ComboboxTrigger as-child>
        <Button
          v-bind="$attrs"
          type="button"
          variant="outline"
          class="h-auto min-h-9 w-full min-w-0 justify-start gap-2 py-1 font-normal"
          :title="selectedLabels.join('、') || placeholder"
        >
          <span
            v-if="selectedLabels.length"
            class="flex min-w-0 flex-1 flex-wrap items-center gap-1"
          >
            <Badge
              v-for="(label, index) in selectedLabels.slice(0, 2)"
              :key="selectedValues[index]"
              variant="secondary"
              class="max-w-36 font-normal"
            ><span class="truncate">{{ label }}</span></Badge>
            <Badge
              v-if="selectedLabels.length > 2"
              variant="secondary"
              class="font-normal"
            >+{{ selectedLabels.length - 2 }}</Badge>
          </span>
          <span v-else class="flex-1 text-left text-muted-foreground">{{
            placeholder
          }}</span>
          <ChevronsUpDownIcon
            class="ml-auto size-3.5 shrink-0 text-muted-foreground"
          />
        </Button>
      </ComboboxTrigger>
    </ComboboxAnchor>
    <ComboboxList
      align="start"
      class="w-[var(--reka-combobox-trigger-width)] min-w-56"
    >
      <ComboboxInput
        :placeholder="`搜索${placeholder.replace(/^请选择/, '')}…`"
        :aria-label="`搜索${placeholder.replace(/^请选择/, '')}`"
      />
      <ComboboxViewport class="max-h-56 overflow-y-auto p-1">
        <ComboboxEmpty>暂无匹配选项</ComboboxEmpty>
        <ComboboxGroup>
          <ComboboxItem
            v-for="option in options"
            :key="String(option.value)"
            :value="String(option.value)"
            :text-value="option.label"
            class="cursor-pointer"
          >
            <span
              aria-hidden="true"
              class="flex size-4 shrink-0 items-center justify-center rounded border"
              :class="
                selectedValues.includes(String(option.value))
                  ? 'border-primary bg-primary text-primary-foreground'
                  : 'border-input'
              "
            >
              <CheckIcon
                v-if="selectedValues.includes(String(option.value))"
                class="size-3"
              />
            </span>
            <span class="min-w-0 truncate">{{ option.label }}</span>
          </ComboboxItem>
        </ComboboxGroup>
      </ComboboxViewport>
      <div class="flex items-center justify-between border-t p-2">
        <Button
          type="button"
          variant="ghost"
          size="sm"
          :disabled="!selectedValues.length"
          @click="emit('update:modelValue', [])"
        >
          清空
        </Button>
        <span class="text-xs text-muted-foreground">已选 {{ selectedValues.length }} 项</span>
        <Button type="button" variant="ghost" size="sm" @click="open = false">
          完成
        </Button>
      </div>
    </ComboboxList>
  </Combobox>
</template>
