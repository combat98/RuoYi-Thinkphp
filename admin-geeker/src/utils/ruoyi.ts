import { useUserStore } from "@/stores/modules/user";

export { formatRuoYiRouters } from "./ruoyi-router";

/**
 * @description 权限检查工具函数（支持 *:*:* 通配符与角色检查）
 */
export const auth = {
  // 检查是否具备某个权限
  hasPermi(permission: string): boolean {
    const userStore = useUserStore();
    const allPermission = "*:*:*";
    const permissions = userStore.permissions || [];
    if (!permission) return false;
    return permissions.some(v => v === allPermission || v === permission);
  },

  // 检查是否含有权限列表中的任意一个
  hasPermiOr(permissionList: string[]): boolean {
    return permissionList.some(item => auth.hasPermi(item));
  },

  // 检查是否必须全部含有权限列表中的权限
  hasPermiAnd(permissionList: string[]): boolean {
    return permissionList.length > 0 && permissionList.every(item => auth.hasPermi(item));
  },

  // 检查是否具备某个角色
  hasRole(role: string): boolean {
    const userStore = useUserStore();
    const superAdmin = "admin";
    const roles = userStore.roles || [];
    if (!role) return false;
    return roles.some(v => v === superAdmin || v === role);
  },

  // 检查是否含有角色列表中的任意一个
  hasRoleOr(roleList: string[]): boolean {
    return roleList.some(item => auth.hasRole(item));
  },

  // 检查是否含有角色列表中的全部角色
  hasRoleAnd(roleList: string[]): boolean {
    return roleList.length > 0 && roleList.every(item => auth.hasRole(item));
  }
};

/**
 * @description 添加日期范围参数
 */
export function addDateRange(params: any, dateRange: any[], propName?: string) {
  const search = params || {};
  search.params =
    typeof search.params === "object" && search.params !== null && !Array.isArray(search.params) ? search.params : {};
  dateRange = Array.isArray(dateRange) ? dateRange : [];
  if (typeof propName === "undefined") {
    search.params["beginTime"] = dateRange[0];
    search.params["endTime"] = dateRange[1];
  } else {
    search.params["begin" + propName] = dateRange[0];
    search.params["end" + propName] = dateRange[1];
  }
  return search;
}

export * from "./ruoyi-helpers";
