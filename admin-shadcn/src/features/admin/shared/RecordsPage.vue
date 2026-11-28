<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue-sonner'

import type { ResourceDefinition } from '@/features/admin/config/resources'

import { BasicPage } from '@/components/global-layout'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetFooter,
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
import { backendAssetUrl } from '@/features/admin/config/content'
import {
  displayValue,
  permissionPrefixes,
  resources,
  visibleTree,
} from '@/features/admin/config/resources'
import {
  changeRecordStatus,
  cleanRecords,
  createRecord,
  deleteRecords,
  exportRecords,
  getRecord,
  listRecords,
  refreshRecordCache,
  updateRecord,
} from '@/features/admin/shared/api'
import { messageOf } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

import BackendDatePicker from './BackendDatePicker.vue'
import BackendPagination from './BackendPagination.vue'
import BackendSelect from './BackendSelect.vue'
import ConfirmAction from './ConfirmAction.vue'
import MenuIconPreview from './MenuIconPreview.vue'
import RecordsDetailDialog from './RecordsDetailDialog.vue'
import RecordsFormFields from './RecordsFormFields.vue'

const props = withDefaults(
  defineProps<{
    page: string
    /** 页面自带资源配置时优先生效，避免共享层硬编码字段。 */
    resource?: ResourceDefinition
    permissionPrefix?: string
    showDateRange?: boolean
    showClearLogs?: boolean
    /** 显式控制导出；默认开启。 */
    showExport?: boolean
    /** 显式开启刷新缓存按钮（参数/字典等）。 */
    showRefreshCache?: boolean
    /** 是否显示行详情按钮；默认开启。 */
    showDetail?: boolean
    /** 是否显示启停切换；用户/角色等页显式开启。 */
    showStatusToggle?: boolean
    /** 公告等宽表单使用 Sheet 而非 Dialog。 */
    formAsSheet?: boolean
    /** 父级字段名；树形资源默认 parentId，用户页传 deptId。 */
    parentKey?: string
    parentLabel?: string
    parentWide?: boolean
    /** 编辑时隐藏的字段（如用户名、初始密码）。 */
    hideWhenEditing?: string[]
    /** 新增时必填字段（如初始密码）。 */
    requireOnCreate?: string[]
    /** 编辑提交前剔除的字段。 */
    stripOnEdit?: string[]
    /** 保存后刷新动态菜单（菜单管理）。 */
    refreshMenusOnSave?: boolean
    /** 树形列表加载后默认全部展开（菜单管理便于看到嵌套目录下的子菜单）。 */
    defaultExpandTree?: boolean
    /** 禁止删除的主键（如超级管理员）。 */
    protectedIds?: string[]
    /** 打开表单前由页面补齐选项与字段。 */
    prepareEdit?: (ctx: {
      editing: boolean
      row?: Record<string, any>
      response?: Record<string, any>
    }) => Promise<{
      parentOptions?: { id: any, label: string }[]
      formPatch?: Record<string, any>
    } | void>
    extraQuery?: Record<string, any>
  }>(),
  {
    extraQuery: () => ({}),
    showExport: true,
    showDetail: true,
    showStatusToggle: false,
    defaultExpandTree: false,
    hideWhenEditing: () => [],
    requireOnCreate: () => [],
    stripOnEdit: () => [],
    protectedIds: () => [],
  },
)
const auth = useAuthStore()
const config = computed(() => props.resource ?? resources[props.page])
const prefix = computed(
  () => props.permissionPrefix ?? permissionPrefixes[props.page],
)
const allowed = (action: string) => auth.can(`${prefix.value}:${action}`)
/** 日志类页面由调用方显式开启日期范围与清空。 */
const dateRangeEnabled = computed(() => !!props.showDateRange)
const clearLogsEnabled = computed(() => !!props.showClearLogs)
const exportEnabled = computed(() => !!props.showExport)
const refreshCacheEnabled = computed(() => !!props.showRefreshCache)
const detailEnabled = computed(() => !!props.showDetail)
const statusToggleEnabled = computed(() => !!props.showStatusToggle)
/** 详情中优先渲染 markdown 控件字段。 */
const markdownFieldName = computed(
  () => config.value.fields.find(field => field.control === 'markdown')?.name,
)
const rows = ref<Record<string, any>[]>([])
const total = ref(0)
const pageNum = ref(1)
const pageSize = ref(10)
const loading = ref(false)
const saving = ref(false)
const query = reactive<Record<string, any>>({})
const selected = ref<string[]>([])
const expanded = ref(new Set<string>())
const editing = ref(false)
const sheetOpen = ref(false)
const form = ref<Record<string, any>>({})
const detail = ref<Record<string, any>>()
const confirm = ref<InstanceType<typeof ConfirmAction>>()
const parentOptions = ref<{ id: any, label: string }[]>([])
const searchFields = computed(() =>
  config.value.fields.filter(field => field.search || field.filter),
)
const columns = computed(() =>
  config.value.fields.filter(
    field =>
      !field.formOnly
      && field.control !== 'markdown'
      && field.name !== 'password',
  ),
)
const parentName = computed(
  () => props.parentKey ?? (config.value.tree ? 'parentId' : ''),
)
const parentField = computed(() => !!parentName.value)
const fields = computed(() =>
  config.value.fields.filter(
    field =>
      !field.readonly
      && !(parentField.value && field.name === parentName.value)
      && !(editing.value && props.hideWhenEditing.includes(field.name)),
  ),
)
const shownRows = computed(() =>
  config.value.tree
    ? visibleTree(rows.value, config.value.id, expanded.value)
    : rows.value.map(row => ({ row, depth: 0, hasChildren: false })),
)

