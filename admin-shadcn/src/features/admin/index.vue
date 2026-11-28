<script setup lang="ts">
import type { Component } from 'vue'

import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { Card, CardContent } from '@/components/ui/card'
import { componentPages } from '@/features/admin/config/navigation'
import { useAuthStore } from '@/stores/auth'

import ApiDocsPage from './api-docs/index.vue'
import CacheListPage from './cache-list/index.vue'
import CachePage from './cache/index.vue'
import DatabasePage from './database/index.vue'
import DepartmentsPage from './departments/index.vue'
import DictionariesPage from './dictionaries/index.vue'
import FormBuilderPage from './form-builder/index.vue'
import GeneratorPage from './generator/index.vue'
import JobLogsPage from './job-logs/index.vue'
import JobsPage from './jobs/index.vue'
import LoginLogsPage from './login-logs/index.vue'
import MenusPage from './menus/index.vue'
import ModulesPage from './modules/index.vue'
import MpUsersPage from './mp-users/index.vue'
import NoticesPage from './notices/index.vue'
import OnlinePage from './online/index.vue'
import OperationLogsPage from './operation-logs/index.vue'
import ParametersPage from './parameters/index.vue'
import PostsPage from './posts/index.vue'
import RolesPage from './roles/index.vue'
import ServerPage from './server/index.vue'
import UsersPage from './users/index.vue'

/** 与 React 版一致：一页一目录，按菜单组件名分发。 */
const pages: Record<string, Component> = {
  'users': UsersPage,
  'roles': RolesPage,
  'menus': MenusPage,
  'departments': DepartmentsPage,
  'posts': PostsPage,
  'modules': ModulesPage,
  'dictionaries': DictionariesPage,
  'parameters': ParametersPage,
  'notices': NoticesPage,
  'operation-logs': OperationLogsPage,
  'login-logs': LoginLogsPage,
  'mp-users': MpUsersPage,
  'online': OnlinePage,
  'jobs': JobsPage,
  'job-logs': JobLogsPage,
  'server': ServerPage,
  'cache': CachePage,
  'cache-list': CacheListPage,
  'database': DatabasePage,
  'generator': GeneratorPage,
  'form-builder': FormBuilderPage,
  'api-docs': ApiDocsPage,
}

const route = useRoute()
const auth = useAuthStore()
const entry = computed(() =>
  auth.entries.find(
    item => item.path.replace(/\/$/, '') === route.path.replace(/\/$/, ''),
  ),
)
const component = computed(() =>
  (entry.value?.component || '').replace(/^\//, '').replace(/\.vue$/, ''),
)
const page = computed(() => componentPages[component.value] || '')
const Page = computed(() => (page.value ? pages[page.value] : undefined))
const iframe = computed(() =>
  component.value === 'InnerLink'
  && /^https?:\/\//.test(entry.value?.link || '')
    ? entry.value?.link
    : '',
)
</script>

<template>
  <component
    :is="Page"
    v-if="Page"
    :key="route.path"
  />
  <iframe
    v-else-if="iframe"
    :src="iframe"
    :title="entry?.title"
    class="h-[calc(100vh-110px)] w-full rounded-md border"
  />
  <Card v-else>
    <CardContent class="py-16 text-center">
      <h2 class="font-semibold">
        菜单组件尚未接入
      </h2>
      <p class="mt-2 text-sm text-muted-foreground">
        {{ entry?.title }} · {{ component }}
      </p>
    </CardContent>
  </Card>
</template>
