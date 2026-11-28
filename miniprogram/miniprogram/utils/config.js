/** 开发环境 API 根地址（勿带末尾斜杠） */
const DEV_BASE_URL = 'http://127.0.0.1:8080'

/** 正式运行环境 API 根地址（上线前改成真实域名） */
const PROD_BASE_URL = 'https://api.example.com'

/** 手动指定：'develop' | 'release' */
const CURRENT_ENV = 'develop'

const config = {
  env: CURRENT_ENV,
  baseUrl: CURRENT_ENV === 'release' ? PROD_BASE_URL : DEV_BASE_URL,
  timeout: 15000,
  tokenKey: 'MP_TOKEN',
  userKey: 'MP_USER'
}

module.exports = config
