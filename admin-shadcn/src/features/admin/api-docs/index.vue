<script setup lang="ts">
import { API_BASE_URL } from '@/constants/app-config'
</script>

<template>
  <iframe
    :src="`${API_BASE_URL}/swagger-ui/index.html`"
    title="系统接口文档"
    class="h-[calc(100vh-110px)] w-full rounded-md border"
  />
</template>
