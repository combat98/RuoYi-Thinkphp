<template>
  <div class="main-box geeker-page">
    <!-- 左卡片：按所属模块筛选菜单 -->
    <div class="card filter menu-module-card">
      <h4 class="title sle">所属模块</h4>
      <el-scrollbar class="menu-module-scroll">
        <div
          v-for="item in moduleOptions"
          :key="item.moduleId"
          class="menu-module-item"
          :class="{ active: String(item.moduleId) === activeModuleTab }"
          @click="handleModuleChange(String(item.moduleId))"
        >
          <el-icon class="menu-module-icon">
            <MenuIcon :name="item.icon || 'Menu'" />
          </el-icon>
          <span class="sle">{{ item.moduleName }}</span>
        </div>
        <el-empty v-if="!moduleOptions.length" description="暂无模块" :image-size="64" />
      </el-scrollbar>
    </div>

    <!-- 右卡片：菜单表格 -->
    <div class="table-box">
      <ProTable
        v-if="refreshTable"
        :data="menuList"
        row-key="menuId"
        :default-expand-all="isExpandAll"
        :tree-props="{ children: 'children', hasChildren: 'hasChildren' }"
        :loading="loading"
        :columns="geekerColumns"
        :pagination="false"
        @refresh="getList"
      >
        <template #search
          ><el-form label-suffix=" :" class="card table-search geeker-query" :model="queryParams" ref="queryRef" :inline="true">
            <el-form-item label="菜单名称" prop="menuName">
              <el-input v-model="queryParams.menuName" placeholder="请输入菜单名称" clearable @keyup.enter="handleQuery" />
            </el-form-item>
            <el-form-item label="状态" prop="status">
              <el-select v-model="queryParams.status" placeholder="菜单状态" clearable>
                <el-option v-for="dict in sys_normal_disable" :key="dict.value" :label="dict.label" :value="dict.value" />
              </el-select>
            </el-form-item>
            <el-form-item class="geeker-query-actions">
              <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
              <el-button icon="Refresh" @click="resetQuery">重置</el-button>
            </el-form-item>
          </el-form></template
        >
        <template #tableHeader>
          <el-button type="primary" icon="CirclePlus" @click="handleAdd" v-hasPermi="['system:menu:add']">新增</el-button>

          <el-button type="primary" plain icon="Check" @click="handleSaveSort" v-hasPermi="['system:menu:edit']"
            >保存排序</el-button
          >

          <el-button type="primary" plain icon="Sort" @click="toggleExpandAll">展开/折叠</el-button>
        </template>
        <template #menuName="scope">
          <el-icon v-if="scope.row.icon" class="menu-row-icon">
            <MenuIcon :name="scope.row.icon" />
          </el-icon>
          <span class="ml5">{{ scope.row.menuName }}</span>
        </template>
        <template #menuName1="scope">
          <el-tag v-if="scope.row.menuType === 'M' && scope.row.isFrame === '0'" type="danger" size="small">外链</el-tag>
          <el-tag v-else-if="scope.row.menuType === 'M'" type="primary" size="small">目录</el-tag>
          <el-tag v-else-if="scope.row.menuType === 'C' && scope.row.isFrame === '0'" type="danger" size="small">外链</el-tag>
          <el-tag v-else-if="scope.row.menuType === 'C'" type="success" size="small">菜单</el-tag>
          <el-tag v-else-if="scope.row.menuType === 'F'" type="warning" size="small">按钮</el-tag>
        </template>
        <template #orderNum="scope">
          <el-input-number v-model="scope.row.orderNum" controls-position="right" :min="0" style="width: 88px" />
        </template>
        <template #status="scope">
          <dict-tag :options="sys_normal_disable" :value="scope.row.status" />
        </template>
        <template #operation="scope">
          <el-button link type="primary" icon="Edit" @click="handleUpdate(scope.row)" v-hasPermi="['system:menu:edit']"
            >修改</el-button
          >
          <el-button link type="primary" icon="Plus" @click="handleAdd(scope.row)" v-hasPermi="['system:menu:add']">新增</el-button>
          <el-button link type="primary" icon="Delete" @click="handleDelete(scope.row)" v-hasPermi="['system:menu:remove']"
            >删除</el-button
          >
        </template>
      </ProTable>
    </div>

    <!-- 添加或修改菜单对话框 -->
    <el-drawer
      class="geeker-form-drawer"
      :destroy-on-close="true"
      :title="title"
      v-model="open"
      size="min(680px, 100vw)"
      append-to-body
    >
      <el-form label-suffix=" :" ref="menuRef" :model="form" :rules="rules" label-width="100px">
        <el-row>
          <el-col :span="24">
            <el-form-item label="上级菜单">
              <el-tree-select
                v-model="form.parentId"
                :data="menuOptions"
                :props="{ value: 'menuId', label: 'menuName', children: 'children' }"
                value-key="menuId"
                placeholder="选择上级菜单"
                check-strictly
              />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="菜单类型" prop="menuType">
              <el-radio-group v-model="form.menuType">
                <el-radio value="M">目录</el-radio>
                <el-radio value="C">菜单</el-radio>
                <el-radio value="F">按钮</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="所属模块" prop="moduleId">
              <el-select v-model="form.moduleId" placeholder="选择所属模块" style="width: 100%">
                <el-option
                  v-for="item in moduleOptions"
                  :key="item.moduleId"
                  :label="item.moduleName"
                  :value="item.moduleId"
                />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType != 'F'">
            <el-form-item label="菜单图标" prop="icon">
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
          </el-col>
          <el-col :span="12">
            <el-form-item label="显示排序" prop="orderNum">
              <el-input-number v-model="form.orderNum" controls-position="right" :min="0" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="菜单名称" prop="menuName">
              <el-input v-model="form.menuName" placeholder="请输入菜单名称" />
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType == 'C'">
            <el-form-item prop="routeName">
              <template #label>
                <span>
                  <el-tooltip
                    content="默认不填则和路由地址相同：如地址为：`user`，则名称为`User`（注意：因为router会删除名称相同路由，为避免名字的冲突，特殊情况下请自定义，保证唯一性）"
                    placement="top"
                  >
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  路由名称
                </span>
              </template>
              <el-input v-model="form.routeName" placeholder="请输入路由名称" />
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType != 'F'">
            <el-form-item>
              <template #label>
                <span>
                  <el-tooltip content="选择是外链则路由地址需要以`http(s)://`开头" placement="top">
                    <el-icon><question-filled /></el-icon> </el-tooltip
                  >是否外链
                </span>
              </template>
              <el-radio-group v-model="form.isFrame">
                <el-radio value="0">是</el-radio>
                <el-radio value="1">否</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType != 'F'">
            <el-form-item prop="path">
              <template #label>
                <span>
                  <el-tooltip content="访问的路由地址，如：`user`，如外网地址需内链访问则以`http(s)://`开头" placement="top">
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  路由地址
                </span>
              </template>
              <el-input v-model="form.path" placeholder="请输入路由地址" />
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType == 'C'">
            <el-form-item prop="component">
              <template #label>
                <span>
                  <el-tooltip content="访问的组件路径，如：`system/user/index`，默认在`views`目录下" placement="top">
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  组件路径
                </span>
              </template>
              <el-input v-model="form.component" placeholder="请输入组件路径" />
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType != 'M'">
            <el-form-item>
              <el-input v-model="form.perms" placeholder="请输入权限标识" maxlength="100" />
              <template #label>
                <span>
                  <el-tooltip
                    content="控制器中定义的权限字符，如：@PreAuthorize(`@ss.hasPermi('system:user:list')`)"
                    placement="top"
                  >
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  权限字符
                </span>
              </template>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType == 'C'">
            <el-form-item>
              <el-input v-model="form.query" placeholder="请输入路由参数" maxlength="255" />
              <template #label>
                <span>
                  <el-tooltip content='访问路由的默认传递参数，如：`{"id": 1, "name": "ry"}`' placement="top">
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  路由参数
                </span>
              </template>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType == 'C'">
            <el-form-item>
              <template #label>
                <span>
                  <el-tooltip content="选择是则会被`keep-alive`缓存，需要匹配组件的`name`和地址保持一致" placement="top">
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  是否缓存
                </span>
              </template>
              <el-radio-group v-model="form.isCache">
                <el-radio value="0">缓存</el-radio>
                <el-radio value="1">不缓存</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="form.menuType != 'F'">
            <el-form-item>
              <template #label>
                <span>
                  <el-tooltip content="选择隐藏则路由将不会出现在侧边栏，但仍然可以访问" placement="top">
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  显示状态
                </span>
              </template>
              <el-radio-group v-model="form.visible">
                <el-radio v-for="dict in sys_show_hide" :key="dict.value" :value="dict.value">{{ dict.label }}</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item>
              <template #label>
                <span>
                  <el-tooltip content="选择停用则路由将不会出现在侧边栏，也不能被访问" placement="top">
                    <el-icon><question-filled /></el-icon>
                  </el-tooltip>
                  菜单状态
                </span>
              </template>
              <el-radio-group v-model="form.status">
                <el-radio v-for="dict in sys_normal_disable" :key="dict.value" :value="dict.value">{{ dict.label }}</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
        </el-row>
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

