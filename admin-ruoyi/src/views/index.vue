<template>
  <div class="app-container home">
    <el-row :gutter="20">
      <el-col :sm="24" :lg="12" style="padding-left: 20px">
        <h2>若依管理系统（ThinkPHP 8 + Vue3）</h2>
        <p>
          基于若依管理框架的前后端分离版本，后端采用 ThinkPHP 8 / ThinkORM，前端采用官方 RuoYi-Vue3（Vue3 + Element Plus）。
          接口兼容若依约定，可用于网站管理后台、会员中心、CMS、CRM、OA 等 Web 应用，结构清晰、易于上手与二次开发。
        </p>
        <p>
          <b>当前版本:</b> <span>v{{ version }}</span>
        </p>
        <p>
          <el-tag type="success">ThinkPHP 8 + Vue3</el-tag>
          <el-tag type="info" style="margin-left: 8px">前后端分离</el-tag>
          <el-tag type="warning" style="margin-left: 8px">JWT + RBAC</el-tag>
        </p>
      </el-col>

      <el-col :sm="24" :lg="12" style="padding-left: 50px">
        <el-row>
          <el-col :span="12">
            <h2>技术选型</h2>
          </el-col>
        </el-row>
        <el-row>
          <el-col :span="6">
            <h4>后端技术</h4>
            <ul>
              <li>PHP 8.2+（线上推荐 8.3）</li>
              <li>ThinkPHP 8</li>
              <li>ThinkORM</li>
              <li>JWT 鉴权</li>
              <li>MySQL 8 / Redis</li>
              <li>think-queue</li>
              <li>Swagger / OpenAPI</li>
            </ul>
          </el-col>
          <el-col :span="6">
            <h4>前端技术</h4>
            <ul>
              <li>Vue3</li>
              <li>Pinia</li>
              <li>Element Plus</li>
              <li>Axios</li>
              <li>Vite</li>
              <li>RuoYi-Vue3</li>
              <li>...</li>
            </ul>
          </el-col>
        </el-row>
      </el-col>
    </el-row>
    <el-divider />
    <el-row :gutter="20">
      <el-col :xs="24" :sm="24" :md="12" :lg="12">
        <el-card class="update-log">
          <template v-slot:header>
            <div class="clearfix">
              <span>内置功能</span>
            </div>
          </template>
          <div class="body feature-list">
            <el-row :gutter="12">
              <el-col :span="12" v-for="item in features" :key="item">
                <p>{{ item }}</p>
              </el-col>
            </el-row>
          </div>
        </el-card>
      </el-col>
      <el-col :xs="24" :sm="24" :md="12" :lg="12">
        <el-card class="update-log">
          <template v-slot:header>
            <div class="clearfix">
              <span>更新日志</span>
            </div>
          </template>
          <el-collapse accordion>
            <el-collapse-item title="v1.0.0 - 2026-10-04">
              <ol>
                <li>后端基于 ThinkPHP 8 / ThinkORM 实现若依核心能力</li>
                <li>前端对接官方 RuoYi-Vue3（Vue3 + Element Plus）</li>
                <li>完成用户、角色、菜单、部门、岗位等系统管理模块</li>
                <li>完成字典、参数、通知公告、操作/登录日志</li>
                <li>完成在线用户、定时任务、服务监控、缓存监控</li>
                <li>完成代码生成与 Swagger API 文档</li>
                <li>支持 JWT 认证、验证码登录、RBAC 权限与数据范围</li>
                <li>部署推荐 Nginx + PHP-FPM，清理无关广告与联系信息</li>
              </ol>
            </el-collapse-item>
          </el-collapse>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup name="Index">
const version = ref('1.0.0')

const features = [
  '1. 用户管理：系统用户配置',
  '2. 部门管理：组织机构与数据权限',
  '3. 岗位管理：职务配置',
  '4. 菜单管理：路由与按钮权限',
  '5. 角色管理：菜单与数据范围授权',
  '6. 字典管理：业务字典维护',
  '7. 参数管理：动态系统参数',
  '8. 通知公告：公告发布维护',
  '9. 操作日志：操作与异常记录',
  '10. 登录日志：登录记录查询',
  '11. 在线用户：活跃会话监控',
  '12. 定时任务：调度与执行日志',
  '13. 代码生成：前后端代码生成',
  '14. API 文档：Swagger / OpenAPI',
  '15. 服务监控：CPU / 内存 / 磁盘',
  '16. 缓存监控：Redis 运行状态'
]
</script>

<style scoped lang="scss">
.home {
  blockquote {
    padding: 10px 20px;
    margin: 0 0 20px;
    font-size: 17.5px;
    border-left: 5px solid #eee;
  }
  hr {
    margin-top: 20px;
    margin-bottom: 20px;
    border: 0;
    border-top: 1px solid #eee;
  }
  .col-item {
    margin-bottom: 20px;
  }

  ul {
    padding: 0;
    margin: 0;
  }

  font-family: "open sans", "Helvetica Neue", Helvetica, Arial, sans-serif;
  font-size: 13px;
  color: #676a6c;
  overflow-x: hidden;

  ul {
    list-style-type: none;
  }

  h4 {
    margin-top: 0px;
  }

  h2 {
    margin-top: 10px;
    font-size: 26px;
    font-weight: 100;
  }

  p {
    margin-top: 10px;

    b {
      font-weight: 700;
    }
  }

  .feature-list {
    p {
      margin: 6px 0;
      line-height: 1.6;
    }
  }

  .update-log {
    ol {
      display: block;
      list-style-type: decimal;
      margin-block-start: 1em;
      margin-block-end: 1em;
      margin-inline-start: 0;
      margin-inline-end: 0;
      padding-inline-start: 40px;
    }
  }
}
</style>
