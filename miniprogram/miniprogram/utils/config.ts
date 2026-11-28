/** 开发环境 API 根地址（勿带末尾斜杠） */
const DEV_BASE_URL = 'http://127.0.0.1:8080'

/** 正式运行环境 API 根地址（上线前改成真实域名） */
const PROD_BASE_URL = 'https://api.example.com'

/** 手动指定：'develop' | 'release' */
const CURRENT_ENV: 'develop' | 'release' = 'develop'

/** 小程序运行时配置 —— 只认手动 CURRENT_ENV */
export const config = {
  env: CURRENT_ENV,
  baseUrl: CURRENT_ENV === 'release' ? PROD_BASE_URL : DEV_BASE_URL,
  timeout: 15000,
}
