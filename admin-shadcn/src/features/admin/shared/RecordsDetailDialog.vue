<script setup lang="ts">
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'

import BackendDialogContent from './BackendDialogContent.vue'
import NoticeContent from './NoticeContent.vue'

defineProps<{
  markdownFieldName?: string
}>()

const detail = defineModel<Record<string, any> | undefined>('detail')
</script>

<template>
  <Dialog
    :open="!!detail"
    @update:open="
      (value) => {
        if (!value) detail = undefined
      }
    "
  >
    <BackendDialogContent
      class="max-h-[85dvh] sm:max-w-3xl"
      :body-tabindex="0"
    >
      <template #header>
        <DialogHeader>
          <DialogTitle>记录详情</DialogTitle>
          <DialogDescription>后台返回的详细资料</DialogDescription>
        </DialogHeader>
      </template>
      <!-- 仅正文区域滚动，关闭按钮仍定位在不滚动的弹窗容器上。 -->
      <NoticeContent
        v-if="markdownFieldName && detail?.[markdownFieldName]"
        :content="detail[markdownFieldName]"
      />
      <dl
        v-else
        class="grid gap-3"
      >
        <div
          v-for="(value, key) in detail"
          :key="key"
          class="grid grid-cols-[140px_1fr] gap-2 text-sm"
        >
          <dt class="text-muted-foreground">
            {{ key }}
          </dt>
          <dd class="break-all whitespace-pre-wrap">
            {{
              typeof value === 'object'
                ? JSON.stringify(value, null, 2)
                : value
            }}
          </dd>
        </div>
      </dl>
    </BackendDialogContent>
  </Dialog>
</template>
