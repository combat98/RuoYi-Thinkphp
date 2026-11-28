<template>
  <div class="swagger-page">
    <i-frame :src="url"></i-frame>
  </div>
</template>

<script setup>
import { ref } from "vue";

import iFrame from "@/components/iFrame/index.vue";

// iframe 使用同源 Cookie 鉴权，禁止将令牌拼接进地址。
const url = ref(import.meta.env.VITE_API_URL.replace(/\/+$/, "") + "/swagger-ui/index.html");
</script>

<style scoped>
.swagger-page {
  height: 100%;
}
</style>
