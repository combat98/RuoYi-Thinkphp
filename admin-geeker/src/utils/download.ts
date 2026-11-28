/** 优先使用后端附件名，兼容若依 Java 的 XLSX 与 Laravel 的 CSV 导出。 */
export function resolveDownloadFilename(fallback: string, disposition = "", contentType = "") {
  const encoded = disposition.match(/(?:^|;)\s*filename\*\s*=\s*(?:UTF-8'')?([^;]+)/i);
  const plain = disposition.match(/(?:^|;)\s*filename\s*=\s*("[^"]*"|[^;]+)/i);
  const value = (encoded?.[1] || plain?.[1] || "").trim().replace(/^"|"$/g, "");
  if (value) {
    let decoded = value;
    try {
      decoded = decodeURIComponent(value);
    } catch {
      // 部分服务返回未经编码的百分号，保留原名，避免下载被文件名解析中断。
    }
    const name = decoded
      .split(/[\\/]/)
      .pop()
      ?.replace(/[\u0000-\u001f]/g, "");
    if (name && name !== "." && name !== "..") return name;
  }
  if (contentType.toLowerCase().includes("text/csv")) return fallback.replace(/\.(xlsx?|csv)$/i, "") + ".csv";
  return fallback;
}
