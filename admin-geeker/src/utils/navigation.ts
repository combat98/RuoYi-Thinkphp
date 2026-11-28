import { HOME_URL } from "@/config";

export interface BreadcrumbItem {
  path: string;
  meta: { title: string; icon?: string };
}

interface BreadcrumbRoute {
  path: string;
  matched: readonly { path: string }[];
  meta: { title?: unknown; icon?: unknown; activeMenu?: unknown };
}

/** 合并菜单层级与当前页面信息，隐藏详情和静态页面也能生成完整面包屑。 */
export function buildBreadcrumbs(route: BreadcrumbRoute, menuMap: Record<string, BreadcrumbItem[]>): BreadcrumbItem[] {
  const matchedPath = route.matched[route.matched.length - 1]?.path;
  const directChain = menuMap[route.path] ?? (matchedPath ? menuMap[matchedPath] : undefined);
  const parentChain = typeof route.meta.activeMenu === "string" ? menuMap[route.meta.activeMenu] : undefined;
  // 必须复制菜单项，避免带参数页面的实际地址污染权限菜单缓存。
  const breadcrumbs = (directChain ?? parentChain ?? []).map(item => ({ ...item, meta: { ...item.meta } }));
  if (directChain?.length) {
    breadcrumbs[breadcrumbs.length - 1].path = route.path;
  } else if (typeof route.meta.title === "string" && route.meta.title && route.path !== HOME_URL) {
    breadcrumbs.push({
      path: route.path,
      meta: {
        title: route.meta.title,
        icon: typeof route.meta.icon === "string" ? route.meta.icon : undefined
      }
    });
  }
  if (breadcrumbs[0]?.path !== HOME_URL) {
    breadcrumbs.unshift({ path: HOME_URL, meta: { icon: "HomeFilled", title: "首页" } });
  }
  return breadcrumbs;
}

/** 按真实菜单层级寻找分栏根节点，静态页或菜单清空时返回 undefined。 */
export function findMenuRoot(menus: Menu.MenuOptions[], path: string): Menu.MenuOptions | undefined {
  const containsPath = (menu: Menu.MenuOptions): boolean => menu.path === path || Boolean(menu.children?.some(containsPath));
  return menus.find(containsPath);
}
