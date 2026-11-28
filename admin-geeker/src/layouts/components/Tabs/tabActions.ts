import { nextTick } from "vue";

import { HOME_URL } from "@/config";
import type { TabsMenuProps } from "@/stores/interface";

export type TabAction = "refresh" | "maximize" | "closeCurrent" | "closeLeft" | "closeRight" | "closeOther" | "closeAll";

interface TabActionDependencies {
  tabs: {
    tabsMenuList: TabsMenuProps[];
    removeTabs: (path: string, isCurrent: boolean) => Promise<void>;
    closeTabsOnSide: (path: string, side: "left" | "right") => Promise<void>;
    closeMultipleTab: (path?: string) => Promise<void>;
  };
  currentPath: () => string;
  navigate: (path: string) => Promise<unknown>;
  removeCache: (path: string) => void;
  addCache: (path: string) => void;
  refreshPage: (visible: boolean) => void;
  maximizePage: () => void;
}

/** 所有操作都针对右击标签；批量关闭包含当前页时，主动切换到保留页，避免标签与内容脱节。 */
export function createTabActions(deps: TabActionDependencies) {
  return async (action: TabAction, path: string) => {
    const tab = deps.tabs.tabsMenuList.find(item => item.path === path);
    if (!tab) return;
    if (action === "refresh") {
      if (tab.isKeepAlive) deps.removeCache(path);
      if (deps.currentPath() !== path) await deps.navigate(path);
      deps.refreshPage(false);
      try {
        await nextTick();
      } finally {
        if (tab.isKeepAlive) deps.addCache(path);
        deps.refreshPage(true);
      }
      return;
    }
    if (action === "maximize") {
      if (deps.currentPath() !== path) await deps.navigate(path);
      deps.maximizePage();
      return;
    }
    if (action === "closeCurrent") {
      if (tab.close) await deps.tabs.removeTabs(path, deps.currentPath() === path);
      return;
    }
    if (action === "closeLeft" || action === "closeRight") {
      await deps.tabs.closeTabsOnSide(path, action === "closeLeft" ? "left" : "right");
    } else {
      await deps.tabs.closeMultipleTab(action === "closeOther" ? path : undefined);
    }
    if (!deps.tabs.tabsMenuList.some(item => item.path === deps.currentPath())) {
      const target = deps.tabs.tabsMenuList.find(item => item.path === path)?.path ?? HOME_URL;
      await deps.navigate(target);
    }
  };
}
