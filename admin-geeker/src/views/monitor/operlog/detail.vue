<template>
  <el-drawer title="操作日志详情" v-model="dialogVisible" size="min(780px, 100vw)" class="geeker-form-drawer">
    <el-descriptions :column="1" border>
      <el-descriptions-item label="操作模块">{{ form.title }}</el-descriptions-item>
      <el-descriptions-item label="业务类型">{{ typeLabel }}</el-descriptions-item>
      <el-descriptions-item label="操作人员">{{ form.operName }}</el-descriptions-item>
      <el-descriptions-item label="所属部门">{{ form.deptName || "—" }}</el-descriptions-item>
      <el-descriptions-item label="请求地址">{{ form.operUrl }}</el-descriptions-item>
      <el-descriptions-item label="请求方式">{{ form.requestMethod }}</el-descriptions-item>
      <el-descriptions-item label="操作方法">{{ form.method }}</el-descriptions-item>
      <el-descriptions-item label="访问来源">{{ form.operIp }} / {{ form.operLocation }}</el-descriptions-item>
      <el-descriptions-item label="操作时间">{{ form.operTime }}</el-descriptions-item>
      <el-descriptions-item label="执行耗时">{{ form.costTime ?? 0 }} ms</el-descriptions-item>
      <el-descriptions-item label="执行状态"
        ><el-tag :type="String(form.status) === '0' ? 'success' : 'danger'">{{
          String(form.status) === "0" ? "成功" : "失败"
        }}</el-tag></el-descriptions-item
      >
    </el-descriptions>
    <div class="geeker-detail-heading">
      请求参数 <el-button link type="primary" :icon="CopyDocument" @click="copyText(form.operParam)">复制</el-button>
    </div>
    <pre class="geeker-json">{{ formatJson(form.operParam) }}</pre>
    <div class="geeker-detail-heading">
      返回结果 <el-button link type="primary" :icon="CopyDocument" @click="copyText(form.jsonResult)">复制</el-button>
    </div>
    <pre class="geeker-json">{{ formatJson(form.jsonResult) }}</pre>
    <el-alert v-if="form.errorMsg" :title="form.errorMsg" type="error" :closable="false" />
    <template #footer><el-button @click="dialogVisible = false">关闭</el-button></template>
  </el-drawer>
</template>

<script setup>
import { CopyDocument } from "@element-plus/icons-vue";

import { ElMessage } from "element-plus";
import { computed } from "vue";
import { useDict } from "@/utils/dict";
import { selectDictLabel } from "@/utils/ruoyi";

const props = defineProps({
  visible: { type: Boolean, default: false },
  row: { type: Object, default: () => ({}) }
});

const emit = defineEmits(["update:visible"]);

const dialogVisible = computed({
  get: () => props.visible,
  set: val => emit("update:visible", val)
});

const { sys_oper_type } = useDict("sys_oper_type");

const form = computed(() => props.row || {});
const typeLabel = computed(() => selectDictLabel(sys_oper_type.value, form.value.businessType) || "-");

function formatJson(str) {
  if (!str) return "（无数据）";
  try {
    return JSON.stringify(JSON.parse(str), null, 2);
  } catch {
    return str;
  }
}

function copyText(str) {
  const text = formatJson(str);
  if (navigator.clipboard) {
    navigator.clipboard.writeText(text).then(() => ElMessage({ message: "已复制", type: "success", duration: 1500 }));
  } else {
    const ta = document.createElement("textarea");
    ta.value = text;
    document.body.appendChild(ta);
    ta.select();
    document.execCommand("copy");
    document.body.removeChild(ta);
    ElMessage({ message: "已复制", type: "success", duration: 1500 });
  }
}
</script>
