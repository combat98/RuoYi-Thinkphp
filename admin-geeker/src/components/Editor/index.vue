<template>
  <WangEditor
    :value="modelValue || ''"
    :height="`${height}px`"
    :disabled="readOnly"
    @update:value="emit('update:modelValue', $event)"
  />
</template>

<script setup lang="ts">
import WangEditor from "@/components/WangEditor/index.vue";

// 若依通知公告使用 modelValue，适配现有编辑器以复用工具栏和上传能力。
withDefaults(defineProps<{ modelValue?: string; height?: number; readOnly?: boolean }>(), {
  modelValue: "",
  height: 300,
  readOnly: false
});
const emit = defineEmits<{ "update:modelValue": [value: string] }>();
</script>
