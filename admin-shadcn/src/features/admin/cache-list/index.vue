<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'

import { BasicPage } from '@/components/global-layout'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { Textarea } from '@/components/ui/textarea'
import {
  clearCache,
  fetchCacheKeys,
  fetchCacheNames,
  fetchCacheValue,
} from '@/features/admin/cache-list/api'
import { messageOf } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

import BackendPagination from '../shared/BackendPagination.vue'
import BackendSelect from '../shared/BackendSelect.vue'
import ConfirmAction from '../shared/ConfirmAction.vue'

interface CacheName {
  cacheName: string
  remark?: string
}

const auth = useAuthStore()
const names = ref<CacheName[]>([])
const keys = ref<string[]>([])
const active = ref('')
const keyword = ref('')
const pageNum = ref(1)
const pageSize = ref(10)
const loadingNames = ref(false)
const loadingKeys = ref(false)
const clearing = ref(false)
const detailOpen = ref(false)
const selectedKey = ref('')
const content = ref<Record<string, any>>({})
const valueLoading = ref(false)
const valueError = ref('')
const confirm = ref<InstanceType<typeof ConfirmAction>>()
let namesVersion = 0
let keysVersion = 0
let valueVersion = 0

const busy = computed(
  () => loadingNames.value || loadingKeys.value || clearing.value,
)
const canClear = computed(() => auth.can('monitor:cache:clear'))
const category = computed(() =>
  names.value.find(item => item.cacheName === active.value),
)
const options = computed(() =>
  names.value.map(item => ({
    value: item.cacheName,
    label: item.remark ? `${item.remark}（${item.cacheName}）` : item.cacheName,
  })),
)
const filteredKeys = computed(() =>
  keys.value.filter(key =>
    key.toLowerCase().includes(keyword.value.trim().toLowerCase()),
  ),
)
const pagedKeys = computed(() =>
  filteredKeys.value.slice(
    (pageNum.value - 1) * pageSize.value,
    pageNum.value * pageSize.value,
  ),
)
const formattedValue = computed(() => {
  const value = content.value.cacheValue
  if (value === null || value === undefined)
    return ''
  return typeof value === 'object'
    ? JSON.stringify(value, null, 2)
    : String(value)
})
watch(keyword, () => {
  pageNum.value = 1
})

/** 缓存分类接口只提供分类和键集合，分页与键名筛选在本地完成，不额外逐条读取敏感缓存内容。 */
async function load() {
  const current = ++namesVersion
  loadingNames.value = true
  try {
    const result = await fetchCacheNames()
    if (current !== namesVersion)
      return
    if (!Array.isArray(result.data))
      throw new Error('缓存分类接口返回格式错误')
    names.value = result.data.filter(
      (item: CacheName | null) => item && typeof item.cacheName === 'string',
    )
    const name = names.value.some(item => item.cacheName === active.value)
      ? active.value
      : names.value[0]?.cacheName || ''
    await selectName(name, name !== active.value)
  }
  catch (error) {
    if (current === namesVersion)
      toast.error(messageOf(error))
  }
  finally {
    if (current === namesVersion)
      loadingNames.value = false
  }
}

/** 切换分类先失效旧键及内容请求，避免慢响应覆盖新分类；刷新同一分类时保留筛选和页码。 */
async function selectName(name: string, reset = true) {
  const current = ++keysVersion
  ++valueVersion
  const changed = name !== active.value
  active.value = name
  if (reset)
    pageNum.value = 1
  if (changed) {
    keyword.value = ''
    keys.value = []
    detailOpen.value = false
    selectedKey.value = ''
    content.value = {}
  }
  valueLoading.value = false
  if (!name) {
    keys.value = []
    loadingKeys.value = false
    return
  }
  loadingKeys.value = true
  try {
    const result = await fetchCacheKeys(name)
    if (current !== keysVersion)
      return
    if (!Array.isArray(result.data))
      throw new Error('缓存键接口返回格式错误')
    keys.value = [
      ...new Set<string>(
        result.data.filter((key: unknown) => typeof key === 'string'),
      ),
    ]
    pageNum.value = Math.max(
      1,
      Math.min(
        pageNum.value,
        Math.ceil(filteredKeys.value.length / pageSize.value),
      ),
    )
  }
  catch (error) {
    if (current === keysVersion)
      toast.error(messageOf(error))
  }
  finally {
    if (current === keysVersion)
      loadingKeys.value = false
  }
}

/** 内容按点击读取；同分类快速查看不同键时也只接受最后一次请求，0 和 false 正常显示。 */
async function selectKey(key: string) {
  if (!active.value)
    return
  const current = ++valueVersion
  const name = active.value
  selectedKey.value = key
  detailOpen.value = true
  content.value = { cacheName: name, cacheKey: key }
  valueLoading.value = true
  valueError.value = ''
  try {
    const result = await fetchCacheValue(name, key)
    if (current === valueVersion)
      content.value = { cacheName: name, cacheKey: key, ...(result.data || {}) }
  }
  catch (error) {
    if (current === valueVersion)
      valueError.value = messageOf(error)
  }
  finally {
    if (current === valueVersion)
      valueLoading.value = false
  }
}

async function clear(kind: 'all' | 'name' | 'key', value = '') {
  if (!canClear.value || clearing.value || (kind !== 'all' && !value))
    return
  if (
    !(await confirm.value?.ask(
      kind === 'all' ? '确认清空全部缓存？' : `确认清理缓存“${value}”？`,
    ))
  ) {
    return
  }
  clearing.value = true
  try {
    await clearCache(kind, value)
    ++valueVersion
    detailOpen.value = false
    content.value = {}
    toast.success('清理成功')
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    clearing.value = false
  }
}
onMounted(load)
</script>

