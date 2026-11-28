/**
 * v-auth
 * 按钮权限指令
 */
import type { Directive, DirectiveBinding } from "vue";

import { useAuthStore } from "@/stores/modules/auth";
import { useUserStore } from "@/stores/modules/user";

const auth: Directive = {
  mounted(el: HTMLElement, binding: DirectiveBinding) {
    const { value } = binding;
    const authStore = useAuthStore();
    const userStore = useUserStore();

    // 优先匹配 RuoYi 全局权限
    const permissions = userStore.permissions || [];
    if (permissions.includes("*:*:*")) return;

    if (permissions.length > 0) {
      if (value instanceof Array && value.length) {
        const hasPermission = value.some(item => permissions.includes(item));
        if (hasPermission) return;
      } else if (typeof value === "string") {
        if (permissions.includes(value)) return;
      }
    }

    // 匹配 Geeker-Admin 页面路由按钮权限
    const currentPageRoles = authStore.authButtonListGet[authStore.routeName] ?? [];
    if (value instanceof Array && value.length) {
      const hasPermission = value.every(item => currentPageRoles.includes(item));
      if (!hasPermission) el.remove();
    } else {
      if (!currentPageRoles.includes(value)) el.remove();
    }
  }
};

export default auth;
