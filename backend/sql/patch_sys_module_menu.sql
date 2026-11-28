-- 模块管理菜单（可重复执行）
SET @system_parent = (SELECT menu_id FROM sys_menu WHERE parent_id = 0 AND path = 'system' AND menu_type = 'M' ORDER BY menu_id LIMIT 1);
SET @system_module_id = (SELECT module_id FROM sys_module WHERE module_code = 'system' ORDER BY module_id LIMIT 1);

INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, module_id, create_by, create_time, remark)
SELECT '模块管理', @system_parent, 10, 'module', 'system/module/index', '', 'Module', 1, 0, 'C', '0', '0', 'system:module:list', 'component', IFNULL(@system_module_id, 0), 'admin', NOW(), '业务模块管理'
FROM DUAL
WHERE @system_parent IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms = 'system:module:list');

SET @module_page = (SELECT menu_id FROM sys_menu WHERE perms = 'system:module:list' ORDER BY menu_id LIMIT 1);

INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, module_id, create_by, create_time, remark)
SELECT '模块查询', @module_page, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'system:module:query', '#', IFNULL(@system_module_id, 0), 'admin', NOW(), '' FROM DUAL
WHERE @module_page IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms = 'system:module:query');

INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, module_id, create_by, create_time, remark)
SELECT '模块新增', @module_page, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'system:module:add', '#', IFNULL(@system_module_id, 0), 'admin', NOW(), '' FROM DUAL
WHERE @module_page IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms = 'system:module:add');

INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, module_id, create_by, create_time, remark)
SELECT '模块修改', @module_page, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'system:module:edit', '#', IFNULL(@system_module_id, 0), 'admin', NOW(), '' FROM DUAL
WHERE @module_page IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms = 'system:module:edit');

INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, module_id, create_by, create_time, remark)
SELECT '模块删除', @module_page, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'system:module:remove', '#', IFNULL(@system_module_id, 0), 'admin', NOW(), '' FROM DUAL
WHERE @module_page IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms = 'system:module:remove');

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT 1, m.menu_id FROM sys_menu m
WHERE m.perms IN ('system:module:list', 'system:module:query', 'system:module:add', 'system:module:edit', 'system:module:remove')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu rm WHERE rm.role_id = 1 AND rm.menu_id = m.menu_id);
