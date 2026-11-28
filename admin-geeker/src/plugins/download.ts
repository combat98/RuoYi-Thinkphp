import { saveAs } from "file-saver";

import { downloadFile } from "@/utils/request";

/** 代码生成压缩包和通用附件下载复用统一认证、错误处理。 */
export default {
  saveAs,
  async zip(url: string, filename: string) {
    await downloadFile({ url, method: "get" }, filename);
  },
  async name(name: string, isDelete = true) {
    await downloadFile({ url: "/common/download", params: { fileName: name, delete: isDelete } }, name);
  },
  async resource(resource: string) {
    await downloadFile({ url: "/common/download/resource", params: { resource } }, resource.split("/").pop() || "download");
  }
};
