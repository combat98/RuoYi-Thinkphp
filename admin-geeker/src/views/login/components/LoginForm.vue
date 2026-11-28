<template>
  <el-form ref="loginFormRef" :model="loginForm" :rules="loginRules" size="large">
    <el-form-item prop="username">
      <el-input v-model="loginForm.username" placeholder="请输入用户名" clearable>
        <template #prefix>
          <el-icon class="el-input__icon">
            <user />
          </el-icon>
        </template>
      </el-input>
    </el-form-item>
    <el-form-item prop="password">
      <el-input v-model="loginForm.password" type="password" placeholder="请输入密码" show-password autocomplete="new-password">
        <template #prefix>
          <el-icon class="el-input__icon">
            <lock />
          </el-icon>
        </template>
      </el-input>
    </el-form-item>
    <el-form-item prop="code" v-if="captchaEnabled">
      <div class="login-code-wrapper">
        <el-input v-model="loginForm.code" placeholder="请输入验证码" autocomplete="off">
          <template #prefix>
            <el-icon class="el-input__icon">
              <circle-check />
            </el-icon>
          </template>
        </el-input>
        <button type="button" class="login-code-img" title="点击刷新验证码" @click="getCode">
          <img v-if="codeUrl" :src="codeUrl" alt="验证码" />
          <span v-else class="loading-code">{{ captchaError ? "点击重试" : "获取中..." }}</span>
        </button>
      </div>
    </el-form-item>
    <div class="login-options">
      <el-checkbox v-model="loginForm.rememberMe">记住账号</el-checkbox>
    </div>
  </el-form>
  <div class="login-btn">
    <el-button :icon="CircleClose" round size="large" @click="resetForm(loginFormRef)"> 重置 </el-button>
    <el-button :icon="UserFilled" round size="large" type="primary" :loading="loading" @click="login(loginFormRef)">
      登录
    </el-button>
  </div>
</template>

