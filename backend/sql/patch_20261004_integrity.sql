-- 增量补丁：用户名并发唯一 + 任务日志关联 job_id
-- mysql -uroot -p ry-thinkphp < backend/sql/patch_20261004_integrity.sql

ALTER TABLE sys_user
  ADD COLUMN user_name_active varchar(30)
    GENERATED ALWAYS AS (CASE WHEN del_flag = '0' THEN user_name ELSE NULL END) VIRTUAL,
  ADD UNIQUE KEY uk_user_name_active (user_name_active);

ALTER TABLE sys_job_log
  ADD COLUMN job_id bigint(20) DEFAULT NULL COMMENT '任务ID' AFTER job_log_id,
  ADD KEY idx_sys_job_log_job_id (job_id);
