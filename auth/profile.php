<?php
// wenyinos 认证中心 · 账号设置（自助修改：昵称 / 密码 / 邮箱）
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
$group_names = array();
foreach($groups as $g) $group_names[] = $g['name'];

$error = '';
$error_card = '';

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	$action = isset($_POST['action']) ? (string)$_POST['action'] : '';

	if(empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$_POST['csrf']))
	{
		$error = '会话已过期，请重试';
	}
	elseif($action === 'oauth_unbind')
	{
		$oauth_row = wy_oauth_get($user['uid']);
		$unbind_password = (string)(isset($_POST['unbind_password']) ? $_POST['unbind_password'] : '');
		if(!$oauth_row)
		{
			$error = '当前账号未绑定 GitHub';
			$error_card = 'oauth';
		}
		elseif(!wy_user_has_password($user))
		{
			$error = '当前账号未设置可用密码，无法自助解绑，请联系管理员处理';
			$error_card = 'oauth';
		}
		elseif(wy_lock_remaining($user) > 0)
		{
			$error = '尝试次数过多，账号已暂时锁定';
			$error_card = 'oauth';
		}
		elseif(!wy_password_verify(md5($unbind_password), $user['password']) && !wy_try_legacy($user, md5($unbind_password)) && !wy_try_bcrypt($user, $unbind_password))
		{
			wy_login_fail($user, 'auth');
			$error = '密码不正确';
			$error_card = 'oauth';
		}
		else
		{
			wy_oauth_unbind_user($user['uid']);
			wy_audit('auth', $user['uid'], 'oauth_unbind');
			header('Location: profile.php?saved=oauth_unbind');
			exit;
		}
	}
	elseif($action === 'nickname')
	{
		$realname = trim((string)(isset($_POST['realname']) ? $_POST['realname'] : ''));
		if(mb_strlen($realname, 'UTF-8') > 60)
		{
			$error = '昵称最长 60 个字符';
			$error_card = 'nickname';
		}
		else
		{
			$stmt = wy_db()->prepare('UPDATE users SET realname = ? WHERE uid = ?');
			$stmt->execute(array($realname, $user['uid']));
			wy_audit('auth', $user['uid'], 'profile_nickname');
			header('Location: profile.php?saved=nickname');
			exit;
		}
	}
	elseif($action === 'password')
	{
		$old = (string)(isset($_POST['oldpassword']) ? $_POST['oldpassword'] : '');
		$new = (string)(isset($_POST['newpassword']) ? $_POST['newpassword'] : '');
		$new2 = (string)(isset($_POST['newpassword2']) ? $_POST['newpassword2'] : '');

		if(wy_lock_remaining($user) > 0)
		{
			$error = '尝试次数过多，账号已暂时锁定';
			$error_card = 'password';
		}
		elseif(!wy_password_verify(md5($old), $user['password']))
		{
			wy_login_fail($user, 'auth');
			$error = '原密码不正确';
			$error_card = 'password';
		}
		elseif(($pw_err = wy_password_policy_error($new, $user['username'])) !== '')
		{
			$error = $pw_err;
			$error_card = 'password';
		}
		elseif($new !== $new2)
		{
			$error = '两次输入的新密码不一致';
			$error_card = 'password';
		}
		else
		{
			$hasTv = wy_has_token_version();
			$tvSet = $hasTv ? ', token_version = token_version + 1' : '';
			$stmt = wy_db()->prepare('UPDATE users SET password = ?' . $tvSet . ', bbs_password = NULL, bbs_salt = NULL, fails = 0, lock_until = 0 WHERE uid = ?');
			$stmt->execute(array(wy_password_hash(md5($new)), $user['uid']));
			$newVer = $hasTv ? ((isset($user['token_version']) ? intval($user['token_version']) : 1) + 1) : 1;
			session_regenerate_id(true);
			$_SESSION['csrf'] = wy_rand_hex(32);
			wy_set_auth_cookie(wy_ticket_make($user['uid'], $user['username'], $newVer));
			wy_audit('auth', $user['uid'], 'profile_password');
			header('Location: profile.php?saved=password');
			exit;
		}
	}
	elseif($action === 'basic')
	{
		$mobile = trim((string)(isset($_POST['mobile']) ? $_POST['mobile'] : ''));
		$qq = trim((string)(isset($_POST['qq']) ? $_POST['qq'] : ''));
		$gender = isset($_POST['gender']) ? (string)$_POST['gender'] : 'u';
		$birthday = trim((string)(isset($_POST['birthday']) ? $_POST['birthday'] : ''));

		if($mobile !== '' && !preg_match('/^[0-9+\- ]{5,20}$/', $mobile))
		{
			$error = '手机号格式不正确';
			$error_card = 'basic';
		}
		elseif($qq !== '' && !preg_match('/^[0-9]{5,20}$/', $qq))
		{
			$error = 'QQ 号格式不正确';
			$error_card = 'basic';
		}
		elseif(!in_array($gender, array('u', 'f', 'm'), TRUE))
		{
			$error = '性别取值不正确';
			$error_card = 'basic';
		}
		elseif($birthday !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday))
		{
			$error = '生日格式不正确（YYYY-MM-DD）';
			$error_card = 'basic';
		}
		else
		{
			$stmt = wy_db()->prepare('UPDATE users SET mobile = ?, qq = ?, gender = ?, birthday = ? WHERE uid = ?');
			$stmt->execute(array($mobile, $qq, $gender, $birthday !== '' ? $birthday : NULL, $user['uid']));
			wy_audit('auth', $user['uid'], 'profile_basic');
			header('Location: profile.php?saved=basic');
			exit;
		}
	}
	elseif($action === 'email')
	{
		$newemail = trim((string)(isset($_POST['newemail']) ? $_POST['newemail'] : ''));
		$code = trim((string)(isset($_POST['email_code']) ? $_POST['email_code'] : ''));

		if(!is_email_format($newemail))
		{
			$error = '请输入正确的新邮箱地址';
			$error_card = 'email';
		}
		elseif(empty($_SESSION['email_code']) || empty($_SESSION['email_code_email']) || empty($_SESSION['email_code_expire'])
			|| $_SESSION['email_code_email'] !== $newemail
			|| intval($_SESSION['email_code_expire']) < time())
		{
			$error = '请先点击「发送验证码」并完成邮箱认证（验证码 10 分钟内有效）';
			$error_card = 'email';
		}
		elseif(!hash_equals((string)$_SESSION['email_code'], $code))
		{
			$fails = isset($_SESSION['email_code_fails']) ? intval($_SESSION['email_code_fails']) + 1 : 1;
			$_SESSION['email_code_fails'] = $fails;
			if($fails >= 5)
			{
				unset($_SESSION['email_code'], $_SESSION['email_code_email'], $_SESSION['email_code_expire'], $_SESSION['email_code_time'], $_SESSION['email_code_fails']);
				$error = '验证码连续错误次数过多，已失效，请重新发送';
			}
			else
			{
				$error = '验证码不正确';
			}
			$error_card = 'email';
		}
		else
		{
			// 一次性：无论后续是否成功都失效，防重放
			unset($_SESSION['email_code'], $_SESSION['email_code_email'], $_SESSION['email_code_expire'], $_SESSION['email_code_time'], $_SESSION['email_code_fails']);

			$occupied = wy_find_user($newemail);
			if($occupied)
			{
				$error = '该邮箱已被其他账号使用';
				$error_card = 'email';
			}
			else
			{
				try {
					$stmt = wy_db()->prepare('UPDATE users SET email = ?, verified = 1 WHERE uid = ?');
					$stmt->execute(array($newemail, $user['uid']));
					wy_audit('auth', $user['uid'], 'profile_email');
					header('Location: profile.php?saved=email');
					exit;
				} catch(PDOException $e) {
					$error = '该邮箱已被其他账号使用';
					$error_card = 'email';
				}
			}
		}
	}
}

