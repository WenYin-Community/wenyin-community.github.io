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

function admin_header($title)
{
	global $admin_user;
	$navs = array(
		'index.php' => '用户管理',
		'groups.php' => '组管理',
		'apps.php' => '应用密钥',
		'settings.php' => '系统设置',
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
body { background: #f7f5fc; }
.navbar-brand { color: #6d4bb8 !important; font-weight: 600; }
.nav-link.active { color: #6d4bb8 !important; font-weight: 600; }
.card { border: 1px solid #e8e2f5; border-radius: 12px; }
.table { font-size: 14px; }
.btn-brand { background: #6d4bb8; border-color: #6d4bb8; }
.btn-brand:hover { background: #5c3da3; border-color: #5c3da3; }
.badge-g { background: #f0eafc; color: #6d4bb8; font-weight: 500; margin-right: 4px; }
.btn-theme-toggle { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; padding: 0; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(111, 66, 193, .32); background: rgba(111, 66, 193, .06); color: #6d4bb8; font-size: .9rem; cursor: pointer; transition: all .25s ease; }
.btn-theme-toggle:hover { border-color: #6d4bb8; background: rgba(111, 66, 193, .14); color: #5c3da3; transform: translateY(-1px); }
.btn-theme-toggle i { transition: transform .3s cubic-bezier(.22, 1, .36, 1); }
.btn-theme-toggle:hover i { transform: rotate(-16deg) scale(1.06); }

/* ── 日间 / 夜间主题（与主页共用 wenyin-theme）── */
[data-theme="dark"] { color-scheme: dark; --bs-body-bg: #120d1d; --bs-body-color: #c9c0dc; --bs-emphasis-color: #f1ecf9; --bs-border-color: #30254a; --bs-secondary-bg: #201831; --bs-tertiary-bg: #1c152b; --bs-link-color: #a580f2; --bs-link-hover-color: #c4b0ff; }
[data-theme="dark"] body { background: #120d1d; }
[data-theme="dark"] .navbar.bg-white { background-color: #1c152b !important; border-bottom-color: #30254a !important; }
[data-theme="dark"] .navbar-brand { color: #c4b0ff !important; }
[data-theme="dark"] .nav-link.active { color: #c4b0ff !important; }
[data-theme="dark"] .card { background: #1c152b; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .table { --bs-table-bg: #1c152b; --bs-table-color: #c9c0dc; --bs-table-hover-bg: #241b36; --bs-table-hover-color: #f1ecf9; --bs-table-border-color: #30254a; }
[data-theme="dark"] .table-light { --bs-table-bg: #201831; --bs-table-color: #c9c0dc; --bs-table-border-color: #30254a; }
[data-theme="dark"] .form-control,
[data-theme="dark"] .form-select { background: #181226; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .form-control:focus,
[data-theme="dark"] .form-select:focus { border-color: #a580f2; box-shadow: 0 0 0 3px rgba(165, 128, 242, .18); }
[data-theme="dark"] .input-group-text { background: #201831; border-color: #30254a; color: #c9c0dc; }
[data-theme="dark"] .btn-brand { background: #7347c9; border-color: #7347c9; }
[data-theme="dark"] .btn-brand:hover { background: #865cd6; border-color: #865cd6; }
[data-theme="dark"] .badge-g { background: rgba(165, 128, 242, .16); color: #c4b0ff; }
[data-theme="dark"] .alert-light { --bs-alert-bg: #1c152b; --bs-alert-color: #c9c0dc; --bs-alert-border-color: #30254a; }
[data-theme="dark"] .btn-theme-toggle { border-color: rgba(165, 128, 242, .36); background: rgba(165, 128, 242, .1); color: #ffd97d; }
[data-theme="dark"] .btn-theme-toggle:hover { border-color: rgba(255, 217, 125, .65); background: rgba(255, 217, 125, .14); color: #ffe8a3; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom mb-4">
	<div class="container">
		<a class="navbar-brand" href="index.php"><i class="fas fa-shield-halved"></i> 认证中心后台</a>
		<ul class="navbar-nav me-auto">
			<?php foreach($navs as $url => $name): ?>
			<li class="nav-item"><a class="nav-link <?php echo $current === $url ? 'active' : ''; ?>" href="<?php echo $url; ?>"><?php echo $name; ?></a></li>
			<?php endforeach; ?>
		</ul>
		<span class="navbar-text me-3 small"><?php echo wy_h($admin_user['username']); ?></span>
		<button type="button" id="themeToggle" class="btn-theme-toggle me-2" aria-label="切换暗色模式" title="切换暗色模式" aria-pressed="false">
			<i class="fas fa-moon" aria-hidden="true"></i>
		</button>
		<a class="btn btn-sm btn-outline-secondary" href="../index.php">返回面板</a>
	</div>
</nav>
<div class="container pb-5">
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
