<?php
// wenyinos 认证中心 · 登录页
require __DIR__ . '/core.php';
require __DIR__ . '/page.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
wy_session_start();

// 来源站点识别（由分站跳转而来）：本页提示 + 面板「点击进入」回跳
$ref_site = wy_guess_referer_site();
if($ref_site) $_SESSION['wy_ref_site'] = $ref_site;

// 已登录访问登录页 → 直接进入账号面板（受限用户从分站定向回来时看到面板提示）
if(wy_current_user())
{
	header('Location: index.php');
	exit;
}

$error = '';
$account = '';

// GitHub OAuth 回跳错误（白名单文案）
$oauth_error = isset($_GET['oauth_error']) ? (string)$_GET['oauth_error'] : '';
$oauth_msgs = array(
	'disabled' => 'GitHub 登录暂未启用',
	'state' => '登录会话已过期，请重试',
	'denied' => '已取消 GitHub 授权',
	'unbound' => '该 GitHub 账号尚未绑定社区账号，请先用社区账号登录后在「账号设置」中绑定',
	'conflict' => '该 GitHub 账号已绑定其他社区账号',
	'bound' => '当前账号已绑定 GitHub',
	'email_exists' => '该 GitHub 邮箱已注册社区账号，请先用社区账号登录后在「账号设置」中绑定',
	'no_email' => 'GitHub 账号未提供已验证邮箱，无法自动注册，请先用社区账号登录后绑定',
	'rate' => '操作过于频繁，请稍后再试',
	'unverified' => '账号待验证，请联系社区管理员',
	'disabled_account' => '该账号已禁用',
	'switch' => '请先退出当前账号后再使用该绑定链接',
	'invalid' => '链接无效或已过期',
	'failed' => 'GitHub 授权失败，请重试',
);
if($oauth_error !== '' && isset($oauth_msgs[$oauth_error])) $error = $oauth_msgs[$oauth_error];

$oauth_pending_msg = '';
if(isset($_GET['oauth_pending']) && (string)$_GET['oauth_pending'] === '1')
{
	$mail_sent = isset($_GET['mail']) && (string)$_GET['mail'] === '1';
	if($mail_sent)
	{
		$oauth_pending_msg = 'GitHub 账号已创建，验证邮件已发送至您填写的邮箱。请点击邮件中的链接完成验证后登录。';
	}
	elseif(wy_smtp_verify_enabled())
	{
		$oauth_pending_msg = 'GitHub 账号已创建，但验证邮件发送失败，请联系社区管理员在后台通过验证后登录。';
	}
	else
	{
		$oauth_pending_msg = 'GitHub 账号已创建，账号待管理员验证，通过后即可登录。';
	}
}

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	$account = isset($_POST['account']) ? trim((string)$_POST['account']) : '';
	$password = isset($_POST['password']) ? (string)$_POST['password'] : '';

	if(empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$_POST['csrf']))
	{
		$error = '会话已过期，请重试';
	}
	elseif($account === '' || $password === '')
	{
		$error = '请输入账号与密码';
	}
	elseif(wy_ip_fail_exceeded())
	{
		$error = '尝试过于频繁，请稍后再试';
	}
	else
	{
		$user = wy_find_user($account);
		if(!$user)
		{
			wy_audit('auth', 0, 'login_fail');
			$error = '账号或密码错误';
		}
		elseif(intval($user['status']) !== 1)
		{
			$error = '账号已禁用';
		}
		else
		{
			$remain = wy_lock_remaining($user);
			if($remain > 0)
			{
				$error = '账号已锁定，请 ' . ceil($remain / 60) . ' 分钟后再试';
			}
			elseif(!wy_password_verify(md5($password), $user['password']) && !wy_try_legacy($user, md5($password)) && !wy_try_bcrypt($user, $password))
			{
				wy_login_fail($user, 'auth');
				$error = '账号或密码错误';
			}
			elseif(wy_verify_blocked($user) !== '')
			{
				wy_audit('auth', $user['uid'], 'login_unverified');
				$error = wy_verify_blocked($user);
			}
			else
			{
				wy_login_success($user, 'auth');
				session_regenerate_id(true);   // 登录后更换会话 ID（防会话固定）
				$_SESSION['csrf'] = wy_rand_hex(32);
				$ver = isset($user['token_version']) ? intval($user['token_version']) : 1;
				wy_set_auth_cookie(wy_ticket_make($user['uid'], $user['username'], $ver));
				header('Location: index.php');
				exit;
			}
		}
	}
}

if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = wy_rand_hex(32);

wy_page_head('登录', '欢迎登录', '统一认证中心');
?>

<?php if($ref_site): ?>
<div class="ref-notice">您刚才访问的是 <b><?php echo wy_h($ref_site['title']); ?></b>，登录后即可进入</div>
<?php endif; ?>

<?php if(isset($_GET['oauth_bound'])): ?>
<div class="success-box" style="margin-bottom:18px;"><i class="fas fa-check-circle"></i> GitHub 已绑定成功，可直接使用 GitHub 登录。</div>
<?php endif; ?>
<?php if($oauth_pending_msg !== ''): ?>
<div class="success-box" style="margin-bottom:18px;"><i class="fas fa-envelope-circle-check"></i> <?php echo wy_h($oauth_pending_msg); ?></div>
<?php endif; ?>
<?php wy_error_box($error); ?>

<form method="post" action="login.php" autocomplete="off">
	<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
	<div class="field-group">
		<label class="form-label" for="account">用户名或邮箱</label>
		<input type="text" class="form-control" id="account" name="account" value="<?php echo wy_h($account); ?>" placeholder="请输入用户名或邮箱" required autofocus>
	</div>
	<div class="field-group" style="margin-bottom:26px;">
		<label class="form-label" for="password">密码</label>
		<input type="password" class="form-control" id="password" name="password" placeholder="请输入密码" required>
	</div>
	<button type="submit" class="btn submit">登 录</button>
</form>

<?php if(wy_github_enabled()): ?>
<div style="display:flex;align-items:center;gap:12px;margin:22px 0 18px;color:#b3aac9;font-size:12px;">
	<span style="flex:1;height:1px;background:#eee8fa;"></span><span>或</span><span style="flex:1;height:1px;background:#eee8fa;"></span>
</div>
<a href="oauth/github_start.php?action=login" style="display:flex;align-items:center;justify-content:center;gap:10px;width:100%;height:44px;border-radius:8px;background:#24292f;color:#fff;text-decoration:none;font-size:15px;font-weight:600;">
	<i class="fab fa-github" style="font-size:18px;"></i> 使用 GitHub 登录
</a>
<?php endif; ?>

<div class="link-row">
	<a href="forgot.php">忘记密码？</a>
	<a href="register.php">注册新账号 <i class="fas fa-arrow-right" style="font-size:11px;"></i></a>
</div>

<?php wy_page_foot(); ?>
