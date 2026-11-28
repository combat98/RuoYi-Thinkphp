<template>
  <div class="table-box geeker-page">
    <ProTable
      :data="userList"
      row-key="mpUserId"
      :loading="loading"
      :columns="geekerColumns"
      :pagination="false"
      @selection-change="handleSelectionChange"
      @refresh="getList"
    >
      <template #search>
        <el-form label-suffix=" :" class="card table-search geeker-query" :model="queryParams" ref="queryRef" :inline="true">
          <el-form-item label="昵称" prop="nickName">
            <el-input v-model="queryParams.nickName" placeholder="请输入昵称" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="手机号" prop="phonenumber">
            <el-input v-model="queryParams.phonenumber" placeholder="请输入手机号" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="OpenID" prop="openid">
            <el-input v-model="queryParams.openid" placeholder="请输入 openid" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="状态" prop="status">
            <el-select v-model="queryParams.status" placeholder="用户状态" clearable>
              <el-option v-for="dict in sys_normal_disable" :key="dict.value" :label="dict.label" :value="dict.value" />
            </el-select>
          </el-form-item>
          <el-form-item label="注册时间">
            <el-date-picker
              v-model="dateRange"
              value-format="YYYY-MM-DD"
              type="daterange"
              range-separator="-"
              start-placeholder="开始日期"
              end-placeholder="结束日期"
            />
          </el-form-item>
          <el-form-item class="geeker-query-actions">
            <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
            <el-button icon="Refresh" @click="resetQuery">重置</el-button>
          </el-form-item>
        </el-form>
      </template>

      <template #tableHeader>
        <el-button type="danger" plain icon="Delete" :disabled="multiple" @click="handleDelete" v-hasPermi="['mp:user:remove']"
          >删除</el-button
        >
      </template>

      <template #avatar="scope">
        <el-avatar :size="36" :src="resolveAvatarUrl(scope.row.avatar)">
          {{ (scope.row.nickName || "?").slice(0, 1) }}
        </el-avatar>
      </template>

      <template #status="scope">
        <el-switch
          v-model="scope.row.status"
          active-value="0"
          inactive-value="1"
          @change="handleStatusChange(scope.row)"
          v-hasPermi="['mp:user:edit']"
        />
      </template>

      <template #loginDate="scope">
        <span>{{ parseTime(scope.row.loginDate) }}</span>
      </template>

      <template #createTime="scope">
        <span>{{ parseTime(scope.row.createTime) }}</span>
      </template>

      <template #operation="scope">
        <el-button link type="primary" icon="Edit" @click="handleUpdate(scope.row)" v-hasPermi="['mp:user:edit']">修改</el-button>
        <el-button link type="primary" icon="Delete" @click="handleDelete(scope.row)" v-hasPermi="['mp:user:remove']"
          >删除</el-button
        >
      </template>

      <template #pagination>
        <pagination
          v-show="total > 0"
          :total="total"
          v-model:page="queryParams.pageNum"
          v-model:limit="queryParams.pageSize"
          @pagination="getList"
        />
      </template>
    </ProTable>

    <!-- 用户由小程序端注册，后台仅维护资料与状态 -->
    <el-drawer
      class="geeker-form-drawer"
      :destroy-on-close="true"
      :title="title"
      v-model="open"
      size="min(560px, 100vw)"
      append-to-body
      @closed="reset"
    >
      <el-form label-suffix=" :" ref="userRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="用户编号">
          <el-input v-model="form.mpUserId" disabled />
        </el-form-item>
        <el-form-item label="OpenID">
          <el-input v-model="form.openid" disabled />
        </el-form-item>
        <el-form-item label="昵称" prop="nickName">
          <el-input v-model="form.nickName" maxlength="64" placeholder="请输入昵称" />
        </el-form-item>
        <el-form-item label="手机号" prop="phonenumber">
          <el-input v-model="form.phonenumber" maxlength="20" placeholder="请输入手机号" />
        </el-form-item>
        <el-form-item label="性别" prop="sex">
          <el-radio-group v-model="form.sex">
            <el-radio v-for="dict in sys_user_sex" :key="dict.value" :value="dict.value">{{ dict.label }}</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio v-for="dict in sys_normal_disable" :key="dict.value" :value="dict.value">{{ dict.label }}</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="头像">
          <el-avatar :size="56" :src="resolveAvatarUrl(form.avatar)">
            {{ (form.nickName || "?").slice(0, 1) }}
          </el-avatar>
        </el-form-item>
        <el-form-item label="备注" prop="remark">
          <el-input v-model="form.remark" type="textarea" placeholder="请输入备注" />
        </el-form-item>
      </el-form>
      <template #footer>
        <div class="dialog-footer">
          <el-button @click="cancel">取 消</el-button>
          <el-button type="primary" @click="submitForm">确 定</el-button>
        </div>
      </template>
    </el-drawer>
  </div>
