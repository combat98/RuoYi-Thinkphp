<script setup lang="ts">
import { ref } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { messageOf } from '@/services/api/http.api'

import BackendDialogContent from '../shared/BackendDialogContent.vue'
import { downloadUserImportTemplate, importUsers } from './api'

const emit = defineEmits<{ imported: [] }>()
const open = defineModel<boolean>('open', { default: false })
const importFile = ref<File>()
const updateSupport = ref(false)
const importResult = ref('')
const saving = ref(false)

/** 下载用户导入模板。 */
async function downloadTemplate() {
  try {
    await downloadUserImportTemplate()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}

function chooseImportFile(event: Event) {
  importFile.value = (event.target as HTMLInputElement).files?.[0]
}

/** 上传 Excel 并导入用户。 */
async function uploadImport() {
  if (!importFile.value || saving.value)
    return
  saving.value = true
  try {
    const data = new FormData()
    data.append('file', importFile.value)
    data.append('updateSupport', String(updateSupport.value))
    const result = await importUsers(data)
    importResult.value = result.msg || '导入完成'
    toast.success('导入完成')
    emit('imported')
  }
  catch (error) {
    importResult.value = messageOf(error)
    toast.error(importResult.value)
  }
  finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog v-model:open="open">
    <BackendDialogContent>
      <template #header>
        <DialogHeader>
          <DialogTitle>导入用户</DialogTitle>
          <DialogDescription>
            选择后台模板填写的 Excel 文件
          </DialogDescription>
        </DialogHeader>
      </template>
      <Button
        variant="outline"
        @click="downloadTemplate"
      >
        下载模板
      </Button>
      <Input
        type="file"
        accept=".xls,.xlsx"
        @change="chooseImportFile"
      />
      <label class="flex items-center gap-2">
        <Checkbox v-model="updateSupport" />
        允许更新已有用户
      </label>
      <p
        v-if="importResult"
        class="whitespace-pre-wrap text-sm"
      >
        {{ importResult.replace(/<[^>]+>/g, '\n') }}
      </p>
      <Button
        :disabled="saving || !importFile"
        @click="uploadImport"
      >
        开始导入
      </Button>
    </BackendDialogContent>
  </Dialog>
</template>
