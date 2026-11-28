import { describe, expect, it } from 'vitest'

import { resolveErrorPage } from '@/pages/errors/data/error-pages'

describe('resolveErrorPage', () => {
  it.each([
    ['401', '未授权访问'],
    ['403', '访问被拒绝'],
    ['404', '页面不存在'],
    ['500', '出错了'],
    ['503', '网站维护中'],
  ])('resolves supported error code %s', (code, subtitle) => {
    expect(resolveErrorPage(code)).toMatchObject({
      code: Number(code),
      subtitle,
    })
  })

  it.each(['999', 'unexpected', ''])('falls back to 404 for unsupported code %j', (code) => {
    expect(resolveErrorPage(code)).toMatchObject({
      code: 404,
      subtitle: '页面不存在',
    })
  })
})
