<script setup lang="ts">
import { computed } from 'vue'

import { renderNoticeContent } from '@/features/admin/config/notice-markdown'

const props = withDefaults(
  defineProps<{ content?: string | null, emptyText?: string }>(),
  { content: '', emptyText: '暂无正文' },
)
const html = computed(() => renderNoticeContent(props.content))
</script>

<template>
  <article class="notice-content min-w-0 break-words text-sm leading-7">
    <div v-if="html" v-html="html" />
    <p v-else class="text-muted-foreground">
      {{ emptyText }}
    </p>
  </article>
</template>

<style scoped>
.notice-content :deep(h1),
.notice-content :deep(h2),
.notice-content :deep(h3),
.notice-content :deep(h4) {
  margin: 1.2em 0 0.6em;
  font-weight: 600;
  line-height: 1.4;
}
.notice-content :deep(h1) {
  font-size: 1.65rem;
}
.notice-content :deep(h2) {
  font-size: 1.3rem;
}
.notice-content :deep(h3) {
  font-size: 1.1rem;
}
.notice-content :deep(p) {
  margin: 0.65em 0;
}
.notice-content :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
}
.notice-content :deep(ol) {
  list-style: decimal;
  padding-left: 1.5rem;
}
.notice-content :deep(blockquote) {
  margin: 1em 0;
  border-left: 3px solid var(--border);
  padding-left: 1rem;
  color: var(--muted-foreground);
}
.notice-content :deep(pre) {
  margin: 1em 0;
  overflow-x: auto;
  border: 1px solid var(--border);
  border-radius: 0.5rem;
  background: var(--muted);
  padding: 1rem;
}
.notice-content :deep(code) {
  font-family: ui-monospace, monospace;
  font-size: 0.9em;
}
.notice-content :deep(:not(pre) > code) {
  border-radius: 0.25rem;
  background: var(--muted);
  padding: 0.1em 0.35em;
}
.notice-content :deep(table) {
  display: block;
  max-width: 100%;
  overflow-x: auto;
  border-collapse: collapse;
  margin: 1em 0;
}
.notice-content :deep(th),
.notice-content :deep(td) {
  border: 1px solid var(--border);
  padding: 0.4rem 0.8rem;
}
.notice-content :deep(th) {
  background: var(--muted);
  font-weight: 600;
}
.notice-content :deep(a) {
  color: var(--primary);
  text-decoration: underline;
}
.notice-content :deep(img) {
  max-width: 100%;
  height: auto;
  border-radius: 0.35rem;
}
.notice-content :deep(hr) {
  margin: 1.5rem 0;
  border-color: var(--border);
}
</style>
