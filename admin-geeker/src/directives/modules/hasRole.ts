/**
 * v-hasRole
 * 若依角色权限处理
 */
import type { Directive, DirectiveBinding } from "vue";

import { useUserStore } from "@/stores/modules/user";

const hasRole: Directive = {
  mounted(el: HTMLElement, binding: DirectiveBinding) {
    const { value } = binding;
    const superAdmin = "admin";
    const userStore = useUserStore();
    const roles = userStore.roles || [];

    if (value && value instanceof Array && value.length > 0) {
      const roleFlag = value;
      const hasRoles = roles.some(role => {
        return superAdmin === role || roleFlag.includes(role);
      });

      if (!hasRoles) {
        el.remove();
      }
    } else if (typeof value === "string" && value) {
      const hasRoles = roles.some(role => {
        return superAdmin === role || role === value;
      });

      if (!hasRoles) {
        el.remove();
      }
    } else {
      throw new Error(`请设置角色权限标签值，如 v-hasRole="['admin']"`);
    }
  }
};

export default hasRole;
