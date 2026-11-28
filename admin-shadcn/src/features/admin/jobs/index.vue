<script setup lang="ts">
import { ref } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import BackendDialogContent from '@/features/admin/shared/BackendDialogContent.vue'
import ConfirmAction from '@/features/admin/shared/ConfirmAction.vue'
import RecordsPage from '@/features/admin/shared/RecordsPage.vue'
import { messageOf } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

import { runJob } from './api'

const auth = useAuthStore()
const confirm = ref<InstanceType<typeof ConfirmAction>>()
const logOpen = ref(false)
const jobId = ref<number>()

/** 立即执行一次定时任务。 */
async function run(row: Record<string, any>) {
  if (!(await confirm.value?.ask(`确认立即执行任务“${row.jobName}”？`)))
    return
  try {
    await runJob(row.jobId, row.jobGroup)
    toast.success('任务执行请求已提交')
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
</script>

<template>
  <RecordsPage page="jobs">
    <template #row-actions="{ row }">
      <Button
        v-if="auth.can('monitor:job:changeStatus')"
        variant="ghost"
        size="sm"
        @click="run(row)"
      >
        执行一次
      </Button>
      <Button
        variant="ghost"
        size="sm"
        @click="
          () => {
            jobId = row.jobId
            logOpen = true
          }
        "
      >
        任务日志
      </Button>
    </template>
  </RecordsPage>
  <Dialog v-model:open="logOpen">
    <BackendDialogContent class="max-h-[90dvh] sm:max-w-6xl">
      <template #header>
        <DialogHeader>
          <DialogTitle>任务执行日志</DialogTitle>
          <DialogDescription>当前任务的执行记录</DialogDescription>
        </DialogHeader>
      </template>
      <RecordsPage
        v-if="logOpen"
        page="job-logs"
        :show-date-range="true"
        :extra-query="{ jobId }"
      />
    </BackendDialogContent>
  </Dialog>
  <ConfirmAction ref="confirm" />
</template>
