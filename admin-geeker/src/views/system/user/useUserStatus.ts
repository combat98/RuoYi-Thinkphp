import { ref } from "vue";

interface StatusUser {
  userId?: number | string;
  userName?: string;
  nickName?: string;
  status?: number | string;
}

interface UserStatusActions {
  confirm: (message: string) => Promise<unknown>;
  changeStatus: (userId: number | string, status: string) => Promise<unknown>;
  onSuccess: (message: string) => void;
}

/** 用户开关先确认并保存，成功后由 el-switch 更新值；取消或请求失败保持原状态。 */
export function useUserStatus(actions: UserStatusActions) {
  const statusLoading = ref<Record<string, boolean>>({});

  async function handleStatusChange(row: StatusUser): Promise<boolean> {
    const userId = row.userId;
    if (userId === undefined || userId === null || String(userId).trim() === "") return false;
    const currentStatus = String(row.status);
    if (!["0", "1"].includes(currentStatus)) return false;
    const key = String(userId);
    // 同一行等待确认或保存期间不重复提交；空的列结构占位行也不能进入此流程。
    if (statusLoading.value[key]) return false;
    const nextStatus = currentStatus === "0" ? "1" : "0";
    const action = nextStatus === "0" ? "启用" : "停用";
    const name = row.userName?.trim() || row.nickName?.trim() || `编号 ${key}`;
    statusLoading.value[key] = true;
    try {
      await actions.confirm(`确认${action}用户「${name}」？`);
      await actions.changeStatus(userId, nextStatus);
      actions.onSuccess(`${action}成功`);
      return true;
    } catch {
      // 用户取消不产生错误提示；接口错误由统一请求层提示，开关通过 false 保持原值。
      return false;
    } finally {
      delete statusLoading.value[key];
    }
  }

  return { statusLoading, handleStatusChange };
}
