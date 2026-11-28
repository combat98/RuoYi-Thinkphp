-- 业务模块表（可重复执行）
CREATE TABLE IF NOT EXISTS sys_module (
  module_id     bigint(20)      NOT NULL AUTO_INCREMENT    COMMENT '模块ID',
  module_name   varchar(50)     NOT NULL                   COMMENT '模块名称',
  module_code   varchar(64)     NOT NULL                   COMMENT '模块编码',
  icon          varchar(100)    DEFAULT 'component'        COMMENT '模块图标',
  description   varchar(500)    DEFAULT ''                 COMMENT '模块描述',
  home_path     varchar(200)    DEFAULT ''                 COMMENT '默认首页路由',
  order_num     int(4)          DEFAULT 0                  COMMENT '显示顺序',
  status        char(1)         DEFAULT '0'                COMMENT '状态（0正常 1停用）',
  create_by     varchar(64)     DEFAULT ''                 COMMENT '创建者',
  create_time   datetime                                   COMMENT '创建时间',
  update_by     varchar(64)     DEFAULT ''                 COMMENT '更新者',
  update_time   datetime                                   COMMENT '更新时间',
  remark        varchar(500)    DEFAULT ''                 COMMENT '备注',
  PRIMARY KEY (module_id),
  UNIQUE KEY uk_module_code (module_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统业务模块表';

-- 默认系统模块
INSERT INTO sys_module (module_name, module_code, icon, description, home_path, order_num, status, create_by, create_time, remark)
SELECT '系统模块', 'system', 'system', '默认业务模块，兼容升级前全部菜单', '/index', 1, '0', 'admin', NOW(), '系统内置'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sys_module WHERE module_code = 'system');