// 连续查询只接受最后一次响应，避免慢请求覆盖已切换的筛选条件。
let loadSequence = 0
async function load() {
  const sequence = ++loadSequence
  loading.value = true
  try {
    const response = await listRecords(config.value.path, {
      ...query,
      ...props.extraQuery,
      pageNum: pageNum.value,
      pageSize: pageSize.value,
    })
    if (sequence !== loadSequence)
      return
    const list = response.rows || response.data
    if (!Array.isArray(list))
      throw new Error('列表接口返回格式错误')
    rows.value = list
    total.value = response.total ?? list.length
    selected.value = []
    if (config.value.tree) {
      // 切换模块/重新加载时默认折叠；需要时可点「展开 / 折叠」
      expanded.value = props.defaultExpandTree
        ? new Set(list.map(row => String(row[config.value.id])))
        : new Set()
    }
  }
  catch (error) {
    if (sequence === loadSequence)
      toast.error(messageOf(error))
  }
  finally {
    if (sequence === loadSequence)
      loading.value = false
  }
}
function search() {
  pageNum.value = 1
  void load()
}
function resetSearch() {
  Object.keys(query).forEach(key => delete query[key])
  search()
}
function selectRow(id: string, value: unknown) {
  selected.value = value
    ? [...new Set([...selected.value, id])]
    : selected.value.filter(item => item !== id)
}
function toggleTree(id: string) {
  const next = new Set(expanded.value)
  if (next.has(id))
    next.delete(id)
  else next.add(id)
  expanded.value = next
}

