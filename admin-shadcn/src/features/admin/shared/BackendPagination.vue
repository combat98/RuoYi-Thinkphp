<script setup lang="ts">
import {
  ChevronLeftIcon,
  ChevronRightIcon,
  ChevronsLeftIcon,
  ChevronsRightIcon,
} from '@lucide/vue'
import { computed, ref, watch } from 'vue'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'

const props = withDefaults(
  defineProps<{
    total: number
    pageNum: number
    pageSize?: number
    pageSizes?: number[]
    loading?: boolean
    showSizes?: boolean
    showJumper?: boolean
    showTotal?: boolean
  }>(),
  {
    pageSize: 10,
    pageSizes: () => [10, 20, 50, 100],
    loading: false,
    showSizes: true,
    showJumper: true,
    showTotal: true,
  },
)

const emit = defineEmits<{
  'update:pageNum': [page: number]
  'update:pageSize': [size: number]
  'change': []
}>()

const totalPages = computed(() => Math.max(1, Math.ceil(props.total / props.pageSize)))

const jumpPage = ref(String(props.pageNum))

watch(
  () => props.pageNum,
  (val) => {
    jumpPage.value = String(val)
  },
)

type PageItem = number | '...'

const pagerList = computed<PageItem[]>(() => {
  const total = totalPages.value
  const cur = props.pageNum
  if (total <= 7) {
    return Array.from({ length: total }, (_, i) => i + 1)
  }
  if (cur <= 4) {
    return [1, 2, 3, 4, 5, '...', total]
  }
  if (cur >= total - 3) {
    return [1, '...', total - 4, total - 3, total - 2, total - 1, total]
  }
  return [1, '...', cur - 1, cur, cur + 1, '...', total]
})

function setPage(page: number) {
  const target = Math.min(Math.max(1, page), totalPages.value)
  if (target !== props.pageNum) {
    emit('update:pageNum', target)
    emit('change')
  }
}

function handleSizeChange(val: unknown) {
  const newSize = Number(val)
  if (newSize > 0 && newSize !== props.pageSize) {
    emit('update:pageSize', newSize)
    emit('update:pageNum', 1)
    emit('change')
  }
}

function handleJump() {
  const target = Number.parseInt(jumpPage.value, 10)
  if (!Number.isNaN(target)) {
    const clamped = Math.min(Math.max(1, target), totalPages.value)
    jumpPage.value = String(clamped)
    setPage(clamped)
  }
  else {
    jumpPage.value = String(props.pageNum)
  }
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground">
    <!-- 左侧：总数与当前页码概览 -->
    <div v-if="showTotal" class="flex items-center gap-2">
      <span>共 {{ total }} 条</span>
      <span class="hidden sm:inline">· 第 {{ pageNum }} / {{ totalPages }} 页</span>
    </div>
    <div v-else />

    <!-- 右侧：Shadcn 风格分页操作区 -->
    <div class="flex flex-wrap items-center gap-2">
      <!-- 每页条数下拉 (Shadcn Select) -->
      <div v-if="showSizes" class="flex items-center gap-1.5 mr-1">
        <span class="hidden text-xs text-muted-foreground md:inline">页数</span>
        <Select
          :model-value="String(pageSize)"
          :disabled="loading"
          @update:model-value="handleSizeChange"
        >
          <SelectTrigger class="h-8 w-[76px] text-xs" aria-label="页数">
            <SelectValue :placeholder="String(pageSize)" />
          </SelectTrigger>
          <SelectContent side="top">
            <SelectItem
              v-for="size in pageSizes"
              :key="size"
              :value="String(size)"
              class="text-xs"
            >
              {{ size }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>

      <!-- 第一页 -->
      <Button
        variant="outline"
        class="hidden size-8 p-0 lg:flex"
        :disabled="pageNum <= 1 || loading"
        title="第一页"
        @click="setPage(1)"
      >
        <span class="sr-only">第一页</span>
        <ChevronsLeftIcon class="size-4" />
      </Button>

      <!-- 上一页 -->
      <Button
        variant="outline"
        class="size-8 p-0"
        :disabled="pageNum <= 1 || loading"
        title="上一页"
        @click="setPage(pageNum - 1)"
      >
        <span class="sr-only">上一页</span>
        <ChevronLeftIcon class="size-4" />
      </Button>

      <!-- 数字页码按钮 (Shadcn Button variant) -->
      <template v-for="(item, index) in pagerList" :key="index">
        <span
          v-if="item === '...'"
          class="flex size-8 items-center justify-center text-xs text-muted-foreground select-none"
        >
          ...
        </span>
        <Button
          v-else
          :variant="item === pageNum ? 'default' : 'outline'"
          size="sm"
          class="size-8 p-0 text-xs font-medium"
          :disabled="loading"
          @click="setPage(item)"
        >
          {{ item }}
        </Button>
      </template>

      <!-- 下一页 -->
      <Button
        variant="outline"
        class="size-8 p-0"
        :disabled="pageNum >= totalPages || loading"
        title="下一页"
        @click="setPage(pageNum + 1)"
      >
        <span class="sr-only">下一页</span>
        <ChevronRightIcon class="size-4" />
      </Button>

      <!-- 最后一页 -->
      <Button
        variant="outline"
        class="hidden size-8 p-0 lg:flex"
        :disabled="pageNum >= totalPages || loading"
        title="最后一页"
        @click="setPage(totalPages)"
      >
        <span class="sr-only">最后一页</span>
        <ChevronsRightIcon class="size-4" />
      </Button>

      <!-- 前往指定页跳转 (Jumper) -->
      <div v-if="showJumper" class="ml-1 flex items-center gap-1.5 text-xs text-muted-foreground">
        <span class="hidden sm:inline">前往</span>
        <Input
          v-model="jumpPage"
          class="h-8 w-12 px-1 text-center text-xs [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
          type="number"
          min="1"
          :max="totalPages"
          :disabled="loading"
          @keydown.enter="handleJump"
          @blur="handleJump"
        />
        <span class="hidden sm:inline">页</span>
      </div>
    </div>
  </div>
</template>
