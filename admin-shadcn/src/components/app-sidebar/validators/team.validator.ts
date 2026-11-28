import { z } from 'zod'

export const teamAddValidator = z.object({
  name: z
    .string()
    .min(1, { error: '团队名称为必填项' })
    .max(50, { error: '团队名称不能超过 50 个字符' }),
  slug: z
    .string()
    .min(1, { error: 'Slug 为必填项' })
    .max(50, { error: 'Slug 不能超过 50 个字符' }),
  logo: z
    .string()
    .optional(),
})

export type TeamAddValidator = z.infer<typeof teamAddValidator>
