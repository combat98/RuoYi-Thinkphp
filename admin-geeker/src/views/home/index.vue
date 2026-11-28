<template>
  <div class="home-workspace">
    <!-- 顶部欢迎与系统概览卡片 -->
    <section class="card welcome-card">
      <div class="welcome-left">
        <el-avatar class="avatar" :size="68" :src="userStore.avatar" />
        <div class="welcome-content">
          <h2 class="greeting">{{ greetingText }}，{{ userStore.userInfo.nickName || userStore.userInfo.userName }}</h2>
          <p class="desc">
            基于若依管理框架实现的前后端分离版本，后端采用 RuoYi / ThinkPHP，前端采用 Vue3 / Element Plus + Geeker-Admin 架构。
          </p>
          <div class="tags">
            <el-tag type="success">RuoYi + Vue3</el-tag>
            <el-tag type="primary">Geeker-Admin 风格</el-tag>
            <el-tag type="info">前后端分离</el-tag>
            <el-tag type="warning">模块化扩展</el-tag>
            <el-tag type="danger">v{{ version }}</el-tag>
            <el-tag v-if="userStore.userInfo.dept?.deptName" effect="plain">{{ userStore.userInfo.dept.deptName }}</el-tag>
          </div>
        </div>
      </div>
      <div class="welcome-right">
        <el-button type="primary" :icon="Promotion" plain @click="openGitee">访问 Gitee</el-button>
        <el-button @click="router.push('/user/profile')">个人中心</el-button>
      </div>
    </section>

    <!-- 系统架构与技术选型 + 核心指标 -->
    <el-row :gutter="16">
      <el-col :xs="24" :lg="16">
        <section class="card tech-card">
          <div class="panel-header">
            <span class="title">技术选型与架构设计</span>
            <span class="subtitle">采用现代主流前后端技术栈构建</span>
          </div>
          <div class="tech-grid">
            <div class="tech-column">
              <h4>
                <el-icon color="var(--el-color-primary)"><Cpu /></el-icon>
                后端技术栈（Backend）
              </h4>
              <ul>
                <li>PHP 8.2+ 强类型生态</li>
                <li>ThinkPHP 8 + RuoYi 核心架构</li>
                <li>ThinkORM 数据建模</li>
                <li>JWT 无状态身份认证机制</li>
                <li>MySQL 8.x / Redis 高效数据层</li>
                <li>模块化路由与多应用解耦</li>
                <li>RESTful 统一接口标准</li>
              </ul>
            </div>
            <div class="tech-column">
              <h4>
                <el-icon color="var(--el-color-success)"><Monitor /></el-icon>
                前端技术栈（Frontend）
              </h4>
              <ul>
                <li>Vue 3.5+ 组合式 API (SFC)</li>
                <li>TypeScript 5+ 全面类型安全</li>
                <li>Vite 5+ 极速构建与热重载</li>
                <li>Element Plus 组件库深度商业化定制</li>
                <li>Pinia 响应式状态管理</li>
                <li>Geeker ProTable 增删改查高阶封装</li>
                <li>暗黑模式与主题无缝切换</li>
              </ul>
            </div>
          </div>
        </section>
      </el-col>
      <el-col :xs="24" :lg="8">
        <section class="card overview-card">
          <div class="panel-header">
            <span class="title">框架特性一览</span>
            <span class="subtitle">系统核心指标与规范</span>
          </div>
          <div class="stat-grid">
            <div class="stat-item">
              <div class="stat-label">内置功能模块</div>
              <div class="stat-value">16+</div>
              <div class="stat-tip">覆盖企业管理全场景</div>
            </div>
            <div class="stat-item">
              <div class="stat-label">权限控制粒度</div>
              <div class="stat-value">RBAC</div>
              <div class="stat-tip">角色/菜单/按钮/数据范围</div>
            </div>
            <div class="stat-item">
              <div class="stat-label">响应式终端</div>
              <div class="stat-value">Multi</div>
              <div class="stat-tip">兼容桌面端与移动端</div>
            </div>
            <div class="stat-item">
              <div class="stat-label">代码生成效率</div>
              <div class="stat-value">1-Click</div>
              <div class="stat-tip">前后端单表/树表一键生成</div>
            </div>
          </div>
        </section>
      </el-col>
    </el-row>

    <!-- 系统内置功能网格（16项核心功能） -->
    <section class="card features-card">
      <div class="panel-header">
        <span class="title">系统内置功能</span>
        <span class="subtitle">涵盖组织权限、系统运维、监控分析与扩展工具，点击可直达业务</span>
      </div>
      <div class="features-grid">
        <div v-for="item in features" :key="item.id" class="feature-item" @click="handleNavigate(item)">
          <div class="feature-icon-box">
            <el-icon :size="20">
              <component :is="item.icon" />
            </el-icon>
          </div>
          <div class="feature-info">
            <div class="feature-title">{{ item.title }}</div>
            <div class="feature-desc">{{ item.desc }}</div>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </div>
      </div>
    </section>

    <!-- 更新日志卡片 -->
    <section class="card changelog-card">
      <div class="panel-header">
        <span class="title">更新日志（Release Notes）</span>
        <el-tag size="small" type="success">v{{ version }}</el-tag>
      </div>
      <ul class="log-list">
        <li v-for="(log, idx) in changelogs" :key="idx">{{ log }}</li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts" name="home">
