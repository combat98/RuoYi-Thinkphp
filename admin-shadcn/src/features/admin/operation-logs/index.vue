<script setup lang="ts">
import RecordsPage from '../shared/RecordsPage.vue'
</script>

<template>
  <RecordsPage
    page="operation-logs"
    :show-date-range="true"
    :show-clear-logs="true"
  />
</template>
