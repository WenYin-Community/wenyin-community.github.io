# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

WenYin Open Source Community (玟茵开源社区) official website - a static site built with Bootstrap 5, featuring bilingual (Chinese/English) support. Deployed via GitHub Pages at https://wenyinos.com.

Additionally hosts the community **unified authentication center** under `auth/` - a lightweight PHP 8 + MySQL service providing site-wide SSO (cross-subdomain ticket cookie + HMAC-signed API), central user/group management and per-site admission control. Design doc: `auth/BBS-禅道SSO集中认证方案.md`. Login supports community account/password and GitHub OAuth side by side: existing accounts can bind GitHub, first-time GitHub login asks the user to enter an email and completes community email verification (never reads the GitHub email), and all OAuth parameters are editable in the admin settings page.

## Development

**No build step required.** Open `index.html` directly in a browser to preview.

**Regenerate favicons** (requires ImageMagick):
```bash
convert assets/img/wenyin-logo.png -define icon:auto-resize="16,32,48,64,128,256" assets/img/favicon/favicon.ico
convert assets/img/wenyin-logo.png -resize 32x32 assets/img/favicon/favicon-32x32.png
convert assets/img/wenyin-logo.png -resize 16x16 assets/img/favicon/favicon-16x16.png
convert assets/img/wenyin-logo.png -resize 180x180 assets/img/favicon/apple-touch-icon.png
```

## Architecture

- **index.html** - Single-page site with all content
- **404.html** - Custom error page (fully self-hosted local assets, no external CDN)
- **assets/css/style.css** - Custom styles; CSS variables defined in `:root`
- **assets/js/main.js** - Language switching, scroll effects, animations
- **auth/** - Unified authentication center (PHP 8 + MySQL): login/register/profile/admin pages, `api.php` HMAC-signed endpoints (`verify` / `ticket` / `password` / `migrate` / `revoke`), 5-part `token_version`-backed tickets, mandatory `WY_TICKET_KEY` (≥32B), `reset_token` SHA-256 hashing, per-app API rate limiting, DB/ticket/cookie secrets read from `auth/.env` (not in repo); GitHub OAuth params live in the `settings` table
- **auth/oauth/** - GitHub OAuth login/binding: `github_start.php` (login/bind/admin_bind), `github_callback.php`, `install.sql` (`user_oauth` + `oauth_bind_ticket`). OAuth Client ID/Secret/callback/switch/default group live in the `settings` table and are editable in admin → 系统设置 → GitHub 登录

## Bilingual System

All translatable text uses `data-zh` and `data-en` attributes:
```html
<span data-zh="中文文本" data-en="English text">中文文本</span>
```

The JavaScript in `main.js` handles:
- Browser language auto-detection
- Language preference stored in `localStorage` (key: `wenyin-lang`)
- Toggle switch in navbar for manual switching

## CSS Variables

```css
:root {
    --purple-primary: #6f42c1;
    --purple-dark: #4a2c82;
    --gradient-success: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --bg-purple: #5a3e8e;
}
```

## External Dependencies (CDN)

- Bootstrap 5.3.3
- Font Awesome 6.5.1
- GitHub Buttons
