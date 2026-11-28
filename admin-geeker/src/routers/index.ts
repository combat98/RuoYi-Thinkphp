import { createRouter, createWebHashHistory, createWebHistory } from "vue-router";

import { LOGIN_URL, ROUTER_WHITE_LIST } from "@/config";
import NProgress from "@/config/nprogress";
import { clearDynamicRoutes, initDynamicRouter } from "@/routers/modules/dynamicRouter";
import { errorRouter, staticRouter } from "@/routers/modules/staticRouter";
import { useAuthStore } from "@/stores/modules/auth";
import { useTabsStore } from "@/stores/modules/tabs";
import { useKeepAliveStore } from "@/stores/modules/keepAlive";
import { useDictStore } from "@/stores/modules/dict";

import { useModuleStore } from "@/stores/modules/module";
import { useUserStore } from "@/stores/modules/user";

const mode = import.meta.env.VITE_ROUTER_MODE;

/** 命中全局 404 兜底路由时，说明当前模块未注册该页面 */
function isCatchAllRoute(to: { matched: { path: string }[] }) {
  return to.matched.some(record => String(record.path).includes(":pathMatch"));
}

const routerMode = {
  hash: () => createWebHashHistory(),
  history: () => createWebHistory()
};

/**
 * @description 📚 路由参数配置简介
 * @param path ==> 路由菜单访问路径
 * @param name ==> 路由 name (对应页面组件 name, 可用作 KeepAlive 缓存标识 && 按钮权限筛选)
 * @param redirect ==> 路由重定向地址
 * @param component ==> 视图文件路径
 * @param meta ==> 路由菜单元信息
 * @param meta.icon ==> 菜单和面包屑对应的图标
 * @param meta.title ==> 路由标题 (用作 document.title || 菜单的名称)
 * @param meta.activeMenu ==> 当前路由为详情页时，需要高亮的菜单
 * @param meta.isLink ==> 路由外链时填写的访问地址
 * @param meta.isHide ==> 是否在菜单中隐藏 (通常列表详情页需要隐藏)
 * @param meta.isFull ==> 菜单是否全屏 (示例：数据大屏页面)
 * @param meta.isAffix ==> 菜单是否固定在标签页中 (首页通常是固定项)
 * @param meta.isKeepAlive ==> 当前路由是否缓存
 * */
const router = createRouter({
  history: routerMode[mode](),
  routes: [...staticRouter, ...errorRouter],
  strict: false,
  scrollBehavior: () => ({ left: 0, top: 0 })
});

/**
 * @description 路由拦截 beforeEach
 * */
router.beforeEach(async (to, _from, next) => {
  const userStore = useUserStore();
  const authStore = useAuthStore();

  // 1.NProgress 开始
  NProgress.start();

  // 2.动态设置标题
  const title = import.meta.env.VITE_GLOB_APP_TITLE;
  document.title = to.meta.title ? `${to.meta.title} - ${title}` : title;

  // 3.判断是访问登陆页，有 Token 就在当前页面，没有 Token 重置路由到登陆页
  if (to.path.toLocaleLowerCase() === LOGIN_URL) {
    if (userStore.token) return next("/");
    resetRouter();
    return next();
  }

  // 4.判断访问页面是否在路由白名单地址(静态路由)中，如果存在直接放行
  if (ROUTER_WHITE_LIST.includes(to.path)) return next();

  // 5.判断是否有 Token，没有重定向到 login 页面
  if (!userStore.token) return next({ path: LOGIN_URL, query: { redirect: to.fullPath }, replace: true });

  // 重新匹配当前地址（addRoute 后必须 replace，否则会沿用旧的 catch-all matched）
  const retryCurrent = () => next({ path: to.path, query: to.query, hash: to.hash, replace: true });

  // 6.如果没有菜单列表，就重新请求菜单列表并添加动态路由
  if (!authStore.authMenuListGet.length) {
    try {
      await initDynamicRouter();
      return retryCurrent();
    } catch {
      return next({ path: LOGIN_URL, query: { redirect: to.fullPath }, replace: true });
    }
  }

  // 6.1 命中 404：先重注册当前模块（HMR/热更新后菜单在、动态路由丢），再尝试其他模块
  if (isCatchAllRoute(to)) {
    const moduleStore = useModuleStore();
    const original = moduleStore.currentCode || "";
    try {
      await initDynamicRouter();
    } catch {
      return next({ path: LOGIN_URL, query: { redirect: to.fullPath }, replace: true });
    }
    if (!isCatchAllRoute(router.resolve(to.fullPath))) {
      return retryCurrent();
    }

    const tried = new Set<string>([moduleStore.currentCode || ""]);
    for (const item of moduleStore.modules) {
      if (!item.moduleCode || tried.has(item.moduleCode)) continue;
      tried.add(item.moduleCode);
      moduleStore.setCurrent(item.moduleCode);
      try {
        await initDynamicRouter();
      } catch {
        continue;
      }
      if (!isCatchAllRoute(router.resolve(to.fullPath))) {
        return retryCurrent();
      }
    }
    // 都找不到则切回原模块；仍须 replace，避免带着旧 matched 落到 404
    if (original && moduleStore.currentCode !== original) {
      moduleStore.setCurrent(original);
      try {
        await initDynamicRouter();
      } catch {
        // 保持当前状态，继续落到 404
      }
      if (!isCatchAllRoute(router.resolve(to.fullPath))) {
        return retryCurrent();
      }
    }
  }

  // 7.存储 routerName 做按钮权限筛选
  authStore.setRouteName(to.name as string);

  // 8.正常访问页面
  next();
});

/**
 * @description 重置路由
 * */
export const resetRouter = () => {
  clearDynamicRoutes();
  useAuthStore().resetAuth();
  useTabsStore().setTabs([]);
  useKeepAliveStore().setKeepAliveName([]);
  useDictStore().cleanDict();
};

/**
 * @description 路由跳转错误
 * */
router.onError(error => {
  NProgress.done();
  console.warn("路由错误", error.message);
});

/**
 * @description 路由跳转结束
 * */
router.afterEach(() => {
  NProgress.done();
});

export default router;
