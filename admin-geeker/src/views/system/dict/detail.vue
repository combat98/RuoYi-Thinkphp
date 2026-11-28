<template>
  <el-drawer
    :model-value="visible"
    :title="row.dictName || '字典数据'"
    size="min(700px, 100vw)"
    class="geeker-form-drawer"
    @update:model-value="$emit('update:visible', $event)"
  >
    <div class="table-box">
      <ProTable :columns="columns" :data="dataList" :loading="loading" :pagination="false" row-key="dictCode" @refresh="loadData">
        <template #tableHeader
          ><el-space wrap
            ><el-tag>{{ row.dictType }}</el-tag
            ><el-tag type="success">正常 {{ normalCount }}</el-tag
            ><el-tag type="info">停用 {{ disabledCount }}</el-tag></el-space
          ></template
        >
        <template #status="scope"
          ><el-tag :type="String(scope.row.status) === '0' ? 'success' : 'danger'">{{
            String(scope.row.status) === "0" ? "正常" : "停用"
          }}</el-tag></template
        >
      </ProTable>
    </div>
  </el-drawer>
</template>

<script setup>
import ProTable from "@/components/ProTable/index.vue";

import { ref, computed, watch } from "vue";

import { listData } from "@/api/system/dict/data";

const props = defineProps({
  visible: { type: Boolean, default: false },
  row: { type: Object, default: () => ({}) }
});

defineEmits(["update:visible"]);

const loading = ref(false);
const dataList = ref([]);

const normalCount = computed(() => dataList.value.filter(r => r.status === "0").length);
const disabledCount = computed(() => dataList.value.filter(r => r.status !== "0").length);

watch(
  () => props.visible,
  val => {
    if (val) {
      loadData();
    } else {
      dataList.value = [];
    }
  }
);

function loadData() {
  if (!props.row?.dictType) return;
  loading.value = true;
  dataList.value = [];
  listData({ dictType: props.row.dictType, pageSize: 100, pageNum: 1 })
    .then(response => {
      dataList.value = response.rows || [];
    })
    .catch(() => {
      // 用户取消操作或接口错误已由统一请求层提示，无需继续提交。
    })
    .finally(() => {
      loading.value = false;
    });
}
// 字典预览与主列表共用 Geeker 的列显隐和边框表格。
const columns = [
  { prop: "dictLabel", label: "字典标签", minWidth: 130 },
  { prop: "dictValue", label: "字典键值", minWidth: 100 },
  { prop: "dictSort", label: "排序", width: 80 },
  { prop: "status", label: "状态", width: 90 }
];
</script>
