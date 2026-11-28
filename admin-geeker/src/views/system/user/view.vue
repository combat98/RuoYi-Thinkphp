<template>
  <el-drawer v-model="visible" title="用户详情" size="min(620px, 100vw)" class="geeker-form-drawer" :before-close="handleClose">
    <!-- 复用请求层的全屏提示，不重复显示详情区域的加载圈。 -->
    <el-descriptions :aria-busy="loading" :column="1" border>
      <el-descriptions-item label="登录账号">{{ info.userName || "—" }}</el-descriptions-item>
      <el-descriptions-item label="用户昵称">{{ info.nickName || "—" }}</el-descriptions-item>
      <el-descriptions-item label="所属部门">{{ info.dept?.deptName || "—" }}</el-descriptions-item>
      <el-descriptions-item label="手机号码">{{ info.phonenumber || "—" }}</el-descriptions-item>
      <el-descriptions-item label="电子邮箱">{{ info.email || "—" }}</el-descriptions-item>
      <el-descriptions-item label="性别">{{ sexLabel }}</el-descriptions-item>
      <el-descriptions-item label="状态"
        ><el-tag :type="String(info.status) === '0' ? 'success' : 'danger'">{{
          String(info.status) === "0" ? "启用" : "停用"
        }}</el-tag></el-descriptions-item
      >
      <el-descriptions-item label="岗位">{{ postNames || "—" }}</el-descriptions-item>
      <el-descriptions-item label="角色">{{ roleNames || "—" }}</el-descriptions-item>
      <el-descriptions-item label="创建者">{{ info.createBy || "—" }}</el-descriptions-item>
      <el-descriptions-item label="创建时间">{{ info.createTime || "—" }}</el-descriptions-item>
      <el-descriptions-item label="更新者">{{ info.updateBy || "—" }}</el-descriptions-item>
      <el-descriptions-item label="更新时间">{{ info.updateTime || "—" }}</el-descriptions-item>
      <el-descriptions-item label="最后登录 IP">{{ info.loginIp || "—" }}</el-descriptions-item>
      <el-descriptions-item label="最后登录时间">{{ info.loginDate || "—" }}</el-descriptions-item>
      <el-descriptions-item label="备注">{{ info.remark || "—" }}</el-descriptions-item>
    </el-descriptions>
    <template #footer><el-button @click="handleClose">关闭</el-button></template>
  </el-drawer>
</template>

<script setup>
import { ref, reactive, computed } from "vue";
import { useDict } from "@/utils/dict";
import { selectDictLabel } from "@/utils/ruoyi";

import { getUser } from "@/api/system/user";

const visible = ref(false);
const loading = ref(false);
const info = reactive({});
const postOptions = ref([]);
const roleOptions = ref([]);

const { sys_user_sex } = useDict("sys_user_sex");

const sexLabel = computed(() => selectDictLabel(sys_user_sex.value, info.sex) || "-");

const postNames = computed(() => {
  if (!postOptions.value.length || !info.postIds) return "";
  return (
    postOptions.value
      .filter(p => info.postIds?.includes(p.postId))
      .map(p => p.postName)
      .join("、") || ""
  );
});

const roleNames = computed(() => {
  if (!roleOptions.value.length || !info.roleIds) return "";
  return (
    roleOptions.value
      .filter(r => info.roleIds?.includes(r.roleId))
      .map(r => r.roleName)
      .join("、") || ""
  );
});

const open = async userId => {
  visible.value = true;
  loading.value = true;
  try {
    const res = await getUser(userId);
    Object.assign(info, res.data || {});
    postOptions.value = res.posts || [];
    roleOptions.value = res.roles || [];
    info.postIds = res.postIds || [];
    info.roleIds = res.roleIds || [];
  } catch (error) {
    console.error("获取用户信息失败:", error);
  } finally {
    loading.value = false;
  }
};

function handleClose() {
  visible.value = false;
}

defineExpose({
  open
});
</script>
