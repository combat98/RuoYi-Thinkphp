<template>
  <div :aria-busy="loading" class="geeker-page geeker-page-scroll server-page">
    <!-- 请求层统一显示 Loading，页面仅标记忙碌状态，避免叠加加载遮罩。 -->
    <div class="server-grid">
      <section class="card">
        <div class="geeker-panel-heading">
          <el-icon><Cpu /></el-icon>CPU <el-button :icon="Refresh" :disabled="loading" circle @click="getList" />
        </div>
        <el-descriptions :column="1" border>
          <el-descriptions-item label="核心数">{{ server.cpu?.cpuNum ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="用户使用率">{{ server.cpu?.used ?? "—" }}%</el-descriptions-item>
          <el-descriptions-item label="系统使用率">{{ server.cpu?.sys ?? "—" }}%</el-descriptions-item>
          <el-descriptions-item label="空闲率">{{ server.cpu?.free ?? "—" }}%</el-descriptions-item>
        </el-descriptions>
      </section>
      <section class="card">
        <div class="geeker-panel-heading">
          <el-icon><Coin /></el-icon>内存
        </div>
        <el-descriptions :column="1" border>
          <el-descriptions-item label="总内存">{{ server.mem?.total ?? "—" }} GB</el-descriptions-item>
          <el-descriptions-item label="已用内存">{{ server.mem?.used ?? "—" }} GB</el-descriptions-item>
          <el-descriptions-item label="剩余内存">{{ server.mem?.free ?? "—" }} GB</el-descriptions-item>
          <el-descriptions-item label="使用率"><el-progress :percentage="asPercent(server.mem?.usage)" /></el-descriptions-item>
        </el-descriptions>
      </section>
      <section class="card">
        <div class="geeker-panel-heading">
          <el-icon><Monitor /></el-icon>服务器信息
        </div>
        <el-descriptions :column="1" border>
          <el-descriptions-item label="服务器名称">{{ server.sys?.computerName ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="服务器地址">{{ server.sys?.computerIp ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="操作系统">{{ server.sys?.osName ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="系统架构">{{ server.sys?.osArch ?? "—" }}</el-descriptions-item>
        </el-descriptions>
      </section>
      <section class="card">
        <div class="geeker-panel-heading">
          <el-icon><SetUp /></el-icon>运行环境
        </div>
        <el-descriptions :column="1" border>
          <el-descriptions-item label="环境名称">{{ server.jvm?.name ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="环境版本">{{ server.jvm?.version ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="启动时间">{{ server.jvm?.startTime ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="运行时长">{{ server.jvm?.runTime ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="安装目录">{{ server.jvm?.home ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="项目目录">{{ server.sys?.userDir ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="启动参数">{{ server.jvm?.inputArgs ?? "—" }}</el-descriptions-item>
          <el-descriptions-item label="内存使用率"
            ><el-progress :percentage="asPercent(server.jvm?.usage)"
          /></el-descriptions-item>
        </el-descriptions>
      </section>
    </div>
    <div class="table-box server-disks">
      <ProTable :columns="diskColumns" :data="server.sysFiles || []" :pagination="false" row-key="dirName" @refresh="getList">
        <template #tableHeader><strong>磁盘信息</strong></template>
        <template #usage="scope"
          ><el-progress :percentage="asPercent(scope.row.usage)" :status="Number(scope.row.usage) > 80 ? 'exception' : undefined"
        /></template>
      </ProTable>
    </div>
  </div>
</template>

<script setup lang="ts" name="Server">
import { Refresh } from "@element-plus/icons-vue";
import { onMounted, ref } from "vue";

import { getServer } from "@/api/monitor/server";
import ProTable from "@/components/ProTable/index.vue";
import type { ColumnProps } from "@/components/ProTable/interface";

const server = ref<Record<string, any>>({});
const loading = ref(false);
const diskColumns: ColumnProps[] = [
  { prop: "dirName", label: "盘符路径", minWidth: 150 },
  { prop: "sysTypeName", label: "文件系统", minWidth: 120 },
  { prop: "typeName", label: "盘符类型", minWidth: 120 },
  { prop: "total", label: "总容量", minWidth: 100 },
  { prop: "used", label: "已用容量", minWidth: 100 },
  { prop: "free", label: "可用容量", minWidth: 100 },
  { prop: "usage", label: "使用率", minWidth: 200 }
];

/** 监控接口可能返回空值或字符串，限制百分比范围，避免进度条异常。 */
function asPercent(value: unknown) {
  return Math.min(100, Math.max(0, Number(value) || 0));
}

/** 刷新仅更新当前监控卡片，加载失败仍允许再次操作。 */
async function getList() {
  loading.value = true;
  try {
    const response = await getServer();
    server.value = response.data || {};
  } catch (error) {
    console.error("加载服务监控失败", error);
  } finally {
    loading.value = false;
  }
}
onMounted(getList);
</script>

<style scoped lang="scss">
.server-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}
.server-disks {
  height: 320px;
  margin-top: 10px;
}

@media (width <= 900px) {
  .server-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