</template>

<script setup name="MpUser">
import ProTable from "@/components/ProTable/index.vue";

import { getCurrentInstance, reactive, ref, toRefs } from "vue";

import { changeMpUserStatus, delMpUser, getMpUser, listMpUser, updateMpUser } from "@/api/mp/user";
import { resolveAvatarUrl } from "@/utils/avatar";
import { useDict } from "@/utils/dict";

const { proxy } = getCurrentInstance();
const { sys_normal_disable, sys_user_sex } = useDict("sys_normal_disable", "sys_user_sex");

const userList = ref([]);
const open = ref(false);
const loading = ref(true);
const ids = ref([]);
const multiple = ref(true);
const total = ref(0);
const title = ref("");
const dateRange = ref([]);

const data = reactive({
  form: {},
  queryParams: {
    pageNum: 1,
    pageSize: 10,
    nickName: undefined,
    phonenumber: undefined,
    openid: undefined,
    status: undefined
  },
  rules: {
    nickName: [{ required: true, message: "昵称不能为空", trigger: "blur" }]
  }
});

const { queryParams, form, rules } = toRefs(data);

/** 查询小程序用户列表 */
function getList() {
  loading.value = true;
  listMpUser(proxy.addDateRange(queryParams.value, dateRange.value))
    .then(response => {
      userList.value = response.rows;
      total.value = response.total;
    })
    .catch(error => {
      console.error("加载小程序用户失败", error);
    })
    .finally(() => {
      loading.value = false;
    });
}

function cancel() {
  open.value = false;
}

function reset() {
  form.value = {
    mpUserId: undefined,
    openid: undefined,
    nickName: undefined,
    phonenumber: undefined,
    sex: "2",
    status: "0",
    avatar: undefined,
    remark: undefined
  };
  proxy.resetForm("userRef");
}

function handleQuery() {
  queryParams.value.pageNum = 1;
  getList();
}

function resetQuery() {
  dateRange.value = [];
  proxy.resetForm("queryRef");
  handleQuery();
}

function handleSelectionChange(selection) {
  ids.value = selection.map(item => item.mpUserId);
  multiple.value = !selection.length;
}

function handleUpdate(row) {
  reset();
  const mpUserId = row.mpUserId || ids.value[0];
  getMpUser(mpUserId).then(response => {
    form.value = response.data;
    open.value = true;
    title.value = "修改小程序用户";
  });
}

function submitForm() {
  proxy.$refs["userRef"].validate(valid => {
    if (!valid) return;
    updateMpUser(form.value).then(() => {
      proxy.$modal.msgSuccess("修改成功");
      open.value = false;
      getList();
    });
  });
}

function handleDelete(row) {
  const mpUserIds = row.mpUserId || ids.value;
  proxy.$modal
    .confirm('是否确认删除小程序用户编号为"' + mpUserIds + '"的数据项？')
    .then(() => delMpUser(mpUserIds))
    .then(() => {
      getList();
      proxy.$modal.msgSuccess("删除成功");
    })
    .catch(() => {
      // 取消或接口已统一提示
    });
}

function handleStatusChange(row) {
  const text = row.status === "0" ? "启用" : "停用";
  proxy.$modal
    .confirm('确认要"' + text + '""' + row.nickName + '"用户吗？')
    .then(() => changeMpUserStatus(row.mpUserId, row.status))
    .then(() => {
      proxy.$modal.msgSuccess(text + "成功");
    })
    .catch(() => {
      row.status = row.status === "0" ? "1" : "0";
    });
}

getList();

const geekerColumns = [
  { type: "selection", width: 55, align: "center" },
  { prop: "mpUserId", label: "用户编号", width: 100, align: "center" },
  { prop: "avatar", label: "头像", width: 80, align: "center" },
  { prop: "nickName", label: "昵称", align: "center", minWidth: 120 },
  { prop: "openid", label: "OpenID", align: "center", minWidth: 160 },
  { prop: "phonenumber", label: "手机号", width: 120, align: "center" },
  { prop: "status", label: "状态", width: 100, align: "center" },
  { prop: "loginDate", label: "最后登录", width: 170, align: "center" },
  { prop: "createTime", label: "注册时间", width: 170, align: "center" },
  { prop: "operation", label: "操作", align: "center", fixed: "right", width: 160 }
];
</script>
