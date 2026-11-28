<script setup lang="ts">
import {
  BoldIcon,
  CodeIcon,
  Heading2Icon,
  ImagePlusIcon,
  ItalicIcon,
  LinkIcon,
  ListIcon,
  ListOrderedIcon,
  QuoteIcon,
  TableIcon,
} from '@lucide/vue'
import { computed, nextTick, ref, watch } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { Textarea } from '@/components/ui/textarea'
import { backendAssetUrl } from '@/features/admin/config/content'
import { noticeToMarkdown } from '@/features/admin/config/notice-markdown'
import { uploadFile } from '@/features/admin/shared/api'
import { messageOf } from '@/services/api/http.api'

import NoticeContent from './NoticeContent.vue'

defineOptions({ inheritAttrs: false })
const props = defineProps<{ modelValue?: string }>()
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()
const source = ref(noticeToMarkdown(props.modelValue || ''))
const mode = ref('edit')
const editor = ref<InstanceType<typeof Textarea>>()
const fileInput = ref<InstanceType<typeof Input>>()
const uploading = ref(false)
let lastEmitted: string | undefined
const tools = [
  {
    label: '标题',
    icon: Heading2Icon,
    before: '\n## ',
    after: '\n',
    sample: '标题',
  },
  {
    label: '加粗',
    icon: BoldIcon,
    before: '**',
    after: '**',
    sample: '加粗文字',
  },
  {
    label: '斜体',
    icon: ItalicIcon,
    before: '*',
    after: '*',
    sample: '斜体文字',
  },
  {
    label: '无序列表',
    icon: ListIcon,
    before: '\n- ',
    after: '\n',
    sample: '列表项',
  },
  {
    label: '有序列表',
    icon: ListOrderedIcon,
    before: '\n1. ',
    after: '\n',
    sample: '列表项',
  },
  {
    label: '引用',
    icon: QuoteIcon,
    before: '\n> ',
    after: '\n',
    sample: '引用内容',
  },
  {
    label: '链接',
    icon: LinkIcon,
    before: '[',
    after: '](https://example.com)',
    sample: '链接文字',
  },
  {
    label: '代码块',
    icon: CodeIcon,
    before: '\n```text\n',
    after: '\n```\n',
    sample: '代码',
  },
  {
    label: '表格',
    icon: TableIcon,
    before: '\n',
    after: '\n',
    sample: '| 列名 | 列名 |\n| --- | --- |\n| 内容 | 内容 |',
  },
]
const characterCount = computed(() => source.value.length)

/** 不主动回写历史 HTML；只有编辑、工具栏操作或图片插入才更新公告正文。 */
function change(value: string | number) {
  source.value = String(value)
  lastEmitted = source.value
  emit('update:modelValue', source.value)
}
watch(
  () => props.modelValue,
  (value) => {
    if (value !== lastEmitted)
      source.value = noticeToMarkdown(value || '')
  },
)

/** 在当前选区插入 Markdown，保留焦点和选区，避免工具栏点击把文字追加到错误位置。 */
async function insert(before: string, after = '', sample = '') {
  const input = editor.value?.$el as HTMLTextAreaElement | undefined
  const start = input?.selectionStart ?? source.value.length
  const end = input?.selectionEnd ?? start
  const selected = source.value.slice(start, end) || sample
  change(
    `${source.value.slice(0, start)}${before}${selected}${after}${source.value.slice(end)}`,
  )
  if (mode.value === 'preview')
    mode.value = 'edit'
  await nextTick()
  const current = editor.value?.$el as HTMLTextAreaElement | undefined
  current?.focus()
  current?.setSelectionRange(
    start + before.length,
    start + before.length + selected.length,
  )
}

function chooseImage() {
  ;(fileInput.value?.$el as HTMLInputElement | undefined)?.click()
}

/** 使用原有上传接口，正文只保存 Markdown 图片地址，不将图片转成大段 Base64。 */
async function upload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file || uploading.value)
    return
  if (!file.type.startsWith('image/')) {
    toast.error('请选择图片文件')
    input.value = ''
    return
  }
  uploading.value = true
  try {
    const data = new FormData()
    data.append('file', file)
    const result = await uploadFile(data)
    const url
      = result.url || result.data?.url || result.fileName || result.data?.fileUrl
    if (!url)
      throw new Error('上传未返回图片地址')
    const alt = file.name.replace(/[[\]\n\r]/g, '')
    await insert(`\n\n![${alt}](<${backendAssetUrl(url)}>)\n\n`, '', '')
    toast.success('图片已插入')
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    uploading.value = false
    input.value = ''
  }
}
</script>

<template>
  <div
    class="overflow-hidden rounded-md border bg-background"
    data-testid="markdown-editor"
  >
    <div
      class="flex flex-wrap items-center justify-between gap-2 border-b bg-muted/30 p-2"
    >
      <div class="flex flex-wrap items-center gap-0.5">
        <Button
          v-for="tool in tools"
          :key="tool.label"
          type="button"
          variant="ghost"
          size="icon"
          class="size-8"
          :aria-label="tool.label"
          :title="tool.label"
          @mousedown.prevent
          @click="insert(tool.before, tool.after, tool.sample)"
        >
          <component :is="tool.icon" class="size-4" />
        </Button>
        <Button
          type="button"
          variant="ghost"
          size="icon"
          class="size-8"
          aria-label="上传图片"
          title="上传图片"
          :disabled="uploading"
          @mousedown.prevent
          @click="chooseImage"
        >
          <ImagePlusIcon class="size-4" />
        </Button>
        <Input
          ref="fileInput"
          type="file"
          accept="image/*"
          class="hidden"
          @change="upload"
        />
      </div>
      <Tabs v-model="mode">
        <TabsList class="h-8">
          <TabsTrigger value="edit" class="text-xs">
            编辑
          </TabsTrigger>
          <TabsTrigger value="preview" class="text-xs">
            预览
          </TabsTrigger>
          <TabsTrigger value="split" class="text-xs">
            分屏
          </TabsTrigger>
        </TabsList>
      </Tabs>
    </div>
    <div class="grid" :class="mode === 'split' ? 'md:grid-cols-2' : ''">
      <Textarea
        v-if="mode !== 'preview'"
        v-bind="$attrs"
        ref="editor"
        :model-value="source"
        aria-label="公告 Markdown 正文"
        placeholder="使用 Markdown 编写公告，支持标题、列表、代码块、表格和图片…"
        class="min-h-[24rem] h-[48vh] resize-y rounded-none border-0 font-mono text-sm shadow-none [field-sizing:fixed] focus-visible:ring-0"
        :class="mode === 'split' ? 'border-b md:border-b-0 md:border-r' : ''"
        @update:model-value="change"
        @keydown.tab.prevent="insert('  ')"
      />
      <NoticeContent
        v-if="mode !== 'edit'"
        :content="source"
        empty-text="暂无预览内容"
        class="min-h-[24rem] h-[48vh] overflow-y-auto p-4"
        aria-label="Markdown 预览"
      />
    </div>
    <div
      class="flex items-center justify-between border-t px-3 py-2 text-xs text-muted-foreground"
    >
      <span>{{ uploading ? '图片上传中…' : 'Markdown' }}</span><span>{{ characterCount }} 字符</span>
    </div>
  </div>
</template>