import { computed, markRaw, ref } from "vue";
import { useRouter } from "vue-router";
import {
  ArrowRight,
  Avatar,
  Bell,
  CircleCheck,
  Coin,
  Collection,
  Cpu,
  Document,
  FolderOpened,
  Menu as MenuIcon,
  Monitor,
  Odometer,
  OfficeBuilding,
  Promotion,
  Setting,
  Stamp,
  Timer,
  User
} from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";
import { useUserStore } from "@/stores/modules/user";
import { getTimeState } from "@/utils";

const router = useRouter();
const userStore = useUserStore();

const version = ref("1.0.0");
const greetingText = computed(() => getTimeState());

const openGitee = () => {
  window.open("https://gitee.com/chengtao98/Geeker-Admin", "_blank");
};

interface FeatureItem {
  id: number;
  title: string;
  desc: string;
  path?: string;
  icon: any;
}

const features: FeatureItem[] = [
  { id: 1, title: "用户管理", desc: "系统用户维护与状态分配", path: "/system/user", icon: markRaw(User) },
  { id: 2, title: "部门管理", desc: "组织机构与数据权限划分", path: "/system/dept", icon: markRaw(OfficeBuilding) },
  { id: 3, title: "岗位管理", desc: "职务配置与职级信息管理", path: "/system/post", icon: markRaw(Stamp) },
  { id: 4, title: "菜单管理", desc: "路由规则与按钮细粒度权限", path: "/system/menu", icon: markRaw(MenuIcon) },
  { id: 5, title: "角色管理", desc: "菜单权限与数据范围授权", path: "/system/role", icon: markRaw(Avatar) },
  { id: 6, title: "字典管理", desc: "业务数据字典与标签维护", path: "/system/dict", icon: markRaw(Collection) },
  { id: 7, title: "参数管理", desc: "系统动态运行参数与键值", path: "/system/config", icon: markRaw(Setting) },
  { id: 8, title: "通知公告", desc: "富文本公告发布与状态跟踪", path: "/system/notice", icon: markRaw(Bell) },
  { id: 9, title: "操作日志", desc: "业务请求追溯与异常审计", path: "/monitor/operlog", icon: markRaw(Document) },
  { id: 10, title: "登录日志", desc: "用户访问轨迹与安全记录", path: "/monitor/logininfor", icon: markRaw(CircleCheck) },
  { id: 11, title: "在线用户", desc: "实时活跃会话与强退管控", path: "/monitor/online", icon: markRaw(Monitor) },
  { id: 12, title: "定时任务", desc: "Cron 调度与异步执行日志", path: "/monitor/job", icon: markRaw(Timer) },
  { id: 13, title: "代码生成", desc: "单表与树表代码一键生成", path: "/tool/gen", icon: markRaw(Cpu) },
  { id: 14, title: "业务扩展", desc: "Business 模块骨架与自定义扩展", icon: markRaw(FolderOpened) },
  { id: 15, title: "服务监控", desc: "CPU / 内存 / 磁盘运行负载", path: "/monitor/server", icon: markRaw(Odometer) },
  { id: 16, title: "缓存监控", desc: "Redis 状态指标与键值列表", path: "/monitor/cache", icon: markRaw(Coin) }
];

const changelogs = [
  "后端基于 ThinkPHP / RuoYi 实现若依核心架构与完整数据层",
  "前端基于 Geeker-Admin + Vue3 + Element Plus 全面商业化重塑",
  "完整覆盖用户、角色、菜单、部门、岗位等核心组织权限模块",
  "字典、系统参数、通知公告、操作日志、登录日志无缝闭环",
  "支持在线用户实时监控、定时任务、服务负载与 Redis 缓存看板",
  "内置单表与树表代码生成工具与 Business 业务扩展骨架",
  "全流程 JWT 鉴权、图片验证码、记住账号密码及多模式权限中间件",
  "修复抽屉表单排版、整行高亮选择与系统标签页右键菜单深度联动"
];

const handleNavigate = (item: FeatureItem) => {
  if (item.path) {
    router.push(item.path);
  } else {
    ElMessage.info(`${item.title}：请在业务代码中根据需求扩展`);
  }
};
</script>

<style scoped lang="scss">
@use "./index";
</style>
