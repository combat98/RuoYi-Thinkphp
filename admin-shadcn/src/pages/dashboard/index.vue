<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import { BasicPage } from '@/components/global-layout'
import { Button } from '@/components/ui/button'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { request } from '@/services/api/http.api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const available = computed(() =>
  auth.entries.filter(
    item =>
      !item.hidden && !['Layout', 'ParentView', ''].includes(item.component),
  ),
)
const shortcuts = computed(() => available.value.slice(0, 12))
const notices = ref<Record<string, any>[]>([])
const error = ref('')
onMounted(async () => {
  try {
    const result = await request('/system/notice/listTop')
    notices.value = result.data || []
  }
  catch {
    error.value = '通知加载失败，可通过顶部通知重试'
  }
})
</script>

<template>
  <BasicPage title="工作台" description="后台账号、授权菜单与系统通知概览。">
    <Card class="mb-4">
      <CardHeader>
        <CardTitle>
          你好，{{ auth.user.nickName || auth.user.userName }}
        </CardTitle><CardDescription>
          欢迎使用管理后台，当前功能由后台角色权限决定。
        </CardDescription>
      </CardHeader><CardContent class="flex flex-wrap gap-4 text-sm">
        <span>账号：{{ auth.user.userName }}</span><span>角色：{{ auth.roles.join('、') }}</span><span>可用页面：{{ available.length }}</span><Button
          variant="outline"
          size="sm"
          @click="
            () => {
              router.push('/profile')
            }
          "
        >
          个人中心
        </Button>
      </CardContent>
    </Card>
    <div class="grid gap-4 lg:grid-cols-2">
      <Card>
        <CardHeader><CardTitle>快捷入口</CardTitle></CardHeader><CardContent class="grid gap-3 sm:grid-cols-2">
          <Button
            v-for="entry in shortcuts"
            :key="entry.path"
            variant="outline"
            class="justify-start"
            @click="
              () => {
                ;/^https?:/.test(entry.path) ? null : router.push(entry.path)
              }
            "
          >
            {{ entry.title }}
          </Button>
          <p v-if="!shortcuts.length" class="text-sm text-muted-foreground">
            当前账号暂无业务菜单
          </p>
        </CardContent>
      </Card><Card>
        <CardHeader>
          <CardTitle>通知公告</CardTitle><CardDescription>
            点击顶部铃铛可阅读详情并标记已读
          </CardDescription>
        </CardHeader><CardContent class="space-y-4">
          <div
            v-for="notice in notices"
            :key="notice.noticeId"
            class="border-b pb-3 last:border-0"
          >
            <p class="text-sm font-medium">
              {{ notice.noticeTitle }}
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
              {{ notice.createTime }}
            </p>
          </div>
          <p v-if="!notices.length" class="text-sm text-muted-foreground">
            {{ error || '暂无通知公告' }}
          </p>
        </CardContent>
      </Card>
    </div>
  </BasicPage>
</template>
