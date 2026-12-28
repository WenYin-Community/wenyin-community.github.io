<?php
// wenyinos 认证中心 · 账号面板（登录后）
require __DIR__ . '/core.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
wy_session_start();

$user = wy_current_user();
if(!$user)
{
	header('Location: login.php');
	exit;
}

$groups = wy_user_groups($user['uid']);
$apps = wy_user_apps($user['uid']);
$sites = wy_config('sites');
$is_super = wy_is_super($user['uid']);
$group_names = array();
foreach($groups as $g) $group_names[] = $g['name'];

// 来源站点提示（从分站引导而来）：仅在用户可访问该站时显示「点击进入」回跳
$ref_site = isset($_SESSION['wy_ref_site']) ? $_SESSION['wy_ref_site'] : wy_guess_referer_site();
if($ref_site && !in_array($ref_site['app_id'], $apps, true)) $ref_site = NULL;

$site_meta = array(
	'forum' => array('name' => '社区论坛', 'desc' => '交流 · 反馈 · 分享', 'icon' => 'fa-comments'),
	'dev'   => array('name' => '项目管理', 'desc' => '需求 · 任务 · 缺陷', 'icon' => 'fa-diagram-project'),
	'paste' => array('name' => '代码粘贴', 'desc' => '分享 · 片段 · 代码', 'icon' => 'fa-file-code'),
	'ban'   => array('name' => '游戏封禁', 'desc' => '服务器封禁管理', 'icon' => 'fa-gavel'),
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>我的账号 · 玟茵开源社区</title>
<script>
(function(){try{var s=localStorage.getItem('wenyin-theme');var d=s==='dark'||(!s&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);if(d){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark');}}catch(e){}})();
</script>
<link rel="stylesheet" href="../assets/lib/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="../assets/lib/font-awesome/css/all.min.css">
<link rel="stylesheet" href="../assets/css/auth-theme.css">
<style>
html, body { min-height: 100%; }
body {
	margin: 0;
	font-family: var(--font-body);
	color: var(--text-ink);
	background:
		radial-gradient(60% 50% at 10% 0%, rgba(111, 66, 193, .08) 0%, rgba(111, 66, 193, 0) 60%),
		radial-gradient(50% 40% at 90% 100%, rgba(139, 95, 214, .07) 0%, rgba(139, 95, 214, 0) 60%),
		var(--page-bg);
	-webkit-font-smoothing: antialiased;
}
.account-page { min-height: 100vh; padding: 0 24px; }
.account-topbar { max-width: 1120px; margin: 0 auto; padding: 22px 2px 18px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
.account-brand { display: flex; align-items: center; gap: 11px; text-decoration: none; }
.brand-logo-mark { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; color: #fff; font-size: 19px; font-weight: 700; background: var(--gradient-hero); box-shadow: 0 6px 16px rgba(74, 44, 130, .18); }
.brand-text { display: flex; flex-direction: column; line-height: 1.25; }
.brand-name { font-family: var(--font-display); font-size: 19px; font-weight: 600; color: var(--text-ink); letter-spacing: .05em; }
.brand-en { font-size: 10px; letter-spacing: .14em; color: var(--text-muted-purple); text-transform: uppercase; margin-top: 2px; }
.account-topbar-actions { display: flex; align-items: center; gap: 10px; }
.btn-theme-toggle { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; padding: 0; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(111, 66, 193, .28); background: rgba(111, 66, 193, .05); color: var(--purple-primary); font-size: .92rem; cursor: pointer; transition: all .25s ease; }
.btn-theme-toggle:hover { border-color: var(--purple-primary); background: rgba(111, 66, 193, .12); color: var(--purple-dark); transform: translateY(-1px); }
.btn-theme-toggle i { transition: transform .3s cubic-bezier(.22, 1, .36, 1); }
.btn-theme-toggle:hover i { transform: rotate(-16deg) scale(1.06); }
.account-shell { width: min(1120px, 100%); margin: 0 auto; }
.account-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; margin: 6px 0 24px; }
.account-eyebrow { font-size: 11px; letter-spacing: 1.6px; text-transform: uppercase; color: var(--text-muted-purple); margin-bottom: 6px; }
.account-title { font-family: var(--font-display); font-size: 34px; font-weight: 600; color: var(--text-ink); margin: 0; letter-spacing: .06em; }
.account-subtitle { font-size: 14px; color: var(--text-muted-purple); margin-top: 7px; }
.account-head-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
.ref-notice { background: var(--card-bg-warm); border: 1px solid var(--border-soft); color: var(--purple-dark); border-radius: var(--radius-sm); padding: 12px 16px; font-size: 13px; margin-bottom: 20px; }
.ref-notice b { color: var(--text-ink); }
.ref-notice a { color: var(--purple-primary); font-weight: 600; text-decoration: none; }
.profile-hero { position: relative; overflow: hidden; height: 100%; min-height: 330px; padding: 28px; border-radius: var(--radius-lg); color: #fff; background: var(--gradient-hero); box-shadow: var(--shadow-soft); }
.profile-hero::before { content: ''; position: absolute; width: 340px; height: 340px; right: -120px; top: -130px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,.18), rgba(255,255,255,0) 70%); }
.profile-hero-inner { position: relative; z-index: 1; }
.profile-avatar { width: 66px; height: 66px; border-radius: 18px; display: grid; place-items: center; font-size: 28px; font-weight: 700; background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.34); margin-bottom: 18px; }
.profile-hero .profile-name { font-family: var(--font-display); font-size: 27px; font-weight: 600; margin: 0 0 4px; letter-spacing: .05em; }
.profile-hero .profile-realname { font-size: 13px; color: rgba(255,255,255,.78); margin-bottom: 14px; }
.hero-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 24px; }
.hero-tags span { font-size: 12px; padding: 3px 10px; border-radius: 999px; background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25); }
.hero-details { border-top: 1px solid rgba(255,255,255,.18); padding-top: 14px; font-size: 13px; }
.hero-details div { display: flex; justify-content: space-between; gap: 12px; padding: 5px 0; }
.hero-details span:first-child { color: rgba(255,255,255,.68); }
.hero-details span:last-child { color: #fff; text-align: right; word-break: break-all; }
.account-card { background: #fff; border: 1px solid var(--border-soft); border-radius: var(--card-radius); box-shadow: var(--shadow-card); overflow: hidden; }
.account-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 17px 20px; background: var(--card-bg-warm); border-bottom: 1px solid var(--border-soft); }
.account-card-head h3 { font-size: 15px; font-weight: 600; color: var(--text-ink); margin: 0; }
.account-card-head i { color: var(--purple-primary); margin-right: 7px; }
.account-card-body { padding: 20px; }
.site-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.site-card { display: flex; align-items: center; gap: 14px; border: 1px solid var(--border-soft); border-radius: var(--card-radius); padding: 17px; color: var(--text-ink); text-decoration: none; transition: all .22s cubic-bezier(.22,1,.36,1); }
.site-card:hover { border-color: rgba(111,66,193,.35); box-shadow: var(--shadow-hover); color: var(--purple-dark); transform: translateY(-2px); }
.site-card .sc-icon { flex: 0 0 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 18px; background: var(--card-bg-warm); color: var(--purple-primary); }
.site-card .sc-name { font-size: 15px; font-weight: 600; }
.site-card .sc-desc { font-size: 12.5px; color: var(--text-muted-purple); margin-top: 3px; }
.site-card .sc-arrow { margin-left: auto; color: #c9bfe3; }
.no-site { font-size: 13px; color: var(--text-muted-purple); background: var(--card-bg-warm); border: 1px dashed var(--border-soft); border-radius: var(--radius-sm); padding: 16px; line-height: 1.8; }
.account-foot { padding: 18px 2px 28px; text-align: center; font-size: 11.5px; color: #9a91b0; }
.account-foot a { color: var(--text-muted-purple); text-decoration: none; }
.account-foot a:hover { color: var(--purple-primary); }
[data-theme="dark"] body { background: radial-gradient(60% 50% at 10% 0%, rgba(165,128,242,.08) 0%, rgba(165,128,242,0) 60%), radial-gradient(50% 40% at 90% 100%, rgba(139,95,214,.07) 0%, rgba(139,95,214,0) 60%), var(--page-bg); }
[data-theme="dark"] .brand-name, [data-theme="dark"] .account-title, [data-theme="dark"] .account-card-head h3 { color: var(--text-ink); }
[data-theme="dark"] .brand-en, [data-theme="dark"] .account-eyebrow, [data-theme="dark"] .account-subtitle, [data-theme="dark"] .site-card .sc-desc { color: var(--text-muted-purple); }
[data-theme="dark"] .account-card { background: var(--card-bg-warm); border-color: var(--border-soft); }
[data-theme="dark"] .account-card-head { background: #201831; border-color: var(--border-soft); }
[data-theme="dark"] .site-card { border-color: var(--border-soft); color: var(--text-ink); }
[data-theme="dark"] .site-card:hover { border-color: var(--purple-primary); color: var(--purple-deep); }
[data-theme="dark"] .site-card .sc-icon { background: rgba(165,128,242,.16); color: var(--purple-primary); }
[data-theme="dark"] .ref-notice { background: rgba(165,128,242,.12); border-color: #4a3a70; color: #d6c6ff; }
[data-theme="dark"] .ref-notice b { color: var(--text-ink); }
[data-theme="dark"] .ref-notice a { color: var(--purple-deep); }
[data-theme="dark"] .no-site { background: #181226; border-color: var(--border-soft); color: var(--text-muted-purple); }
[data-theme="dark"] .btn-theme-toggle { border-color: rgba(165, 128, 242, .36); background: rgba(165, 128, 242, .1); color: #ffd97d; }
[data-theme="dark"] .btn-theme-toggle:hover { border-color: rgba(255, 217, 125, .65); background: rgba(255, 217, 125, .14); color: #ffe8a3; }
@media (max-width: 900px) {
	.account-page { padding: 0 16px; }
	.account-head { align-items: flex-start; flex-direction: column; }
	.site-grid { grid-template-columns: 1fr; }
	.profile-hero { min-height: 0; }
}
</style>
</head>
<body>
<div class="account-page">
	<header class="account-topbar">
		<a class="account-brand" href="https://wenyinos.com">
			<span class="brand-logo-mark">玟</span>
			<span class="brand-text"><span class="brand-name">玟茵开源社区</span><span class="brand-en">WenYin Open Source Community</span></span>
		</a>
		<div class="account-topbar-actions">
			<button type="button" id="themeToggle" class="btn-theme-toggle" aria-label="切换暗色模式" title="切换暗色模式" aria-pressed="false"><i class="fas fa-moon" aria-hidden="true"></i></button>
			<a class="btn btn-sm btn-outline-secondary" href="https://wenyinos.com">返回主站</a>
		</div>
	</header>

	<main class="account-shell">
		<div class="account-head">
			<div>
				<div class="account-eyebrow">My Account</div>
				<h1 class="account-title">我的账号</h1>
				<div class="account-subtitle">欢迎回来，<?php echo wy_h($user['username']); ?></div>
			</div>
			<div class="account-head-actions">
				<a class="btn btn-sm btn-outline-secondary" href="profile.php"><i class="fas fa-user-pen me-1"></i>账号设置</a>
				<?php if($is_super): ?><a class="btn btn-sm btn-outline-secondary" href="admin/index.php"><i class="fas fa-gear me-1"></i>管理后台</a><?php endif; ?>
				<a class="btn btn-sm btn-outline-danger" href="logout.php"><i class="fas fa-right-from-bracket me-1"></i>退出登录</a>
			</div>
		</div>

		<?php if($ref_site): ?>
		<div class="ref-notice">您刚才访问的是 <b><?php echo wy_h($ref_site['title']); ?></b> —— <a href="<?php echo wy_h($ref_site['url']); ?>">点击进入</a></div>
		<?php endif; ?>

		<div class="row g-4">
			<div class="col-lg-4">
				<section class="profile-hero">
					<div class="profile-hero-inner">
						<div class="profile-avatar"><?php echo wy_h(strtoupper(mb_substr($user['username'], 0, 1, 'UTF-8'))); ?></div>
						<h2 class="profile-name"><?php echo wy_h($user['username']); ?></h2>
						<?php if($user['realname']): ?><div class="profile-realname"><?php echo wy_h($user['realname']); ?></div><?php endif; ?>
						<div class="hero-tags">
							<?php foreach($group_names as $gn): ?><span><?php echo wy_h($gn); ?></span><?php endforeach; ?>
						</div>
						<div class="hero-details">
							<div><span>账号 UID</span><span><?php echo intval($user['uid']); ?></span></div>
							<?php if($user['email']): ?><div><span>邮箱</span><span><?php echo wy_h($user['email']); ?></span></div><?php endif; ?>
							<div><span>账号状态</span><span>正常</span></div>
						</div>
					</div>
				</section>
			</div>

			<div class="col-lg-8">
				<section class="account-card">
					<div class="account-card-head">
						<h3><i class="fas fa-globe"></i>可访问站点</h3>
						<span class="badge text-bg-light"><?php echo count($apps); ?> 个站点</span>
					</div>
					<div class="account-card-body">
						<?php if($apps): ?>
						<div class="site-grid">
							<?php foreach(array_keys($sites) as $app_id): if(!in_array($app_id, $apps, true)) continue; $m = isset($site_meta[$app_id]) ? $site_meta[$app_id] : array('name' => $app_id, 'desc' => '', 'icon' => 'fa-globe'); ?>
							<a class="site-card" href="<?php echo wy_h($sites[$app_id]); ?>">
								<div class="sc-icon"><i class="fas <?php echo $m['icon']; ?>"></i></div>
								<div>
									<div class="sc-name"><?php echo $m['name']; ?></div>
									<div class="sc-desc"><?php echo $m['desc']; ?></div>
								</div>
								<div class="sc-arrow"><i class="fas fa-arrow-right"></i></div>
							</a>
							<?php endforeach; ?>
						</div>
						<?php else: ?>
						<div class="no-site">当前账号未开通任何站点访问权限，请联系社区管理员。退出登录后，可以游客身份浏览社区内容。</div>
						<?php endif; ?>
					</div>
				</section>
			</div>
		</div>

		<footer class="account-foot">玟茵开源社区 · 统一认证中心　<a href="https://wenyinos.com">wenyinos.com</a></footer>
	</main>
</div>
<script src="../assets/js/auth-theme.js"></script>
</body>
</html>
