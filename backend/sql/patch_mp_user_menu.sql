-- 可重复执行，使用自动 ID，避免覆盖现有菜单。
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, create_by, create_time, remark)
SELECT '小程序', 0, 5, 'mp', NULL, '', '', 1, 0, 'M', '0', '0', '', 'wechat', 'admin', NOW(), '小程序管理' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE parent_id=0 AND path='mp' AND menu_type='M');
SET @mp_parent = (SELECT menu_id FROM sys_menu WHERE parent_id=0 AND path='mp' AND menu_type='M' ORDER BY menu_id LIMIT 1);
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, create_by, create_time, remark)
SELECT '小程序用户', @mp_parent, 1, 'mpUser', 'mp/user/index', '', 'MpUser', 1, 0, 'C', '0', '0', 'mp:user:list', 'user', 'admin', NOW(), '小程序用户管理' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms='mp:user:list');
SET @mp_page = (SELECT menu_id FROM sys_menu WHERE perms='mp:user:list' ORDER BY menu_id LIMIT 1);
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, create_by, create_time, remark)
SELECT '用户查询', @mp_page, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'mp:user:query', '#', 'admin', NOW(), '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms='mp:user:query');
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, create_by, create_time, remark)
SELECT '用户修改', @mp_page, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'mp:user:edit', '#', 'admin', NOW(), '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms='mp:user:edit');
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, `query`, route_name, is_frame, is_cache, menu_type, visible, status, perms, icon, create_by, create_time, remark)
SELECT '用户删除', @mp_page, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'mp:user:remove', '#', 'admin', NOW(), '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE perms='mp:user:remove');
INSERT INTO sys_role_menu (role_id, menu_id)
SELECT 1, m.menu_id FROM sys_menu m WHERE (m.menu_id=@mp_parent OR m.menu_id=@mp_page OR m.parent_id=@mp_page)
AND NOT EXISTS (SELECT 1 FROM sys_role_menu rm WHERE rm.role_id=1 AND rm.menu_id=m.menu_id);
