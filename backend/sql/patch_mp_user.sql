-- ThinkPHP 小程序用户独立表；已有数据库可单独执行本文件。
CREATE TABLE IF NOT EXISTS mp_user (
  mp_user_id bigint NOT NULL AUTO_INCREMENT COMMENT '小程序用户ID',
  openid varchar(64) NOT NULL,
  unionid varchar(64) DEFAULT NULL,
  nick_name varchar(64) NOT NULL DEFAULT '',
  avatar varchar(500) NOT NULL DEFAULT '',
  phonenumber varchar(20) NOT NULL DEFAULT '',
  sex char(1) NOT NULL DEFAULT '2',
  status char(1) NOT NULL DEFAULT '0',
  token_version bigint NOT NULL DEFAULT 0 COMMENT '停用或启用后旧会话失效',
  login_ip varchar(128) NOT NULL DEFAULT '',
  login_date datetime DEFAULT NULL,
  create_time datetime DEFAULT NULL,
  update_time datetime DEFAULT NULL,
  remark varchar(500) DEFAULT NULL,
  PRIMARY KEY (mp_user_id),
  UNIQUE KEY uk_mp_user_openid (openid),
  KEY idx_mp_user_unionid (unionid)
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COMMENT='微信小程序用户';
