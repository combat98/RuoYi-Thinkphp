interface ErrorPage {
  code: number
  subtitle: string
  error: string
}

type ErrorCode = '401' | '403' | '404' | '500' | '503'
type ErrorPageContent = Omit<ErrorPage, 'code'>

const FALLBACK_ERROR_CODE: ErrorCode = '404'

const ERROR_PAGE_MAP: Record<ErrorCode, ErrorPageContent> = {
  401: {
    subtitle: '未授权访问',
    error: '请使用正确的账户登录以访问此资源。',
  },
  403: {
    subtitle: '访问被拒绝',
    error: '你没有足够的权限查看此资源。',
  },
  404: {
    subtitle: '页面不存在',
    error: '你访问的页面不存在或已被移除。',
  },
  500: {
    subtitle: '出错了',
    error: '服务器遇到意外错误，暂时无法完成请求。给你带来不便，敬请谅解，请稍后重试。',
  },
  503: {
    subtitle: '网站维护中',
    error: '网站暂时无法访问，我们将尽快恢复服务。',
  },
}

function isErrorCode(code: string): code is ErrorCode {
  return Object.hasOwn(ERROR_PAGE_MAP, code)
}

export function resolveErrorPage(code: string): ErrorPage {
  const resolvedCode = isErrorCode(code) ? code : FALLBACK_ERROR_CODE

  return {
    code: Number(resolvedCode),
    ...ERROR_PAGE_MAP[resolvedCode],
  }
}
