import type { RouteRecordRaw } from "vue-router";

import { getInfoApi } from "@/api/modules/login";
import { LOGIN_URL } from "@/config";
import router from "@/routers/index";
import { useAuthStore } from "@/stores/modules/auth";
import { useModuleStore } from "@/stores/modules/module";
import { useUserStore } from "@/stores/modules/user";
import { auth } from "@/utils/ruoyi";

const modules = import.meta.glob("@/views/**/*.vue");
const removeRoutes: (() => void)[] = [];

/** 若依的详情和授权页不由 getRouters 返回，必须根据权限补充注册。 */
const detailRoutes = [
  {
    path: "/system/user-auth/role/:userId(\\d+)",
    name: "AuthRole",
    component: "system/user/authRole",
    permission: "system:user:edit",
    title: "分配角色",
    activeMenu: "/system/user"
  },
  {
    path: "/system/role-auth/user/:roleId(\\d+)",
    name: "AuthUser",
    component: "system/role/authUser",
    permission: "system:role:edit",
    title: "分配用户",
    activeMenu: "/system/role"
  },
  {
    path: "/system/dict-data/index/:dictId(\\d+)",
    name: "Data",
    component: "system/dict/data",
    permission: "system:dict:list",
    title: "字典数据",
    activeMenu: "/system/dict"
  },
  {
    path: "/monitor/job-log/index/:jobId(\\d+)",
    name: "JobLog",
    component: "monitor/job/log",
    permission: "monitor:job:list",
    title: "调度日志",
    activeMenu: "/monitor/job"
  },
  {
    path: "/tool/gen-edit/index/:tableId(\\d+)",
    name: "GenEdit",
    component: "tool/gen/editTable",
    permission: "tool:gen:edit",
    title: "修改生成配置",
    activeMenu: "/tool/gen"
  }
];

/** 保存 addRoute 的撤销函数，只移除动态页面，避免误删静态首页。 */
export function clearDynamicRoutes() {
  removeRoutes.splice(0).forEach(remove => remove());
}

/** 初始化认证和菜单；任何鉴权失败均终止登录，不使用本地演示数据兜底。 */
export async function initDynamicRouter() {
  const userStore = useUserStore();
  const authStore = useAuthStore();
  try {
    const info = await getInfoApi();
    const profile = info.user ? info : info.data;
    if (!profile?.user || !Array.isArray(profile.roles) || !Array.isArray(profile.permissions)) {
      throw new Error("用户信息接口返回格式错误");
    }
    userStore.setUserInfo({
      ...profile.user,
      name: profile.user.nickName || profile.user.userName,
      pwdChrtype: (profile as any).pwdChrtype
    });
    userStore.setRoles(profile.roles);
    userStore.setPermissions(profile.permissions);
    await useModuleStore().loadModules();
    await authStore.getAuthMenuList();
    await authStore.getAuthButtonList();
    clearDynamicRoutes();
    for (const item of authStore.flatMenuListGet) {
      if (["/home/index", "/index"].includes(item.path) || item.meta.isLink) continue;
      const route = { ...item };
      delete route.children;
      const component = String(item.component || "")
        .replace(/^\//, "")
        .replace(/\.vue$/, "");
      if (["Layout", "ParentView"].includes(component) || (!component && item.children?.length)) {
        if (item.redirect)
          removeRoutes.push(router.addRoute("layout", { path: item.path, name: item.name, redirect: item.redirect }));
        continue;
      }
      const view =
        component === "InnerLink"
          ? () => import("@/components/RouteView/InnerLink.vue")
          : modules[`/src/views/${component}.vue`] || modules[`/src/views/${component}/index.vue`];
      removeRoutes.push(
        router.addRoute("layout", {
          ...route,
          component: view || (() => import("@/components/RouteView/MissingView.vue")),
          meta: { ...item.meta, componentPath: component }
        } as RouteRecordRaw)
      );
    }
    for (const item of detailRoutes) {
      if (!auth.hasPermi(item.permission)) continue;
      removeRoutes.push(
        router.addRoute("layout", {
          path: item.path,
          name: item.name,
          component: modules[`/src/views/${item.component}.vue`],
          meta: { title: item.title, activeMenu: item.activeMenu, isHide: true, isKeepAlive: false }
        } as RouteRecordRaw)
      );
    }
  } catch (error) {
    clearDynamicRoutes();
    authStore.resetAuth();
    userStore.resetUser();
    await router.replace(LOGIN_URL);
    throw error;
  }
}
