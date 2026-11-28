import { defineStore } from "pinia";
import { computed, ref, watch } from "vue";

import { resolveAvatarUrl } from "@/utils/avatar";
import { clearModuleCode } from "@/utils/module";
import { syncSwaggerAuthCookie } from "@/utils/swagger-auth";

import type { UserInfo } from "@/stores/interface";

export const useUserStore = defineStore(
  "geeker-user",
  () => {
    const token = ref<string>("");
    // 同步执行，确保登录跳转、持久化恢复后首次加载 Swagger iframe 就具备认证。
    watch(token, syncSwaggerAuthCookie, { immediate: true, flush: "sync" });
    const setToken = (newToken: string) => {
      token.value = newToken;
    };

    const userInfo = ref<UserInfo>({ name: "RuoYi Admin", nickName: "管理员" });
    const setUserInfo = (newUserInfo: UserInfo) => {
      userInfo.value = { ...userInfo.value, ...newUserInfo };
    };

    // 个人中心与顶部头像统一读取、更新同一份用户资料。
    const avatar = computed({
      get: () => resolveAvatarUrl(userInfo.value.avatar),
      set: (value: string) => {
        userInfo.value.avatar = value.trim();
      }
    });

    const roles = ref<string[]>([]);
    const setRoles = (newRoles: string[]) => {
      roles.value = newRoles;
    };

    const permissions = ref<string[]>([]);
    const setPermissions = (newPermissions: string[]) => {
      permissions.value = newPermissions;
    };

    const resetUser = () => {
      token.value = "";
      userInfo.value = { name: "RuoYi Admin", nickName: "管理员" };
      roles.value = [];
      permissions.value = [];
      clearModuleCode();
    };

    return {
      token,
      avatar,
      userInfo,
      roles,
      permissions,
      setToken,
      setUserInfo,
      setRoles,
      setPermissions,
      resetUser
    };
  },
  {
    persist: {
      key: "geeker-user",
      storage: localStorage
    }
  }
);