<template>
  <BasicPage
    title="缓存列表"
    description="按分类查询缓存键，查看内容与清理缓存。"
  >
    <Card class="mb-4 py-3">
      <CardContent class="flex flex-wrap items-center gap-3 px-4">
        <BackendSelect
          :model-value="active"
          :options="options"
          aria-label="缓存分类"
          placeholder="请选择缓存分类"
          class="w-full sm:w-80"
          :disabled="loadingNames || clearing"
          @update:model-value="(value) => selectName(String(value))"
        />
        <Input
          v-model="keyword"
          aria-label="搜索缓存键名"
          placeholder="搜索缓存键名"
          class="w-full sm:w-64"
          :disabled="!active"
        />
        <Button variant="outline" :disabled="busy" @click="load">
          刷新
        </Button>
        <Button variant="outline" :disabled="!keyword" @click="keyword = ''">
          重置
        </Button>
      </CardContent>
    </Card>
    <Card class="py-4">
      <CardContent class="space-y-4 px-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-sm text-muted-foreground">{{
            category?.remark || '缓存键列表'
          }}</span>
          <div v-if="canClear" class="flex flex-wrap gap-2">
            <Button
              variant="outline"
              :disabled="busy || !active"
              @click="clear('name', active)"
            >
              清理当前分类
            </Button>
            <Button
              variant="destructive"
              :disabled="busy"
              @click="clear('all')"
            >
              清理全部
            </Button>
          </div>
        </div>
        <Table aria-label="缓存键列表" :aria-busy="loadingKeys">
          <TableHeader>
            <TableRow>
              <TableHead class="w-16">
                序号
              </TableHead>
              <TableHead>缓存名称</TableHead>
              <TableHead>缓存标识</TableHead>
              <TableHead class="min-w-48">
                缓存键名
              </TableHead>
              <TableHead class="w-36 text-right">
                操作
              </TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-for="(key, index) in pagedKeys" :key="key">
              <TableCell class="text-muted-foreground">
                {{ (pageNum - 1) * pageSize + index + 1 }}
              </TableCell>
              <TableCell class="whitespace-nowrap">
                {{ category?.remark || '—' }}
              </TableCell>
              <TableCell class="font-mono text-xs text-muted-foreground">
                {{ active }}
              </TableCell>
              <TableCell class="max-w-sm">
                <Button
                  variant="link"
                  class="h-auto max-w-full justify-start p-0 font-mono text-xs"
                  :title="key"
                  :aria-label="`查看缓存键 ${key}`"
                  @click="selectKey(key)"
                >
                  <span class="truncate">{{ key }}</span>
                </Button>
              </TableCell>
              <TableCell>
                <div class="flex justify-end gap-1 whitespace-nowrap">
                  <Button variant="ghost" size="sm" @click="selectKey(key)">
                    查看
                  </Button>
                  <Button
                    v-if="canClear"
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    :disabled="busy"
                    @click="clear('key', key)"
                  >
                    清理
                  </Button>
                </div>
              </TableCell>
            </TableRow>
            <TableRow v-if="!pagedKeys.length">
              <TableCell
                :colspan="5"
                class="h-28 text-center text-muted-foreground"
              >
                {{
                  loadingNames || loadingKeys
                    ? '正在加载缓存键…'
                    : !active
                      ? '暂无缓存分类'
                      : keyword
                        ? '未找到匹配的缓存键'
                        : '当前分类暂无缓存键'
                }}
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
        <BackendPagination
          v-model:page-num="pageNum"
          v-model:page-size="pageSize"
          :total="filteredKeys.length"
          :loading="busy"
          :show-jumper="false"
        />
      </CardContent>
    </Card>
    <Sheet v-model:open="detailOpen">
      <SheetContent class="w-full gap-0 p-0 sm:max-w-2xl">
        <SheetHeader class="shrink-0 border-b p-6 pr-12">
          <SheetTitle>缓存内容</SheetTitle><SheetDescription> 查看所选缓存键对应的值。 </SheetDescription>
        </SheetHeader>
        <div
          class="grid min-h-0 flex-1 content-start gap-4 overflow-y-auto overscroll-contain p-6"
        >
          <div class="grid gap-2">
            <Label for="cache-name">缓存分类</Label><Input
              id="cache-name"
              :model-value="content.cacheName || active"
              readonly
            />
          </div>
          <div class="grid gap-2">
            <Label for="cache-key">缓存键名</Label><Input
              id="cache-key"
              :model-value="content.cacheKey || selectedKey"
              readonly
            />
          </div>
          <p
            v-if="valueLoading"
            class="text-sm text-muted-foreground"
            role="status"
          >
            正在读取缓存内容…
          </p>
          <div v-else-if="valueError" class="space-y-2" role="alert">
            <p class="text-sm text-destructive">
              {{ valueError }}
            </p>
            <Button variant="outline" @click="selectKey(selectedKey)">
              重试
            </Button>
          </div>
          <div v-else class="grid gap-2">
            <Label for="cache-value">缓存值</Label><Textarea
              id="cache-value"
              :model-value="formattedValue"
              readonly
              class="min-h-[55vh] resize-none font-mono text-xs [field-sizing:fixed]"
            />
          </div>
        </div>
      </SheetContent>
    </Sheet>
    <ConfirmAction ref="confirm" />
  </BasicPage>
</template>
