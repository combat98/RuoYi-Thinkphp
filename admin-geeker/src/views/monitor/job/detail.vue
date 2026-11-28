<template>
  <el-drawer
    :title="type === 'log' ? '调度日志详情' : '任务详情'"
    v-model="dialogVisible"
    size="min(680px, 100vw)"
    class="geeker-form-drawer"
  >
    <el-descriptions :column="1" border>
      <el-descriptions-item label="任务编号">{{ form.jobId }}</el-descriptions-item>
      <el-descriptions-item label="任务名称">{{ form.jobName }}</el-descriptions-item>
      <el-descriptions-item label="任务分组"><dict-tag :options="sys_job_group" :value="form.jobGroup" /></el-descriptions-item>
      <el-descriptions-item label="调用目标">{{ form.invokeTarget }}</el-descriptions-item>
      <template v-if="type === 'log'">
        <el-descriptions-item label="日志编号">{{ form.jobLogId }}</el-descriptions-item>
        <el-descriptions-item label="开始时间">{{ form.startTime }}</el-descriptions-item>
        <el-descriptions-item label="结束时间">{{ form.endTime }}</el-descriptions-item>
        <el-descriptions-item label="执行耗时">{{ costTime }} ms</el-descriptions-item>
        <el-descriptions-item label="记录时间">{{ form.createTime }}</el-descriptions-item>
        <el-descriptions-item label="执行结果"
          ><el-tag :type="String(form.status) === '0' ? 'success' : 'danger'">{{
            String(form.status) === "0" ? "成功" : "失败"
          }}</el-tag></el-descriptions-item
        >
        <el-descriptions-item label="日志信息">{{ form.jobMessage }}</el-descriptions-item>
      </template>
      <template v-else>
        <el-descriptions-item label="Cron 表达式">{{ form.cronExpression }}</el-descriptions-item>
        <el-descriptions-item label="执行策略">{{
          { "1": "立即执行", "2": "执行一次", "3": "放弃执行" }[form.misfirePolicy] || "—"
        }}</el-descriptions-item>
        <el-descriptions-item label="并发执行">{{ String(form.concurrent) === "0" ? "允许" : "禁止" }}</el-descriptions-item>
        <el-descriptions-item label="任务状态"
          ><el-tag :type="String(form.status) === '0' ? 'success' : 'info'">{{
            String(form.status) === "0" ? "正常" : "暂停"
          }}</el-tag></el-descriptions-item
        >
        <el-descriptions-item label="下次执行时间">{{ form.nextValidTime || "—" }}</el-descriptions-item>
        <el-descriptions-item label="创建者">{{ form.createBy }}</el-descriptions-item>
        <el-descriptions-item label="创建时间">{{ form.createTime }}</el-descriptions-item>
        <el-descriptions-item label="更新者">{{ form.updateBy || "—" }}</el-descriptions-item>
        <el-descriptions-item label="更新时间">{{ form.updateTime || "—" }}</el-descriptions-item>
        <el-descriptions-item label="备注">{{ form.remark || "—" }}</el-descriptions-item>
      </template>
    </el-descriptions>
    <div v-if="form.exceptionInfo">
      <div class="geeker-detail-heading">异常信息</div>
      <pre class="geeker-json">{{ form.exceptionInfo }}</pre>
    </div>
    <template #footer><el-button @click="dialogVisible = false">关闭</el-button></template>
  </el-drawer>
</template>

<script setup name="JobDetail">
import { computed } from "vue";
import { useDict } from "@/utils/dict";

const props = defineProps({
  visible: { type: Boolean, default: false },
  row: { type: Object, default: () => ({}) },
  // 'job' 任务详细 | 'log' 调度日志详细
  type: { type: String, default: "job" }
});

const emit = defineEmits(["update:visible"]);

const dialogVisible = computed({
  get: () => props.visible,
  set: val => emit("update:visible", val)
});

const { sys_job_group } = useDict("sys_job_group");

const form = computed(() => props.row || {});

const costTime = computed(() => {
  if (!form.value.startTime || !form.value.endTime) return 0;
  return new Date(form.value.endTime).getTime() - new Date(form.value.startTime).getTime();
});
</script>