<script setup name="Menu">
import ProTable from "@/components/ProTable/index.vue";

import { ref, reactive, nextTick, getCurrentInstance, toRefs } from "vue";
import { useDict } from "@/utils/dict";

import { addMenu, delMenu, getMenu, listMenu, updateMenu, updateMenuSort } from "@/api/system/menu";
import { listModule } from "@/api/system/module";
import IconSelect from "@/components/IconSelect/index.vue";
import MenuIcon from "@/components/MenuIcon/index.vue";

const { proxy } = getCurrentInstance();
const { sys_show_hide, sys_normal_disable } = useDict("sys_show_hide", "sys_normal_disable");

const menuList = ref([]);
const open = ref(false);
const loading = ref(true);
const title = ref("");
const menuOptions = ref([]);
const moduleOptions = ref([]);
/** 仅真实模块列表，默认第一个 */
const activeModuleTab = ref("");
const isExpandAll = ref(false);
const refreshTable = ref(true);
const iconSelectRef = ref(null);
const originalOrders = ref({});

/** 当前 Tab 对应的 moduleId */
function currentModuleId() {
  return Number(activeModuleTab.value || 0);
}

/** 加载所属模块下拉与左侧列表，默认选中第一个 */
function loadModuleOptions() {
  listModule({ pageNum: 1, pageSize: 100, status: "0" })
    .then(res => {
      moduleOptions.value = res.rows || [];
      if (moduleOptions.value.length) {
        activeModuleTab.value = String(moduleOptions.value[0].moduleId);
      }
      getList();
    })
    .catch(() => {
      moduleOptions.value = [];
      getList();
    });
}
loadModuleOptions();

