/** 生成文档认证 Cookie，仅允许当前站点的 API，防止向跨域地址错误同步令牌。 */
export function createSwaggerAuthCookie(token: string, apiBase: string, origin: string): string | undefined {
  const apiUrl = new URL(apiBase || "/", origin);
  if (apiUrl.origin !== origin) return undefined;
  // Cookie 限定在 API 路径下；iframe 文档及其 OpenAPI 请求会自动携带。
  const path = apiUrl.pathname.replace(/\/+$/, "") || "/";
  const secure = apiUrl.protocol === "https:" ? "; Secure" : "";
  const expires = token ? "" : "; Max-Age=0";
  return `Admin-Token=${encodeURIComponent(token)}; Path=${path}; SameSite=Lax${secure}${expires}`;
}

/** 登录、会话恢复及退出共用同一个同步入口，文档不再依赖 Axios 请求头。 */
export function syncSwaggerAuthCookie(token: string): void {
  if (typeof document === "undefined") return;
  const cookie = createSwaggerAuthCookie(token, import.meta.env.VITE_API_URL, window.location.origin);
  if (cookie) document.cookie = cookie;
}
