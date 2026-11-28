import type { AxiosRequestConfig } from "axios";
import { ElMessage } from "element-plus";
import { saveAs } from "file-saver";
import qs from "qs";

import http from "@/api";
import { resolveDownloadFilename } from "@/utils/download";

export interface RuoYiRequestConfig extends AxiosRequestConfig {
  returnResponse?: boolean;
}

/** 若依业务 API 的兼容入口，复用 Geeker 拦截器，避免产生第二套认证状态。 */
export default function request(config: RuoYiRequestConfig): Promise<any> {
  return http.service.request(config);
}

/** 导出接口使用表单编码；后端返回 JSON 错误时必须提示，不能保存成损坏的文件。 */
export async function saveDownload(data: Blob, filename: string) {
  if (data.type.includes("json")) {
    const error = JSON.parse(await data.text());
    ElMessage.error(error.msg || "下载失败");
    throw new Error(error.msg || "下载失败");
  }
  saveAs(data, filename);
}

/** 保留下载响应头，避免把后端的 CSV 内容保存成 XLSX 扩展名。 */
export async function downloadFile(config: RuoYiRequestConfig, filename: string) {
  const response = await request({ ...config, responseType: "blob", returnResponse: true });
  const resolvedName = resolveDownloadFilename(
    filename,
    response.headers["content-disposition"],
    response.headers["content-type"]
  );
  await saveDownload(response.data, resolvedName);
}

/** 下载若依导出文件，并保留嵌套日期范围参数的方括号格式。 */
export async function download(url: string, params: object, filename: string, config: AxiosRequestConfig = {}) {
  await downloadFile(
    {
      url,
      method: "post",
      data: qs.stringify(params, { arrayFormat: "repeat" }),
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      ...config
    },
    filename
  );
}
