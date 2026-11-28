<template>
  <div class="table-box geeker-page">
    <ProTable
      :data="moduleList"
      @selection-change="handleSelectionChange"
      row-key="moduleId"
      :loading="loading"
      :columns="geekerColumns"
      :pagination="false"
      @refresh="getList"
    >
      <template #search>
        <el-form label-suffix=" :" class="card table-search geeker-query" :model="queryParams" ref="queryRef" :inline="true">
          <el-form-item label="模块名称" prop="moduleName">
            <el-input v-model="queryParams.moduleName" placeholder="请输入模块名称" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="模块编码" prop="moduleCode">
            <el-input v-model="queryParams.moduleCode" placeholder="请输入模块编码" clearable @keyup.enter="handleQuery" />
          </el-form-item>
          <el-form-item label="状态" prop="status">
            <el-select v-model="queryParams.status" placeholder="模块状态" clearable>
              <el-option v-for="dict in sys_normal_disable" :key="dict.value" :label="dict.label" :value="dict.value" />
            </el-select>
          </el-form-item>
          <el-form-item class="geeker-query-actions">
            <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
            <el-button icon="Refresh" @click="resetQuery">重置</el-button>
          </el-form-item>
        </el-form>
      </template>
      <template #tableHeader>
        <el-button type="primary" icon="CirclePlus" @click="handleAdd" v-hasPermi="['system:module:add']">新增</el-button>
        <el-button type="primary" plain icon="Edit" :disabled="single" @click="handleUpdate" v-hasPermi="['system:module:edit']">修改</el-button>
        <el-button type="danger" plain icon="Delete" :disabled="multiple" @click="handleDelete" v-hasPermi="['system:module:remove']">删除</el-button>
      </template>
      <template #status="scope">
        <el-switch
          v-model="scope.row.status"
          active-value="0"
          inactive-value="1"
          :disabled="scope.row.moduleCode === 'system'"
          @change="handleStatusChange(scope.row)"
          v-hasPermi="['system:module:edit']"
        />
      </template>
      <template #operation="scope">
        <el-button type="primary" link icon="EditPen" @click="handleUpdate(scope.row)" v-hasPermi="['system:module:edit']">修改</el-button>
        <el-button
          type="primary"
          link
          icon="Delete"
          :disabled="scope.row.moduleCode === 'system'"
          @click="handleDelete(scope.row)"
          v-hasPermi="['system:module:remove']"
        >删除</el-button>
      </template>
    </ProTable>

    <el-drawer v-model="open" :title="title" size="480px" destroy-on-close>
      <el-form ref="moduleRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="模块名称" prop="moduleName">
          <el-input v-model="form.moduleName" placeholder="请输入模块名称" />
        </el-form-item>
        <el-form-item label="模块编码" prop="moduleCode">
          <el-input v-model="form.moduleCode" placeholder="字母数字下划线" :disabled="form.moduleCode === 'system' && !!form.moduleId" />
        </el-form-item>
        <el-form-item label="模块图标" prop="icon">
          <el-popover placement="bottom-start" :width="540" trigger="click">
            <template #reference>
              <el-input v-model="form.icon" placeholder="点击选择图标" @blur="showSelectIcon" readonly>
                <template #prefix>
                  <el-icon v-if="form.icon" class="el-input__icon" style="width: 16px;height: 32px">
                    <MenuIcon :name="form.icon" />
                  </el-icon>
                  <el-icon v-else style="width: 16px;height: 32px"><search /></el-icon>
                </template>
              </el-input>
            </template>
            <icon-select ref="iconSelectRef" @selected="selected" :active-icon="form.icon" />
          </el-popover>
        </el-form-item>
        <el-form-item label="默认首页" prop="homePath">
          <el-input v-model="form.homePath" placeholder="如 /home/index" />
        </el-form-item>
        <el-form-item label="显示排序" prop="orderNum">
          <el-input-number v-model="form.orderNum" controls-position="right" :min="0" />
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio v-for="dict in sys_normal_disable" :key="dict.value" :value="dict.value">{{ dict.label }}</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="描述" prop="description">
          <el-input v-model="form.description" type="textarea" placeholder="请输入模块描述" />
        </el-form-item>
        <el-form-item label="备注" prop="remark">
          <el-input v-model="form.remark" type="textarea" placeholder="请输入内容" />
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

<script setup name="Module">
import ProTable from "@/components/ProTable/index.vue";
import { ref, reactive, getCurrentInstance, toRefs } from "vue";
import { useDict } from "@/utils/dict";
import { listModule, addModule, delModule, getModule, updateModule, changeModuleStatus } from "@/api/system/module";
import IconSelect from "@/components/IconSelect/index.vue";
import MenuIcon from "@/components/MenuIcon/index.vue";

