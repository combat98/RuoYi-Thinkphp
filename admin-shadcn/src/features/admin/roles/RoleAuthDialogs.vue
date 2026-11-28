<script setup lang="ts">
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { withMenuAncestors } from '@/features/admin/config/content'
import { listRecords } from '@/features/admin/shared/api'
import BackendDialogContent from '@/features/admin/shared/BackendDialogContent.vue'
import BackendSelect from '@/features/admin/shared/BackendSelect.vue'
import PermissionTree from '@/features/admin/shared/PermissionTree.vue'
import { messageOf } from '@/services/api/http.api'
import { cn } from '@/lib/utils'

import {
  fetchRoleDeptTree,
  fetchRoleMenuTree,
  saveRoleDataScope,
  saveRoleMenus,
} from './api'

const emit = defineEmits<{ saved: [] }>()

interface ModuleOption {
  moduleId: number | string
  moduleName: string
  icon?: string
}

const permissionOpen = ref(false)
const scopeOpen = ref(false)
const permissionRole = ref<Record<string, any>>()
const permissionNodesAll = ref<Record<string, any>[]>([])
const checkedMenus = ref<number[]>([])
const departmentNodes = ref<Record<string, any>[]>([])
const checkedDepartments = ref<number[]>([])
const scopeValue = ref('1')
const saving = ref(false)
const moduleOptions = ref<ModuleOption[]>([])
const activeModuleTab = ref('')

/** 按模块过滤授权树；公共菜单（moduleId=0）随当前模块一起展示 */
function filterMenuTreeByModule(nodes: Record<string, any>[] = [], moduleId: number): Record<string, any>[] {
  return nodes
    .map((node) => {
      const children = filterMenuTreeByModule(node.children || [], moduleId)
      const mid = Number(node.moduleId || 0)
      if (mid === 0 || mid === moduleId || children.length) {
        const next = { ...node }
        if (children.length)
          next.children = children
        else
          delete next.children
        return next
      }
      return null
    })
    .filter(Boolean) as Record<string, any>[]
}

const permissionNodes = computed(() => {
  const moduleId = Number(activeModuleTab.value || 0)
  if (!moduleId)
    return permissionNodesAll.value
  return filterMenuTreeByModule(permissionNodesAll.value, moduleId)
})

async function loadModuleOptions() {
  try {
    const response = await listRecords('/system/module', {
      pageNum: 1,
      pageSize: 100,
      status: '0',
    })
    moduleOptions.value = (response as { rows?: ModuleOption[] }).rows || []
    if (!activeModuleTab.value && moduleOptions.value.length)
      activeModuleTab.value = String(moduleOptions.value[0].moduleId)
  }
  catch {
    moduleOptions.value = []
  }
}

/** 打开菜单权限或数据范围对话框。 */
async function open(row: Record<string, any>, scope = false) {
  try {
    permissionRole.value = row
    if (scope) {
      const response = await fetchRoleDeptTree(row.roleId)
      departmentNodes.value = response.depts || response.data || []
      checkedDepartments.value = response.checkedKeys || []
      scopeValue.value = String(row.dataScope || '1')
      scopeOpen.value = true
      return
    }
    await loadModuleOptions()
    const response = await fetchRoleMenuTree(row.roleId)
    permissionNodesAll.value = response.menus || []
    checkedMenus.value = response.checkedKeys || []
    permissionOpen.value = true
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}

async function save(scope = false) {
  if (saving.value || !permissionRole.value)
    return
  saving.value = true
  try {
    const role = permissionRole.value
    await (scope
      ? saveRoleDataScope({
          ...role,
          dataScope: scopeValue.value,
          deptIds: checkedDepartments.value,
          deptCheckStrictly: true,
        })
      : saveRoleMenus({
          ...role,
          // 祖先补齐基于完整树，避免模块过滤后丢父级目录
          menuIds: withMenuAncestors(
            permissionNodesAll.value,
            checkedMenus.value,
          ),
          menuCheckStrictly: true,
        }))
    toast.success('授权已保存')
    permissionOpen.value = false
    scopeOpen.value = false
    emit('saved')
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
  <Dialog v-model:open="permissionOpen">
    <BackendDialogContent class="max-h-[85dvh]">
      <template #header>
        <DialogHeader>
          <DialogTitle>菜单权限 · {{ permissionRole?.roleName }}</DialogTitle>
          <DialogDescription>
            按模块切换勾选该角色可访问的菜单和按钮
          </DialogDescription>
        </DialogHeader>
      </template>
      <div class="mb-3 flex flex-wrap items-center gap-1">
        <button
          v-for="item in moduleOptions"
          :key="item.moduleId"
          type="button"
          class="inline-flex h-8 items-center px-2.5 text-sm transition-colors"
          :class="cn(
            'bg-transparent text-muted-foreground hover:text-primary',
            String(item.moduleId) === activeModuleTab && 'font-semibold text-primary',
          )"
          @click="activeModuleTab = String(item.moduleId)"
        >
          {{ item.moduleName }}
        </button>
      </div>
      <PermissionTree
        v-model="checkedMenus"
        :default-expanded="false"
        :nodes="permissionNodes"
      />
      <Button :disabled="saving" @click="save()">
        保存权限
      </Button>
    </BackendDialogContent>
  </Dialog>
  <Dialog v-model:open="scopeOpen">
    <BackendDialogContent class="max-h-[85dvh]">
      <template #header>
        <DialogHeader>
          <DialogTitle>数据权限</DialogTitle>
          <DialogDescription>
            控制角色可访问的部门数据范围
          </DialogDescription>
        </DialogHeader>
      </template>
      <BackendSelect
        v-model="scopeValue"
        :options="
          ['全部数据', '自定义部门', '本部门', '本部门及下级', '仅本人'].map(
            (label, index) => ({ value: String(index + 1), label }),
          )
        "
      />
      <PermissionTree
        v-if="scopeValue === '2'"
        v-model="checkedDepartments"
        :nodes="departmentNodes"
      />
      <Button :disabled="saving" @click="save(true)">
        保存范围
      </Button>
    </BackendDialogContent>
  </Dialog>
</template>
