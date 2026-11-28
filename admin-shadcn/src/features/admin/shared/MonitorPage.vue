<script setup lang="ts" generic="T extends Record<string, any> = Record<string, any>">
import {
  onActivated,
  onDeactivated,
  onMounted,
  onUnmounted,
  ref,
} from 'vue'
import { toast } from 'vue-sonner'

import { BasicPage } from '@/components/global-layout'
import { messageOf } from '@/services/api/http.api'

type MonitorLoader = () => Promise<{ data?: T }>

const props = defineProps<{
  title: string
  /** 由各监控页面目录提供的采集函数，共享层不再拼接口路径。 */
  load: MonitorLoader
}>()

const state = ref<T | null>(null)
const loading = ref(false)
const error = ref('')
const updated = ref('')
let timer: ReturnType<typeof setInterval> | undefined

/** 拉取监控快照；silent 时失败只更新错误文案，不打断 toast。 */
async function refresh(silent = false) {
  if (loading.value)
    return
  loading.value = true
  try {
    const result = await props.load()
    state.value = (result.data || {}) as T
    updated.value = new Date().toLocaleString('zh-CN')
    error.value = ''
  }
  catch (failure) {
    error.value = messageOf(failure)
    if (!silent)
      toast.error(error.value)
  }
  finally {
    loading.value = false
  }
}

function start() {
  if (timer)
    return
  void refresh()
  timer = setInterval(() => {
    if (!document.hidden)
      void refresh(true)
  }, 10000)
}

function stop() {
  if (timer)
    clearInterval(timer)
  timer = undefined
}

onMounted(start)
onActivated(start)
onDeactivated(stop)
onUnmounted(stop)

defineExpose({ refresh })
</script>

<template>
  <BasicPage
    :title="title"
    description="后台实时运行信息，页面可见时每 10 秒刷新状态。"
  >
    <p
      v-if="error"
      role="alert"
      class="mb-4 rounded-md bg-destructive/10 p-3 text-sm text-destructive"
    >
      刷新失败：{{ error }}；已有数据为上次成功结果。
    </p>
    <p class="mb-4 text-sm text-muted-foreground">
      {{ updated ? `更新于 ${updated}` : '正在获取监控数据…' }}
    </p>
    <slot
      v-if="state"
      :data="state"
      :loading="loading"
      :refresh="refresh"
    />
  </BasicPage>
</template>
