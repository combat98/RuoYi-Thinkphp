<script setup lang="ts">
import { ref } from 'vue'

import { Button } from '@/components/ui/button'
import RecordsPage from '@/features/admin/shared/RecordsPage.vue'
import RoleUsersDialog from '@/features/admin/shared/RoleUsersDialog.vue'
import { useAuthStore } from '@/stores/auth'

import RoleAuthDialogs from './RoleAuthDialogs.vue'

const auth = useAuthStore()
const records = ref<{ load: () => Promise<void> }>()
const authDialogs = ref<InstanceType<typeof RoleAuthDialogs>>()
const usersDialog = ref<InstanceType<typeof RoleUsersDialog>>()
</script>

<template>
  <RecordsPage
    ref="records"
    page="roles"
    :show-detail="false"
    show-status-toggle
    :protected-ids="['1']"
  >
    <template #row-actions="{ row }">
      <Button
        v-if="auth.can('system:role:edit')"
        variant="ghost"
        size="sm"
        @click="authDialogs?.open(row)"
      >
        菜单权限
      </Button>
      <Button
        v-if="auth.can('system:role:edit')"
        variant="ghost"
        size="sm"
        @click="authDialogs?.open(row, true)"
      >
        数据权限
      </Button>
      <Button
        v-if="auth.can('system:role:edit')"
        variant="ghost"
        size="sm"
        @click="usersDialog?.open(row)"
      >
        分配用户
      </Button>
    </template>
  </RecordsPage>
  <RoleAuthDialogs
    ref="authDialogs"
    @saved="records?.load()"
  />
  <RoleUsersDialog ref="usersDialog" />
</template>