const data = reactive({
  form: {},
  queryParams: {
    menuName: undefined,
    visible: undefined,
    moduleId: undefined
  },
  rules: {
    menuName: [{ required: true, message: "菜单名称不能为空", trigger: "blur" }],
    orderNum: [{ required: true, message: "菜单顺序不能为空", trigger: "blur" }],
    path: [{ required: true, message: "路由地址不能为空", trigger: "blur" }]
  }
});

const { queryParams, form, rules } = toRefs(data);

/** 查询菜单列表（跟随左侧选中模块） */
function getList() {
  if (!activeModuleTab.value) {
    menuList.value = [];
    loading.value = false;
    return;
  }
  loading.value = true;
  const params = { ...queryParams.value, moduleId: currentModuleId() };
  listMenu(params)
    .then(response => {
      menuList.value = proxy.handleTree(response.data, "menuId");
      recordOriginalOrders(menuList.value);
    })
    .catch(error => {
      console.error("加载列表失败", error);
    })
    .finally(() => {
      loading.value = false;
    });
}

/** 左侧模块卡片切换 */
function handleModuleChange(moduleId) {
  const next = String(moduleId || "");
  if (!next || next === activeModuleTab.value) return;
  activeModuleTab.value = next;
  getList();
}

/** 查询菜单下拉树结构 */
function getTreeselect() {
  menuOptions.value = [];
  listMenu().then(response => {
    const menu = { menuId: 0, menuName: "主类目", children: [] };
    menu.children = proxy.handleTree(response.data, "menuId");
    menuOptions.value.push(menu);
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
    menuId: undefined,
    parentId: 0,
    moduleId: 0,
    menuName: undefined,
    icon: undefined,
    menuType: "M",
    orderNum: undefined,
    isFrame: "1",
    isCache: "0",
    visible: "0",
    status: "0"
  };
  proxy.resetForm("menuRef");
}

/** 展示下拉图标 */
function showSelectIcon() {
  iconSelectRef.value.reset();
}

/** 选择图标 */
function selected(name) {
  form.value.icon = name;
}

/** 搜索按钮操作 */
function handleQuery() {
  getList();
}

/** 重置按钮操作 */
function resetQuery() {
  proxy.resetForm("queryRef");
  handleQuery();
}

/** 新增按钮操作 */
function handleAdd(row) {
  reset();
  getTreeselect();
  if (row != null && row.menuId) {
    form.value.parentId = row.menuId;
  } else {
    form.value.parentId = 0;
  }
  // 在模块 Tab 下新增时默认归属当前模块
  form.value.moduleId = currentModuleId();
  open.value = true;
  title.value = "添加菜单";
}

/** 展开/折叠操作 */
function toggleExpandAll() {
  refreshTable.value = false;
  isExpandAll.value = !isExpandAll.value;
  nextTick(() => {
    refreshTable.value = true;
  });
}

/** 修改按钮操作 */
async function handleUpdate(row) {
  reset();
  await getTreeselect();
  getMenu(row.menuId).then(response => {
    form.value = response.data;
    open.value = true;
    title.value = "修改菜单";
  });
}

/** 提交按钮 */
function submitForm() {
  proxy.$refs["menuRef"].validate(valid => {
    if (valid) {
      if (form.value.menuId != undefined) {
        updateMenu(form.value).then(() => {
          proxy.$modal.msgSuccess("修改成功");
          open.value = false;
          getList();
        });
      } else {
        addMenu(form.value).then(() => {
          proxy.$modal.msgSuccess("新增成功");
          open.value = false;
          getList();
        });
      }
    }
  });
}

/** 递归记录原始排序 */
function recordOriginalOrders(list) {
  list.forEach(item => {
    originalOrders.value[item.menuId] = item.orderNum;
    if (item.children && item.children.length) {
      recordOriginalOrders(item.children);
    }
  });
}

/** 保存排序 */
function handleSaveSort() {
  const changedMenuIds = [];
  const changedOrderNums = [];
  const collectChanged = list => {
    list.forEach(item => {
      if (String(originalOrders.value[item.menuId]) !== String(item.orderNum)) {
        changedMenuIds.push(item.menuId);
        changedOrderNums.push(item.orderNum);
      }
      if (item.children && item.children.length) {
        collectChanged(item.children);
      }
    });
  };
  collectChanged(menuList.value);
  if (changedMenuIds.length === 0) {
    proxy.$modal.msgWarning("未检测到排序修改");
    return;
  }
  updateMenuSort({ menuIds: changedMenuIds.join(","), orderNums: changedOrderNums.join(",") }).then(() => {
    proxy.$modal.msgSuccess("排序保存成功");
    recordOriginalOrders(menuList.value);
  });
}

/** 删除按钮操作 */
function handleDelete(row) {
  proxy.$modal
    .confirm('是否确认删除名称为"' + row.menuName + '"的数据项?')
    .then(function () {
      return delMenu(row.menuId);
    })
    .then(() => {
      getList();
      proxy.$modal.msgSuccess("删除成功");
    })
    .catch(() => {
      // 用户取消操作或接口错误已由统一请求层提示，无需继续提交。
    });
}

/** 使用 Geeker 原生列配置与列设置，业务插槽保留若依字段、权限和操作。 */
const geekerColumns = [
  { prop: "menuName", label: "菜单名称", width: 220 },
  { prop: "menuName1", label: "类型", width: 100 },
  { prop: "orderNum", label: "排序", width: 200 },
  { prop: "perms", label: "权限标识", minWidth: 120 },
  { prop: "component", label: "组件路径", minWidth: 120 },
  { prop: "status", label: "状态", width: 80 },
  { prop: "operation", label: "操作", align: "center", fixed: "right", width: 276 }
];
</script>

<style scoped lang="scss">
.menu-module-card {
  .title {
    margin: 0 0 12px;
    font-size: 15px;
    font-weight: 600;
  }
  .menu-module-scroll {
    height: calc(100% - 36px);
  }
  .menu-module-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    margin-bottom: 6px;
    border-radius: 6px;
    cursor: pointer;
    color: var(--el-text-color-regular);
    transition: background-color 0.15s ease;
    &:hover {
      background: var(--el-fill-color-light);
    }
    &.active {
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
      font-weight: 600;
    }
  }
  .menu-module-icon {
    flex-shrink: 0;
    font-size: 16px;
  }
}
.menu-row-icon {
  margin-right: 4px;
  vertical-align: middle;
  font-size: 16px;
}
</style>
