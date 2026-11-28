<template>
  <i-frame :src="url"></i-frame>
</template>

<script setup>
import iFrame from '@/components/iFrame'

// 同源 iframe 加载 Swagger（走 /swagger-ui 代理，避免 index.html 相对资源路径错乱）
const url = computed(() => '/swagger-ui')
</script>
