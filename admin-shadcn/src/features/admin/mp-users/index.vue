<script setup lang="ts">
import RecordsPage from '@/features/admin/shared/RecordsPage.vue'

import { MP_USERS_PERMISSION_PREFIX, mpUsersResource } from './config'
</script>

<template>
  <RecordsPage
    page="mp-users"
    :resource="mpUsersResource"
    :permission-prefix="MP_USERS_PERMISSION_PREFIX"
    :show-export="false"
    show-status-toggle
  />
</template>