const { proxy } = getCurrentInstance();
const { sys_normal_disable } = useDict("sys_normal_disable");

const moduleList = ref([]);
const open = ref(false);
const loading = ref(true);
const ids = ref([]);
const single = ref(true);
const multiple = ref(true);
const title = ref("");
const iconSelectRef = ref(null);

/** 展示下拉图标面板时重置筛选 */
function showSelectIcon() {
  iconSelectRef.value?.reset();
}

/** 选择模块图标 */
function selected(name) {
  form.value.icon = name;
}

const data = reactive({
  form: {},
  queryParams: {
    pageNum: 1,
    pageSize: 10,
    moduleName: undefined,
    moduleCode: undefined,
    status: undefined
  },
  rules: {
    moduleName: [{ required: true, message: "模块名称不能为空", trigger: "blur" }],
    moduleCode: [{ required: true, message: "模块编码不能为空", trigger: "blur" }],
    orderNum: [{ required: true, message: "显示排序不能为空", trigger: "blur" }]
  }
});

const { queryParams, form, rules } = toRefs(data);

function getList() {
  loading.value = true;
  listModule(queryParams.value)
    .then(response => {
      moduleList.value = response.rows;
    })
    .finally(() => {
      loading.value = false;
    });
}

function cancel() {
  open.value = false;
  reset();
}

function reset() {
  form.value = {
    moduleId: undefined,
    moduleName: undefined,
    moduleCode: undefined,
    icon: "component",
    description: undefined,
    homePath: "/home/index",
    orderNum: 0,
    status: "0",
    remark: undefined
  };
  proxy.resetForm("moduleRef");
}

function handleQuery() {
  queryParams.value.pageNum = 1;
  getList();
}

function resetQuery() {
  proxy.resetForm("queryRef");
  handleQuery();
}

function handleSelectionChange(selection) {
  ids.value = selection.map(item => item.moduleId);
  single.value = selection.length != 1;
  multiple.value = !selection.length;
}

function handleAdd() {
  reset();
  open.value = true;
  title.value = "添加模块";
}

function handleUpdate(row) {
  reset();
  const moduleId = row.moduleId || ids.value;
  getModule(moduleId).then(response => {
    form.value = response.data;
    // 兼容历史脏数据（如 system|），只保留图标名
    if (typeof form.value.icon === "string" && form.value.icon.includes("|")) {
      form.value.icon = form.value.icon.split("|")[0];
    }
    open.value = true;
    title.value = "修改模块";
  });
}

function submitForm() {
  proxy.$refs["moduleRef"].validate(valid => {
    if (!valid) return;
    const req = form.value.moduleId != undefined ? updateModule(form.value) : addModule(form.value);
    req.then(() => {
      proxy.$modal.msgSuccess(form.value.moduleId != undefined ? "修改成功" : "新增成功");
      open.value = false;
      getList();
    });
  });
}

function handleDelete(row) {
  const moduleIds = row.moduleId || ids.value;
  proxy.$modal
    .confirm('是否确认删除模块编号为"' + moduleIds + '"的数据项？')
    .then(() => delModule(moduleIds))
    .then(() => {
      getList();
      proxy.$modal.msgSuccess("删除成功");
    })
    .catch(() => {});
}

function handleStatusChange(row) {
  const text = row.status === "0" ? "启用" : "停用";
  proxy.$modal
    .confirm('确认要"' + text + '""' + row.moduleName + '"模块吗？')
    .then(() => changeModuleStatus(row.moduleId, row.status))
    .then(() => proxy.$modal.msgSuccess(text + "成功"))
    .catch(() => {
      row.status = row.status === "0" ? "1" : "0";
    });
}

getList();

const geekerColumns = [
  { type: "selection", width: 55, align: "center" },
  { prop: "moduleId", label: "模块编号", align: "center", minWidth: 100 },
  { prop: "moduleName", label: "模块名称", align: "center", minWidth: 140 },
  { prop: "moduleCode", label: "模块编码", align: "center", minWidth: 120 },
  { prop: "homePath", label: "默认首页", align: "center", minWidth: 140 },
  { prop: "orderNum", label: "排序", align: "center", minWidth: 80 },
  { prop: "status", label: "状态", align: "center", minWidth: 100 },
  { prop: "createTime", label: "创建时间", width: 180, align: "center" },
  { prop: "operation", label: "操作", align: "center", fixed: "right", width: 160 }
];
</script>
