<template>
  <div class="table-box geeker-page">
    <ProTable
      :data="onlineList.slice((pageNum - 1) * pageSize, pageNum * pageSize)"
      row-key="tokenId"
      :loading="loading"
      :columns="geekerColumns"
      :pagination="false"
      @refresh="getList"
    >
      <template #search
        ><el-form label-suffix=" :" class="card table-search geeker-query" :model="queryParams" ref="queryRef" :inline="true">
          <el-form-item label="登录地址" prop="ipaddr">
            <el-input v-model="queryParams.ipaddr" placeholder="请输入登录地址" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="用户名称" prop="userName">
            <el-input v-model="queryParams.userName" placeholder="请输入用户名称" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item class="geeker-query-actions">
            <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
            <el-button icon="Refresh" @click="resetQuery">重置</el-button>
          </el-form-item>
        </el-form></template
      >
      <template #tableHeader></template>
      <template #geeker0="scope">
        <span>{{ (pageNum - 1) * pageSize + scope.$index + 1 }}</span>
      </template>
      <template #loginTime="scope">
        <span>{{ parseTime(scope.row.loginTime) }}</span>
      </template>
      <template #operation="scope">
        <el-button
          link
          type="primary"
          icon="Delete"
          @click="handleForceLogout(scope.row)"
          v-hasPermi="['monitor:online:forceLogout']"
          >强退</el-button
        >
      </template>
      <template #pagination
        ><pagination v-show="total > 0" :total="total" v-model:page="pageNum" v-model:limit="pageSize"
      /></template>
    </ProTable>
  </div>
</template>

<script setup name="Online">
import ProTable from "@/components/ProTable/index.vue";

import { ref, getCurrentInstance } from "vue";

import { forceLogout, list as initData } from "@/api/monitor/online";

const { proxy } = getCurrentInstance();

const onlineList = ref([]);
const loading = ref(true);
const total = ref(0);
const pageNum = ref(1);
const pageSize = ref(10);

const queryParams = ref({
  ipaddr: undefined,
  userName: undefined
});

/** 查询登录日志列表 */
function getList() {
  loading.value = true;
  initData(queryParams.value)
    .then(response => {
      onlineList.value = response.rows;
      total.value = response.total;
    })
    .catch(error => {
      console.error("加载列表失败", error);
    })
    .finally(() => {
      loading.value = false;
    });
}

/** 搜索按钮操作 */
function handleQuery() {
  pageNum.value = 1;
  getList();
}

/** 重置按钮操作 */
function resetQuery() {
  proxy.resetForm("queryRef");
  handleQuery();
}

/** 强退按钮操作 */
function handleForceLogout(row) {
  proxy.$modal
    .confirm('是否确认强退名称为"' + row.userName + '"的用户?')
    .then(function () {
      return forceLogout(row.tokenId);
    })
    .then(() => {
      getList();
      proxy.$modal.msgSuccess("删除成功");
    })
    .catch(() => {
      // 用户取消操作或接口错误已由统一请求层提示，无需继续提交。
    });
}

getList();

/** 使用 Geeker 原生列配置与列设置，业务插槽保留若依字段、权限和操作。 */
const geekerColumns = [
  { label: "序号", width: 50, align: "center", prop: "geeker0" },
  { prop: "tokenId", label: "会话编号", align: "center", minWidth: 120 },
  { prop: "userName", label: "登录名称", align: "center", minWidth: 120 },
  { prop: "deptName", label: "所属部门", align: "center", minWidth: 120 },
  { prop: "ipaddr", label: "主机", align: "center", minWidth: 120 },
  { prop: "loginLocation", label: "登录地点", align: "center", minWidth: 120 },
  { prop: "os", label: "操作系统", align: "center", minWidth: 120 },
  { prop: "browser", label: "浏览器", align: "center", minWidth: 120 },
  { prop: "loginTime", label: "登录时间", width: 180, align: "center" },
  { prop: "operation", label: "操作", align: "center", fixed: "right", width: 120 }
];
</script>
