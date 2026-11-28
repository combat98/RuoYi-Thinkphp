<script setup lang="ts">
import {
  CheckIcon,
  ChevronsUpDownIcon,
  ImageIcon,
  SearchIcon,
} from '@lucide/vue'
import { computed, ref, watch } from 'vue'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import {
  getMenuIcon,
  menuIconCategories,
  menuIcons,
  searchMenuIcons,
} from '@/features/admin/config/menu-icons'

import BackendSelect from './BackendSelect.vue'

defineOptions({ inheritAttrs: false })
const props = defineProps<{ modelValue?: string }>()
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()
const open = ref(false)
const keyword = ref('')
const category = ref('all')
const icons = computed(() => searchMenuIcons(keyword.value, category.value))
const selected = computed(() =>
  menuIcons.find(icon => icon.value === props.modelValue),
)
const preview = computed(() => getMenuIcon(props.modelValue) || ImageIcon)
const hasIcon = computed(() => !!props.modelValue && props.modelValue !== '#')

/** 只更新菜单图标标识，保持原来的菜单保存接口及其他表单字段不变。 */
function select(value: string) {
  emit('update:modelValue', value)
  open.value = false
}
watch(open, () => {
  keyword.value = ''
  category.value = 'all'
})
</script>

<template>
  <Popover v-model:open="open">
    <PopoverTrigger as-child>
      <Button
        v-bind="$attrs"
        type="button"
        variant="outline"
        :title="hasIcon ? selected?.label || modelValue : '选择菜单图标'"
        :aria-label="hasIcon ? `更换菜单图标：${selected?.label || modelValue}` : '选择菜单图标'"
        class="w-full justify-start gap-3 font-normal"
      >
        <component
          :is="preview"
          class="size-4 shrink-0 text-muted-foreground"
        />
        <span
          class="min-w-0 flex-1 truncate text-left text-muted-foreground"
        >{{ hasIcon ? '' : '选择菜单图标' }}</span>
        <ChevronsUpDownIcon class="size-3.5 shrink-0 text-muted-foreground" />
      </Button>
    </PopoverTrigger>
    <PopoverContent align="start" class="w-[min(360px,calc(100vw-2rem))] p-0">
      <div class="relative border-b p-3">
        <SearchIcon
          class="pointer-events-none absolute left-6 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
        />
        <Input
          v-model="keyword"
          aria-label="搜索图标"
          placeholder="搜索图标，如：用户、设置、database"
          class="pl-9"
        />
      </div>
      <div class="border-b px-3 py-2">
        <BackendSelect
          v-model="category"
          :options="menuIconCategories"
          aria-label="图标分类"
        />
      </div>
      <div class="max-h-72 overflow-y-auto overscroll-contain p-3">
        <div
          v-if="icons.length"
          class="grid grid-cols-6 justify-items-center gap-2"
        >
          <Button
            v-for="icon in icons"
            :key="icon.value"
            type="button"
            :variant="modelValue === icon.value ? 'secondary' : 'ghost'"
            class="relative size-10 p-0 flex items-center justify-center"
            :aria-label="`选择${icon.label}图标`"
            :aria-pressed="modelValue === icon.value"
            :title="`${icon.label} (${icon.value})`"
            @click="select(icon.value)"
          >
            <component
              :is="icon.component"
              class="size-5"
              :stroke-width="1.7"
            />
            <CheckIcon
              v-if="modelValue === icon.value"
              class="absolute right-0.5 top-0.5 size-2.5 text-primary"
            />
          </Button>
        </div>
        <p v-else class="py-8 text-center text-sm text-muted-foreground">
          未找到图标，试试其他关键词
        </p>
      </div>
      <div class="flex items-center justify-between border-t px-3 py-2">
        <span class="text-xs text-muted-foreground">{{ icons.length }} / {{ menuIcons.length }} 个图标</span>
        <Button type="button" variant="ghost" size="sm" @click="select('')">
          不使用图标
        </Button>
      </div>
    </PopoverContent>
  </Popover>
</template>
