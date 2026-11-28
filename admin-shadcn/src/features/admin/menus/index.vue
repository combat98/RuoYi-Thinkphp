<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'

import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { resources } from '@/features/admin/config/resources'
import { listRecords } from '@/features/admin/shared/api'

import RecordsPage from '../shared/RecordsPage.vue'

interface ModuleTab {
  value: string
  label: string
}

const records = ref<{ load: () => Promise<void> }>()
/** 仅真实模块 Tab，默认第一个 */
const activeModuleTab = ref('')
const moduleTabs = ref<ModuleTab[]>([])

const extraQuery = computed(() => {
  if (!activeModuleTab.value)
    return {}
  return { moduleId: Number(activeModuleTab.value) }
})

/** 打开菜单管理时刷新所属模块下拉与 Tab。 */
async function loadModuleOptions() {
  try {
    const response = await listRecords('/system/module', {
      pageNum: 1,
      pageSize: 100,
      status: '0',
    })
    const rows = (response as { rows?: Array<{ moduleId: number | string, moduleName: string }> }).rows || []
    const field = resources.menus.fields.find(item => item.name === 'moduleId')
    if (field) {
      field.options = rows.map(row => ({
        value: String(row.moduleId),
        label: row.moduleName,
      }))
    }
    moduleTabs.value = rows.map(row => ({
      value: String(row.moduleId),
      label: row.moduleName,
    }))
    if (rows.length)
      activeModuleTab.value = String(rows[0].moduleId)
  }
  catch {
    // 加载失败时不阻断菜单 CRUD。
  }
}

/** 新增时默认归属当前 Tab 模块。 */
async function prepareEdit(ctx: { editing: boolean }) {
  if (ctx.editing)
    return
  return {
    formPatch: { moduleId: String(Number(activeModuleTab.value || 0)) },
  }
}

// flush post + nextTick：等 extraQuery 传入 RecordsPage 后再拉列表，避免仍用旧 moduleId
watch(activeModuleTab, async () => {
  if (!activeModuleTab.value)
    return
  await nextTick()
  void records.value?.load()
}, { flush: 'post' })

onMounted(() => {
  void loadModuleOptions()
})
</script>

<template>
  <div class="flex flex-col gap-3">
    <Tabs
      v-if="moduleTabs.length"
      v-model="activeModuleTab"
      class="w-full"
    >
      <TabsList class="h-auto flex-wrap justify-start">
        <TabsTrigger
          v-for="tab in moduleTabs"
          :key="tab.value"
          :value="tab.value"
        >
          {{ tab.label }}
        </TabsTrigger>
      </TabsList>
    </Tabs>
    <RecordsPage
      ref="records"
      page="menus"
      :show-export="false"
      :show-detail="false"
      parent-wide
      refresh-menus-on-save
      :extra-query="extraQuery"
      :prepare-edit="prepareEdit"
    />
  </div>
</template>