/** 详情接口用于补全列表省略字段；页面可通过 prepareEdit 注入选项。 */
async function edit(row?: Record<string, any>) {
  try {
    editing.value = !!row
    let data: Record<string, any> = {}
    let response: Record<string, any> | undefined
    if (row) {
      response = await getRecord(config.value.path, row[config.value.id])
      data = response.data || row
    }
    if (config.value.tree) {
      parentOptions.value = rows.value
        .filter(
          item => !row || item[config.value.id] !== row[config.value.id],
        )
        .map(item => ({
          id: item[config.value.id],
          label: item[config.value.fields[0].name],
        }))
    }
    else {
      parentOptions.value = []
    }
    if (props.prepareEdit) {
      const prepared = await props.prepareEdit({
        editing: !!row,
        row,
        response,
      })
      if (prepared?.parentOptions)
        parentOptions.value = prepared.parentOptions
      if (prepared?.formPatch)
        Object.assign(data, prepared.formPatch)
    }
    form.value = {
      status: '0',
      parentId: 0,
      roleIds: [],
      postIds: [],
      sex: '2',
      concurrent: '1',
      misfirePolicy: '1',
      jobGroup: 'DEFAULT',
      isFrame: '1',
      isCache: '0',
      visible: '0',
      menuType: 'C',
      ...props.extraQuery,
      ...data,
    }
    config.value.fields.forEach((field) => {
      if (form.value[field.name] === undefined) {
        form.value[field.name]
          = field.options?.[0]?.value ?? (field.type === 'number' ? 0 : '')
      }
      else if (field.options) {
        form.value[field.name] = String(form.value[field.name])
      }
    })
    sheetOpen.value = true
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function save() {
  if (saving.value)
    return
  for (const field of fields.value) {
    if (field.required && String(form.value[field.name] ?? '').trim() === '') {
      toast.error(`请填写${field.label}`)
      return
    }
  }
  for (const name of props.requireOnCreate) {
    if (!editing.value && !String(form.value[name] ?? '').trim()) {
      const field = config.value.fields.find(item => item.name === name)
      toast.error(`请填写${field?.label || name}`)
      return
    }
  }
  saving.value = true
  try {
    const payload = { ...form.value }
    if (parentField.value)
      payload[parentName.value] = Number(payload[parentName.value] || 0)
    // 所属模块下拉值为字符串，提交前转为整数（0=公共菜单）
    if (payload.moduleId !== undefined && payload.moduleId !== null && payload.moduleId !== '')
      payload.moduleId = Number(payload.moduleId)
    if (editing.value) {
      for (const name of props.stripOnEdit)
        delete payload[name]
    }
    await (editing.value
      ? updateRecord(config.value.path, payload)
      : createRecord(config.value.path, payload))
    toast.success('保存成功')
    sheetOpen.value = false
    await load()
    if (props.refreshMenusOnSave)
      await auth.refreshMenus()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
async function remove(ids: string[]) {
  if (ids.some(id => props.protectedIds.includes(id))) {
    toast.error('系统内置记录不能删除')
    return
  }
  if (
    !ids.length
    || !(await confirm.value?.ask(`确认删除选中的 ${ids.length} 条记录？`))
  ) {
    return
  }
  try {
    await deleteRecords(config.value.path, ids)
    toast.success('删除成功')
    if (rows.value.length === ids.length && pageNum.value > 1)
      pageNum.value--
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function view(row: Record<string, any>) {
  try {
    const response = await getRecord(config.value.path, row[config.value.id])
    detail.value = response.data || response
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function exportRows() {
  try {
    await exportRecords(
      config.value.path,
      config.value.title,
      { ...query, ...props.extraQuery },
    )
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function clearRecords() {
  if (
    !(await confirm.value?.ask(
      '确认清空全部日志？',
      '此操作将删除后台日志，无法恢复。',
    ))
  ) {
    return
  }
  try {
    await cleanRecords(config.value.path)
    toast.success('清空成功')
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}

async function changeStatus(row: Record<string, any>) {
  const status = String(row.status) === '0' ? '1' : '0'
  if (
    !(await confirm.value?.ask(
      `确认${status === '1' ? '停用' : '启用'}该记录？`,
    ))
  ) {
    return
  }
  try {
    await changeRecordStatus(
      config.value.path,
      config.value.id,
      row[config.value.id],
      status,
    )
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function refreshCache() {
  try {
    await refreshRecordCache(config.value.path)
    toast.success('缓存已刷新')
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}

watch(
  () => props.page,
  () => {
    pageNum.value = 1
    resetSearch()
  },
)
onMounted(load)

defineExpose({ load })
</script>

<template>
  <BasicPage :title="config.title" :description="config.description">
    <Card class="mb-4 py-3">
      <CardContent class="flex flex-wrap items-center gap-3 px-4">
        <div
          v-for="field in searchFields"
          :key="field.name"
          class="grid min-w-40 gap-2"
        >
          <BackendSelect
            v-if="field.filter && field.options"
            :id="`search-${field.name}`"
            v-model="query[field.name]"
            :aria-label="field.label"
            class="min-w-40"
            :options="[
              { value: '', label: `${field.label}：全部` },
              ...(field.options || []),
            ]"
          /><Input
            v-else
            :id="`search-${field.name}`"
            v-model="query[field.name]"
            :aria-label="field.label"
            :placeholder="`请输入${field.label}`"
            class="w-48"
            @keyup.enter="search"
          />
        </div>
        <div
          v-if="dateRangeEnabled"
          class="flex flex-wrap items-end gap-2"
        >
          <div class="grid gap-2">
            <BackendDatePicker
              placeholder="开始日期"
              aria-label="开始日期"
              :model-value="
                String(query['params[beginTime]'] || '').slice(0, 10)
              "
              @update:model-value="
                ($event) => {
                  query['params[beginTime]'] = $event
                    ? `${$event} 00:00:00`
                    : undefined
                }
              "
            />
          </div>
          <div class="grid gap-2">
            <BackendDatePicker
              placeholder="结束日期"
              aria-label="结束日期"
              :model-value="String(query['params[endTime]'] || '').slice(0, 10)"
              @update:model-value="
                ($event) => {
                  query['params[endTime]'] = $event
                    ? `${$event} 23:59:59`
                    : undefined
                }
              "
            />
          </div>
        </div>
        <Button :disabled="loading" @click="search">
          搜索
        </Button><Button variant="outline" @click="resetSearch">
          重置
        </Button>
      </CardContent>
    </Card>
    <Card class="py-4">
      <CardContent class="space-y-4 px-4">
        <div class="flex flex-wrap gap-2">
          <Button
            v-if="!config.readonly && allowed('add')"
            @click="
              () => {
                edit()
              }
            "
          >
            新增
          </Button>
          <Button
            v-if="allowed('remove')"
            variant="destructive"
            :disabled="!selected.length"
            @click="
              () => {
                remove(selected)
              }
            "
          >
            删除选中
          </Button>
          <Button
            v-if="allowed('export') && exportEnabled"
            variant="outline"
            @click="exportRows"
          >
            导出
          </Button>
          <Button
            v-if="config.tree"
            variant="outline"
            @click="
              () => {
                expanded = expanded.size
                  ? new Set()
                  : new Set(rows.map((row) => String(row[config.id])))
              }
            "
          >
            展开 / 折叠
          </Button>
          <Button
            v-if="refreshCacheEnabled && allowed('remove')"
            variant="outline"
            @click="
              () => {
                refreshCache()
              }
            "
          >
            刷新缓存
          </Button>
          <Button
            v-if="clearLogsEnabled && allowed('remove')"
            variant="destructive"
            @click="clearRecords"
          >
            清空日志
          </Button>
          <slot name="toolbar-extra" :load="load" :loading="loading" />
        </div>
        <div v-if="loading" class="text-sm text-muted-foreground" role="status">
          正在加载…
        </div>
        <div class="min-w-0 overflow-x-auto rounded-md border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead class="w-10">
                  <Checkbox
                    aria-label="选择本页"
                    :model-value="
                      !!shownRows.length
                        && shownRows.every((item) =>
                          selected.includes(String(item.row[config.id])),
                        )
                    "
                    @update:model-value="
                      (value) =>
                        (selected = value
                          ? shownRows.map((item) => String(item.row[config.id]))
                          : [])
                    "
                  />
                </TableHead><TableHead
                  v-for="field in columns"
                  :key="field.name"
                  class="whitespace-nowrap"
                >
                  {{ field.label }}
                </TableHead><TableHead class="text-right">
                  操作
                </TableHead>
              </TableRow>
            </TableHeader><TableBody>
              <TableRow v-for="item in shownRows" :key="item.row[config.id]">
                <TableCell>
                  <Checkbox
                    :aria-label="`选择记录${item.row[config.id]}`"
                    :model-value="
                      selected.includes(String(item.row[config.id]))
                    "
                    @update:model-value="
                      (value) => selectRow(String(item.row[config.id]), value)
                    "
                  />
                </TableCell><TableCell
                  v-for="(field, index) in columns"
                  :key="field.name"
                  class="max-w-64 truncate"
                >
                  <div
                    class="flex items-center gap-1"
                    :style="
                      index === 0
                        ? { paddingLeft: `${item.depth * 18}px` }
                        : undefined
                    "
                  >
                    <Button
                      v-if="item.hasChildren && index === 0"
                      size="icon"
                      variant="ghost"
                      class="size-6"
                      @click="
                        () => {
                          toggleTree(String(item.row[config.id]))
                        }
                      "
                    >
                      {{
                        expanded.has(String(item.row[config.id])) ? '−' : '+'
                      }}
                    </Button                    ><MenuIconPreview
                      v-if="field.control === 'menu-icon'"
                      :value="item.row.icon"
                    /><Avatar
                      v-else-if="field.control === 'avatar'"
                      class="size-9"
                    >
                      <AvatarImage
                        :src="backendAssetUrl(item.row[field.name])"
                        :alt="item.row.nickName || '头像'"
                      />
                      <AvatarFallback>
                        {{ String(item.row.nickName || '?').slice(0, 1) }}
                      </AvatarFallback>
                    </Avatar><Badge v-else-if="field.options" variant="secondary">
                      {{ displayValue(field, item.row[field.name]) }}
                    </Badge><span
                      v-else
                      :title="displayValue(field, item.row[field.name])"
                    >{{ displayValue(field, item.row[field.name]) }}</span>
                  </div>
                </TableCell>
                <TableCell>
                  <div class="flex justify-end gap-1 whitespace-nowrap">
                    <Button
                      v-if="!config.readonly && allowed('edit')"
                      variant="ghost"
                      size="sm"
                      @click="
                        () => {
                          edit(item.row)
                        }
                      "
                    >
                      修改
                    </Button>
                    <Button
                      v-if="detailEnabled && allowed('query')"
                      variant="ghost"
                      size="sm"
                      @click="
                        () => {
                          view(item.row)
                        }
                      "
                    >
                      详情
                    </Button>
                    <Button
                      v-if="statusToggleEnabled && allowed('edit')"
                      variant="ghost"
                      size="sm"
                      @click="
                        () => {
                          changeStatus(item.row)
                        }
                      "
                    >
                      {{ String(item.row.status) === '0' ? '停用' : '启用' }}
                    </Button>
                    <slot name="row-actions" :row="item.row" />
                    <Button
                      v-if="allowed('remove')"
                      variant="ghost"
                      size="sm"
                      class="text-destructive"
                      @click="
                        () => {
                          remove([String(item.row[config.id])])
                        }
                      "
                    >
                      删除
                    </Button>
                  </div>
                </TableCell>
              </TableRow><TableRow v-if="!shownRows.length && !loading">
                <TableCell
                  :colspan="columns.length + 2"
                  class="h-28 text-center text-muted-foreground"
                >
                  暂无数据
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </div>
        <BackendPagination
          v-if="config.paginated"
          v-model:page-num="pageNum"
          v-model:page-size="pageSize"
          :total="total"
          :loading="loading"
          @change="load"
        />
      </CardContent>
    </Card>
    <component
      :is="formAsSheet ? Sheet : Dialog"
      v-model:open="sheetOpen"
    >
      <component
        :is="formAsSheet ? SheetContent : DialogContent"
        :class="
          formAsSheet
            ? 'h-dvh w-full max-w-none gap-0 flex flex-col p-0 overflow-hidden sm:max-w-4xl lg:max-w-5xl'
            : 'max-h-[85vh] flex flex-col p-0 overflow-hidden sm:max-w-2xl lg:max-w-3xl'
        "
      >
        <component
          :is="formAsSheet ? SheetHeader : DialogHeader"
          class="p-6 pb-2 shrink-0"
          :class="formAsSheet ? 'border-b pb-4 pr-12' : ''"
        >
          <component
            :is="formAsSheet ? SheetTitle : DialogTitle"
            class="text-lg font-semibold"
          >
            {{ editing ? '修改' : '新增'
            }}{{ config.title.replace(/管理$|设置$/, '') }}
          </component>
          <component
            :is="formAsSheet ? SheetDescription : DialogDescription"
          >
            {{ editing ? '修改现有' : '添加新的'
            }}{{ config.title.replace(/管理$|设置$/, '') }}信息，标有 *
            的字段为必填项。
          </component>
        </component>
        <form
          class="flex flex-col flex-1 min-h-0"
          autocomplete="off"
          @submit.prevent="save"
        >
          <!-- 防止浏览器将当前保存的登录凭据自动填入新增表单 -->
          <input
            type="text"
            class="sr-only pointer-events-none"
            tabindex="-1"
            autocomplete="username"
          >
          <input
            type="password"
            class="sr-only pointer-events-none"
            tabindex="-1"
            autocomplete="new-password"
          >

          <RecordsFormFields
            v-model:form="form"
            :fields="fields"
            :editing="editing"
            :parent-field="parentField"
            :parent-name="parentName"
            :parent-label="parentLabel"
            :parent-wide="parentWide"
            :parent-options="parentOptions"
          >
            <template #form-extra="slotProps">
              <slot
                name="form-extra"
                v-bind="slotProps"
              />
            </template>
          </RecordsFormFields>
          <component
            :is="formAsSheet ? SheetFooter : DialogFooter"
            class="px-6 py-4 border-t flex justify-end gap-3 shrink-0"
            :class="formAsSheet ? 'mt-0 flex-row' : ''"
          >
            <Button type="button" variant="outline" @click="sheetOpen = false">
              取消
            </Button>
            <Button type="submit" :disabled="saving">
              {{ saving ? '保存中…' : '确 定' }}
            </Button>
          </component>
        </form>
      </component>
    </component>
    <RecordsDetailDialog
      v-model:detail="detail"
      :markdown-field-name="markdownFieldName"
    />
    <ConfirmAction ref="confirm" />
  </BasicPage>
</template>
