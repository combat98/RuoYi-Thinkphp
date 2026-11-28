import { computed, onActivated, onDeactivated, onMounted, onUnmounted, ref } from "vue";

import { getDatabasePoolInfo, getDatabaseTables } from "@/api/monitor/druid";
import type { DatabasePool, DatabaseTableMonitor } from "@/api/monitor/druid";

/** 监控数值可能缺失或为字符串，异常数据不显示为 NaN。 */
export function formatNumber(value: unknown): string {
  const number = Number(value);
  return Number.isFinite(number) && number >= 0 ? number.toLocaleString("zh-CN") : "0";
}

/** 按二进制容量换算，小于 1 B 或无效的统计统一显示为 0 B。 */
export function formatBytes(value: unknown): string {
  const bytes = Number(value);
  if (!Number.isFinite(bytes) || bytes < 1) return "0 B";
  const units = ["B", "KB", "MB", "GB", "TB"];
  const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
  return `${(bytes / 1024 ** index).toFixed(index === 0 ? 0 : 2)} ${units[index]}`;
}

/** 管理数据库监控、筛选和分页；缓存页面离开时停止轮询，避免后台持续请求。 */
export function useDatabaseMonitor() {
  const pool = ref<DatabasePool>();
  const poolLoading = ref(false);
  const poolError = ref("");
  const updatedAt = ref("");
  const monitor = ref<DatabaseTableMonitor>();
  const tableLoading = ref(false);
  const tableError = ref("");
  const tableName = ref("");
  const page = ref(1);
  const limit = ref(10);
  const tables = computed(() => monitor.value?.tables ?? []);
  const pagedTables = computed(() => tables.value.slice((page.value - 1) * limit.value, page.value * limit.value));
  let refreshTimer: ReturnType<typeof setInterval> | undefined;
  let initialized = false;

  /** 自动刷新保留上次成功值；错误提示明确标识这些数据已不是最新结果。 */
  async function loadPool() {
    if (poolLoading.value) return;
    poolLoading.value = true;
    try {
      const response = await getDatabasePoolInfo();
      if (!response.data) throw new Error("连接池数据为空");
      pool.value = response.data;
      updatedAt.value = new Date().toLocaleString("zh-CN");
      poolError.value = "";
    } catch {
      poolError.value = "获取连接池信息失败，已有数据为上次成功结果，请刷新重试";
    } finally {
      poolLoading.value = false;
    }
  }

  /** 表统计与列表一起更新，查询失败保留旧结果并展示错误，避免误报数据库没有表。 */
  async function loadTables() {
    if (tableLoading.value) return;
    tableLoading.value = true;
    try {
      const response = await getDatabaseTables(tableName.value.trim() || undefined);
      if (!response.data || !Array.isArray(response.data.tables)) throw new Error("数据表信息格式错误");
      monitor.value = response.data;
      page.value = Math.min(page.value, Math.max(1, Math.ceil(tables.value.length / limit.value)));
      tableError.value = "";
    } catch {
      tableError.value = "获取数据表信息失败，已有数据为上次成功结果，请刷新重试";
    } finally {
      tableLoading.value = false;
    }
  }

  function searchTables() {
    if (tableLoading.value) return;
    page.value = 1;
    return loadTables();
  }

  function resetSearch() {
    if (tableLoading.value) return;
    tableName.value = "";
    return searchTables();
  }

  /** mounted 与 activated 首次都会触发，必须避免重复创建定时器和重复请求。 */
  function startRefresh() {
    if (refreshTimer !== undefined) return;
    void loadPool();
    if (!initialized) {
      initialized = true;
      void loadTables();
    }
    refreshTimer = setInterval(() => void loadPool(), 10_000);
  }

  function stopRefresh() {
    if (refreshTimer !== undefined) clearInterval(refreshTimer);
    refreshTimer = undefined;
  }

  onMounted(startRefresh);
  onActivated(startRefresh);
  onDeactivated(stopRefresh);
  onUnmounted(stopRefresh);

  return {
    pool,
    poolLoading,
    poolError,
    updatedAt,
    monitor,
    tableLoading,
    tableError,
    tableName,
    page,
    limit,
    tables,
    pagedTables,
    loadPool,
    loadTables,
    searchTables,
    resetSearch
  };
}
