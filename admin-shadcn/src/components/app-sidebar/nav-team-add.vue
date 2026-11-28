<script setup lang="ts">
import { useForm } from '@tanstack/vue-form'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import { DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { FieldDescription, FieldError } from '@/components/ui/field'
import { FormItem } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'

import type { TeamAddValidator } from './validators/team.validator'

import { teamAddValidator } from './validators/team.validator'

const emits = defineEmits<{
  close: []
}>()

const defaultValues: TeamAddValidator = {
  name: '',
  slug: '',
  logo: '',
}

const form = useForm({
  defaultValues,
  validators: {
    onSubmit: teamAddValidator,
    onBlur: teamAddValidator,
  },
  onSubmit: ({ value }) => {
    toast('已提交以下内容：', {
      position: 'top-center',
      description: h('pre', { class: 'mt-2 w-[340px] rounded-md bg-slate-950 p-4' }, h('code', { class: 'text-white' }, JSON.stringify(value, null, 2))),
    })

    emits('close')
  },
})
</script>

<template>
  <div>
    <DialogHeader>
      <DialogTitle>
        添加团队
      </DialogTitle>
      <DialogDescription>
        创建一个新的团队。
      </DialogDescription>
    </DialogHeader>

    <form class="space-y-4" @submit.prevent="form.handleSubmit">
      <form.Field name="name">
        <template #default="{ field, state }">
          <FormItem>
            <Label :data-error="!!state.meta.errors?.length" class="data-[error=true]:text-destructive text-base">
              名称
            </Label>
            <Input
              :model-value="field.state.value"
              @input="field.handleChange($event.target.value)"
              @blur="field.handleBlur"
            />
            <FieldDescription>
              设置团队名称。
            </FieldDescription>
            <FieldError :errors="state.meta.errors" />
          </FormItem>
        </template>
      </form.Field>
      <form.Field name="slug">
        <template #default="{ field, state }">
          <FormItem>
            <Label :data-error="!!state.meta.errors?.length" class="data-[error=true]:text-destructive text-base">
              Slug
            </Label>
            <Input
              :model-value="field.state.value"
              @input="field.handleChange($event.target.value)"
              @blur="field.handleBlur"
            />
            <FieldDescription>
              设置团队的 URL 标识（slug）。
            </FieldDescription>
            <FieldError :errors="state.meta.errors" />
          </FormItem>
        </template>
      </form.Field>
      <form.Field name="logo">
        <template #default="{ field, state }">
          <FormItem>
            <Label :data-error="!!state.meta.errors?.length" class="data-[error=true]:text-destructive text-base">
              Logo
            </Label>
            <Input
              :model-value="field.state.value"
              @input="field.handleChange($event.target.value)"
              @blur="field.handleBlur"
            />
            <FieldDescription>
              设置团队 Logo 地址。
            </FieldDescription>
            <FieldError :errors="state.meta.errors" />
          </FormItem>
        </template>
      </form.Field>

      <div class="flex justify-start mt-4">
        <Button type="submit">
          添加团队
        </Button>
      </div>
    </form>
  </div>
</template>
