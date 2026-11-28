<script setup lang="ts">
import { ref } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import ConfirmAction from '@/features/admin/shared/ConfirmAction.vue'
import RecordsPage from '@/features/admin/shared/RecordsPage.vue'
import { messageOf } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

import { clearLoginLogs, unlockLoginUser } from './api'
import {
  LOGIN_LOGS_PERMISSION_PREFIX,
  loginLogsResource,
} from './config'

const auth = useAuthStore()
const confirm = ref<InstanceType<typeof ConfirmAction>>()
const records = ref<{ load: () => Promise<void> }>()

/** 清空登录日志后刷新列表。 */
async function clearLogs() {
  if (
    !(await confirm.value?.ask(
      '确认清空全部登录日志？',
      '此操作会删除所有登录记录，删除后无法恢复。',
    ))
  ) {
    return
  }
  try {
    await clearLoginLogs()
    toast.success('清空成功')
    await records.value?.load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}

/** 解锁选中账号。 */
async function unlock(row: Record<string, any>) {
  if (!(await confirm.value?.ask(`确认解除用户“${row.userName}”的登录锁定？`)))
    return
  try {
    await unlockLoginUser(row.userName)
    toast.success('登录锁定已解除')
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
</script>

<template>
  <RecordsPage
    ref="records"
    page="login-logs"
    :resource="loginLogsResource"
    :permission-prefix="LOGIN_LOGS_PERMISSION_PREFIX"
    show-date-range
    :show-clear-logs="false"
  >
    <template #toolbar-extra>
      <Button
        v-if="auth.can('monitor:logininfor:remove')"
        variant="destructive"
        @click="clearLogs"
      >
        清空日志
      </Button>
    </template>
    <template #row-actions="{ row }">
      <Button
        v-if="auth.can('monitor:logininfor:unlock')"
        variant="ghost"
        size="sm"
        @click="unlock(row)"
      >
        解锁
      </Button>
    </template>
  </RecordsPage>
  <ConfirmAction ref="confirm" />
</template>
