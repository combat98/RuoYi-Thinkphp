/**
 * v-hasPermi
 * 若依操作权限处理
 */
import type { Directive, DirectiveBinding } from "vue";

import { useUserStore } from "@/stores/modules/user";

const hasPermi: Directive = {
  mounted(el: HTMLElement, binding: DirectiveBinding) {
    const { value } = binding;
    const allPermission = "*:*:*";
    const userStore = useUserStore();
    const permissions = userStore.permissions || [];

    if (value && value instanceof Array && value.length > 0) {
      const permissionFlag = value;
      const hasPermissions = permissions.some(permission => {
        return allPermission === permission || permissionFlag.includes(permission);
      });

      if (!hasPermissions) {
        el.remove();
      }
    } else if (typeof value === "string" && value) {
      const hasPermissions = permissions.some(permission => {
        return allPermission === permission || permission === value;
      });

      if (!hasPermissions) {
        el.remove();
      }
    } else {
      throw new Error(`请设置操作权限标签值，如 v-hasPermi="['system:user:add']"`);
    }
  }
};

export default hasPermi;
