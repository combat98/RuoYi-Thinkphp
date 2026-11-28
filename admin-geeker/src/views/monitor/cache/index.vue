<template>
  <div :aria-busy="loading" class="geeker-page geeker-page-scroll cache-page">
    <!-- 请求层统一显示 Loading，页面仅标记忙碌状态，避免叠加加载遮罩。 -->
    <section class="card">
      <div class="geeker-panel-heading">
        <el-icon><Coin /></el-icon>缓存信息 <el-button :icon="Refresh" :disabled="loading" circle @click="getList" />
      </div>
      <el-descriptions :column="2" border>
        <el-descriptions-item label="Redis 版本">{{ cache.info?.redis_version ?? "—" }}</el-descriptions-item>
        <el-descriptions-item label="运行模式">{{
          cache.info?.redis_mode === "standalone" ? "单机" : cache.info?.redis_mode || "—"
        }}</el-descriptions-item>
        <el-descriptions-item label="连接端口">{{ cache.info?.tcp_port ?? "—" }}</el-descriptions-item>
        <el-descriptions-item label="客户端数">{{ cache.info?.connected_clients ?? "—" }}</el-descriptions-item>
        <el-descriptions-item label="运行时长">{{ cache.info?.uptime_in_days ?? "—" }} 天</el-descriptions-item>
        <el-descriptions-item label="内存使用">{{ cache.info?.used_memory_human ?? "—" }}</el-descriptions-item>
        <el-descriptions-item label="键数量">{{ cache.dbSize ?? "—" }}</el-descriptions-item>
        <el-descriptions-item label="内存峰值">{{ cache.info?.used_memory_peak_human ?? "—" }}</el-descriptions-item>
        <el-descriptions-item label="AOF 开启">{{ cache.info?.aof_enabled === "1" ? "是" : "否" }}</el-descriptions-item>
        <el-descriptions-item label="执行命令数">{{ cache.info?.total_commands_processed ?? "—" }}</el-descriptions-item>
      </el-descriptions>
    </section>
    <div class="cache-charts">
      <section class="card">
        <div class="geeker-panel-heading">命令统计</div>
        <div class="cache-chart">
          <ECharts v-if="commands.length" :option="commandOption" /><el-empty v-else description="暂无命令统计" />
        </div>
      </section>
      <section class="card">
        <div class="geeker-panel-heading">内存消耗</div>
        <div class="memory-overview">
          <el-icon><DataAnalysis /></el-icon><strong>{{ cache.info?.used_memory_human ?? "—" }}</strong
          ><span>当前内存使用</span><el-tag type="info">峰值 {{ cache.info?.used_memory_peak_human ?? "—" }}</el-tag>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts" name="Cache">
import { Refresh } from "@element-plus/icons-vue";
import { computed, onMounted, ref } from "vue";

import { getCache } from "@/api/monitor/cache";
import ECharts from "@/components/ECharts/index.vue";
import type { ECOption } from "@/components/ECharts/config";
import { useGlobalStore } from "@/stores/modules/global";

const cache = ref<Record<string, any>>({});
const loading = ref(false);
const globalStore = useGlobalStore();
const commands = computed(() => cache.value.commandStats || []);
// 使用项目图表组件管理尺寸与销毁，主题切换后同步文字与主色。
const commandOption = computed<ECOption>(() => ({
  color: [globalStore.primary, "#91cc75", "#fac858", "#73c0de", "#ee6666"],
  tooltip: { trigger: "item" },
  textStyle: { color: globalStore.isDark ? "#cfd3dc" : "#606266" },
  series: [{ type: "pie", radius: ["45%", "70%"], data: commands.value, label: { formatter: "{b}: {c}" } }]
}));

/** 缓存查询失败时结束卡片加载，保留上次成功数据以便排查。 */
async function getList() {
  loading.value = true;
  try {
    const response = await getCache();
    cache.value = response.data || {};
  } catch (error) {
    console.error("加载缓存监控失败", error);
  } finally {
    loading.value = false;
  }
}
onMounted(getList);
</script>

<style scoped lang="scss">
.cache-charts {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
  margin-top: 10px;
}
.cache-chart {
  height: 300px;
}
.memory-overview {
  display: flex;
  flex-direction: column;
  gap: 18px;
  align-items: center;
  justify-content: center;
  min-height: 300px;
  color: var(--el-text-color-secondary);
}
.memory-overview > .el-icon {
  font-size: 32px;
  color: var(--el-color-primary);
}
.memory-overview > strong {
  font-size: 38px;
  color: var(--el-text-color-primary);
}

@media (width <= 900px) {
  .cache-charts {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
