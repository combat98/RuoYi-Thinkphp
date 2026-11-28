<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb'
import { menuBreadcrumbs } from '@/features/admin/config/navigation'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const items = computed(() => menuBreadcrumbs(auth.menus, route.path))
</script>

<template>
  <Breadcrumb class="min-w-0 flex-1" aria-label="当前位置">
    <BreadcrumbList class="flex-nowrap overflow-hidden">
      <template v-for="(item, index) in items" :key="`${index}-${item.title}`">
        <BreadcrumbSeparator v-if="index" class="hidden shrink-0 md:block" />
        <BreadcrumbItem
          :class="
            index === items.length - 1
              ? 'min-w-0'
              : 'hidden shrink-0 md:inline-flex'
          "
        >
          <BreadcrumbPage v-if="index === items.length - 1" class="truncate">
            {{
              item.title
            }}
          </BreadcrumbPage>
          <BreadcrumbLink v-else-if="item.path" as-child>
            <RouterLink :to="item.path">
              {{ item.title }}
            </RouterLink>
          </BreadcrumbLink>
          <span v-else>{{ item.title }}</span>
        </BreadcrumbItem>
      </template>
    </BreadcrumbList>
  </Breadcrumb>
</template>
