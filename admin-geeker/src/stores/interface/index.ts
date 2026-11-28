export type LayoutType = "vertical" | "classic" | "transverse" | "columns";

export type AssemblySizeType = "large" | "default" | "small";

export type LanguageType = "zh" | "en" | null;

/* UserState (适配 RuoYi) */
export interface UserInfo {
  userId?: number | string;
  userName?: string;
  nickName?: string;
  name?: string;
  avatar?: string;
  email?: string;
  phonenumber?: string;
  dept?: any;
  roles?: any[];
  [key: string]: any;
}

export interface UserState {
  token: string;
  userInfo: UserInfo;
  roles: string[];
  permissions: string[];
}

/* tabsMenuProps */
export interface TabsMenuProps {
  icon: string;
  title: string;
  path: string;
  name: string;
  close: boolean;
  isKeepAlive: boolean;
}

/* TabsState */
export interface TabsState {
  tabsMenuList: TabsMenuProps[];
}
