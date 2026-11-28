import { useUserStore } from "@/stores/modules/user";

/** 上传组件与请求拦截器共用 Pinia 中的 Token，避免登录状态不一致。 */
export function getToken() {
  return useUserStore().token;
}
