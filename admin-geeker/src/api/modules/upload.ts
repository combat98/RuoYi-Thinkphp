import http from "@/api";
import { PORT1 } from "@/api/config/servicePort";
import { Upload } from "@/api/interface/index";

/**
 * @description 文件上传
 * @param params FormData
 * @returns Promise<Upload.ResFileUrl>
 */
export const uploadImg = (params: FormData) => {
  return uploadFile(params);
};

/** 统一转换若依顶层上传结果，保留 Geeker 上传组件使用的 data.fileUrl 契约。 */
const uploadFile = async (params: FormData) => {
  const result = await http.post<Upload.ResFileUrl>(PORT1 + `/common/upload`, params, { cancel: false });
  return { ...result, data: { ...result.data, fileUrl: (result as any).url || result.data?.fileUrl || result.data?.url } };
};

/**
 * @description 视频上传
 * @param params FormData
 * @returns Promise<Upload.ResFileUrl>
 */
export const uploadVideo = (params: FormData) => {
  return uploadFile(params);
};
