<script setup lang="ts">
import { ChevronRightIcon } from '@lucide/vue'
import { computed } from 'vue'

import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible'

const props = defineProps<{
  nodes: Record<string, any>[]
  modelValue: number[]
  idKey?: string
  labelKey?: string
  defaultExpanded?: boolean
}>()
const emit = defineEmits<{ 'update:modelValue': [value: number[]] }>()
const idKey = computed(() => props.idKey || 'id')
const labelKey = computed(() => props.labelKey || 'label')
function ids(node: Record<string, any>): number[] {
  return [Number(node[idKey.value]), ...(node.children || []).flatMap(ids)]
}
/** 选择目录时联动其子项；部分子项已选则展示半选，保存角色菜单时由业务层补齐祖先目录。 */
function checked(node: Record<string, any>): boolean | 'indeterminate' {
  const children = ids(node)
  if (children.every(id => props.modelValue.includes(id)))
    return true
  return children.some(id => props.modelValue.includes(id))
    ? 'indeterminate'
    : false
}
function toggle(node: Record<string, any>, value: unknown) {
  const children = ids(node)
  emit(
    'update:modelValue',
    value
      ? [...new Set([...props.modelValue, ...children])]
      : props.modelValue.filter(id => !children.includes(id)),
  )
}
</script>

<template>
  <div class="space-y-1">
    <Collapsible
      v-for="node in nodes"
      :key="node[idKey]"
      v-slot="{ open }"
      :default-open="defaultExpanded ?? true"
      class="space-y-1"
    >
      <div class="flex min-h-8 items-center gap-1">
        <CollapsibleTrigger v-if="node.children?.length" as-child>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="size-6 shrink-0"
            :aria-label="`${open ? '折叠' : '展开'}${node[labelKey]}`"
          >
            <ChevronRightIcon
              class="size-3.5 transition-transform"
              :class="open ? 'rotate-90' : ''"
            />
          </Button>
        </CollapsibleTrigger>
        <span v-else class="size-6 shrink-0" aria-hidden="true" />
        <label class="flex min-w-0 items-center gap-2 text-sm cursor-pointer">
          <Checkbox
            :model-value="checked(node)"
            @update:model-value="(value) => toggle(node, value)"
          />
          <span>{{ node[labelKey] }}</span>
        </label>
      </div>
      <CollapsibleContent v-if="node.children?.length">
        <!-- 收起只影响展示，勾选仍基于完整节点树计算，不丢失隐藏子项权限。 -->
        <PermissionTree
          :nodes="node.children"
          :model-value="modelValue"
          :id-key="idKey"
          :label-key="labelKey"
          :default-expanded="defaultExpanded"
          class="ml-3 border-l pl-3"
          @update:model-value="emit('update:modelValue', $event)"
        />
      </CollapsibleContent>
    </Collapsible>
  </div>
</template>
