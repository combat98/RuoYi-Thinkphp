<script setup lang="ts">
import { ref, watch } from 'vue'

import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'

const open = ref(false)
const title = ref('确认操作')
const description = ref('')
let resolve: ((value: boolean) => void) | undefined
/** 同一时间只处理一次确认，关闭、Escape 和取消都按未授权操作返回。 */
function ask(
  message: string,
  detail = '此操作提交到后台后生效，请确认操作对象。',
) {
  if (open.value)
    return Promise.resolve(false)
  title.value = message
  description.value = detail
  open.value = true
  return new Promise<boolean>((done) => {
    resolve = done
  })
}
function settle(value: boolean) {
  resolve?.(value)
  resolve = undefined
  open.value = false
}
watch(open, (value) => {
  if (!value)
    settle(false)
})
defineExpose({ ask })
</script>

<template>
  <AlertDialog v-model:open="open">
    <AlertDialogContent>
      <AlertDialogHeader>
        <AlertDialogTitle>{{ title }}</AlertDialogTitle><AlertDialogDescription>
          {{ description }}
        </AlertDialogDescription>
      </AlertDialogHeader><AlertDialogFooter>
        <AlertDialogCancel>取消</AlertDialogCancel><Button
          variant="destructive"
          @click="
            () => {
              settle(true)
            }
          "
        >
          确定
        </Button>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>
