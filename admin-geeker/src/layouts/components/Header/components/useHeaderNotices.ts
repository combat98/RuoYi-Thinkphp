import { computed, ref } from "vue";

import { getHeaderNotice, listHeaderNotices, readHeaderNotice, readLoadedNotices } from "@/api/modules/notifications";
import type { HeaderNotice } from "@/api/modules/notifications";

/** 顶部通知使用服务端未读总数，写入成功才改变已读状态，避免操作失败后误消红点。 */
export function useHeaderNotices() {
  const notices = ref<HeaderNotice[]>([]);
  const unread = ref(0);
  const loading = ref(false);
  const opening = ref(false);
  const marking = ref(false);
  const error = ref("");
  const busy = computed(() => loading.value || opening.value || marking.value);
  const unreadLoaded = computed(() => notices.value.filter(item => !item.isRead));

  async function load() {
    if (busy.value) return;
    loading.value = true;
    try {
      const response = await listHeaderNotices();
      if (!Array.isArray(response.data)) throw new Error("通知列表格式错误");
      notices.value = response.data.map(item => ({
        ...item,
        isRead: item.isRead === true || String(item.isRead) === "1" || String(item.isRead) === "true"
      }));
      const count = Number(response.unreadCount);
      unread.value = Number.isFinite(count) && count >= 0 ? count : unreadLoaded.value.length;
      error.value = "";
    } catch {
      error.value = "通知加载失败，请点击刷新重试";
    } finally {
      loading.value = false;
    }
  }

  /** 详情读取成功才尝试标记已读；保存失败仍允许阅读，并保留未读数与重试入口。 */
  async function preview(item: HeaderNotice) {
    if (busy.value || !item.noticeId) return null;
    opening.value = true;
    try {
      const response = await getHeaderNotice(item.noticeId);
      if (!response.data) throw new Error("公告详情为空");
      if (!item.isRead) {
        try {
          await readHeaderNotice(item.noticeId);
          item.isRead = true;
          unread.value = Math.max(0, unread.value - 1);
          error.value = "";
        } catch {
          error.value = "公告已打开，但已读状态保存失败，可再次点击重试";
        }
      }
      return { ...response.data, noticeContent: response.data.noticeContent ?? "" };
    } catch {
      error.value = "公告详情加载失败，请稍后重试";
      return null;
    } finally {
      opening.value = false;
    }
  }

  async function markLoadedRead() {
    if (busy.value || !unreadLoaded.value.length) return;
    const pending = [...unreadLoaded.value];
    marking.value = true;
    try {
      await readLoadedNotices(pending.map(item => item.noticeId));
      pending.forEach(item => (item.isRead = true));
      // 总数可能大于当前十条，不能直接清零。
      unread.value = Math.max(0, unread.value - pending.length);
      error.value = "";
    } catch {
      error.value = "标记已读失败，请稍后重试";
    } finally {
      marking.value = false;
    }
  }

  return { notices, unread, loading, busy, error, unreadLoaded, load, preview, markLoadedRead };
}
