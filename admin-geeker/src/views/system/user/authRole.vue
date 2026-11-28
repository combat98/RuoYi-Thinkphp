<template>
  <div class="table-box geeker-page">
    <section class="card mb10">
      <h4 class="form-header h4">基本信息</h4>
      <el-form label-suffix=" :" :model="form" label-width="100px">
        <el-row>
          <el-col :span="8" :offset="2">
            <el-form-item label="用户昵称" prop="nickName">
              <el-input v-model="form.nickName" disabled />
            </el-form-item>
          </el-col>
          <el-col :span="8" :offset="2">
            <el-form-item label="登录账号" prop="userName">
              <el-input v-model="form.userName" disabled />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
    </section>
    <ProTable
      row-key="roleId"
      @row-click="clickRow"
      ref="roleRef"
      @selection-change="handleSelectionChange"
      :data="roles.slice((pageNum - 1) * pageSize, pageNum * pageSize)"
      :loading="loading"
      :columns="geekerColumns"
      :pagination="false"
      @refresh="getList"
    >
      <template #tableHeader><strong>角色列表</strong></template>
      <template #geeker0="scope">
        <span>{{ (pageNum - 1) * pageSize + scope.$index + 1 }}</span>
      </template>
      <template #createTime="scope">
        <span>{{ parseTime(scope.row.createTime) }}</span>
      </template>
      <template #pagination
        ><pagination v-show="total > 0" :total="total" v-model:page="pageNum" v-model:limit="pageSize"
      /></template>
    </ProTable>

    <div class="card geeker-action-footer">
      <el-button @click="close">返回</el-button>
      <el-button type="primary" @click="submitForm">保存授权</el-button>
    </div>
  </div>
</template>

<script setup name="AuthRole">
import ProTable from "@/components/ProTable/index.vue";

import { ref, nextTick, getCurrentInstance } from "vue";
import { useRoute } from "vue-router";

import { getAuthRole, updateAuthRole } from "@/api/system/user";

const route = useRoute();
const { proxy } = getCurrentInstance();

const loading = ref(true);
const total = ref(0);
const pageNum = ref(1);
const pageSize = ref(10);
const roleIds = ref([]);
const roles = ref([]);
const form = ref({
  nickName: undefined,
  userName: undefined,
  userId: undefined
});

/** 单击选中行数据 */
function clickRow(row) {
  if (checkSelectable(row)) {
    proxy.$refs["roleRef"].element.toggleRowSelection(row);
  }
}

/** 多选框选中数据 */
function handleSelectionChange(selection) {
  roleIds.value = selection.map(item => item.roleId);
}

// 检查角色状态
function checkSelectable(row) {
  return row.status === "0" ? true : false;
}

/** 关闭按钮 */
function close() {
  const obj = { path: "/system/user" };
  proxy.$tab.closeOpenPage(obj);
}

/** 提交按钮 */
function submitForm() {
  const userId = form.value.userId;
  const rIds = roleIds.value.join(",");
  updateAuthRole({ userId: userId, roleIds: rIds }).then(() => {
    proxy.$modal.msgSuccess("授权成功");
    close();
  });
}

/** 刷新角色列表时保留后端勾选状态，与 Geeker 表格刷新入口保持一致。 */
function getList() {
  const userId = route.params && route.params.userId;
  if (userId) {
    loading.value = true;
    getAuthRole(userId)
      .then(response => {
        form.value = response.user;
        roles.value = response.roles;
        total.value = roles.value.length;
        nextTick(() => {
          const table = proxy.$refs.roleRef?.element;
          if (!table) return;
          // 刷新时按服务端标记显式选中，避免反复刷新把已选角色反向取消。
          table.clearSelection();
          roles.value.filter(row => row.flag).forEach(row => table.toggleRowSelection(row, true));
        });
      })
      .catch(error => {
        console.error("加载用户授权角色失败", error);
      })
      .finally(() => {
        loading.value = false;
      });
  }
}
getList();

/** 使用 Geeker 原生列配置与列设置，业务插槽保留若依字段、权限和操作。 */
const geekerColumns = [
  { label: "序号", width: 55, align: "center", prop: "geeker0" },
  { type: "selection", width: 55, selectable: checkSelectable },
  { prop: "roleId", label: "角色编号", align: "center", minWidth: 120 },
  { prop: "roleName", label: "角色名称", align: "center", minWidth: 120 },
  { prop: "roleKey", label: "权限字符", align: "center", minWidth: 120 },
  { prop: "createTime", label: "创建时间", width: 180, align: "center" }
];
</script>
