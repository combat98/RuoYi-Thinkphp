<template>
  <div class="table-box geeker-page">
    <ProTable
      :data="typeList"
      @selection-change="handleSelectionChange"
      row-key="dictId"
      :loading="loading"
      :columns="geekerColumns"
      :pagination="false"
      @refresh="getList"
    >
      <template #search
        ><el-form label-suffix=" :" class="card table-search geeker-query" :model="queryParams" ref="queryRef" :inline="true">
          <el-form-item label="字典名称" prop="dictName">
            <el-input v-model="queryParams.dictName" placeholder="请输入字典名称" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="字典类型" prop="dictType">
            <el-input v-model="queryParams.dictType" placeholder="请输入字典类型" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="状态" prop="status">
            <el-select v-model="queryParams.status" placeholder="字典状态" clearable>
              <el-option v-for="dict in sys_normal_disable" :key="dict.value" :label="dict.label" :value="dict.value" />
            </el-select>
          </el-form-item>
          <el-form-item label="创建时间">
            <el-date-picker
              v-model="dateRange"
              value-format="YYYY-MM-DD"
              type="daterange"
              range-separator="-"
              start-placeholder="开始日期"
              end-placeholder="结束日期"
            ></el-date-picker>
          </el-form-item>
          <el-form-item class="geeker-query-actions">
            <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
            <el-button icon="Refresh" @click="resetQuery">重置</el-button>
          </el-form-item>
        </el-form></template
      >
      <template #tableHeader>
        <el-button type="primary" icon="CirclePlus" @click="handleAdd" v-hasPermi="['system:dict:add']">新增</el-button>

        <el-button type="primary" plain icon="Edit" :disabled="single" @click="handleUpdate" v-hasPermi="['system:dict:edit']"
          >修改</el-button
        >

        <el-button
          type="danger"
          plain
          icon="Delete"
          :disabled="multiple"
          @click="handleDelete"
          v-hasPermi="['system:dict:remove']"
          >删除</el-button
        >

        <el-button type="primary" plain icon="Download" @click="handleExport" v-hasPermi="['system:dict:export']">导出</el-button>

        <el-button type="danger" plain icon="Refresh" @click="handleRefreshCache" v-hasPermi="['system:dict:remove']"
          >刷新缓存</el-button
        >
      </template>
      <template #column3="scope">
        <a class="link-type" style="cursor: pointer" @click="handleViewData(scope.row)">{{ scope.row.dictType }}</a>
      </template>
      <template #status="scope">
        <dict-tag :options="sys_normal_disable" :value="scope.row.status" />
      </template>
      <template #createTime="scope">
        <span>{{ parseTime(scope.row.createTime) }}</span>
      </template>
      <template #operation="scope">
        <el-button link type="primary" icon="Edit" @click="handleUpdate(scope.row)" v-hasPermi="['system:dict:edit']"
          >修改</el-button
        >
        <el-button link type="primary" icon="Operation" @click="handleDataList(scope.row)" v-hasPermi="['system:dict:edit']"
          >列表</el-button
        >
        <el-button link type="primary" icon="Delete" @click="handleDelete(scope.row)" v-hasPermi="['system:dict:remove']"
          >删除</el-button
        >
      </template>
      <template #pagination
        ><pagination
          v-show="total > 0"
          :total="total"
          v-model:page="queryParams.pageNum"
          v-model:limit="queryParams.pageSize"
          @pagination="getList"
      /></template>
    </ProTable>

    <!-- 添加或修改参数配置对话框 -->
    <el-drawer
      class="geeker-form-drawer"
      :destroy-on-close="true"
      :title="title"
      v-model="open"
      size="min(600px, 100vw)"
      append-to-body
    >
      <el-form label-suffix=" :" ref="dictRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="字典名称" prop="dictName">
          <el-input v-model="form.dictName" placeholder="请输入字典名称" />
        </el-form-item>
        <el-form-item prop="dictType">
          <el-input v-model="form.dictType" placeholder="请输入字典类型" />
          <template #label>
            <span>
              <el-tooltip content="数据存储中的Key值，如：sys_user_sex" placement="top">
                <el-icon><question-filled /></el-icon>
              </el-tooltip>
              字典类型
            </span>
          </template>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio v-for="dict in sys_normal_disable" :key="dict.value" :value="dict.value">{{ dict.label }}</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="备注" prop="remark">
          <el-input v-model="form.remark" type="textarea" placeholder="请输入内容"></el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <div class="dialog-footer">
          <el-button @click="cancel">取 消</el-button>
          <el-button type="primary" @click="submitForm">确 定</el-button>
        </div>
      </template>
    </el-drawer>

    <dict-data-drawer v-model:visible="drawerVisible" :row="drawerRow" />
  </div>
</template>

<script setup name="Dict">
import ProTable from "@/components/ProTable/index.vue";

import { ref, reactive, getCurrentInstance, toRefs } from "vue";
import { useDict } from "@/utils/dict";

