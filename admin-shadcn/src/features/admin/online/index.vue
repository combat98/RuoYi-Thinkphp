<script setup lang="ts">
import { ref } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import ConfirmAction from '@/features/admin/shared/ConfirmAction.vue'
import RecordsPage from '@/features/admin/shared/RecordsPage.vue'
import { messageOf } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

import { forceLogout } from './api'

const auth = useAuthStore()
const confirm = ref<InstanceType<typeof ConfirmAction>>()
const records = ref<{ load: () => Promise<void> }>()

/** 强退选中会话后刷新列表。 */
async function logout(row: Record<string, any>) {
  if (!(await confirm.value?.ask(`确认强退用户“${row.userName}”的这个会话？`)))
    return
  try {
    await forceLogout(row.tokenId)
    toast.success('会话已移除')
    await records.value?.load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
</script>

<template>
  <RecordsPage
    ref="records"
    page="online"
    :show-export="false"
  >
    <template #row-actions="{ row }">
      <Button
        v-if="auth.can('monitor:online:forceLogout')"
        variant="destructive"
        size="sm"
        @click="logout(row)"
      >
        强退
      </Button>
    </template>
  </RecordsPage>
  <ConfirmAction ref="confirm" />
</template>
