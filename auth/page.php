<?php
// wenyinos 认证中心 · 页面壳（主页同款紫色主题：顶部品牌栏 + 渐变品牌区 + 表单卡片）
// 供 login / register / forgot / reset / verify / oauth 注册页使用

function wy_page_head($title, $box_welcome = '欢迎登录', $box_title = '统一认证中心')
{
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/x-icon" href="../assets/img/favicon/favicon.ico">
<link rel="icon" type="image/png" sizes="32x32" href="../assets/img/favicon/favicon-32x32.png">
<title><?php echo wy_h($title); ?> · 玟茵开源社区</title>
<script>
(function(){try{var s=localStorage.getItem('wenyin-theme');var d=s==='dark'||(!s&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);if(d){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark');}}catch(e){}})();
</script>
<link rel="stylesheet" href="../assets/lib/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="../assets/lib/font-awesome/css/all.min.css">
<style>
@font-face { font-family: 'Questrial'; src: url('../assets/lib/fonts/questrial-latin-400.woff2') format('woff2'); font-weight: 400; font-style: normal; font-display: swap; }
@font-face { font-family: 'Noto Sans SC'; src: url('../assets/lib/fonts/noto-sans-sc-300.woff2') format('woff2'); font-weight: 300; font-style: normal; font-display: swap; }
@font-face { font-family: 'Noto Sans SC'; src: url('../assets/lib/fonts/noto-sans-sc-400.woff2') format('woff2'); font-weight: 400; font-style: normal; font-display: swap; }
@font-face { font-family: 'Noto Sans SC'; src: url('../assets/lib/fonts/noto-sans-sc-500.woff2') format('woff2'); font-weight: 500; font-style: normal; font-display: swap; }
@font-face { font-family: 'Noto Sans SC'; src: url('../assets/lib/fonts/noto-sans-sc-700.woff2') format('woff2'); font-weight: 700; font-style: normal; font-display: swap; }
:root {
	--purple-primary: #6f42c1;
	--purple-dark: #4a2c82;
	--purple-deep: #3b2266;
	--gradient-hero: linear-gradient(160deg, #4a2c82 0%, #6f42c1 50%, #8b5fd6 100%);
	--page-bg: #fcfafd;
	--card-bg-warm: #f6f2fa;
	--text-ink: #2d2140;
	--text-body: #504a5e;
	--text-muted-purple: #6b5b8a;
	--border-soft: #e5ddf0;
	--font-display: 'Questrial', 'Noto Sans SC', sans-serif;
	--font-serif: 'Noto Serif SC', 'Songti SC', serif;
	--font-body: 'Noto Sans SC', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
	--radius-sm: 10px;
	--card-radius: 16px;
	--radius-lg: 22px;
	--radius-pill: 9999px;
	--shadow-card: 0 4px 20px rgba(74, 44, 130, 0.05), 0 1px 2px rgba(74, 44, 130, 0.04);
	--shadow-soft: 0 14px 36px rgba(74, 44, 130, 0.08), 0 2px 8px rgba(74, 44, 130, 0.04);
}
* { box-sizing: border-box; }
html { height: 100%; }
body {
	min-height: 100%;
	margin: 0;
	font-family: var(--font-body);
	color: var(--text-ink);
	background:
		radial-gradient(60% 50% at 10% 0%, rgba(111, 66, 193, .08) 0%, rgba(111, 66, 193, 0) 60%),
		radial-gradient(50% 40% at 90% 100%, rgba(139, 95, 214, .07) 0%, rgba(139, 95, 214, 0) 60%),
		var(--page-bg);
	transition: background-color .25s ease, color .25s ease;
	-webkit-font-smoothing: antialiased;
}
.auth-page { min-height: 100vh; display: flex; flex-direction: column; padding: 0 24px; }
.auth-topbar { width: min(1120px, 100%); margin: 0 auto; padding: 22px 2px 18px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
.auth-brand { display: flex; align-items: center; gap: 11px; text-decoration: none; }
.brand-logo-mark { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; color: #fff; font-size: 19px; font-weight: 700; background: var(--gradient-hero); box-shadow: 0 6px 16px rgba(74, 44, 130, .18); }
.brand-text { display: flex; flex-direction: column; line-height: 1.25; }
.brand-name { font-family: var(--font-display); font-size: 19px; font-weight: 600; color: var(--text-ink); letter-spacing: .05em; }
.brand-en { font-size: 10px; letter-spacing: .14em; color: var(--text-muted-purple); text-transform: uppercase; margin-top: 2px; }
.auth-topbar-actions { display: flex; align-items: center; gap: 12px; }
.topbar-note { font-size: 12px; color: var(--text-muted-purple); letter-spacing: .04em; }
.auth-shell { width: min(1120px, 100%); margin: 0 auto; flex: 1; display: flex; min-height: 620px; border: 1px solid var(--border-soft); border-radius: var(--radius-lg); overflow: hidden; background: #fff; box-shadow: var(--shadow-soft); }
.brand-side { position: relative; flex: 0 0 46%; overflow: hidden; color: #fff; background: var(--gradient-hero); display: flex; flex-direction: column; }
.brand-deco { position: absolute; border-radius: 50%; pointer-events: none; }
.deco-1 { width: 460px; height: 460px; right: -150px; top: -170px; background: radial-gradient(circle, rgba(255,255,255,.17) 0%, rgba(255,255,255,0) 68%); }
.deco-2 { width: 620px; height: 620px; left: -220px; bottom: -300px; background: radial-gradient(circle, rgba(59,34,102,.24) 0%, rgba(59,34,102,0) 68%); }
.brand-inner { position: relative; z-index: 1; padding: 58px 48px 0; max-width: 540px; }
.brand-kicker { display: inline-flex; align-items: center; gap: 8px; font-size: 11px; letter-spacing: .16em; text-transform: uppercase; color: rgba(255,255,255,.8); margin-bottom: 23px; }
.brand-kicker::before { content: ''; width: 26px; height: 1px; background: rgba(255,255,255,.6); }
.brand-title { font-family: var(--font-display); font-size: clamp(32px, 4vw, 42px); font-weight: 600; letter-spacing: .09em; line-height: 1.3; margin: 0 0 14px; text-shadow: 0 4px 22px rgba(45,33,64,.18); }
.brand-sub { font-size: 14px; letter-spacing: .08em; opacity: .85; margin: 0 0 36px; }
.brand-points { list-style: none; margin: 0; padding: 0; font-size: 13.5px; line-height: 2.4; opacity: .92; }
.brand-points li { display: flex; align-items: center; gap: 9px; }
.brand-points li i { width: 15px; height: 15px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 8px; background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.24); }
.brand-foot { position: relative; margin-top: auto; padding: 28px 48px 30px; font-size: 12px; color: rgba(255,255,255,.72); }
.brand-foot a { color: rgba(255,255,255,.9); text-decoration: none; border-bottom: 1px solid rgba(255,255,255,.35); }
.brand-foot a:hover { color: #fff; border-color: #fff; }
.login-side { flex: 1; display: flex; align-items: center; justify-content: center; background: #fff; padding: 46px 52px; }
.login-box { width: min(380px, 100%); }
.box-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 30px; }
.welcome { font-size: 11px; letter-spacing: .14em; text-transform: uppercase; color: var(--text-muted-purple); margin-bottom: 8px; }
.sys-name { font-family: var(--font-display); font-size: 30px; font-weight: 600; color: var(--text-ink); margin: 0; letter-spacing: .05em; }
.btn-theme-toggle { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; padding: 0; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(111, 66, 193, .28); background: rgba(111, 66, 193, .05); color: var(--purple-primary); font-size: .92rem; cursor: pointer; transition: all .25s ease; }
.btn-theme-toggle:hover { border-color: var(--purple-primary); background: rgba(111, 66, 193, .12); color: var(--purple-dark); transform: translateY(-1px); }
.btn-theme-toggle i { transition: transform .3s cubic-bezier(.22, 1, .36, 1); }
.btn-theme-toggle:hover i { transform: rotate(-16deg) scale(1.06); }
.form-label { font-size: 12.5px; font-weight: 500; color: var(--text-body); margin-bottom: 6px; }
.form-control { border-radius: var(--radius-sm); padding: 10px 13px; border-color: var(--border-soft); background: #fff; color: var(--text-ink); }
.form-control::placeholder { color: #b3aac9; }
.form-control:focus { border-color: var(--purple-primary); box-shadow: 0 0 0 3px rgba(111, 66, 193, .12); }
.field-group { margin-bottom: 20px; }
.field-hint { font-size: 11.5px; color: var(--text-muted-purple); margin-top: 6px; line-height: 1.65; }
.ref-notice { background: var(--card-bg-warm); border: 1px solid var(--border-soft); color: var(--purple-dark); border-radius: var(--radius-sm); padding: 12px 16px; font-size: 13px; margin-bottom: 20px; }
.ref-notice b { color: var(--text-ink); }
.ref-notice a { color: var(--purple-primary); font-weight: 600; text-decoration: none; }
.ref-notice a:hover { text-decoration: underline; }
.submit { width: 100%; height: 46px; font-size: 15px; font-weight: 600; border-radius: var(--radius-sm); letter-spacing: .12em; background: var(--text-ink); border: 1px solid var(--text-ink); color: #fff; transition: all .22s cubic-bezier(.22,1,.36,1); }
.submit:hover { background: var(--purple-deep); border-color: var(--purple-deep); color: #fff; transform: translateY(-1px); box-shadow: 0 8px 22px rgba(59, 34, 102, .22); }
.link-row { display: flex; justify-content: space-between; gap: 12px; margin-top: 17px; font-size: 12.5px; }
.link-row a { color: var(--purple-primary); text-decoration: none; }
.link-row a:hover { color: var(--purple-dark); text-decoration: underline; }
.login-footer { margin-top: 42px; padding-top: 15px; border-top: 1px solid var(--border-soft); text-align: center; font-size: 11.5px; color: var(--text-muted-purple); line-height: 1.7; }
.login-footer a { color: var(--purple-primary); text-decoration: none; }
.success-box { border: 1px solid #cfe9d5; background: #f3fbf5; color: #2c7a42; border-radius: var(--radius-sm); padding: 17px 19px; font-size: 13.5px; line-height: 1.8; }
.success-box a { color: #2c7a42; font-weight: 600; }
.auth-page-foot { width: min(1120px, 100%); margin: 0 auto; padding: 16px 2px 24px; text-align: center; font-size: 11px; color: #9a91b0; letter-spacing: .02em; }
.auth-page-foot a { color: var(--text-muted-purple); text-decoration: none; }
.auth-page-foot a:hover { color: var(--purple-primary); }
.alert { border-radius: var(--radius-sm); }

/* ── 日间 / 夜间主题（与主页共用 wenyin-theme）── */
[data-theme="dark"] {
	color-scheme: dark;
	--purple-primary: #a580f2;
	--purple-dark: #8a5ee6;
	--purple-deep: #c4b0ff;
	--gradient-hero: linear-gradient(160deg, #1b1033 0%, #311d5c 52%, #4c2d87 100%);
	--page-bg: #120d1d;
	--card-bg-warm: #1c152b;
	--text-ink: #f1ecf9;
	--text-body: #c9c0dc;
	--text-muted-purple: #9d90b8;
	--border-soft: #30254a;
}
[data-theme="dark"] body { background: radial-gradient(60% 50% at 10% 0%, rgba(165,128,242,.08) 0%, rgba(165,128,242,0) 60%), radial-gradient(50% 40% at 90% 100%, rgba(139,95,214,.07) 0%, rgba(139,95,214,0) 60%), var(--page-bg); }
[data-theme="dark"] .auth-shell { background: #1c152b; border-color: var(--border-soft); }
[data-theme="dark"] .brand-name, [data-theme="dark"] .sys-name { color: var(--text-ink); }
[data-theme="dark"] .brand-en, [data-theme="dark"] .welcome, [data-theme="dark"] .field-hint, [data-theme="dark"] .login-footer, [data-theme="dark"] .topbar-note { color: var(--text-muted-purple); }
[data-theme="dark"] .login-side { background: #1c152b; }
[data-theme="dark"] .form-label { color: var(--text-body); }
[data-theme="dark"] .form-control { background: #181226; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .form-control:focus { border-color: #a580f2; box-shadow: 0 0 0 3px rgba(165, 128, 242, .18); }
[data-theme="dark"] .ref-notice { background: rgba(165, 128, 242, .12); border-color: #4a3a70; color: #d6c6ff; }
[data-theme="dark"] .ref-notice b { color: #f1ecf9; }
[data-theme="dark"] .ref-notice a { color: #c4b0ff; }
[data-theme="dark"] .submit { background: #7347c9; border-color: #7347c9; }
[data-theme="dark"] .submit:hover { background: #865cd6; border-color: #865cd6; }
[data-theme="dark"] .link-row a { color: #a580f2; }
[data-theme="dark"] .login-footer { border-top-color: #30254a; }
[data-theme="dark"] .login-footer a { color: #c4b0ff; }
[data-theme="dark"] .success-box { background: #16281c; border-color: #28563a; color: #8fd0a3; }
[data-theme="dark"] .success-box a { color: #8fd0a3; }
[data-theme="dark"] .btn-theme-toggle { border-color: rgba(165, 128, 242, .36); background: rgba(165, 128, 242, .1); color: #ffd97d; }
[data-theme="dark"] .btn-theme-toggle:hover { border-color: rgba(255, 217, 125, .65); background: rgba(255, 217, 125, .14); color: #ffe8a3; }
[data-theme="dark"] .auth-page-foot { color: #9d90b8; }
@media (max-width: 900px) {
	.auth-page { padding: 0 16px; }
	.auth-topbar { padding-top: 16px; }
	.auth-shell { flex-direction: column; min-height: 0; }
	.brand-side { flex: 0 0 auto; min-height: 220px; }
	.brand-inner { padding: 32px 26px 0; }
	.brand-title { font-size: 28px; }
	.brand-sub { margin-bottom: 18px; }
	.brand-points { display: none; }
	.brand-foot { padding: 18px 26px 22px; }
	.login-side { padding: 32px 26px 38px; }
	.topbar-note { display: none; }
}
</style>
</head>
<body>
<div class="auth-page">
	<header class="auth-topbar">
		<a class="auth-brand" href="https://wenyinos.com">
			<span class="brand-logo-mark">玟</span>
			<span class="brand-text"><span class="brand-name">玟茵开源社区</span><span class="brand-en">WenYin Open Source Community</span></span>
		</a>
		<div class="auth-topbar-actions">
			<span class="topbar-note">统一身份认证 · 全站通行</span>
			<button type="button" id="themeToggle" class="btn-theme-toggle" aria-label="切换暗色模式" title="切换暗色模式" aria-pressed="false"><i class="fas fa-moon" aria-hidden="true"></i></button>
			<a class="btn btn-sm btn-outline-secondary" href="https://wenyinos.com">返回主站</a>
		</div>
	</header>

	<main class="auth-shell">
		<section class="brand-side">
			<div class="brand-deco deco-1"></div>
			<div class="brand-deco deco-2"></div>
			<div class="brand-inner">
				<div class="brand-kicker">WenYin Community</div>
				<h1 class="brand-title">玟茵开源社区</h1>
				<p class="brand-sub">统一身份认证 · 一次登录全站通行</p>
				<ul class="brand-points">
					<li><i class="fas fa-check"></i>论坛、项目管理、代码粘贴与封禁面板统一通行</li>
					<li><i class="fas fa-check"></i>账号与组权限集中管理，站点准入可控</li>
					<li><i class="fas fa-check"></i>密码全域同步，支持 GitHub 快捷登录</li>
				</ul>
			</div>
			<div class="brand-foot">玟茵开源社区 · wenyinos.com　<a href="https://wenyinos.com">返回主站</a></div>
		</section>

		<section class="login-side">
			<div class="login-box">
				<div class="box-head">
					<div>
						<div class="welcome"><?php echo wy_h($box_welcome); ?></div>
						<h2 class="sys-name"><?php echo wy_h($box_title); ?></h2>
					</div>
				</div>
<?php
}

function wy_page_foot($footer_note = '账号开通 / 密码问题请联系社区管理员')
{
?>
				<div class="login-footer">
					<?php echo wy_h($footer_note); ?>
				</div>
			</div>
		</section>
	</main>

	<footer class="auth-page-foot">玟茵开源社区 · 统一认证中心　<a href="https://wenyinos.com">wenyinos.com</a></footer>
</div>
<script src="../assets/js/auth-theme.js"></script>
</body>
</html>
<?php
}

// 表单错误提示块
function wy_error_box($error)
{
	if($error === '') return;
	echo '<div class="alert alert-danger py-2 small" style="border-radius:8px;">' . wy_h($error) . '</div>';
}
