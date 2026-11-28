<script setup lang="ts">
import { ref } from 'vue'

import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import BackendDialogContent from '@/features/admin/shared/BackendDialogContent.vue'
import RecordsPage from '@/features/admin/shared/RecordsPage.vue'

const dictionary = ref<Record<string, any>>()
</script>

<template>
  <RecordsPage
    page="dictionaries"
    :show-detail="false"
    :show-refresh-cache="true"
  >
    <template #row-actions="{ row }">
      <Button
        variant="ghost"
        size="sm"
        @click="dictionary = row"
      >
        字典数据
      </Button>
    </template>
  </RecordsPage>
  <Dialog
    :open="!!dictionary"
    @update:open="
      (value) => {
        if (!value) dictionary = undefined
      }
    "
  >
    <BackendDialogContent class="max-h-[90dvh] sm:max-w-6xl">
      <template #header>
        <DialogHeader>
          <DialogTitle>{{ dictionary?.dictName }} · 字典数据</DialogTitle>
          <DialogDescription>维护当前字典的数据项</DialogDescription>
        </DialogHeader>
      </template>
      <RecordsPage
        v-if="dictionary"
        page="dictionary-data"
        :extra-query="{ dictType: dictionary.dictType }"
      />
    </BackendDialogContent>
  </Dialog>
</template>
