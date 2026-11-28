<script setup lang="ts">
import type { ResourceField } from '@/features/admin/config/resources'

import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { backendAssetUrl } from '@/features/admin/config/content'

import BackendNumberField from './BackendNumberField.vue'
import BackendSelect from './BackendSelect.vue'
import MarkdownEditor from './MarkdownEditor.vue'
import MenuIconPicker from './MenuIconPicker.vue'

defineProps<{
  fields: ResourceField[]
  editing: boolean
  parentField: boolean
  parentName: string
  parentLabel?: string
  parentWide?: boolean
  parentOptions: { id: any, label: string }[]
}>()

const form = defineModel<Record<string, any>>('form', { required: true })
</script>

<template>
  <div
    class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4 px-6 py-2 overflow-y-auto flex-1"
  >
    <div
      v-if="parentField"
      class="grid gap-2"
      :class="parentWide ? 'sm:col-span-2' : ''"
    >
      <Label>{{ parentLabel || '上级节点' }}</Label>
      <BackendSelect
        v-model="form[parentName]"
        class="w-full min-w-0"
        :placeholder="`请选择${parentLabel || '上级节点'}`"
        :options="[
          { value: 0, label: '根节点 / 未选择' },
          ...parentOptions.map(node => ({
            value: node.id,
            label: node.label,
          })),
        ]"
      />
    </div>
    <div
      v-for="field in fields"
      :key="field.name"
      class="grid gap-2"
      :class="
        field.wide || field.type === 'textarea' || field.control
          ? 'sm:col-span-2'
          : ''
      "
    >
      <Label
        :for="`form-${field.name}`"
        class="text-sm font-medium"
      >
        {{ field.label
        }}<span
          v-if="field.required"
          class="text-destructive font-semibold ml-0.5"
        >*</span>
      </Label>
      <MarkdownEditor
        v-if="field.control === 'markdown'"
        :id="`form-${field.name}`"
        v-model="form[field.name]"
      />
      <MenuIconPicker
        v-else-if="field.control === 'menu-icon'"
        :id="`form-${field.name}`"
        v-model="form[field.name]"
      />
      <div
        v-else-if="field.control === 'avatar'"
        class="flex items-center gap-3"
      >
        <Avatar class="size-14">
          <AvatarImage
            :src="backendAssetUrl(form[field.name])"
            :alt="form.nickName || '头像'"
          />
          <AvatarFallback>
            {{ String(form.nickName || '?').slice(0, 1) }}
          </AvatarFallback>
        </Avatar>
        <span class="text-sm text-muted-foreground">
          头像由小程序端上传，后台只读展示
        </span>
      </div>
      <BackendSelect
        v-else-if="field.options"
        :id="`form-${field.name}`"
        v-model="form[field.name]"
        class="w-full min-w-0"
        :placeholder="`请选择${field.label}`"
        :options="field.options || []"
        :disabled="field.disabled"
      />
      <Textarea
        v-else-if="field.type === 'textarea'"
        :id="`form-${field.name}`"
        v-model="form[field.name]"
        :placeholder="`请输入${field.label}`"
        :disabled="field.disabled"
        rows="3"
      />
      <BackendNumberField
        v-else-if="field.type === 'number'"
        :id="`form-${field.name}`"
        v-model="form[field.name]"
        :required="field.required"
      />
      <Input
        v-else
        :id="`form-${field.name}`"
        v-model="form[field.name]"
        :placeholder="`请输入${field.label}`"
        :type="
          field.name === 'password'
            ? 'password'
            : field.type === 'email'
              ? 'email'
              : 'text'
        "
        :required="field.required"
        :disabled="field.disabled"
        :readonly="field.disabled"
        autocomplete="new-password"
      />
    </div>
    <slot
      name="form-extra"
      :form="form"
      :editing="editing"
    />
  </div>
</template>
