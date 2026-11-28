import http from "@/api";
import { SYSTEM_PORT } from "@/api/config/servicePort";

// ==================== 用户管理 ====================
export function listUser(query: any) {
  return http.get<any>(SYSTEM_PORT + "/user/list", query);
}

export function getUser(userId: any) {
  return http.get<any>(SYSTEM_PORT + `/user/${userId || ""}`);
}

export function addUser(data: any) {
  return http.post<any>(SYSTEM_PORT + "/user", data);
}

export function updateUser(data: any) {
  return http.put<any>(SYSTEM_PORT + "/user", data);
}

export function delUser(userId: any) {
  return http.delete<any>(SYSTEM_PORT + `/user/${userId}`);
}

export function resetUserPwd(userId: any, password: any) {
  return http.put<any>(SYSTEM_PORT + "/user/resetPwd", { userId, password });
}

export function changeUserStatus(userId: any, status: any) {
  return http.put<any>(SYSTEM_PORT + "/user/changeStatus", { userId, status });
}

export function deptTreeSelect() {
  return http.get<any>(SYSTEM_PORT + "/user/deptTree");
}

// ==================== 角色管理 ====================
export function listRole(query: any) {
  return http.get<any>(SYSTEM_PORT + "/role/list", query);
}

export function getRole(roleId: any) {
  return http.get<any>(SYSTEM_PORT + `/role/${roleId}`);
}

export function addRole(data: any) {
  return http.post<any>(SYSTEM_PORT + "/role", data);
}

export function updateRole(data: any) {
  return http.put<any>(SYSTEM_PORT + "/role", data);
}

export function delRole(roleId: any) {
  return http.delete<any>(SYSTEM_PORT + `/role/${roleId}`);
}

export function changeRoleStatus(roleId: any, status: any) {
  return http.put<any>(SYSTEM_PORT + "/role/changeStatus", { roleId, status });
}

// ==================== 菜单管理 ====================
export function listMenu(query?: any) {
  return http.get<any>(SYSTEM_PORT + "/menu/list", query);
}

export function getMenu(menuId: any) {
  return http.get<any>(SYSTEM_PORT + `/menu/${menuId}`);
}

export function addMenu(data: any) {
  return http.post<any>(SYSTEM_PORT + "/menu", data);
}

export function updateMenu(data: any) {
  return http.put<any>(SYSTEM_PORT + "/menu", data);
}

export function delMenu(menuId: any) {
  return http.delete<any>(SYSTEM_PORT + `/menu/${menuId}`);
}

export function treeselect() {
  return http.get<any>(SYSTEM_PORT + "/menu/treeselect");
}

export function roleMenuTreeselect(roleId: any) {
  return http.get<any>(SYSTEM_PORT + `/menu/roleMenuTreeselect/${roleId}`);
}

// ==================== 部门管理 ====================
export function listDept(query?: any) {
  return http.get<any>(SYSTEM_PORT + "/dept/list", query);
}

export function getDept(deptId: any) {
  return http.get<any>(SYSTEM_PORT + `/dept/${deptId}`);
}

export function addDept(data: any) {
  return http.post<any>(SYSTEM_PORT + "/dept", data);
}

export function updateDept(data: any) {
  return http.put<any>(SYSTEM_PORT + "/dept", data);
}

export function delDept(deptId: any) {
  return http.delete<any>(SYSTEM_PORT + `/dept/${deptId}`);
}

// ==================== 字典管理 ====================
export function getDicts(dictType: string) {
  return http.get<any>(SYSTEM_PORT + `/dict/data/type/${dictType}`);
}

export function listType(query?: any) {
  return http.get<any>(SYSTEM_PORT + "/dict/type/list", query);
}

export function listData(query?: any) {
  return http.get<any>(SYSTEM_PORT + "/dict/data/list", query);
}
