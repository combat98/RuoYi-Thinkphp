<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'

import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import {
  fetchRoleAuthUsers,
  mutateRoleAuthUsers,
} from '@/features/admin/roles/api'
import { messageOf } from '@/services/api/http.api'

import BackendDialogContent from './BackendDialogContent.vue'
import BackendPagination from './BackendPagination.vue'

type UserView = 'allocated' | 'unallocated'
const views: { value: UserView, label: string }[] = [
  { value: 'unallocated', label: '未授权用户' },
  { value: 'allocated', label: '已授权用户' },
]
const visible = ref(false)
const role = ref<Record<string, any>>({})
const view = ref<UserView>('unallocated')
const rows = ref<Record<string, any>[]>([])
const selected = ref<string[]>([])
const total = ref(0)
const page = ref(1)
const username = ref('')
const loading = ref(false)
const saving = ref(false)
const loadError = ref('')
let requestVersion = 0
let session = 0
const busy = computed(() => loading.value || saving.value)
const allSelected = computed<boolean | 'indeterminate'>(() => {
  if (!rows.value.length || !selected.value.length)
    return false
  return rows.value.every(user =>
    selected.value.includes(String(user.userId)),
  )
    ? true
    : 'indeterminate'
})

/** 授权状态由服务端两类列表确定，勾选仅表示批量操作对象；切换和翻页立即清空旧勾选。 */
async function load() {
  const current = ++requestVersion
  loading.value = true
  selected.value = []
  rows.value = []
  total.value = 0
  loadError.value = ''
  try {
    const result = await fetchRoleAuthUsers(view.value, {
      roleId: role.value.roleId,
      userName: username.value.trim(),
      pageNum: page.value,
      pageSize: 10,
    })
    if (current !== requestVersion)
      return
    if (!Array.isArray(result.rows))
      throw new Error('用户授权列表返回格式错误')
    rows.value = result.rows
    total.value = Number(result.total ?? rows.value.length)
    const lastPage = Math.max(1, Math.ceil(total.value / 10))
    if (page.value > lastPage) {
      page.value = lastPage
      await load()
    }
  }
  catch (error) {
    if (current === requestVersion) {
      loadError.value = messageOf(error)
      toast.error(loadError.value)
    }
  }
  finally {
    if (current === requestVersion)
      loading.value = false
  }
}

/** 每次打开优先展示未授权用户，便于直接分配；晚到的上一角色或上一页请求不能覆盖当前弹窗。 */
async function open(row: Record<string, any>) {
  ++session
  saving.value = false
  role.value = row
  view.value = 'unallocated'
  page.value = 1
  username.value = ''
  visible.value = true
  await load()
}
function changeView(value: unknown) {
  if (
    saving.value
    || (value !== 'allocated' && value !== 'unallocated')
    || value === view.value
  ) {
    return
  }
  view.value = value
  page.value = 1
  void load()
}
function search() {
  if (saving.value)
    return
  page.value = 1
  void load()
}
function toggleUser(id: unknown, value: unknown) {
  const key = String(id)
  selected.value
    = value === true
      ? [...new Set([...selected.value, key])]
      : selected.value.filter(item => item !== key)
}
function toggleAll(value: unknown) {
  selected.value
    = value === true ? rows.value.map(user => String(user.userId)) : []
}

/** 使用点击时的角色、页签及用户快照执行操作，选择和授权状态不会因请求期间切换而混淆。 */
async function save() {
  if (!selected.value.length || busy.value)
    return
  const currentSession = session
  const allocating = view.value === 'unallocated'
  const roleId = role.value.roleId
  const userIds = selected.value.join(',')
  saving.value = true
  try {
    await mutateRoleAuthUsers(allocating, roleId, userIds)
    toast.success(allocating ? '用户授权成功' : '已取消授权')
    if (currentSession === session && visible.value)
      await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    if (currentSession === session)
      saving.value = false
  }
}
watch(visible, (value) => {
  if (!value) {
    ++session
    ++requestVersion
    selected.value = []
    rows.value = []
    loading.value = false
    saving.value = false
  }
})
defineExpose({ open })
</script>

