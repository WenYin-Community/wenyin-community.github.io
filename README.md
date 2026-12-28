# 玟茵开源社区 · 官网

**玟茵开源社区（WenYin Open Source Community）** 官方网站，基于 Bootstrap 5 构建，支持中英双语。

## ✨ 特性

- Bootstrap 5 响应式设计
- 中英双语（自动识别 + 手动切换）
- 现代 UI 与动效组件
- 移动端优先布局

## 🔐 统一身份认证

本站承载**玟茵开源社区统一认证中心**（`auth/` 目录）：一个账号通行全社区——一次登录即在社区各站点（论坛、禅道、PasteBin、封禁面板）保持登录，支持集中用户管理与站点级准入控制，并内置自助注册与密码找回（SMTP 发信）。

登录支持**社区账号密码**与 **GitHub 登录**双入口：已有账号可在「账号设置 → 第三方账号」绑定 GitHub；GitHub 首次登录会进入「完善注册信息」页，由用户手动填写邮箱并发送**社区邮箱验证邮件**（不读取 GitHub 邮箱），验证通过后方可登录，账号默认「注册用户」组（可后台调整），全部账号与权限仍由认证中心统一管理。GitHub OAuth 参数（Client ID / Client Secret / 回调地址 / 开关 / 默认组）可在认证中心后台「系统设置 → GitHub 登录」维护，无需改代码。

安全基线：双层密码哈希（bcrypt 覆盖旧 md5，透明迁移）、密码复杂度策略（8-64 位且须含字母和数字）、强校验 `WY_TICKET_KEY`（≥32B 非占位符）、5 段含 `token_version` 票据（改密/重置/禁用/改组即时失效并清空旧 BBS 凭证）、`/api/password` 强制校验 `old_password` 且禁止通过 API 修改超管、登录防爆破与分站 API 限速解耦、`reset_token` SHA-256 存库、`audit_log` 复合索引、后台防锁死与密钥默认脱敏、反爬虫防护、会话 Cookie 加固；`404.html` 静态资源已全量本地化（无外部 CDN）。

`auth/` 为轻量 PHP 服务——**已在本仓库完整开源**。数据库凭证、票据密钥、Cookie 域等敏感配置从本地 `.env` 读取（模板见 `auth/.env.example`，本身不入库）；GitHub OAuth 参数按需求存于认证中心 `settings` 表，由后台超级管理员维护。

## 🛠 部署说明

本仓库为「静态站点 + 轻量 PHP 认证中心」混合结构，无任何构建步骤。

**一、静态部分**

将仓库内容放置到 Web 服务器站点根目录即可（凡能直接返回 html / css / js 的服务器均可）；本地预览直接用浏览器打开 `index.html`。

**二、认证中心（`auth/`）**

1. **环境要求**：PHP 8.0+（推荐 8.5），需启用 `pdo_mysql`、`mbstring`、`curl` 扩展；MySQL 5.7+（utf8mb4）
2. **建库建表**：创建空数据库后执行建表语句——完整表结构 SQL 见 `auth/BBS-禅道SSO集中认证方案.md` 第四节
3. **配置文件**：复制 `auth/.env.example` 为 `auth/.env`，填写数据库连接、`WY_TICKET_KEY`（用 `openssl rand -hex 32` 生成）、Cookie 域与各站点地址
4. **Web 服务器**：将 `/auth` 下的 PHP 请求转交 PHP-FPM（Nginx 参考：`location ~ \.php$ {}` 内配置 `fastcgi_pass` 指向 PHP-FPM 套接字并引入 `fastcgi.conf`）
5. **后台配置**：登录中心后台可配置 SMTP 发信（注册验证 / 找回密码）、注册开关、人机验证等
6. **GitHub 登录（可选）**：在 GitHub 创建 OAuth App（回调地址填 `https://你的域名/auth/oauth/github_callback.php`），然后执行 `auth/oauth/install.sql` 建表，并在后台「系统设置 → GitHub 登录」填写 Client ID / Client Secret / 回调地址、开启开关并选择 GitHub 注册默认组

**三、社区站点接入**

其他社区站点（论坛 / 禅道 / PasteBin / 封禁面板等）通过中心 HMAC 签名 API 接入：在中心 `apps` 表登记应用与密钥后，站点侧按其架构对接（完整接入清单见 `auth/BBS-禅道SSO集中认证方案.md` 15.18 节）。

> 安全提示：生产环境请启用 HTTPS、关闭 PHP `display_errors`，并妥善保管 `auth/.env`（不入库）。

## 📄 许可

见 [LICENSE](LICENSE) 文件。

## 📞 联系我们

- **邮箱**：admin@wenyinos.com
