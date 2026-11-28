<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'

import { BasicPage } from '@/components/global-layout'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { backendAssetUrl } from '@/features/admin/config/content'
import BackendSelect from '@/features/admin/shared/BackendSelect.vue'
import { messageOf, request } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const form = ref<Record<string, any>>({})
const profile = ref<Record<string, any>>({})
const saving = ref(false)
const passwords = ref({ oldPassword: '', newPassword: '', confirmation: '' })
const avatar = ref<HTMLInputElement>()
async function load() {
  try {
    const response = await request('/system/user/profile')
    form.value = { ...response.data }
    profile.value = response
  }
  catch (error) {
    toast.error(messageOf(error))
  }
}
async function save() {
  saving.value = true
  try {
    await request('/system/user/profile', 'PUT', {
      nickName: form.value.nickName,
      phonenumber: form.value.phonenumber,
      email: form.value.email,
      sex: form.value.sex,
    })
    auth.user = { ...auth.user, ...form.value }
    toast.success('资料已保存')
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
async function savePassword() {
  if (
    passwords.value.newPassword.length < 6
    || passwords.value.newPassword !== passwords.value.confirmation
  ) {
    toast.error('新密码至少 6 位，且两次输入须一致')
    return
  }
  saving.value = true
  try {
    await request('/system/user/profile/updatePwd', 'PUT', undefined, {
      oldPassword: passwords.value.oldPassword,
      newPassword: passwords.value.newPassword,
    })
    toast.success('密码修改成功')
    passwords.value = { oldPassword: '', newPassword: '', confirmation: '' }
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
async function uploadAvatar(event: Event) {
  const file = (event.target as HTMLInputElement).files?.[0]
  if (!file)
    return
  if (!file.type.startsWith('image/')) {
    toast.error('请选择图片')
    return
  }
  saving.value = true
  try {
    const data = new FormData()
    data.append('avatarfile', file)
    const result = await request('/system/user/profile/avatar', 'POST', data)
    auth.user.avatar = result.imgUrl || result.data?.imgUrl
    toast.success('头像已更新')
    await load()
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    saving.value = false
  }
}
onMounted(load)
</script>

<template>
  <BasicPage title="个人中心" description="查看个人资料、修改密码与头像。">
    <div class="grid gap-4 lg:grid-cols-[320px_1fr]">
      <Card>
        <CardHeader><CardTitle>个人信息</CardTitle></CardHeader><CardContent class="space-y-4">
          <div class="flex flex-col items-center gap-3">
            <Avatar class="size-24">
              <AvatarImage :src="backendAssetUrl(auth.user.avatar)" />
              <AvatarFallback>
                {{
                  auth.user.nickName?.slice(0, 1) || '用户'
                }}
              </AvatarFallback>
            </Avatar>
            <Button
              variant="outline"
              :disabled="saving"
              @click="avatar?.click()"
            >
              修改头像
            </Button>
            <input
              ref="avatar"
              type="file"
              accept="image/*"
              class="hidden"
              @change="uploadAvatar"
            >
          </div>
          <dl class="space-y-3 text-sm">
            <div class="flex justify-between border-b pb-2">
              <dt class="text-muted-foreground">
                用户名称
              </dt>
              <dd>{{ form.userName }}</dd>
            </div>
            <div class="flex justify-between border-b pb-2">
              <dt class="text-muted-foreground">
                所属部门
              </dt>
              <dd>{{ form.dept?.deptName || '—' }}</dd>
            </div>
            <div class="flex justify-between border-b pb-2">
              <dt class="text-muted-foreground">
                角色
              </dt>
              <dd>{{ profile.roleGroup || '—' }}</dd>
            </div>
            <div class="flex justify-between border-b pb-2">
              <dt class="text-muted-foreground">
                岗位
              </dt>
              <dd>{{ profile.postGroup || '—' }}</dd>
            </div>
            <div class="flex justify-between">
              <dt class="text-muted-foreground">
                创建时间
              </dt>
              <dd>{{ form.createTime }}</dd>
            </div>
          </dl>
        </CardContent>
      </Card><Card>
        <CardHeader><CardTitle>账户资料</CardTitle></CardHeader><CardContent>
          <Tabs default-value="info">
            <TabsList>
              <TabsTrigger value="info">
                基本资料
              </TabsTrigger><TabsTrigger value="password">
                修改密码
              </TabsTrigger>
            </TabsList><TabsContent value="info">
              <form class="mt-4 grid gap-4" @submit.prevent="save">
                <div class="grid gap-2">
                  <Label>昵称</Label><Input v-model="form.nickName" required />
                </div>
                <div class="grid gap-2">
                  <Label>手机号码</Label><Input v-model="form.phonenumber" />
                </div>
                <div class="grid gap-2">
                  <Label>邮箱</Label><Input v-model="form.email" type="email" />
                </div>
                <div class="grid gap-2">
                  <Label>性别</Label><BackendSelect
                    v-model="form.sex"
                    :options="[
                      { value: '0', label: '男' },
                      { value: '1', label: '女' },
                      { value: '2', label: '未知' },
                    ]"
                  />
                </div>
                <Button :disabled="saving">
                  保存资料
                </Button>
              </form>
            </TabsContent><TabsContent value="password">
              <form class="mt-4 grid gap-4" @submit.prevent="savePassword">
                <div class="grid gap-2">
                  <Label>当前密码</Label><Input
                    v-model="passwords.oldPassword"
                    type="password"
                    autocomplete="current-password"
                    required
                  />
                </div>
                <div class="grid gap-2">
                  <Label>新密码</Label><Input
                    v-model="passwords.newPassword"
                    type="password"
                    autocomplete="new-password"
                    minlength="6"
                    required
                  />
                </div>
                <div class="grid gap-2">
                  <Label>确认新密码</Label><Input
                    v-model="passwords.confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                  />
                </div>
                <Button :disabled="saving">
                  修改密码
                </Button>
              </form>
            </TabsContent>
          </Tabs>
        </CardContent>
      </Card>
    </div>
  </BasicPage>
</template>
