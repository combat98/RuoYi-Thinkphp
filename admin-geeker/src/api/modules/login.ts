import http from "@/api";
import { PORT1 } from "@/api/config/servicePort";
import { Login } from "@/api/interface/index";

/**
 * @description 获取验证码
 * @returns Promise<ResultData<Login.ResCaptcha>>
 */
export const getCodeImgApi = () => {
  return http.get<Login.ResCaptcha>(PORT1 + `/captchaImage`, {}, { loading: false, cancel: false, headers: { isToken: false } });
};

/**
 * @description 用户登录
 * @param params Login.ReqLoginForm
 * @returns Promise<ResultData<Login.ResLogin>>
 */
export const loginApi = (params: Login.ReqLoginForm) => {
  return http.post<Login.ResLogin>(PORT1 + `/login`, params, { loading: false, headers: { isToken: false } });
};

/**
 * @description 获取用户详细信息（包含用户基本信息、roles 角色列表、permissions 权限标识列表）
 * @returns Promise<ResultData<Login.ResUserInfo>>
 */
export const getInfoApi = () => {
  return http.get<Login.ResUserInfo>(PORT1 + `/getInfo`, {}, { loading: false });
};

/**
 * @description 获取若依后端动态路由（可按业务模块过滤）
 * @returns Promise<ResultData<any[]>>
 */
export const getRoutersApi = (moduleCode?: string) => {
  return http.get<any[]>(
    PORT1 + `/getRouters`,
    moduleCode ? { moduleCode } : {},
    { loading: false }
  );
};

/** 当前用户可访问的业务模块 */
export const getModulesApi = () => {
  return http.get<any[]>(PORT1 + `/getModules`, {}, { loading: false });
};

/** 菜单只取后端授权结果，失败或空菜单均不回退演示权限。 */
export const getAuthMenuListApi = getRoutersApi;

/**
 * @description 用户退出登录
 */
export const logoutApi = () => {
  return http.post(PORT1 + `/logout`);
};
