import axios, { AxiosError, AxiosInstance, AxiosRequestConfig, AxiosResponse, InternalAxiosRequestConfig } from "axios";
import { ElMessage } from "element-plus";
import qs from "qs";

import { ResultData } from "@/api/interface";
import { showFullScreenLoading, tryHideFullScreenLoading } from "@/components/Loading/fullScreen";
import { LOGIN_URL } from "@/config";
import { ResultEnum } from "@/enums/httpEnum";
import router from "@/routers";
import { useUserStore } from "@/stores/modules/user";

import { AxiosCanceler } from "./helper/axiosCancel";
import { checkStatus } from "./helper/checkStatus";

export interface CustomAxiosRequestConfig extends InternalAxiosRequestConfig {
  loading?: boolean;
  cancel?: boolean;
  returnResponse?: boolean;
}

const config = {
  // 默认地址请求地址，可在 .env.** 文件中修改
  baseURL: import.meta.env.VITE_API_URL as string,
  // 设置超时时间
  timeout: ResultEnum.TIMEOUT as number,
  // Spring 接收 params[beginTime] 等嵌套参数，不兼容 Axios 默认点号格式。
  paramsSerializer: (params: object) => qs.stringify(params, { arrayFormat: "repeat" }),
  // 跨域时候允许携带凭证
  withCredentials: true
};

const axiosCanceler = new AxiosCanceler();

class RequestHttp {
  service: AxiosInstance;
  public constructor(config: AxiosRequestConfig) {
    // instantiation
    this.service = axios.create(config);

    /**
     * @description 请求拦截器
     * 客户端发送请求 -> [请求拦截器] -> 服务器
     * token校验(JWT) : 接受服务器返回的 token,存储到 vuex/pinia/本地储存当中
     */
    this.service.interceptors.request.use(
      (config: CustomAxiosRequestConfig) => {
        const userStore = useUserStore();
        // 默认保留独立请求，避免并发加载字典、菜单时相互取消；可显式启用取消。
        config.cancel ??= false;
        if (config.cancel) axiosCanceler.addPending(config);
        // 当前请求不需要显示 loading，在 api 服务中通过指定的第三个参数: { loading: false } 来控制
        config.loading ??= true;
        if (config.loading) showFullScreenLoading();
        if (config.headers && typeof config.headers.set === "function") {
          // 若依标准 Token 传递方式
          if (userStore.token && config.headers.get("isToken") !== false) {
            config.headers.set("Authorization", `Bearer ${userStore.token}`);
          }
        }
        config.headers.delete("isToken");
        return config;
      },
      (error: AxiosError) => {
        return Promise.reject(error);
      }
    );

    /**
     * @description 响应拦截器
     *  服务器换返回信息 -> [拦截统一处理] -> 客户端JS获取到信息
     */
    this.service.interceptors.response.use(
      (response: AxiosResponse & { config: CustomAxiosRequestConfig }) => {
        const { data, config } = response;

        const userStore = useUserStore();
        if (config.cancel) axiosCanceler.removePending(config);
        if (config.loading) tryHideFullScreenLoading();

        // 二进制流直接返回
        if (config.responseType === "blob" || config.responseType === "arraybuffer") {
          // 下载场景需要响应头确定真实文件名，普通业务请求保持原有返回结构。
          return config.returnResponse ? response : data;
        }

        // 若依状态码判定（未设置 code 时默认成功 200）
        const code = data?.code !== undefined ? Number(data.code) : ResultEnum.SUCCESS;

        // 登录失效
        if (code === ResultEnum.OVERDUE) {
          userStore.resetUser();
          router.replace(LOGIN_URL);
          ElMessage.error(data.msg || "登录状态已过期，请重新登录");
          return Promise.reject(data);
        }
        // 全局错误信息拦截
        if (code !== ResultEnum.SUCCESS) {
          ElMessage.error(data.msg || "系统未知错误");
          return Promise.reject(data);
        }
        // 成功请求
        return data;
      },
      async (error: AxiosError) => {
        const { response } = error;
        if ((error.config as CustomAxiosRequestConfig)?.loading) tryHideFullScreenLoading();
        if (error.code === "ERR_CANCELED") return Promise.reject(error);
        if (response?.status === 401) {
          useUserStore().resetUser();
          router.replace(LOGIN_URL);
        }
        // 请求超时 && 网络错误单独判断，没有 response
        if (error.message.indexOf("timeout") !== -1) ElMessage.error("请求超时！请您稍后重试");
        if (error.message.indexOf("Network Error") !== -1) ElMessage.error("网络错误！请您稍后重试");
        // 根据服务器响应的错误状态码，做不同的处理
        if (response) checkStatus(response.status);
        // 服务器结果都没有返回(可能服务器错误可能客户端断网)，断网处理:可以跳转到断网页面
        if (!window.navigator.onLine) router.replace("/500");
        return Promise.reject(error);
      }
    );
  }

  /**
   * @description 常用请求方法封装
   */
  get<T>(url: string, params?: object, _object = {}): Promise<ResultData<T>> {
    return this.service.get(url, { params, ..._object });
  }
  post<T>(url: string, params?: object | string, _object = {}): Promise<ResultData<T>> {
    return this.service.post(url, params, _object);
  }
  put<T>(url: string, params?: object, _object = {}): Promise<ResultData<T>> {
    return this.service.put(url, params, _object);
  }
  delete<T>(url: string, params?: any, _object = {}): Promise<ResultData<T>> {
    return this.service.delete(url, { params, ..._object });
  }
  download(url: string, params?: object, _object = {}): Promise<BlobPart> {
    return this.service.post(url, params, { ..._object, responseType: "blob" });
  }
}

export default new RequestHttp(config);