<template>
  <Dialog v-model:open="visible">
    <BackendDialogContent class="max-h-[90dvh] sm:max-w-4xl">
      <template #header>
        <DialogHeader>
          <DialogTitle>分配用户 · {{ role.roleName }}</DialogTitle>
          <DialogDescription>
            未授权与已授权用户分开展示；勾选后执行对应的分配或取消授权操作。
          </DialogDescription>
        </DialogHeader>
      </template>
      <Tabs :model-value="view" @update:model-value="changeView">
        <TabsList>
          <TabsTrigger
            v-for="item in views"
            :key="item.value"
            :value="item.value"
            :disabled="saving"
          >
            {{ item.label }}
          </TabsTrigger>
        </TabsList>
        <TabsContent
          v-for="item in views"
          :key="item.value"
          :value="item.value"
          class="space-y-4 pt-2"
        >
          <form
            class="flex flex-wrap items-center gap-2"
            @submit.prevent="search"
          >
            <Input
              v-model="username"
              aria-label="搜索用户名称"
              placeholder="搜索用户名称"
              class="w-48"
              :disabled="saving"
            />
            <Button type="submit" variant="outline" :disabled="busy">
              搜索
            </Button>
            <span class="ml-auto text-sm text-muted-foreground">已勾选 {{ selected.length }} 位用户</span>
            <Button
              type="button"
              :variant="view === 'allocated' ? 'destructive' : 'default'"
              :disabled="busy || !selected.length"
              @click="save"
            >
              {{ view === 'unallocated' ? '分配选中用户' : '取消选中授权' }}
            </Button>
          </form>
          <Table :aria-label="item.label" :aria-busy="loading">
            <TableHeader>
              <TableRow>
                <TableHead class="w-16">
                  <Checkbox
                    :model-value="allSelected"
                    aria-label="全选本页用户"
                    :disabled="busy || !rows.length"
                    @update:model-value="toggleAll"
                  />
                </TableHead>
                <TableHead>用户名称</TableHead><TableHead>昵称</TableHead><TableHead>手机号</TableHead><TableHead>授权状态</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow
                v-for="user in rows"
                :key="user.userId"
                :data-state="
                  selected.includes(String(user.userId))
                    ? 'selected'
                    : undefined
                "
                :class="
                  selected.includes(String(user.userId)) ? 'bg-primary/5' : ''
                "
              >
                <TableCell>
                  <Checkbox
                    :model-value="selected.includes(String(user.userId))"
                    :aria-label="`选择用户 ${user.userName}`"
                    :disabled="busy"
                    @update:model-value="
                      (value) => toggleUser(user.userId, value)
                    "
                  />
                </TableCell>
                <TableCell>{{ user.userName }}</TableCell><TableCell>{{ user.nickName || '—' }}</TableCell><TableCell>{{ user.phonenumber || '—' }}</TableCell>
                <TableCell>
                  <Badge
                    :variant="
                      item.value === 'allocated' ? 'secondary' : 'outline'
                    "
                  >
                    {{ item.value === 'allocated' ? '已授权' : '未授权' }}
                  </Badge>
                </TableCell>
              </TableRow>
              <TableRow v-if="!rows.length">
                <TableCell
                  :colspan="5"
                  class="h-28 text-center text-muted-foreground"
                >
                  {{
                    loading
                      ? '正在加载用户…'
                      : loadError
                        || (view === 'allocated'
                          ? '暂无符合条件的已授权用户'
                          : '暂无符合条件的未授权用户')
                  }}
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
          <BackendPagination
            v-model:page-num="page"
            :page-size="10"
            :total="total"
            :loading="busy"
            :show-sizes="false"
            :show-jumper="false"
            @change="load"
          />
        </TabsContent>
      </Tabs>
    </BackendDialogContent>
  </Dialog>
</template>
