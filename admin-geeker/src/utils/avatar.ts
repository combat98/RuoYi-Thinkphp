import defaultAvatar from "@/assets/images/avatar.gif";

/** 兼容若依相对路径和完整图片地址，避免已带代理前缀的地址被重复拼接。 */
export function resolveAvatarUrl(value?: string, baseUrl = import.meta.env.VITE_API_URL): string {
  const avatar = value?.trim();
  if (!avatar) return defaultAvatar;
  if (/^(https?:|data:|blob:|\/\/)/i.test(avatar)) return avatar;
  const prefix = baseUrl.replace(/\/+$/, "");
  if (prefix && (avatar === prefix || avatar.startsWith(`${prefix}/`))) return avatar;
  return `${prefix}/${avatar.replace(/^\/+/, "")}`;
}

/** 失效图片回退到本地头像，默认图片自身失败时不循环重试。 */
export function handleAvatarError(event: Event): void {
  const image = event.currentTarget as HTMLImageElement | null;
  if (image && image.getAttribute("src") !== defaultAvatar) image.src = defaultAvatar;
}
