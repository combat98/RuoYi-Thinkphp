<template>
  <el-dialog v-model="visible" :title="`「${noticeTitle}」已读用户`" width="760px" top="6vh" append-to-body @close="handleClose">
    <ProTable
      :data="userList"
      size="small"
      stripe
      height="340px"
      row-key="userId"
      :loading="loading"
      :columns="geekerColumns"
      :pagination="false"
      @refresh="getList"
    >
      <template #search
        ><el-form
          label-suffix=" :"
          class="card table-search geeker-query"
          ref="queryRef"
          :model="queryParams"
          size="small"
          :inline="true"
          style="margin-bottom: 4px"
        >
          <el-form-item prop="searchValue">
            <el-input
              v-model="queryParams.searchValue"
              placeholder="登录名称 / 用户名称"
              clearable
              :prefix-icon="Search"
              @keyup.enter="handleQuery"
              @clear="handleQuery"
            />
          </el-form-item>
          <el-form-item class="geeker-query-actions">
            <el-button type="primary" icon="Search" size="small" @click="handleQuery">搜索</el-button>
            <el-button icon="Refresh" size="small" @click="resetQuery">重置</el-button>
          </el-form-item>
          <el-form-item>
            <span class="read-stat">
              共 <strong>{{ total }}</strong> 人已读
            </span>
          </el-form-item>
        </el-form></template
      >
      <template #tableHeader></template>
      <template #readTime="scope">
        <span>{{ parseTime(scope.row.readTime) }}</span>
      </template>
      <template #pagination
        ><pagination
          v-show="total > 0"
          :total="total"
          v-model:page="queryParams.pageNum"
          v-model:limit="queryParams.pageSize"
          @pagination="getList"
          style="padding: 6px 0"
      /></template>
    </ProTable>
  </el-dialog>
</template>

<script setup name="ReadUsers">
import ProTable from "@/components/ProTable/index.vue";

import { ref, reactive, getCurrentInstance } from "vue";

import { Search } from "@element-plus/icons-vue";
import { listNoticeReadUsers } from "@/api/system/notice";

const { proxy } = getCurrentInstance();

const visible = ref(false);
const loading = ref(false);
const noticeTitle = ref("");
const total = ref(0);
const userList = ref([]);

const queryParams = reactive({
  pageNum: 1,
  pageSize: 10,
  noticeId: undefined,
  searchValue: undefined
});

function open(row) {
  queryParams.noticeId = row.noticeId;
  noticeTitle.value = row.noticeTitle;
  queryParams.searchValue = undefined;
  queryParams.pageNum = 1;
  visible.value = true;
  getList();
}

function getList() {
  loading.value = true;
  listNoticeReadUsers(queryParams)
    .then(res => {
      userList.value = res.rows;
      total.value = res.total;
    })
    .finally(() => {
      loading.value = false;
    });
}

function handleQuery() {
  queryParams.pageNum = 1;
  getList();
}

function resetQuery() {
  proxy.resetForm("queryRef");
  handleQuery();
}

function handleClose() {
  userList.value = [];
  total.value = 0;
  queryParams.searchValue = undefined;
}

defineExpose({
  open
});

/** 使用 Geeker 原生列配置与列设置，业务插槽保留若依字段、权限和操作。 */
const geekerColumns = [
  { type: "index", label: "序号", width: 55, align: "center" },
  { prop: "userName", label: "登录名称", align: "center", minWidth: 120 },
  { prop: "nickName", label: "用户名称", align: "center", minWidth: 120 },
  { prop: "deptName", label: "所属部门", align: "center", minWidth: 120 },
  { prop: "phonenumber", label: "手机号码", width: 120, align: "center" },
  { prop: "readTime", label: "阅读时间", width: 160, align: "center" }
];
</script>

<style scoped>
.read-stat {
  font-size: 13px;
  line-height: 28px;
  color: #606266;
}
.read-stat strong {
  margin: 0 2px;
  font-size: 15px;
  color: #409eff;
}
</style>
