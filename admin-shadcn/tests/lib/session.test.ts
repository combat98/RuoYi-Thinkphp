// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from 'vitest'

import { getSessionToken, saveSessionToken } from '@/lib/session'

describe('会话与内嵌文档认证', () => {
  beforeEach(() => {
    history.replaceState(null, '', '/dev-api/swagger-ui/index.html')
    sessionStorage.clear()
    saveSessionToken('')
  })

  it('token 限当前标签页，文档认证 Cookie 不进入 URL', () => {
    saveSessionToken('test-token')
    expect(getSessionToken()).toBe('test-token')
    expect(document.cookie).toContain('Admin-Token=test-token')
    expect(location.href).not.toContain('test-token')
  })

  it('退出同时清理存储和文档认证', () => {
    saveSessionToken('test-token')
    saveSessionToken('')
    expect(getSessionToken()).toBe('')
    expect(document.cookie).not.toContain('Admin-Token=')
  })
})
