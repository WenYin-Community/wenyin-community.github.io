<?php
// wenyinos 认证中心 · 后台公共布局
require dirname(__DIR__) . '/core.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
wy_session_start();

$admin_user = wy_require_admin();

function admin_csrf()
{
	if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = wy_rand_hex(32);
	return $_SESSION['csrf'];
}

function admin_csrf_check()
{
	if(empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$_POST['csrf']))
	{
		http_response_code(400);
		exit('CSRF 校验失败');
	}
}

function admin_header($title, $subtitle = '')
{
	global $admin_user;
	$navs = array(
		'index.php' => array('用户管理', 'fa-users'),
		'groups.php' => array('组管理', 'fa-layer-group'),
		'apps.php' => array('应用密钥', 'fa-key'),
		'settings.php' => array('系统设置', 'fa-gear'),
	);
	$current = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/x-icon" href="../../assets/img/favicon/favicon.ico">
<link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/favicon/favicon-32x32.png">
<title><?php echo wy_h($title); ?> · 认证中心后台</title>
<script>
(function(){try{var s=localStorage.getItem('wenyin-theme');var d=s==='dark'||(!s&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);if(d){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark');}}catch(e){}})();
</script>
<link rel="stylesheet" href="../../assets/lib/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="../../assets/lib/font-awesome/css/all.min.css">
<style>
:root {
	--admin-primary: #6f42c1;
	--admin-primary-dark: #4a2c82;
	--admin-primary-soft: #f6f2fa;
	--admin-border: #e5ddf0;
	--admin-muted: #6b5b8a;
	--admin-bg: #fcfafd;
}
body { background: var(--admin-bg); font-family: -apple-system, "Segoe UI", "Noto Sans SC", "PingFang SC", "Microsoft YaHei", sans-serif; color: #2d2640; font-size: 15px; }
.admin-navbar { background: #fff; border-bottom: 1px solid var(--admin-border); box-shadow: 0 1px 2px rgba(64, 42, 117, .04); }
.admin-navbar .navbar-brand { color: var(--admin-primary) !important; font-weight: 700; letter-spacing: .3px; }
.brand-mark { width: 30px; height: 30px; border-radius: 8px; background: linear-gradient(160deg, #402a75 0%, #6d4bb8 100%); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; margin-right: 8px; }
.admin-nav { display: flex; flex-direction: row; flex-wrap: wrap; gap: 4px; }
.admin-nav .nav-link { color: #5c5470; border-radius: 8px; padding: 7px 14px; font-size: 15px; }
.admin-nav .nav-link:hover { background: #f5f1fd; color: var(--admin-primary-dark); }
.admin-nav .nav-link.active { background: var(--admin-primary-soft); color: var(--admin-primary-dark) !important; font-weight: 600; }
.admin-user { font-size: 14px; color: var(--admin-muted); }
.admin-page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin: 2px 0 24px; }
.admin-eyebrow { font-size: 12px; letter-spacing: 1.6px; text-transform: uppercase; color: #9a91b0; margin-bottom: 6px; }
.admin-title { font-size: 28px; font-weight: 700; color: #2d2640; margin: 0; letter-spacing: .5px; }
.admin-subtitle { font-size: 14px; color: var(--admin-muted); margin-top: 7px; }
.card { border: 1px solid var(--admin-border); border-radius: 16px; box-shadow: 0 4px 20px rgba(74, 44, 130, .05), 0 1px 2px rgba(74, 44, 130, .04); }
.card-header { background: #faf8ff; border-bottom: 1px solid #eee8fa; padding: 15px 20px; font-weight: 600; font-size: 15px; color: #2d2640; }
.card-header .card-title-icon { color: var(--admin-primary); margin-right: 7px; }
.card-body { padding: 20px; }
.table { font-size: 14.5px; margin-bottom: 0; }
.table > thead th { font-size: 12.5px; letter-spacing: .3px; color: var(--admin-muted); font-weight: 600; background: #faf8ff; border-bottom: 1px solid #eee8fa; padding-top: 11px; padding-bottom: 11px; white-space: nowrap; }
.table > tbody > tr > td { padding-top: 11px; padding-bottom: 11px; vertical-align: middle; }
.table-hover > tbody > tr:hover > * { --bs-table-hover-bg: #faf8ff; }
.badge { font-size: 12px; }
.badge-g { background: var(--admin-primary-soft); color: var(--admin-primary); font-weight: 500; margin-right: 4px; }
.badge-soft { background: #f5f3f9; color: #6f6784; font-weight: 500; }
.section-label { font-size: 13px; font-weight: 600; color: var(--admin-primary); letter-spacing: .4px; margin-bottom: 9px; }
.field-hint { font-size: 12px; color: #9a91b0; margin-top: 5px; line-height: 1.65; }
.stat-card { border: 1px solid var(--admin-border); border-radius: 14px; background: #fff; padding: 16px 18px; height: 100%; box-shadow: 0 4px 16px rgba(64, 42, 117, .04); }
.stat-card .stat-value { font-size: 26px; font-weight: 700; color: #2d2640; line-height: 1.2; }
.stat-card .stat-label { font-size: 13px; color: var(--admin-muted); margin-top: 4px; }
.stat-card .stat-icon { width: 36px; height: 36px; border-radius: 10px; background: var(--admin-primary-soft); color: var(--admin-primary); display: grid; place-items: center; font-size: 15px; }
.choice-grid { display: flex; flex-wrap: wrap; gap: 8px; }
.choice-item { display: flex; align-items: center; gap: 7px; padding: 7px 12px; border: 1px solid #e3ddf0; border-radius: 8px; background: #fff; font-size: 13px; color: #5c5470; cursor: pointer; margin: 0; }
.choice-item:hover { border-color: #b7a5dd; background: #faf8ff; }
.app-grid { display: flex; flex-wrap: wrap; gap: 8px; }
.app-check { display: flex; align-items: center; gap: 7px; padding: 7px 12px; border: 1px solid #e3ddf0; border-radius: 8px; background: #fff; font-size: 13px; color: #5c5470; cursor: pointer; margin: 0; }
.app-check:hover { border-color: #b7a5dd; background: #faf8ff; }
.group-choice { display: flex; align-items: flex-start; gap: 9px; padding: 11px 13px; border: 1px solid #e3ddf0; border-radius: 9px; background: #fff; cursor: pointer; margin: 0 0 8px; }
.group-choice:hover { border-color: #b7a5dd; background: #faf8ff; }
.group-choice input { margin-top: 3px; }
.user-avatar { width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(160deg, #402a75, #6d4bb8); color: #fff; display: grid; place-items: center; font-size: 22px; font-weight: 700; flex-shrink: 0; }
.group-card { border: 1px solid var(--admin-border); border-radius: 14px; }
.group-card .card-header { background: #faf8ff; border-bottom: 1px solid #eee8fa; padding: 14px 18px; }
.group-title { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
.group-name { font-size: 17px; font-weight: 600; color: #2d2640; }
.group-meta { font-size: 13px; color: var(--admin-muted); }
.group-footer { border-top: 1px solid #f0ebfa; margin-top: 16px; padding-top: 12px; }
.new-group-card { border-style: dashed; }
.btn-brand { background: var(--admin-primary); border-color: var(--admin-primary); }
.btn-brand:hover { background: var(--admin-primary-dark); border-color: var(--admin-primary-dark); }
.form-control, .form-select { border-radius: 8px; border-color: #e3ddf0; }
.form-control:focus, .form-select:focus { border-color: var(--admin-primary); box-shadow: 0 0 0 3px rgba(109, 75, 184, .12); }
.form-label { font-size: 13.5px; color: #5c5470; }
.btn-theme-toggle { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; padding: 0; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(111, 66, 193, .32); background: rgba(111, 66, 193, .06); color: var(--admin-primary); font-size: .9rem; cursor: pointer; transition: all .25s ease; }
.btn-theme-toggle:hover { border-color: var(--admin-primary); background: rgba(111, 66, 193, .14); color: var(--admin-primary-dark); transform: translateY(-1px); }
.btn-theme-toggle i { transition: transform .3s cubic-bezier(.22, 1, .36, 1); }
.btn-theme-toggle:hover i { transform: rotate(-16deg) scale(1.06); }

/* ── 日间 / 夜间主题（与主页共用 wenyin-theme）── */
[data-theme="dark"] { color-scheme: dark; --bs-body-bg: #120d1d; --bs-body-color: #c9c0dc; --bs-emphasis-color: #f1ecf9; --bs-border-color: #30254a; --bs-secondary-bg: #201831; --bs-tertiary-bg: #1c152b; --bs-link-color: #a580f2; --bs-link-hover-color: #c4b0ff; }
[data-theme="dark"] body { background: #120d1d; color: #c9c0dc; }
[data-theme="dark"] .admin-navbar { background: #1c152b; border-bottom-color: #30254a; }
[data-theme="dark"] .admin-navbar .navbar-brand { color: #c4b0ff !important; }
[data-theme="dark"] .admin-nav .nav-link { color: #c9c0dc; }
[data-theme="dark"] .admin-nav .nav-link:hover { background: #241b36; color: #c4b0ff; }
[data-theme="dark"] .admin-nav .nav-link.active { background: rgba(165, 128, 242, .16); color: #c4b0ff !important; }
[data-theme="dark"] .admin-title, [data-theme="dark"] .stat-card .stat-value { color: #f1ecf9; }
[data-theme="dark"] .card { background: #1c152b; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .card-header, [data-theme="dark"] .group-card .card-header { background: #201831; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .table { --bs-table-bg: #1c152b; --bs-table-color: #c9c0dc; --bs-table-hover-bg: #241b36; --bs-table-hover-color: #f1ecf9; --bs-table-border-color: #30254a; }
[data-theme="dark"] .table > thead th { background: #201831; color: #9d90b8; border-color: #30254a; }
[data-theme="dark"] .form-control,
[data-theme="dark"] .form-select { background: #181226; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .form-control:focus,
[data-theme="dark"] .form-select:focus { border-color: #a580f2; box-shadow: 0 0 0 3px rgba(165, 128, 242, .18); }
[data-theme="dark"] .input-group-text { background: #201831; border-color: #30254a; color: #c9c0dc; }
[data-theme="dark"] .btn-brand { background: #7347c9; border-color: #7347c9; }
[data-theme="dark"] .btn-brand:hover { background: #865cd6; border-color: #865cd6; }
[data-theme="dark"] .badge-g { background: rgba(165, 128, 242, .16); color: #c4b0ff; }
[data-theme="dark"] .badge-soft { background: #241b36; color: #c9c0dc; }
[data-theme="dark"] .stat-card { background: #1c152b; border-color: #30254a; }
[data-theme="dark"] .choice-item, [data-theme="dark"] .app-check, [data-theme="dark"] .group-choice { background: #181226; border-color: #30254a; color: #c9c0dc; }
[data-theme="dark"] .choice-item:hover, [data-theme="dark"] .app-check:hover, [data-theme="dark"] .group-choice:hover { border-color: #a580f2; background: #201831; }
[data-theme="dark"] .group-name { color: #f1ecf9; }
[data-theme="dark"] .group-footer { border-color: #30254a; }
[data-theme="dark"] .field-hint { color: #9d90b8; }
[data-theme="dark"] .alert-light { --bs-alert-bg: #1c152b; --bs-alert-color: #c9c0dc; --bs-alert-border-color: #30254a; }
[data-theme="dark"] .btn-theme-toggle { border-color: rgba(165, 128, 242, .36); background: rgba(165, 128, 242, .1); color: #ffd97d; }
[data-theme="dark"] .btn-theme-toggle:hover { border-color: rgba(255, 217, 125, .65); background: rgba(255, 217, 125, .14); color: #ffe8a3; }
@media (max-width: 991px) { .admin-page-head { align-items: flex-start; flex-direction: column; } .admin-nav { margin: 8px 0; } }
</style>
<link rel="stylesheet" href="../../assets/css/auth-theme.css">
</head>
<body>
<nav class="navbar navbar-expand-lg admin-navbar sticky-top">
	<div class="container flex-wrap">
		<a class="navbar-brand d-flex align-items-center" href="index.php"><span class="brand-mark"><i class="fas fa-shield-halved"></i></span> 认证中心后台</a>
		<ul class="navbar-nav admin-nav me-auto my-2 my-lg-0">
			<?php foreach($navs as $url => $item): ?>
			<li class="nav-item"><a class="nav-link <?php echo $current === $url ? 'active' : ''; ?>" href="<?php echo $url; ?>"><i class="fas <?php echo $item[1]; ?> me-1"></i><?php echo $item[0]; ?></a></li>
			<?php endforeach; ?>
		</ul>
		<div class="d-flex align-items-center gap-2">
			<span class="admin-user"><i class="fas fa-user-circle me-1"></i><?php echo wy_h($admin_user['username']); ?></span>
			<button type="button" id="themeToggle" class="btn-theme-toggle" aria-label="切换暗色模式" title="切换暗色模式" aria-pressed="false">
				<i class="fas fa-moon" aria-hidden="true"></i>
			</button>
			<a class="btn btn-sm btn-outline-secondary" href="../index.php">返回面板</a>
		</div>
	</div>
</nav>
<div class="container pb-5">
	<div class="admin-page-head">
		<div>
			<div class="admin-eyebrow">Wenyin Auth Console</div>
			<h1 class="admin-title"><?php echo wy_h($title); ?></h1>
			<?php if($subtitle !== ''): ?><div class="admin-subtitle"><?php echo wy_h($subtitle); ?></div><?php endif; ?>
		</div>
	</div>
<?php
}

function admin_footer()
{
?>
</div>
<script src="../../assets/js/auth-theme.js"></script>
</body>
</html>
<?php
}