<script setup lang="ts">
import { CircleCheck, CircleClose, Lock, User, UserFilled } from "@element-plus/icons-vue";
import type { ElForm } from "element-plus";
import { ElMessage, ElNotification } from "element-plus";
import { onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";

import { Login } from "@/api/interface";
import { getCodeImgApi, loginApi } from "@/api/modules/login";
import { HOME_URL } from "@/config";
import { initDynamicRouter } from "@/routers/modules/dynamicRouter";
import { useKeepAliveStore } from "@/stores/modules/keepAlive";
import { useTabsStore } from "@/stores/modules/tabs";
import { useUserStore } from "@/stores/modules/user";
import { getTimeState } from "@/utils";
import { getStoredAccount, saveStoredAccount } from "./useRememberAccount";

const router = useRouter();
const route = useRoute();
const userStore = useUserStore();
const tabsStore = useTabsStore();
const keepAliveStore = useKeepAliveStore();

type FormInstance = InstanceType<typeof ElForm>;
const loginFormRef = ref<FormInstance>();

const loading = ref(false);
const captchaEnabled = ref(false);
const codeUrl = ref("");
const captchaError = ref(false);

const storedAccount = getStoredAccount();
const loginForm = reactive<Login.ReqLoginForm>({
  username: storedAccount.username,
  password: storedAccount.password,
  code: "",
  uuid: "",
  rememberMe: storedAccount.rememberMe
});

const loginRules = reactive({
  username: [{ required: true, message: "请输入用户名", trigger: "blur" }],
  password: [{ required: true, message: "请输入密码", trigger: "blur" }],
  code: [{ required: true, message: "请输入验证码", trigger: "change" }]
});

// 获取验证码
const getCode = async () => {
  captchaError.value = false;
  try {
    const res: any = await getCodeImgApi();
    const data = res?.data !== undefined ? res.data : res;
    captchaEnabled.value = data?.captchaEnabled === undefined ? true : Boolean(data.captchaEnabled);
    if (captchaEnabled.value && data?.img) {
      codeUrl.value = "data:image/gif;base64," + data.img;
      loginForm.uuid = data.uuid || "";
      loginForm.code = "";
    }
  } catch (error) {
    console.warn("获取验证码异常或后端未开启验证码：", error);
    captchaError.value = true;
    codeUrl.value = "";
    captchaEnabled.value = true;
  }
};

// 执行登录
const login = (formEl: FormInstance | undefined) => {
  if (!formEl) return;
  formEl.validate(async valid => {
    if (!valid) return;
    loading.value = true;
    try {
      const submitParams: Login.ReqLoginForm = {
        username: loginForm.username.trim(),
        password: loginForm.password,
        code: captchaEnabled.value ? loginForm.code : undefined,
        uuid: captchaEnabled.value ? loginForm.uuid : undefined
      };

      // 1. 调用登录接口
      const res: any = await loginApi(submitParams);
      const resData = res?.data !== undefined ? res.data : res;
      const token = resData?.token || resData?.access_token || "";

      if (!token) throw new Error("登录接口未返回 Token");
      userStore.resetUser();
      userStore.setToken(token);

      // 持久化或清除记住的账号密码
      saveStoredAccount({
        username: submitParams.username,
        password: submitParams.password,
        rememberMe: Boolean(loginForm.rememberMe)
      });

      // 2. 初始化动态路由与权限
      await initDynamicRouter();

      // 3. 清空 tabs、keepAlive 数据
      tabsStore.setTabs([]);
      keepAliveStore.setKeepAliveName([]);

      // 4. 跳转首页
      const redirect = typeof route.query.redirect === "string" ? route.query.redirect : "";
      await router.push(
        redirect.startsWith("/") && !redirect.startsWith("//") && !redirect.startsWith("/login") ? redirect : HOME_URL
      );

      ElNotification({
        title: getTimeState(),
        message: `欢迎登录 ${import.meta.env.VITE_GLOB_APP_TITLE}`,
        type: "success",
        duration: 3000
      });
    } catch (error) {
      if (error instanceof Error) ElMessage.error(error.message);
      // 登录失败刷新验证码
      if (captchaEnabled.value) {
        getCode();
      }
    } finally {
      loading.value = false;
    }
  });
};

// 重置表单
const resetForm = (formEl: FormInstance | undefined) => {
  if (!formEl) return;
  formEl.resetFields();
  loginForm.username = "";
  loginForm.password = "";
  loginForm.code = "";
  loginForm.rememberMe = false;
};

/** 只注册当前登录组件的按键处理，卸载后移除，避免覆盖其他页面监听器。 */
const handleEnter = (event: KeyboardEvent) => {
  if (event.key === "Enter" && !event.isComposing && !loading.value) login(loginFormRef.value);
};
onMounted(() => {
  getCode();
  document.addEventListener("keydown", handleEnter);
});
onBeforeUnmount(() => {
  document.removeEventListener("keydown", handleEnter);
});
</script>

<style scoped lang="scss">
@use "../index";
:deep(.el-input) {
  --el-input-height: 48px;

  height: 48px;
  font-size: 16px;
  .el-input__wrapper {
    padding: 1px 16px;
  }
  .el-input__inner {
    font-size: 16px;
    &::placeholder {
      font-size: 15px;
    }
  }
  .el-input__icon {
    font-size: 18px;
  }
}
.login-code-wrapper {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  .el-input {
    flex: 1;
  }
  .login-code-img {
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 120px;
    height: 48px;
    padding: 0;
    overflow: hidden;
    cursor: pointer;
    background: #f5f7fa;
    border: 1px solid var(--el-border-color);
    border-radius: var(--el-border-radius-base);
    img {
      width: 100%;
      height: 100%;
      object-fit: fill;
    }
    .loading-code {
      font-size: 13px;
      color: #909399;
    }
  }
}
.login-options {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: -6px;
  margin-bottom: 20px;
}
</style>
