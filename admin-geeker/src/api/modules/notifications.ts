import http from "@/api";
import type { ResultData } from "@/api/interface";

export interface HeaderNotice {
  noticeId: number;
  noticeTitle: string;
  noticeType: string;
  createTime: string;
  isRead: boolean;
  noticeContent?: string;
}

/** 顶部通知仅需登录，后台刷新不显示全屏 Loading。 */
export function listHeaderNotices(): Promise<ResultData<HeaderNotice[]> & { unreadCount?: number }> {
  return http.get<HeaderNotice[]>("/system/notice/listTop", {}, { loading: false });
}

/** 阅读已发布公告，不依赖公告管理权限。 */
export function getHeaderNotice(id: number) {
  return http.get<HeaderNotice>(`/system/notice/top/${id}`, {}, { loading: false });
}

export function readHeaderNotice(id: number) {
  return http.post("/system/notice/markRead", undefined, { params: { noticeId: id }, loading: false });
}

/** 后端列表只返回最近十条，因此批量操作只标记当前已加载的通知。 */
export function readLoadedNotices(ids: number[]) {
  return http.post("/system/notice/markReadAll", undefined, { params: { ids: ids.join(",") }, loading: false });
}
