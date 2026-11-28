import { defineConfig } from 'vitest/config'

import viteConfig from './vite.config.ts'

/** 测试配置与 Vite 构建分离，避免 vue-tsc 对 test 字段报错。 */
export default defineConfig({
  ...viteConfig,
  test: {
    // 测试统一放在仓库根目录 tests/，与业务源码分离
    include: ['tests/**/*.test.ts'],
    coverage: {
      provider: 'v8',
      reporter: ['text', 'html'],
      include: [
        'src/lib/**/*.ts',
        'src/services/**/*.ts',
        'src/stores/**/*.ts',
        'src/composables/**/*.ts',
        'src/utils/**/*.ts',
        'src/validators/**/*.ts',
        'src/router/guard/**/*.ts',
      ],
      exclude: ['src/**/*.d.ts'],
    },
  },
})
