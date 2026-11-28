<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import {
  backendAssetUrl,
  safeNoticeHtml,
} from '@/features/admin/config/content'
import { uploadFile } from '@/features/admin/shared/api'
import { messageOf } from '@/services/api/http.api'

const props = defineProps<{ modelValue?: string }>()
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()
const editor = ref<HTMLElement>()
const fileRef = ref<HTMLInputElement>()
const uploading = ref(false)
function paste(event: ClipboardEvent) {
  event.preventDefault()
  const html = event.clipboardData?.getData('text/html')
  if (html)
    format('insertHTML', safeNoticeHtml(html))
  else format('insertText', event.clipboardData?.getData('text/plain') || '')
}
function sync() {
  emit('update:modelValue', editor.value?.innerHTML || '')
}
/** 使用浏览器编辑区域保留历史 HTML，不将旧正文转换成另一种编辑器节点结构。 */
function format(command: string, value?: string) {
  editor.value?.focus()
  document.execCommand(command, false, value)
  sync()
}
async function upload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file)
    return
  if (!file.type.startsWith('image/')) {
    toast.error('请选择图片文件')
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
    format('insertImage', backendAssetUrl(url))
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    uploading.value = false
    input.value = ''
  }
}
onMounted(() => {
  if (editor.value)
    editor.value.innerHTML = safeNoticeHtml(props.modelValue || '')
})
watch(
  () => props.modelValue,
  (value) => {
    if (editor.value && editor.value.innerHTML !== (value || ''))
      editor.value.innerHTML = safeNoticeHtml(value || '')
  },
)
</script>

<template>
  <div class="overflow-hidden rounded-md border">
    <div class="flex flex-wrap gap-1 border-b bg-muted/30 p-2">
      <Button
        type="button"
        size="sm"
        variant="ghost"
        @mousedown.prevent
        @click="
          () => {
            format('bold')
          }
        "
      >
        加粗
      </Button><Button
        type="button"
        size="sm"
        variant="ghost"
        @mousedown.prevent
        @click="
          () => {
            format('italic')
          }
        "
      >
        斜体
      </Button><Button
        type="button"
        size="sm"
        variant="ghost"
        @mousedown.prevent
        @click="
          () => {
            format('underline')
          }
        "
      >
        下划线
      </Button><Button
        type="button"
        size="sm"
        variant="ghost"
        :disabled="uploading"
        @mousedown.prevent
        @click="
          () => {
            fileRef?.click()
          }
        "
      >
        {{ uploading ? '上传中…' : '插入图片' }}
      </Button><input
        ref="fileRef"
        type="file"
        accept="image/*"
        class="hidden"
        @change="upload"
      >
    </div>
    <div
      ref="editor"
      contenteditable="true"
      role="textbox"
      aria-label="公告正文"
      aria-multiline="true"
      class="min-h-60 p-3 text-sm leading-7 outline-none [&_img]:max-w-full [&_a]:text-primary [&_p]:my-2"
      @input="sync"
      @paste="paste"
    />
  </div>
</template>