if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = wy_rand_hex(32);

$saved = isset($_GET['saved']) ? (string)$_GET['saved'] : '';
$saved_msg = array(
	'nickname' => '昵称已更新',
	'basic' => '基本资料已更新（手机号 / QQ / 性别 / 生日）',
	'password' => '密码已修改（各社区站点将在下次登录时自动同步）',
	'email' => '邮箱已更新并通过认证',
	'oauth' => 'GitHub 绑定成功',
	'oauth_unbind' => 'GitHub 已解绑',
);
$oauth_error = isset($_GET['oauth_error']) ? (string)$_GET['oauth_error'] : '';
$oauth_error_msgs = array(
	'bound' => '当前账号已绑定 GitHub',
	'conflict' => '该 GitHub 账号已绑定其他社区账号',
	'switch' => '请先退出当前账号后再使用该绑定链接',
	'state' => '操作会话已过期，请重试',
	'invalid' => '链接无效或已过期',
	'failed' => 'GitHub 授权失败，请重试',
);
if(isset($oauth_error_msgs[$oauth_error]))
{
	$error = $oauth_error_msgs[$oauth_error];
	$error_card = 'oauth';
}
$oauth = wy_oauth_get($user['uid']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>账号设置 · 玟茵开源社区</title>
<script>
(function(){try{var s=localStorage.getItem('wenyin-theme');var d=s==='dark'||(!s&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);if(d){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark');}}catch(e){}})();
</script>
<link rel="stylesheet" href="../assets/lib/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="../assets/lib/font-awesome/css/all.min.css">
<style>
html { height: 100%; }
body { min-height: 100%; margin: 0; font-family: -apple-system, "Segoe UI", "Noto Sans SC", "PingFang SC", "Microsoft YaHei", sans-serif; }

.panel-page { min-height: 100vh; display: flex; }

/* ── 左侧品牌区（与面板同款）──── */
.brand-side { position: relative; flex: 0 0 38%; overflow: hidden; color: #fff; background: linear-gradient(160deg, #402a75 0%, #6d4bb8 48%, #8f6ed6 100%); }
.brand-deco { position: absolute; border-radius: 50%; pointer-events: none; }
.deco-1 { width: 420px; height: 420px; right: -120px; top: -140px; background: radial-gradient(circle, rgba(255,255,255,.18) 0%, rgba(255,255,255,0) 70%); }
.deco-2 { width: 560px; height: 560px; left: -180px; bottom: -260px; background: radial-gradient(circle, rgba(255,255,255,.14) 0%, rgba(255,255,255,0) 70%); }
.brand-inner { position: relative; z-index: 1; padding: 11vh 8% 0 9%; max-width: 560px; }
.brand-logo { width: 52px; height: 52px; border-radius: 12px; display: grid; place-items: center; font-size: 25px; font-weight: 700; background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.35); margin-bottom: 26px; }
.brand-title { font-size: 30px; font-weight: 700; letter-spacing: 2px; margin: 0 0 14px; }
.brand-sub { font-size: 15px; opacity: .85; margin: 0 0 34px; letter-spacing: 1px; }
.brand-user { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.25); border-radius: 12px; padding: 16px 18px; max-width: 340px; }
.brand-user .bu-label { font-size: 12px; opacity: .75; margin-bottom: 4px; }
.brand-user .bu-name { font-size: 18px; font-weight: 600; letter-spacing: .5px; }
.brand-foot { position: absolute; left: 9%; bottom: 28px; font-size: 12px; opacity: .7; }
.brand-foot a { color: #fff; opacity: .85; text-decoration: none; border-bottom: 1px solid rgba(255,255,255,.35); }

/* ── 右侧内容区 ──────────────── */
.panel-side { flex: 1; background: #faf8ff; padding: 48px 24px; }
.panel-box { width: min(560px, 100%); margin: 0 auto; }
.box-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 28px; }
.welcome { font-size: 14px; color: #8a81a3; margin-bottom: 8px; }
.sys-name { font-size: 26px; font-weight: 700; color: #2d2640; margin: 0; letter-spacing: 1px; }
.btn-theme-toggle { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; padding: 0; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(111, 66, 193, .32); background: rgba(111, 66, 193, .06); color: #6d4bb8; font-size: .95rem; cursor: pointer; transition: all .25s ease; }
.btn-theme-toggle:hover { border-color: #6d4bb8; background: rgba(111, 66, 193, .14); color: #5c3da3; transform: translateY(-1px); }
.btn-theme-toggle i { transition: transform .3s cubic-bezier(.22, 1, .36, 1); }
.btn-theme-toggle:hover i { transform: rotate(-16deg) scale(1.06); }

.card-block { background: #fff; border: 1px solid #eee8fa; border-radius: 14px; padding: 22px 24px; margin-bottom: 20px; box-shadow: 0 6px 20px rgba(109, 75, 184, .05); }
.card-title { font-size: 14px; font-weight: 600; color: #2d2640; margin: 0 0 16px; display: flex; align-items: center; gap: 8px; }
.card-title i { color: #6d4bb8; }
.form-label { font-size: 13px; color: #5c5470; }
.form-control, .form-select { border-radius: 8px; padding: 9px 12px; border-color: #e3ddf0; }
.form-control:focus, .form-select:focus { border-color: #6d4bb8; box-shadow: 0 0 0 3px rgba(109, 75, 184, .12); }
.btn-brand { background: #6d4bb8; border-color: #6d4bb8; color: #fff; border-radius: 8px; }
.btn-brand:hover { background: #5c3da3; border-color: #5c3da3; color: #fff; }
.field-hint { font-size: 12px; color: #b3aac9; margin-top: 5px; }
.code-row { display: flex; gap: 10px; }
.code-row .form-control { flex: 1; }
.code-row .btn { flex: 0 0 auto; white-space: nowrap; }
.panel-footer { margin-top: 30px; padding-top: 14px; border-top: 1px solid #eee8fa; text-align: center; font-size: 12px; color: #9a91b0; }
.panel-footer a { color: #8a7ab8; text-decoration: none; }

/* ── 日间 / 夜间主题（与主页共用 wenyin-theme）── */
[data-theme="dark"] { color-scheme: dark; --bs-body-bg: #120d1d; --bs-body-color: #c9c0dc; --bs-emphasis-color: #f1ecf9; --bs-border-color: #30254a; --bs-secondary-bg: #201831; --bs-tertiary-bg: #1c152b; --bs-link-color: #a580f2; --bs-link-hover-color: #c4b0ff; }
[data-theme="dark"] .panel-side { background: #120d1d; }
[data-theme="dark"] .welcome { color: #9d90b8; }
[data-theme="dark"] .sys-name { color: #f1ecf9; }
[data-theme="dark"] .card-block { background: #1c152b; border-color: #30254a; box-shadow: 0 6px 20px rgba(0, 0, 0, .28); }
[data-theme="dark"] .card-title { color: #f1ecf9; }
[data-theme="dark"] .card-title i { color: #a580f2; }
[data-theme="dark"] .form-label { color: #c9c0dc; }
[data-theme="dark"] .form-control,
[data-theme="dark"] .form-select { background: #181226; border-color: #30254a; color: #f1ecf9; }
[data-theme="dark"] .form-control:focus,
[data-theme="dark"] .form-select:focus { border-color: #a580f2; box-shadow: 0 0 0 3px rgba(165, 128, 242, .18); }
[data-theme="dark"] .field-hint { color: #9d90b8; }
[data-theme="dark"] .btn-brand { background: #7347c9; border-color: #7347c9; }
[data-theme="dark"] .btn-brand:hover { background: #865cd6; border-color: #865cd6; }
[data-theme="dark"] .panel-footer { border-top-color: #30254a; color: #9d90b8; }
[data-theme="dark"] .panel-footer a { color: #c4b0ff; }
[data-theme="dark"] .btn-theme-toggle { border-color: rgba(165, 128, 242, .36); background: rgba(165, 128, 242, .1); color: #ffd97d; }
[data-theme="dark"] .btn-theme-toggle:hover { border-color: rgba(255, 217, 125, .65); background: rgba(255, 217, 125, .14); color: #ffe8a3; }

@media (max-width: 900px) {
	.brand-side { display: none; }
	.panel-side { padding: 40px 20px; }
}
</style>
<link rel="stylesheet" href="../assets/css/auth-theme.css">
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
			<a class="btn btn-sm btn-outline-secondary" href="index.php">返回账号面板</a>
			<a class="btn btn-sm btn-outline-secondary" href="https://wenyinos.com">返回主站</a>
		</div>
	</header>
	<main class="account-shell profile-shell">
		<div class="account-head">
			<div>
				<div class="account-eyebrow">Account Settings</div>
				<h1 class="account-title">账号设置</h1>
				<div class="account-subtitle">管理账号资料、安全设置与第三方绑定</div>
			</div>
			<div class="account-head-actions">
				<a class="btn btn-sm btn-outline-danger" href="logout.php"><i class="fas fa-right-from-bracket me-1"></i>退出登录</a>
			</div>
		</div>

		<?php if($saved !== '' && isset($saved_msg[$saved])): ?>
			<div class="alert alert-success py-2 small" style="border-radius:8px;"><i class="fas fa-check-circle"></i> <?php echo wy_h($saved_msg[$saved]); ?></div>
			<?php endif; ?>
			<?php if($error !== ''):
				$card_labels = array('nickname' => '昵称设置', 'basic' => '基本资料', 'password' => '密码设置', 'email' => '邮箱设置', 'oauth' => '第三方账号');
				$card_label  = isset($card_labels[$error_card]) ? $card_labels[$error_card] : '安全校验';
			?>
			<div class="alert alert-danger py-2 small" style="border-radius:8px;"><?php echo wy_h($error); ?>（<?php echo $card_label; ?>）</div>
			<?php endif; ?>

			<div class="row g-3">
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
					<div class="card-block mt-4">
						<div class="card-title"><i class="fas fa-list"></i> 设置导航</div>
						<div class="settings-nav">
							<a href="#nickname">修改昵称</a>
							<a href="#basic">基本资料</a>
							<a href="#password">修改密码</a>
							<a href="#email">修改邮箱</a>
							<a href="#oauth">第三方账号</a>
						</div>
					</div>
				</div>
				<div class="col-lg-8">
			<!-- 昵称 -->
			<div class="card-block" id="nickname">
				<div class="card-title"><i class="fas fa-user-pen"></i> 修改昵称</div>
				<form method="post" class="row g-2 align-items-end">
					<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
					<input type="hidden" name="action" value="nickname">
					<div class="col-8">
						<label class="form-label" for="realname">昵称 / 姓名</label>
						<input type="text" class="form-control" id="realname" name="realname" value="<?php echo wy_h($error_card === 'nickname' && isset($_POST['realname']) ? $_POST['realname'] : $user['realname']); ?>" maxlength="60" placeholder="最多 60 个字符">
					</div>
					<div class="col-4">
						<button type="submit" class="btn btn-brand w-100">保存昵称</button>
					</div>
				</form>
			</div>

			<!-- 基本资料 -->
			<div class="card-block" id="basic">
				<div class="card-title"><i class="fas fa-address-card"></i> 基本资料</div>
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
					<input type="hidden" name="action" value="basic">
					<div class="row g-2 mb-3">
						<div class="col-md-6">
							<label class="form-label" for="mobile">手机号</label>
							<input type="text" class="form-control" id="mobile" name="mobile" value="<?php echo wy_h($error_card === 'basic' && isset($_POST['mobile']) ? $_POST['mobile'] : $user['mobile']); ?>" placeholder="选填">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="qq">QQ</label>
							<input type="text" class="form-control" id="qq" name="qq" value="<?php echo wy_h($error_card === 'basic' && isset($_POST['qq']) ? $_POST['qq'] : $user['qq']); ?>" placeholder="选填">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="gender">性别</label>
							<?php $g = $error_card === 'basic' && isset($_POST['gender']) ? $_POST['gender'] : $user['gender']; ?>
							<select class="form-select" id="gender" name="gender" style="border-radius:8px;padding:9px 12px;">
								<option value="u" <?php echo $g === 'u' ? 'selected' : ''; ?>>保密</option>
								<option value="f" <?php echo $g === 'f' ? 'selected' : ''; ?>>女</option>
								<option value="m" <?php echo $g === 'm' ? 'selected' : ''; ?>>男</option>
							</select>
						</div>
						<div class="col-md-6">
							<label class="form-label" for="birthday">生日</label>
							<input type="date" class="form-control" id="birthday" name="birthday" value="<?php echo wy_h($error_card === 'basic' && isset($_POST['birthday']) ? $_POST['birthday'] : ($user['birthday'] && $user['birthday'] !== '0000-00-00' ? $user['birthday'] : '')); ?>">
						</div>
					</div>
					<button type="submit" class="btn btn-brand">保存基本资料</button>
					<div class="field-hint mt-2">手机号 / QQ / 生日将同步到支持这些字段的社区站点（禅道 / 论坛）。</div>
				</form>
			</div>

			<!-- 密码 -->
			<div class="card-block" id="password">
				<div class="card-title"><i class="fas fa-key"></i> 修改密码</div>
				<?php if(!wy_user_has_password($user)): ?>
				<div class="field-hint">当前账号通过 GitHub 注册，尚未设置登录密码。请通过登录页「忘记密码」使用 GitHub 邮箱设置密码后，即可同时使用社区账号登录。</div>
				<?php else: ?>
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
					<input type="hidden" name="action" value="password">
					<div class="mb-3">
						<label class="form-label" for="oldpassword">原密码</label>
						<input type="password" class="form-control" id="oldpassword" name="oldpassword" required autocomplete="current-password">
					</div>
					<div class="row g-2 mb-3">
						<div class="col-md-6">
							<label class="form-label" for="newpassword">新密码</label>
							<input type="password" class="form-control" id="newpassword" name="newpassword" placeholder="8-64 位，需含字母和数字" required autocomplete="new-password">
							<div class="field-hint">8-64 位，需同时包含字母和数字</div>
						</div>
						<div class="col-md-6">
							<label class="form-label" for="newpassword2">确认新密码</label>
							<input type="password" class="form-control" id="newpassword2" name="newpassword2" required autocomplete="new-password">
						</div>
					</div>
					<button type="submit" class="btn btn-brand">保存新密码</button>
					<div class="field-hint mt-2">修改后，论坛与禅道将在下次登录时自动同步新密码。</div>
				</form>
				<?php endif; ?>
			</div>

			<!-- 邮箱 -->
			<div class="card-block" id="email">
				<div class="card-title"><i class="fas fa-envelope-circle-check"></i> 修改邮箱</div>
				<div class="field-hint mb-2">当前邮箱：<?php echo $user['email'] !== '' ? wy_h($user['email']) : '未设置'; ?>。修改需先向新邮箱发送验证码并认证通过才能保存。</div>
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
					<input type="hidden" name="action" value="email">
					<div class="mb-3">
						<label class="form-label" for="newemail">新邮箱</label>
						<input type="email" class="form-control" id="newemail" name="newemail" value="<?php echo wy_h($error_card === 'email' && isset($_POST['newemail']) ? $_POST['newemail'] : ''); ?>" placeholder="请输入新邮箱地址" required>
					</div>
					<div class="mb-3">
						<label class="form-label" for="email_code">邮箱验证码</label>
						<div class="code-row">
							<input type="text" class="form-control" id="email_code" name="email_code" maxlength="6" placeholder="6 位验证码" required>
							<button type="button" class="btn btn-outline-secondary" id="sendCodeBtn" style="border-radius:8px;">发送验证码</button>
						</div>
						<div class="field-hint" id="codeHint">点击「发送验证码」→ 查收新邮箱邮件 → 填入验证码后保存</div>
					</div>
					<button type="submit" class="btn btn-brand">认证并保存邮箱</button>
				</form>
			</div>

			<!-- 第三方账号 -->
			<div class="card-block" id="oauth">
				<div class="card-title"><i class="fab fa-github"></i> 第三方账号</div>
				<?php if($oauth): ?>
					<div class="field-hint mb-2">已绑定 GitHub：<b>@<?php echo wy_h($oauth['provider_login']); ?></b>　绑定时间：<?php echo $oauth['bind_time'] ? date('Y-m-d H:i', $oauth['bind_time']) : '—'; ?></div>
					<form method="post">
						<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
						<input type="hidden" name="action" value="oauth_unbind">
						<div class="row g-2 align-items-end">
							<div class="col-8">
								<label class="form-label" for="unbind_password">当前密码（解绑验证）</label>
								<input type="password" class="form-control" id="unbind_password" name="unbind_password" required autocomplete="current-password" <?php echo wy_user_has_password($user) ? '' : 'disabled'; ?>>
							</div>
							<div class="col-4">
								<button type="submit" class="btn btn-outline-danger w-100" <?php echo wy_user_has_password($user) ? '' : 'disabled'; ?>>解绑 GitHub</button>
							</div>
						</div>
						<div class="field-hint mt-1"><?php echo wy_user_has_password($user) ? '解绑后该 GitHub 账号将无法登录本账号' : '当前账号未设置密码，无法自助解绑，请联系管理员'; ?></div>
					</form>
				<?php elseif(wy_github_enabled()): ?>
					<div class="field-hint mb-2">未绑定 GitHub。绑定后可直接使用 GitHub 登录本账号，不影响原有账号密码登录。</div>
					<a href="oauth/github_start.php?action=bind" class="btn btn-brand" style="border-radius:8px;"><i class="fab fa-github"></i> 绑定 GitHub</a>
				<?php else: ?>
					<div class="field-hint">GitHub 登录暂未启用。</div>
				<?php endif; ?>
			</div>

							</div>
			</div>

			<div class="panel-footer">
				<a href="index.php"><i class="fas fa-arrow-left"></i> 返回账号面板</a> · <a href="logout.php">退出登录</a>
			</div>
	</main>
</div>

<script src="../assets/js/auth-theme.js"></script>
<script>
(function(){
	var btn = document.getElementById('sendCodeBtn');
	var hint = document.getElementById('codeHint');
	var emailInput = document.getElementById('newemail');
	btn.addEventListener('click', function(){
		var email = emailInput.value.trim();
		if(!email) { alert('请先填写新邮箱'); return; }
		btn.disabled = true;
		var form = new URLSearchParams();
		form.append('csrf', '<?php echo wy_h($_SESSION['csrf']); ?>');
		form.append('email', email);
		fetch('send_email_code.php', {method: 'POST', body: form, headers: {'Content-Type': 'application/x-www-form-urlencoded'}})
			.then(function(r){ return r.json(); })
			.then(function(r){
				hint.textContent = r.message;
				hint.style.color = r.code === 0 ? '#2e7d43' : '#c0392b';
				if(r.code === 0)
				{
					var s = 60;
					var t = setInterval(function(){
						if(--s <= 0) { clearInterval(t); btn.disabled = false; btn.textContent = '重新发送'; }
						else btn.textContent = s + ' 秒后重发';
					}, 1000);
				}
				else btn.disabled = false;
			})
			.catch(function(){ hint.textContent = '网络异常，请稍后重试'; hint.style.color = '#c0392b'; btn.disabled = false; });
	});
})();
</script>
</body>
</html>