import DictDataDrawer from "./detail.vue";
import useDictStore from "@/stores/modules/dict";
import { listType, getType, delType, addType, updateType, refreshCache } from "@/api/system/dict/type";

const { proxy } = getCurrentInstance();
const { sys_normal_disable } = useDict("sys_normal_disable");

const typeList = ref([]);
const open = ref(false);
const loading = ref(true);
const ids = ref([]);
const single = ref(true);
const multiple = ref(true);
const total = ref(0);
const title = ref("");
const dateRange = ref([]);
const drawerVisible = ref(false);
const drawerRow = ref({});

const data = reactive({
  form: {},
  queryParams: {
    pageNum: 1,
    pageSize: 10,
    dictName: undefined,
    dictType: undefined,
    status: undefined
  },
  rules: {
    dictName: [{ required: true, message: "字典名称不能为空", trigger: "blur" }],
    dictType: [{ required: true, message: "字典类型不能为空", trigger: "blur" }]
  }
});

const { queryParams, form, rules } = toRefs(data);

/** 查询字典类型列表 */
function getList() {
  loading.value = true;
  listType(proxy.addDateRange(queryParams.value, dateRange.value))
    .then(response => {
      typeList.value = response.rows;
      total.value = response.total;
    })
    .catch(error => {
      console.error("加载列表失败", error);
    })
    .finally(() => {
      loading.value = false;
    });
}

/** 取消按钮 */
function cancel() {
  open.value = false;
  reset();
}

/** 表单重置 */
function reset() {
  form.value = {
    dictId: undefined,
    dictName: undefined,
    dictType: undefined,
    status: "0",
    remark: undefined
  };
  proxy.resetForm("dictRef");
}

/** 搜索按钮操作 */
function handleQuery() {
  queryParams.value.pageNum = 1;
  getList();
}

/** 重置按钮操作 */
function resetQuery() {
  dateRange.value = [];
  proxy.resetForm("queryRef");
  handleQuery();
}

/** 新增按钮操作 */
function handleAdd() {
  reset();
  open.value = true;
  title.value = "添加字典类型";
}

/** 多选框选中数据 */
function handleSelectionChange(selection) {
  ids.value = selection.map(item => item.dictId);
  single.value = selection.length != 1;
  multiple.value = !selection.length;
}

/** 字典数据抽屉 */
function handleViewData(row) {
  drawerRow.value = row;
  drawerVisible.value = true;
}

/** 字典数据列表页面 */
function handleDataList(row) {
  proxy.$tab.openPage("字典数据", "/system/dict-data/index/" + row.dictId);
}

/** 修改按钮操作 */
function handleUpdate(row) {
  reset();
  const dictId = row.dictId || ids.value;
  getType(dictId).then(response => {
    form.value = response.data;
    open.value = true;
    title.value = "修改字典类型";
  });
}

/** 提交按钮 */
function submitForm() {
  proxy.$refs["dictRef"].validate(valid => {
    if (valid) {
      if (form.value.dictId != undefined) {
        updateType(form.value).then(() => {
          proxy.$modal.msgSuccess("修改成功");
          open.value = false;
          getList();
        });
      } else {
        addType(form.value).then(() => {
          proxy.$modal.msgSuccess("新增成功");
          open.value = false;
          getList();
        });
      }
    }
  });
}

/** 删除按钮操作 */
function handleDelete(row) {
  const dictIds = row.dictId || ids.value;
  proxy.$modal
    .confirm('是否确认删除字典编号为"' + dictIds + '"的数据项？')
    .then(function () {
      return delType(dictIds);
    })
    .then(() => {
      getList();
      proxy.$modal.msgSuccess("删除成功");
    })
    .catch(() => {
      // 用户取消操作或接口错误已由统一请求层提示，无需继续提交。
    });
}

/** 导出按钮操作 */
function handleExport() {
  proxy.download(
    "system/dict/type/export",
    {
      ...queryParams.value
    },
    `dict_${new Date().getTime()}.xlsx`
  );
}

/** 刷新缓存按钮操作 */
function handleRefreshCache() {
  refreshCache().then(() => {
    proxy.$modal.msgSuccess("刷新成功");
    useDictStore().cleanDict();
  });
}

getList();

/** 使用 Geeker 原生列配置与列设置，业务插槽保留若依字段、权限和操作。 */
const geekerColumns = [
  { type: "selection", width: 55, align: "center" },
  { prop: "dictId", label: "字典编号", align: "center", minWidth: 120 },
  { prop: "dictName", label: "字典名称", align: "center", minWidth: 120 },
  { prop: "column3", label: "字典类型", align: "center", minWidth: 120 },
  { prop: "status", label: "状态", align: "center", minWidth: 120 },
  { prop: "remark", label: "备注", align: "center", minWidth: 120 },
  { prop: "createTime", label: "创建时间", width: 180, align: "center" },
  { prop: "operation", label: "操作", align: "center", fixed: "right", width: 276 }
];
</script>
