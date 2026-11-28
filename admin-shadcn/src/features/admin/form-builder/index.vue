<script setup lang="ts">
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'

import { BasicPage } from '@/components/global-layout'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'

import BackendDatePicker from '../shared/BackendDatePicker.vue'
import BackendDialogContent from '../shared/BackendDialogContent.vue'
import BackendNumberField from '../shared/BackendNumberField.vue'
import BackendSelect from '../shared/BackendSelect.vue'

interface Field {
  id: string
  name: string
  label: string
  type: string
  required: boolean
  options: string
}
const fields = ref<Field[]>([])
const active = ref('')
const selected = computed(() =>
  fields.value.find(field => field.id === active.value),
)
const preview = ref(false)
const source = ref(false)
const values = ref<Record<string, any>>({})
let nextField = 1
const types = [
  { type: 'text', label: '单行文本' },
  { type: 'number', label: '数字输入' },
  { type: 'textarea', label: '多行文本' },
  { type: 'select', label: '下拉选择' },
  { type: 'checkbox', label: '勾选' },
  { type: 'date', label: '日期' },
]
function add(type: string) {
  const id = crypto.randomUUID()
  fields.value.push({
    id,
    name: `field${nextField++}`,
    label: types.find(item => item.type === type)!.label,
    type,
    required: false,
    options: '选项一,选项二',
  })
  active.value = id
}
function move(index: number, step: number) {
  const next = index + step
  if (next < 0 || next >= fields.value.length)
    return
  const [item] = fields.value.splice(index, 1)
  fields.value.splice(next, 0, item)
}
const code = computed(() => {
  const imports = new Set(['Input', 'Button', 'Label'])
  fields.value.forEach((field) => {
    if (field.type === 'textarea')
      imports.add('Textarea')
    if (field.type === 'select') {
      imports.add('BackendSelect')
    }
    if (field.type === 'checkbox')
      imports.add('Checkbox')
    if (field.type === 'date')
      imports.add('BackendDatePicker')
    if (field.type === 'number')
      imports.add('BackendNumberField')
  })
  const body = fields.value
    .map(
      field =>
        `    <div class="grid gap-2">\n      <Label>${escape(field.label)}</Label>\n      ${
          field.type === 'textarea'
            ? `<Textarea v-model="form.${field.name}" />`
            : field.type === 'select'
              ? `<BackendSelect v-model="form.${field.name}" :options="${escape(JSON.stringify(field.options.split(',').map(value => ({ value, label: value }))))}" />`
              : field.type === 'checkbox'
                ? `<Checkbox v-model="form.${field.name}" />`
                : field.type === 'date'
                  ? `<BackendDatePicker v-model="form.${field.name}" />`
                  : field.type === 'number'
                    ? `<BackendNumberField v-model="form.${field.name}" />`
                    : `<Input v-model="form.${field.name}" type="${field.type}"${field.required ? ' required' : ''} />`
        }\n    </div>`,
    )
    .join('\n')
  return (
    `<script setup lang="ts">\nimport { reactive } from 'vue'\n${[...imports].map(name => (name.startsWith('Backend') ? `import ${name} from '@/features/admin/shared/${name}.vue'` : `import { ${name} } from '@/components/ui/${name.toLowerCase()}'`)).join('\n')}\n\nconst form = reactive(${JSON.stringify(Object.fromEntries(fields.value.map(field => [field.name, field.type === 'checkbox' ? false : ''])), null, 2)})\n\n/** 对接实际业务保存接口。 */\nfunction submit() {\n  console.log(form)\n}\n<`
    + `/script>\n\n<template>\n  <form class="grid gap-4" @submit.prevent="submit">\n${body}\n    <Button type="submit">提交</Button>\n  </form>\n</template>\n`
  )
})
function escape(text: string) {
  return text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
}
function previewSubmit() {
  toast.info('预览验证通过，尚未接入业务保存接口')
}
function generate() {
  const names = fields.value.map(field => field.name)
  if (
    names.some(name => !/^[a-z_$][\w$]*$/i.test(name))
    || new Set(names).size !== names.length
  ) {
    toast.error('字段名必须是唯一的英文标识')
    return
  }
  source.value = true
}
async function copy() {
  try {
    await navigator.clipboard.writeText(code.value)
    toast.success('已复制 Vue 表单代码')
  }
  catch {
    toast.error('复制失败，请在代码窗口手动复制')
  }
}
function save() {
  const url = URL.createObjectURL(
    new Blob([code.value], { type: 'text/plain' }),
  )
  const link = document.createElement('a')
  link.href = url
  link.download = 'GeneratedForm.vue'
  link.click()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
</script>

<template>
  <BasicPage
    title="表单构建"
    description="本地设计表单、调整字段并生成 shadcn-vue 代码；预览不会向后台提交数据。"
  >
    <div class="grid gap-4 lg:grid-cols-[220px_1fr_280px]">
      <Card>
        <CardHeader><CardTitle>添加组件</CardTitle></CardHeader><CardContent class="grid gap-2">
          <Button
            v-for="type in types"
            :key="type.type"
            variant="outline"
            @click="
              () => {
                add(type.type)
              }
            "
          >
            {{ type.label }}
          </Button>
        </CardContent>
      </Card><Card>
        <CardHeader
          class="flex flex-row flex-wrap items-center justify-between gap-2"
        >
          <CardTitle>表单设计</CardTitle>
          <div class="flex flex-wrap gap-2">
            <Button
              variant="outline"
              :disabled="!fields.length"
              @click="
                () => {
                  preview = true
                }
              "
            >
              预览
            </Button><Button
              :disabled="!fields.length"
              @click="
                () => {
                  generate()
                }
              "
            >
              生成 Vue 代码
            </Button>
          </div>
        </CardHeader><CardContent class="grid gap-3">
          <div
            v-for="(field, index) in fields"
            :key="field.id"
            class="rounded-md border p-3"
            :class="{ 'ring-2 ring-ring': field.id === active }"
            @click="
              () => {
                active = field.id
              }
            "
          >
            <div class="mb-2 flex justify-between">
              <Label>{{ field.label }}{{ field.required ? ' *' : '' }}</Label>
              <div class="flex gap-1">
                <Button
                  size="sm"
                  variant="ghost"
                  :disabled="index === 0"
                  @click.stop="
                    () => {
                      move(index, -1)
                    }
                  "
                >
                  上移
                </Button><Button
                  size="sm"
                  variant="ghost"
                  :disabled="index === fields.length - 1"
                  @click.stop="
                    () => {
                      move(index, 1)
                    }
                  "
                >
                  下移
                </Button><Button
                  size="sm"
                  variant="ghost"
                  class="text-destructive"
                  @click.stop="
                    () => {
                      fields = fields.filter((item) => item.id !== field.id)
                    }
                  "
                >
                  删除
                </Button>
              </div>
            </div>
            <Textarea
              v-if="field.type === 'textarea'"
              placeholder="多行内容"
            /><BackendSelect
              v-else-if="field.type === 'select'"
              :options="
                field.options
                  .split(',')
                  .map((value) => ({ value, label: value }))
              "
            /><Checkbox
              v-else-if="field.type === 'checkbox'"
            /><BackendDatePicker
              v-else-if="field.type === 'date'"
            /><BackendNumberField v-else-if="field.type === 'number'" /><Input
              v-else
              :type="field.type"
            />
          </div>
          <p
            v-if="!fields.length"
            class="py-16 text-center text-sm text-muted-foreground"
          >
            从左侧添加表单组件
          </p>
        </CardContent>
      </Card><Card>
        <CardHeader><CardTitle>字段属性</CardTitle></CardHeader><CardContent v-if="selected" class="grid gap-3">
          <Label>显示名称</Label><Input v-model="selected.label" /><Label>字段名（英文标识）</Label><Input
            v-model="selected.name"
            pattern="[a-zA-Z_$][a-zA-Z0-9_$]*"
          /><label class="flex items-center gap-2"><Checkbox v-model="selected.required" />必填</label><template v-if="selected.type === 'select'">
            <Label>选项（逗号分隔）</Label><Textarea v-model="selected.options" />
          </template>
        </CardContent><CardContent v-else class="text-sm text-muted-foreground">
          选择中间的字段进行配置
        </CardContent>
      </Card>
    </div>
    <Dialog v-model:open="preview">
      <BackendDialogContent>
        <template #header>
          <DialogHeader>
            <DialogTitle>表单预览</DialogTitle><DialogDescription>
              此处仅验证字段交互，不保存到后台
            </DialogDescription>
          </DialogHeader>
        </template>
        <form class="grid gap-3" @submit.prevent="previewSubmit">
          <div v-for="field in fields" :key="field.id" class="grid gap-2">
            <Label>{{ field.label }}</Label><Textarea
              v-if="field.type === 'textarea'"
              v-model="values[field.name]"
              :required="field.required"
            /><BackendSelect
              v-else-if="field.type === 'select'"
              v-model="values[field.name]"
              :options="
                field.options
                  .split(',')
                  .map((value) => ({ value, label: value }))
              "
            /><Checkbox
              v-else-if="field.type === 'checkbox'"
              v-model="values[field.name]"
            /><BackendDatePicker
              v-else-if="field.type === 'date'"
              v-model="values[field.name]"
            /><BackendNumberField
              v-else-if="field.type === 'number'"
              v-model="values[field.name]"
            /><Input
              v-else
              v-model="values[field.name]"
              :type="field.type"
              :required="field.required"
            />
          </div>
          <Button>验证表单</Button>
        </form>
      </BackendDialogContent>
    </Dialog><Dialog v-model:open="source">
      <BackendDialogContent
        class="max-h-[90dvh] sm:max-w-4xl"
        :body-tabindex="0"
      >
        <template #header>
          <DialogHeader>
            <DialogTitle>Vue 表单源码</DialogTitle><DialogDescription>
              使用项目自带组件，可复制到业务页面继续接入接口
            </DialogDescription>
          </DialogHeader>
        </template>
        <Textarea
          :model-value="code"
          readonly
          class="min-h-[55vh] font-mono text-xs"
        />
        <div class="flex gap-2">
          <Button @click="copy">
            复制代码
          </Button><Button variant="outline" @click="save">
            下载 .vue 文件
          </Button>
        </div>
      </BackendDialogContent>
    </Dialog>
  </BasicPage>
</template>
