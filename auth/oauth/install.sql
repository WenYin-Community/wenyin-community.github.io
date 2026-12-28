-- wenyinos 认证中心 · GitHub OAuth 支持（新增表）
-- 执行：mysql -u<user> -p <db> < install.sql
-- 仅新增表，不修改现有 users / apps / settings 表结构。

-- 1. GitHub 绑定关系（账号主体仍是 users.uid）
CREATE TABLE IF NOT EXISTS `user_oauth` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `uid` int(10) unsigned NOT NULL,
  `provider` varchar(16) NOT NULL DEFAULT 'github',
  `provider_uid` varchar(32) NOT NULL,
  `provider_login` varchar(64) NOT NULL DEFAULT '',
  `avatar_url` varchar(255) NOT NULL DEFAULT '',
  `bind_time` int(10) unsigned NOT NULL DEFAULT '0',
  `last_login` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_provider_uid` (`provider`,`provider_uid`),
  UNIQUE KEY `uk_uid_provider` (`uid`,`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. 管理员人工协助绑定的一次性凭证（30 分钟有效，一次性）
CREATE TABLE IF NOT EXISTS `oauth_bind_ticket` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `uid` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expire` int(10) unsigned NOT NULL DEFAULT '0',
  `used` tinyint(4) NOT NULL DEFAULT '0',
  `create_date` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_token_hash` (`token_hash`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
