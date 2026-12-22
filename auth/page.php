<?php
// wenyinos 认证中心 · 页面壳（左侧品牌区 + 右侧表单区），供 login / register / forgot / reset 使用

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
html { height: 100%; }
body { min-height: 100%; margin: 0; font-family: -apple-system, "Segoe UI", "Noto Sans SC", "PingFang SC", "Microsoft YaHei", sans-serif; }

/* 流式布局：内容超出视口时页面自然滚动，品牌区与表单区随内容等高拉伸（避免居中裁切与白条） */
.login-page { min-height: 100vh; display: flex; }

/* ── 左侧品牌区（紫色渐变自绘）──── */
.brand-side {
	position: relative;
	flex: 0 0 56%;
	overflow: hidden;
	color: #fff;
	background: linear-gradient(160deg, #402a75 0%, #6d4bb8 48%, #8f6ed6 100%);
}
.brand-deco { position: absolute; border-radius: 50%; pointer-events: none; }
.deco-1 { width: 420px; height: 420px; right: -120px; top: -140px; background: radial-gradient(circle, rgba(255,255,255,.18) 0%, rgba(255,255,255,0) 70%); }
.deco-2 { width: 560px; height: 560px; left: -180px; bottom: -260px; background: radial-gradient(circle, rgba(255,255,255,.14) 0%, rgba(255,255,255,0) 70%); }
.brand-inner { position: relative; z-index: 1; padding: 12vh 8% 0 9%; max-width: 620px; }
.brand-logo { width: 52px; height: 52px; border-radius: 12px; display: grid; place-items: center; font-size: 25px; font-weight: 700; background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.35); margin-bottom: 26px; }
.brand-title { font-size: 34px; font-weight: 700; letter-spacing: 2px; margin: 0 0 14px; }
.brand-sub { font-size: 15px; opacity: .85; margin: 0 0 34px; letter-spacing: 1px; }
.brand-points { list-style: none; margin: 0; padding: 0; font-size: 14px; line-height: 2.4; opacity: .9; }
.brand-points li::before { content: '·'; margin-right: 10px; font-weight: 700; }
.brand-foot { position: absolute; left: 9%; bottom: 28px; font-size: 12px; opacity: .7; }
.brand-foot a { color: #fff; opacity: .85; text-decoration: none; border-bottom: 1px solid rgba(255,255,255,.35); }

/* ── 右侧表单区 ──────────────── */
.login-side { flex: 1; display: flex; align-items: center; justify-content: center; background: #fff; padding: 24px; }
.login-box { width: min(380px, 100%); padding-bottom: 40px; }
.box-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 30px; }
.welcome { font-size: 14px; color: #8a81a3; margin-bottom: 8px; }
.sys-name { font-size: 28px; font-weight: 700; color: #2d2640; margin: 0; letter-spacing: 1px; }
.btn-theme-toggle { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; padding: 0; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(111, 66, 193, .32); background: rgba(111, 66, 193, .06); color: #6d4bb8; font-size: .95rem; cursor: pointer; transition: all .25s ease; }
.btn-theme-toggle:hover { border-color: #6d4bb8; background: rgba(111, 66, 193, .14); color: #5c3da3; transform: translateY(-1px); }
.btn-theme-toggle i { transition: transform .3s cubic-bezier(.22, 1, .36, 1); }
.btn-theme-toggle:hover i { transform: rotate(-16deg) scale(1.06); }
.form-label { font-size: 13px; color: #5c5470; }
.form-control { border-radius: 8px; padding: 9px 12px; border-color: #e3ddf0; }
.form-control:focus { border-color: #6d4bb8; box-shadow: 0 0 0 3px rgba(109, 75, 184, .12); }
.field-group { margin-bottom: 20px; }
.field-hint { font-size: 12px; color: #b3aac9; margin-top: 5px; }
.ref-notice { background: #f2eefc; border: 1px solid #d9cdf2; color: #5c3da3; border-radius: 10px; padding: 12px 16px; font-size: 13px; margin-bottom: 20px; }
.ref-notice b { color: #402a75; }
.ref-notice a { color: #5c3da3; font-weight: 600; text-decoration: none; }
.ref-notice a:hover { text-decoration: underline; }
.submit { width: 100%; height: 44px; font-size: 16px; border-radius: 8px; letter-spacing: 4px; background: #6d4bb8; border-color: #6d4bb8; color: #fff; }
.submit:hover { background: #5c3da3; border-color: #5c3da3; color: #fff; }
.link-row { display: flex; justify-content: space-between; margin-top: 16px; font-size: 13px; }
.link-row a { color: #6d4bb8; text-decoration: none; }
.link-row a:hover { text-decoration: underline; }
.login-footer { margin-top: 46px; padding-top: 14px; border-top: 1px solid #efeaf8; text-align: center; font-size: 12px; color: #9a91b0; }
.login-footer a { color: #8a7ab8; text-decoration: none; }
.success-box { border: 1px solid #d9f0dd; background: #f2fbf4; color: #2e7d43; border-radius: 10px; padding: 18px 20px; font-size: 14px; line-height: 1.8; }
.success-box a { color: #2e7d43; font-weight: 600; }

/* ── 日间 / 夜间主题（与主页共用 wenyin-theme）── */
[data-theme="dark"] { color-scheme: dark; --bs-body-bg: #120d1d; --bs-body-color: #c9c0dc; --bs-emphasis-color: #f1ecf9; --bs-border-color: #30254a; --bs-secondary-bg: #201831; --bs-tertiary-bg: #1c152b; --bs-link-color: #a580f2; --bs-link-hover-color: #c4b0ff; }
[data-theme="dark"] .login-side { background: #120d1d; }
[data-theme="dark"] .welcome { color: #9d90b8; }
[data-theme="dark"] .sys-name { color: #f1ecf9; }
[data-theme="dark"] .form-label { color: #c9c0dc; }
[data-theme="dark"] .form-control { background: #1c152b; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .form-control:focus { border-color: #a580f2; box-shadow: 0 0 0 3px rgba(165, 128, 242, .18); }
[data-theme="dark"] .field-hint { color: #9d90b8; }
[data-theme="dark"] .ref-notice { background: rgba(165, 128, 242, .12); border-color: #4a3a70; color: #d6c6ff; }
[data-theme="dark"] .ref-notice b { color: #f1ecf9; }
[data-theme="dark"] .ref-notice a { color: #c4b0ff; }
[data-theme="dark"] .submit { background: #7347c9; border-color: #7347c9; }
[data-theme="dark"] .submit:hover { background: #865cd6; border-color: #865cd6; }
[data-theme="dark"] .link-row a { color: #a580f2; }
[data-theme="dark"] .login-footer { border-top-color: #30254a; color: #9d90b8; }
[data-theme="dark"] .login-footer a { color: #c4b0ff; }
[data-theme="dark"] .success-box { background: #16281c; border-color: #28563a; color: #8fd0a3; }
[data-theme="dark"] .success-box a { color: #8fd0a3; }
[data-theme="dark"] .btn-theme-toggle { border-color: rgba(165, 128, 242, .36); background: rgba(165, 128, 242, .1); color: #ffd97d; }
[data-theme="dark"] .btn-theme-toggle:hover { border-color: rgba(255, 217, 125, .65); background: rgba(255, 217, 125, .14); color: #ffe8a3; }

@media (max-width: 900px) {
	.brand-side { display: none; }
	.login-side { align-items: flex-start; padding: 40px 24px; }
}
</style>
</head>
<body>
<div class="login-page">

	<!-- 左侧品牌区 -->
	<div class="brand-side">
		<div class="brand-deco deco-1"></div>
		<div class="brand-deco deco-2"></div>
		<div class="brand-inner">
			<div class="brand-logo">玟</div>
			<h1 class="brand-title">玟茵开源社区</h1>
			<p class="brand-sub">统一身份认证 · 全站通行</p>
			<ul class="brand-points">
				<li>一次登录 · 论坛与项目管理自动通行</li>
				<li>账号统一管理 · 站点访问权限可控</li>
				<li>修改密码全域同步 · 安全可靠</li>
			</ul>
		</div>
		<div class="brand-foot">玟茵开源社区 · wenyinos.com　<a href="https://wenyinos.com">返回主站</a></div>
	</div>

	<!-- 右侧表单区 -->
	<div class="login-side">
		<div class="login-box">
			<div class="box-head">
				<div>
					<div class="welcome"><?php echo wy_h($box_welcome); ?></div>
					<h2 class="sys-name"><?php echo wy_h($box_title); ?></h2>
				</div>
				<button type="button" id="themeToggle" class="btn-theme-toggle" aria-label="切换暗色模式" title="切换暗色模式" aria-pressed="false">
					<i class="fas fa-moon" aria-hidden="true"></i>
				</button>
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
	</div>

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
