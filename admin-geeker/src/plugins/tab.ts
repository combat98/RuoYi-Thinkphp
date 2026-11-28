import type { RouteLocationRaw } from "vue-router";

import { HOME_URL } from "@/config";
import router from "@/routers";
import { useTabsStore } from "@/stores/modules/tabs";

/** 将若依页面的页签操作接入 Geeker 的标签栏。 */
export default {
  async closeOpenPage(target: RouteLocationRaw) {
    await useTabsStore().removeTabs(router.currentRoute.value.fullPath, false);
    return router.push(target);
  },
  async closePage(target?: { fullPath?: string; path: string }) {
    const tabs = useTabsStore();
    await tabs.removeTabs(target?.fullPath || target?.path || router.currentRoute.value.fullPath, false);
    if (!target) return router.push(tabs.tabsMenuList.at(-1)?.path || HOME_URL);
  },
  openPage(_title: string, path: string, query?: Record<string, string>) {
    return router.push({ path, query });
  },
  updatePage(target: { meta?: { title?: string } }) {
    if (target.meta?.title) return useTabsStore().setTabsTitle(target.meta.title);
  }
};
