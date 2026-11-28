<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'

import { BasicPage } from '@/components/global-layout'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { Textarea } from '@/components/ui/textarea'
import {
  deleteGeneratorTable,
  downloadGeneratorCode,
  getGeneratorTable,
  importGeneratorTables,
  listDatabaseTables,
  listGeneratorTables,
  previewGeneratorTable,
  saveGeneratorTable,
  syncGeneratorTable,
} from '@/features/admin/generator/api'
import { messageOf } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

import BackendDialogContent from '../shared/BackendDialogContent.vue'
import BackendPagination from '../shared/BackendPagination.vue'
import BackendSelect from '../shared/BackendSelect.vue'
import ConfirmAction from '../shared/ConfirmAction.vue'

const auth = useAuthStore()
const rows = ref<Record<string, any>[]>([])
const total = ref(0)
const page = ref(1)
const tableName = ref('')
const tableComment = ref('')
const loading = ref(false)
const importing = ref(false)
const dbRows = ref<Record<string, any>[]>([])
const dbTotal = ref(0)
const dbPage = ref(1)
const dbName = ref('')
const selected = ref<string[]>([])
const preview = ref<Record<string, string>>()
const editing = ref(false)
const form = ref<Record<string, any>>({})
const columns = ref<Record<string, any>[]>([])
const saving = ref(false)
const confirm = ref<InstanceType<typeof ConfirmAction>>()
async function load() {
  loading.value = true
  try {
    const result = await listGeneratorTables({
      tableName: tableName.value,
      tableComment: tableComment.value,
      pageNum: page.value,
      pageSize: 10,
    })
    rows.value = result.rows || []
    total.value = result.total || 0
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    loading.value = false
  }
}
async function loadDb() {
  try {
    const result = await listDatabaseTables({
      tableName: dbName.value,
      pageNum: dbPage.value,
      pageSize: 10,
    })
    dbRows.value = result.rows || []
    dbTotal.value = result.total || 0
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function openImport() {
  selected.value = []
  dbPage.value = 1
  dbName.value = ''
  importing.value = true
  await loadDb()
}
async function importTables() {
  if (!selected.value.length || saving.value)
    return
  saving.value = true
  try {
    await importGeneratorTables(selected.value.join(','))
    importing.value = false
    toast.success('导入成功')
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
async function showPreview(row: Record<string, any>) {
  try {
    const result = await previewGeneratorTable(row.tableId)
    preview.value = result.data || {}
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function edit(row: Record<string, any>) {
  try {
    const result = await getGeneratorTable(row.tableId)
    form.value = { ...(result.data?.info || result.data) }
    columns.value
      = result.data?.rows || result.rows || result.data?.columns || []
    editing.value = true
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function save() {
  if (saving.value)
    return
  saving.value = true
  try {
    await saveGeneratorTable({ ...form.value, columns: columns.value })
    toast.success('生成配置已保存')
    editing.value = false
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
async function remove(row: Record<string, any>) {
  if (
    !(await confirm.value?.ask(
      `确认移除“${row.tableName}”的生成配置？`,
      '只删除生成配置，不会删除数据库中的业务表。',
    ))
  ) {
    return
  }
  try {
    await deleteGeneratorTable(row.tableId)
    await load()
    toast.success('配置已移除')
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function synchronize(row: Record<string, any>) {
  if (!(await confirm.value?.ask(`确认同步“${row.tableName}”的数据库结构？`)))
    return
  try {
    await syncGeneratorTable(row.tableName)
    toast.success('同步成功')
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function downloadRow(row: Record<string, any>) {
  try {
    await downloadGeneratorCode(row.tableName)
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
onMounted(load)
</script>

<template>
  <BasicPage
    title="代码生成"
    description="导入数据库表，配置生成字段，预览并下载后台生成的代码。"
  >
    <Card class="py-4">
      <CardContent class="space-y-4 px-4">
        <Button v-if="auth.can('tool:gen:import')" @click="openImport">
          导入数据表
        </Button>
        <form
          class="flex flex-wrap gap-2"
          @submit.prevent="
            () => {
              page = 1
              load()
            }
          "
        >
          <Input v-model="tableName" placeholder="表名称" class="w-52" /><Input
            v-model="tableComment"
            placeholder="表描述"
            class="w-52"
          /><Button>搜索</Button><Button
            type="button"
            variant="outline"
            @click="
              () => {
                tableName = ''
                tableComment = ''
                page = 1
                load()
              }
            "
          >
            重置
          </Button>
        </form>
        <div class="overflow-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>表名称</TableHead><TableHead>表描述</TableHead><TableHead>实体类</TableHead><TableHead>模块</TableHead><TableHead>作者</TableHead><TableHead>创建时间</TableHead><TableHead>操作</TableHead>
              </TableRow>
            </TableHeader><TableBody>
              <TableRow v-for="row in rows" :key="row.tableId">
                <TableCell>{{ row.tableName }}</TableCell><TableCell>{{ row.tableComment }}</TableCell><TableCell>{{ row.className }}</TableCell><TableCell>{{ row.moduleName }}</TableCell><TableCell>{{ row.functionAuthor }}</TableCell><TableCell>{{ row.createTime }}</TableCell><TableCell>
                  <div class="flex whitespace-nowrap">
                    <Button
                      v-if="auth.can('tool:gen:preview')"
                      variant="ghost"
                      size="sm"
                      @click="
                        () => {
                          showPreview(row)
                        }
                      "
                    >
                      预览
                    </Button><Button
                      v-if="auth.can('tool:gen:edit')"
                      variant="ghost"
                      size="sm"
                      @click="
                        () => {
                          edit(row)
                        }
                      "
                    >
                      配置
                    </Button><Button
                      v-if="auth.can('tool:gen:code')"
                      variant="ghost"
                      size="sm"
                      @click="
                        () => {
                          downloadRow(row)
                        }
                      "
                    >
                      下载
                    </Button><Button
                      v-if="auth.can('tool:gen:edit')"
                      variant="ghost"
                      size="sm"
                      @click="
                        () => {
                          synchronize(row)
                        }
                      "
                    >
                      同步
                    </Button><Button
                      v-if="auth.can('tool:gen:remove')"
                      variant="ghost"
                      size="sm"
                      class="text-destructive"
                      @click="
                        () => {
                          remove(row)
                        }
                      "
                    >
                      删除
                    </Button>
                  </div>
                </TableCell>
              </TableRow><TableRow v-if="!rows.length">
                <TableCell
                  colspan="7"
                  class="h-24 text-center text-muted-foreground"
                >
                  暂无生成配置
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </div>
        <BackendPagination
          v-model:page-num="page"
          :page-size="10"
          :total="total"
          :loading="loading"
          :show-sizes="false"
          @change="load"
        />
      </CardContent>
    </Card>
    <Dialog v-model:open="importing">
      <BackendDialogContent class="max-h-[90dvh] sm:max-w-3xl">
        <template #header>
          <DialogHeader>
            <DialogTitle>导入数据表</DialogTitle><DialogDescription>
              只读取结构并添加生成配置，不修改业务表
            </DialogDescription>
          </DialogHeader>
        </template>
        <form
          class="flex gap-2"
          @submit.prevent="
            () => {
              dbPage = 1
              loadDb()
            }
          "
        >
          <Input v-model="dbName" placeholder="搜索数据库表名称" /><Button>
            搜索
          </Button>
        </form>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>选择</TableHead><TableHead>表名称</TableHead><TableHead>表描述</TableHead>
            </TableRow>
          </TableHeader><TableBody>
            <TableRow v-for="table in dbRows" :key="table.tableName">
              <TableCell>
                <Checkbox
                  :model-value="selected.includes(table.tableName)"
                  @update:model-value="
                    (value) =>
                      (selected = value
                        ? [...selected, table.tableName]
                        : selected.filter((name) => name !== table.tableName))
                  "
                />
              </TableCell><TableCell>{{ table.tableName }}</TableCell><TableCell>{{ table.tableComment }}</TableCell>
            </TableRow>
          </TableBody>
        </Table>
        <div class="flex justify-between gap-2">
          <Button
            variant="outline"
            :disabled="dbPage <= 1"
            @click="
              () => {
                dbPage--
                loadDb()
              }
            "
          >
            上一页
          </Button><span class="self-center text-sm">共 {{ dbTotal }} 张表，已选 {{ selected.length }} 张</span><Button
            variant="outline"
            :disabled="dbPage * 10 >= dbTotal"
            @click="
              () => {
                dbPage++
                loadDb()
              }
            "
          >
            下一页
          </Button>
        </div>
        <Button :disabled="saving || !selected.length" @click="importTables">
          确认导入
        </Button>
      </BackendDialogContent>
    </Dialog>
    <Dialog
      :open="!!preview"
      @update:open="
        (value) => {
          if (!value) preview = undefined
        }
      "
    >
      <BackendDialogContent
        class="max-h-[90dvh] sm:max-w-6xl"
        :body-tabindex="0"
      >
        <template #header>
          <DialogHeader>
            <DialogTitle>生成代码预览</DialogTitle><DialogDescription> 后台返回的模板内容 </DialogDescription>
          </DialogHeader>
        </template>
        <Tabs v-if="preview" :default-value="Object.keys(preview)[0]">
          <TabsList class="h-auto flex-wrap">
            <TabsTrigger
              v-for="(_, name) in preview"
              :key="name"
              :value="String(name)"
            >
              {{ name }}
            </TabsTrigger>
          </TabsList><TabsContent
            v-for="(code, name) in preview"
            :key="name"
            :value="String(name)"
          >
            <Textarea
              :model-value="code"
              readonly
              class="min-h-[55vh] font-mono text-xs"
            />
          </TabsContent>
        </Tabs>
      </BackendDialogContent>
    </Dialog>
    <Dialog v-model:open="editing">
      <BackendDialogContent class="max-h-[90dvh] sm:max-w-6xl">
        <template #header>
          <DialogHeader>
            <DialogTitle>生成配置 · {{ form.tableName }}</DialogTitle><DialogDescription>
              编辑代码元信息与字段表单、查询配置
            </DialogDescription>
          </DialogHeader>
        </template>
        <form class="space-y-5" @submit.prevent="save">
          <div class="grid gap-3 sm:grid-cols-3">
            <div
              v-for="field in [
                { name: 'tableComment', label: '表描述' },
                { name: 'className', label: '实体类名' },
                { name: 'functionAuthor', label: '作者' },
                { name: 'packageName', label: '包名' },
                { name: 'moduleName', label: '模块名' },
                { name: 'businessName', label: '业务名' },
                { name: 'functionName', label: '功能名' },
              ]"
              :key="field.name"
              class="grid gap-2"
            >
              <Label>{{ field.label }}</Label><Input v-model="form[field.name]" required />
            </div>
          </div>
          <div class="overflow-x-auto">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>列名</TableHead><TableHead>描述</TableHead><TableHead>字段名</TableHead><TableHead>表单控件</TableHead><TableHead>新增</TableHead><TableHead>编辑</TableHead><TableHead>列表</TableHead><TableHead>查询</TableHead><TableHead>查询方式</TableHead><TableHead>字典类型</TableHead>
                </TableRow>
              </TableHeader><TableBody>
                <TableRow v-for="column in columns" :key="column.columnId">
                  <TableCell>{{ column.columnName }}</TableCell><TableCell>
                    <Input
                      v-model="column.columnComment"
                      class="w-36"
                    />
                  </TableCell><TableCell>
                    <Input
                      v-model="column.javaField"
                      class="w-32"
                    />
                  </TableCell><TableCell>
                    <BackendSelect
                      v-model="column.htmlType"
                      :options="
                        [
                          'input',
                          'textarea',
                          'select',
                          'radio',
                          'checkbox',
                          'datetime',
                          'imageUpload',
                          'fileUpload',
                          'editor',
                        ].map((value) => ({ value, label: value }))
                      "
                    />
                  </TableCell><TableCell
                    v-for="flag in ['isInsert', 'isEdit', 'isList', 'isQuery']"
                    :key="flag"
                  >
                    <Checkbox
                      :model-value="column[flag] === '1'"
                      @update:model-value="
                        (value) => (column[flag] = value ? '1' : '0')
                      "
                    />
                  </TableCell><TableCell>
                    <BackendSelect
                      v-model="column.queryType"
                      :options="
                        [
                          'EQ',
                          'NE',
                          'GT',
                          'GTE',
                          'LT',
                          'LTE',
                          'LIKE',
                          'BETWEEN',
                        ].map((value) => ({ value, label: value }))
                      "
                    />
                  </TableCell><TableCell>
                    <Input v-model="column.dictType" class="w-32" />
                  </TableCell>
                </TableRow>
              </TableBody>
            </Table>
          </div>
          <Button type="submit" :disabled="saving">
            保存配置
          </Button>
        </form>
      </BackendDialogContent>
    </Dialog><ConfirmAction ref="confirm" />
  </BasicPage>
</template>
