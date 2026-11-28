<script setup lang="ts">
import { BellIcon } from '@lucide/vue'
import { onMounted, onUnmounted, ref } from 'vue'
import { toast } from 'vue-sonner'

import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import {
  fetchNoticeDetail,
  fetchNoticeInbox,
  markNoticeRead,
  markNoticesReadAll,
} from '@/features/admin/notices/api'
import { messageOf } from '@/services/api/http.api'

import BackendDialogContent from './BackendDialogContent.vue'
import NoticeContent from './NoticeContent.vue'

const visible = ref(false)
const notices = ref<Record<string, any>[]>([])
const unread = ref(0)
const loading = ref(false)
const writing = ref(false)
const detail = ref<Record<string, any>>()
let timer: ReturnType<typeof setInterval> | undefined
async function load() {
  if (loading.value || writing.value)
    return
  loading.value = true
  try {
    const result = await fetchNoticeInbox()
    notices.value = Array.isArray(result.data)
      ? result.data.map(item => ({
          ...item,
          isRead: item.isRead === true || String(item.isRead) === '1',
        }))
      : []
    unread.value = Number(
      result.unreadCount ?? notices.value.filter(item => !item.isRead).length,
    )
  }
  catch (error) {
    if (visible.value)
      toast.error(messageOf(error))
  }
  finally {
    loading.value = false
  }
}
/** 已读标记只在服务端确认后生效，详情失败时不清除未读状态。 */
async function read(item: Record<string, any>) {
  if (writing.value || loading.value)
    return
  writing.value = true
  try {
    const result = await fetchNoticeDetail(item.noticeId)
    detail.value = result.data
    visible.value = false
    if (!item.isRead) {
      await markNoticeRead(item.noticeId)
      item.isRead = true
      unread.value = Math.max(0, unread.value - 1)
    }
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    writing.value = false
  }
}
async function markLoaded() {
  const pending = notices.value.filter(item => !item.isRead)
  if (!pending.length || writing.value)
    return
  writing.value = true
  try {
    await markNoticesReadAll(pending.map(item => item.noticeId))
    pending.forEach((item) => {
      item.isRead = true
    })
    unread.value = Math.max(0, unread.value - pending.length)
  }
  catch (error) {
    toast.error(messageOf(error))
  }
  finally {
    writing.value = false
  }
}
onMounted(() => {
  void load()
  timer = setInterval(() => {
    if (!document.hidden)
      void load()
  }, 60000)
})
onUnmounted(() => {
  if (timer)
    clearInterval(timer)
})
</script>

<template>
  <Popover
    v-model:open="visible"
    @update:open="
      (value) => {
        if (value) load()
      }
    "
  >
    <PopoverTrigger as-child>
      <Button
        variant="ghost"
        size="icon"
        class="relative"
        aria-label="通知公告"
      >
        <BellIcon class="size-4" /><span
          v-if="unread"
          class="absolute -right-1 -top-1 rounded-full bg-destructive px-1 text-[10px] text-destructive-foreground"
        >{{ unread > 99 ? '99+' : unread }}</span>
      </Button>
    </PopoverTrigger><PopoverContent align="end" class="w-80">
      <div class="mb-2 flex items-center justify-between border-b pb-3">
        <strong class="text-sm">通知公告</strong><Button
          variant="ghost"
          size="sm"
          :disabled="writing || loading"
          @click="markLoaded"
        >
          本页已读
        </Button>
      </div>
      <p v-if="loading" class="py-6 text-center text-sm text-muted-foreground">
        正在加载…
      </p>
      <div v-else class="max-h-96 space-y-1 overflow-auto">
        <Button
          v-for="item in notices"
          :key="item.noticeId"
          variant="ghost"
          class="h-auto w-full items-start justify-start gap-2 whitespace-normal py-3 text-left"
          :disabled="writing"
          @click="
            () => {
              read(item)
            }
          "
        >
          <Badge variant="secondary">
            {{ String(item.noticeType) === '1' ? '通知' : '公告' }}
          </Badge><span class="min-w-0 flex-1"><span
            class="block"
            :class="item.isRead ? 'text-muted-foreground' : ''"
          >{{ item.noticeTitle }}</span><span class="mt-1 block text-xs text-muted-foreground">{{
            item.createTime
          }}</span></span><span
            v-if="!item.isRead"
            class="mt-2 size-1.5 rounded-full bg-destructive"
          />
        </Button>
        <p
          v-if="!notices.length"
          class="py-8 text-center text-sm text-muted-foreground"
        >
          暂无通知公告
        </p>
      </div>
    </PopoverContent>
  </Popover><Dialog
    :open="!!detail"
    @update:open="
      (value) => {
        if (!value) detail = undefined
      }
    "
  >
    <BackendDialogContent class="max-h-[90dvh] sm:max-w-3xl" :body-tabindex="0">
      <template #header>
        <DialogHeader>
          <DialogTitle>{{ detail?.noticeTitle }}</DialogTitle><DialogDescription>
            {{ detail?.createBy }} · {{ detail?.createTime }}
          </DialogDescription>
        </DialogHeader>
      </template>
      <NoticeContent :content="detail?.noticeContent" />
    </BackendDialogContent>
  </Dialog>
</template>
