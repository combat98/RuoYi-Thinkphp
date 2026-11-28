<script setup lang="ts">
import { ref } from 'vue'

import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import BackendMultiSelect from '@/features/admin/shared/BackendMultiSelect.vue'
import RecordsPage from '@/features/admin/shared/RecordsPage.vue'
import { useAuthStore } from '@/stores/auth'

import { USERS_PERMISSION_PREFIX, usersResource } from './config'
import { prepareUserEdit } from './prepare-edit'
import UserImportDialog from './UserImportDialog.vue'
import UserRoleDialog from './UserRoleDialog.vue'

const auth = useAuthStore()
const records = ref<{ load: () => Promise<void> }>()
const roleDialog = ref<InstanceType<typeof UserRoleDialog>>()
const importOpen = ref(false)
const roleOptions = ref<Record<string, any>[]>([])
const postOptions = ref<Record<string, any>[]>([])

/** 打开用户表单前加载部门与角色岗位选项。 */
async function onPrepareEdit(ctx: {
  editing: boolean
  row?: Record<string, any>
  response?: Record<string, any>
}) {
  const prepared = await prepareUserEdit(ctx)
  roleOptions.value = prepared.roleOptions
  postOptions.value = prepared.postOptions
  return {
    parentOptions: prepared.parentOptions,
    formPatch: prepared.formPatch,
  }
}
</script>

<template>
  <RecordsPage
    ref="records"
    page="users"
    :resource="usersResource"
    :permission-prefix="USERS_PERMISSION_PREFIX"
    parent-key="deptId"
    parent-label="所属部门"
    :show-detail="false"
    show-status-toggle
    :hide-when-editing="['password', 'userName']"
    :require-on-create="['password']"
    :strip-on-edit="['password']"
    :protected-ids="['1']"
    :prepare-edit="onPrepareEdit"
  >
    <template #toolbar-extra>
      <Button
        v-if="auth.can('system:user:import')"
        variant="outline"
        @click="
          () => {
            importOpen = true
          }
        "
      >
        导入用户
      </Button>
    </template>
    <template #row-actions="{ row }">
      <Button
        v-if="auth.can('system:user:edit') || auth.can('system:user:resetPwd')"
        variant="ghost"
        size="sm"
        @click="roleDialog?.open(row)"
      >
        角色 / 密码
      </Button>
    </template>
    <template #form-extra="{ form }">
      <div class="grid min-w-0 gap-2">
        <Label
          for="form-roleIds"
          class="text-sm font-medium"
        >角色</Label>
        <BackendMultiSelect
          id="form-roleIds"
          v-model="form.roleIds"
          aria-label="角色"
          placeholder="请选择角色"
          :options="
            roleOptions.map((role) => ({
              value: role.roleId,
              label: role.roleName,
            }))
          "
        />
      </div>
      <div class="grid min-w-0 gap-2">
        <Label
          for="form-postIds"
          class="text-sm font-medium"
        >岗位</Label>
        <BackendMultiSelect
          id="form-postIds"
          v-model="form.postIds"
          aria-label="岗位"
          placeholder="请选择岗位"
          :options="
            postOptions.map((post) => ({
              value: post.postId,
              label: post.postName,
            }))
          "
        />
      </div>
    </template>
  </RecordsPage>
  <UserImportDialog
    v-model:open="importOpen"
    @imported="records?.load()"
  />
  <UserRoleDialog ref="roleDialog" />
</template>
