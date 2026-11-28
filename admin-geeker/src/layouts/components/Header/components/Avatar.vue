<template>
  <el-dropdown trigger="click">
    <div class="avatar">
      <img :src="avatarUrl" alt="avatar" @error="handleAvatarError" />
    </div>
    <template #dropdown>
      <el-dropdown-menu>
        <el-dropdown-item @click="router.push('/user/profile')">
          <el-icon><User /></el-icon>{{ $t("header.personalData") }}
        </el-dropdown-item>
        <el-dropdown-item @click="router.push('/user/profile/resetPwd')">
          <el-icon><Edit /></el-icon>{{ $t("header.changePassword") }}
        </el-dropdown-item>
        <el-dropdown-item divided @click="logout">
          <el-icon><SwitchButton /></el-icon>{{ $t("header.logout") }}
        </el-dropdown-item>
      </el-dropdown-menu>
    </template>
  </el-dropdown>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { ElMessage, ElMessageBox } from "element-plus";
import { useRouter } from "vue-router";

import { logoutApi } from "@/api/modules/login";
import { LOGIN_URL } from "@/config";
import { useUserStore } from "@/stores/modules/user";
import { handleAvatarError } from "@/utils/avatar";

const router = useRouter();
const userStore = useUserStore();

const avatarUrl = computed(() => userStore.avatar);

// 退出登录
const logout = () => {
  ElMessageBox.confirm("您是否确认退出登录?", "温馨提示", {
    confirmButtonText: "确定",
    cancelButtonText: "取消",
    type: "warning"
  }).then(async () => {
    // 1.执行退出登录接口
    try {
      await logoutApi();
    } catch (e) {
      console.warn("退出登录接口调用失败", e);
    }

    // 2.清除 Token 与用户信息
    userStore.resetUser();

    // 3.重定向到登陆页
    router.replace(LOGIN_URL);
    ElMessage.success("退出登录成功！");
  });
};
</script>

<style scoped lang="scss">
.avatar {
  width: 40px;
  height: 40px;
  overflow: hidden;
  cursor: pointer;
  border-radius: 50%;
  img {
    width: 100%;
    height: 100%;
  }
}
</style>
