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
import { Label } from '@/components/ui/label'
import {
  fetchUserAuthRoles,
  resetUserPassword,
  saveUserAuthRoles,
} from '@/features/admin/users/api'
import { messageOf } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

import BackendDialogContent from '../shared/BackendDialogContent.vue'

const auth = useAuthStore()
const visible = ref(false)
const user = ref<Record<string, any>>({})
const roles = ref<Record<string, any>[]>([])
const selected = ref<number[]>([])
const password = ref('')
const saving = ref(false)
/** 角色授权与重置密码分别鉴权，只有密码权限时无需请求角色接口。 */
async function open(row: Record<string, any>) {
  try {
    const result = auth.can('system:user:edit')
      ? await fetchUserAuthRoles(row.userId)
      : { roles: [] }
    user.value = row
    roles.value = result.roles || []
    selected.value = roles.value
      .filter(role => [true, 1, 'true', '1'].includes(role.flag))
      .map(role => Number(role.roleId))
    password.value = ''
    visible.value = true
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function save() {
  saving.value = true
  try {
    await saveUserAuthRoles(user.value.userId, selected.value.join(','))
    toast.success('角色授权已保存')
    visible.value = false
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
async function resetPassword() {
  if (password.value.length < 6) {
    toast.error('密码至少 6 位')
    return
  }
  saving.value = true
  try {
    await resetUserPassword(user.value.userId, password.value)
    toast.success('密码已重置')
    password.value = ''
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
defineExpose({ open })
</script>

<template>
  <Dialog v-model:open="visible">
    <BackendDialogContent>
      <template #header>
        <DialogHeader>
          <DialogTitle>用户授权 · {{ user.userName }}</DialogTitle><DialogDescription> 调整角色或重置账号密码 </DialogDescription>
        </DialogHeader>
      </template>
      <div v-if="auth.can('system:user:edit')" class="grid gap-3">
        <Label>角色</Label><label
          v-for="role in roles"
          :key="role.roleId"
          class="flex items-center gap-2"
        ><Checkbox
          :model-value="selected.includes(Number(role.roleId))"
          @update:model-value="
            (value) =>
              (selected = value
                ? [...selected, Number(role.roleId)]
                : selected.filter((id) => id !== Number(role.roleId)))
          "
        />{{ role.roleName }}</label><Button :disabled="saving" @click="save">
          保存角色
        </Button>
      </div>
      <div
        v-if="auth.can('system:user:resetPwd')"
        class="grid gap-3 border-t pt-4"
      >
        <Label for="reset-password">新密码</Label><Input
          id="reset-password"
          v-model="password"
          type="password"
          autocomplete="new-password"
        /><Button
          variant="outline"
          :disabled="saving || !password"
          @click="resetPassword"
        >
          重置密码
        </Button>
      </div>
    </BackendDialogContent>
  </Dialog>
</template>
