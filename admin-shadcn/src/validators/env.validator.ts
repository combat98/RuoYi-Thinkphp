import z from 'zod'

export const EnvSchema = z.object({
  VITE_API_BASE: z.string().regex(/^(?:\/(?!\/)|https?:\/\/)/).default('/dev-api'),
  // Add your environment variables here, for example:
  // VITE_API_BASE_URL: z.string().url(),
  VITE_SERVER_API_URL: z.url(),
  VITE_SERVER_API_PREFIX: z.string(),
  VITE_SERVER_API_TIMEOUT: z.coerce.number().default(5000),
})

export type env = z.infer<typeof EnvSchema>
