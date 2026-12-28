<?php
// wenyinos 认证中心 · GitHub OAuth 回调
// 处理 login / bind / admin_bind 三种 state；所有错误统一回登录页展示
require __DIR__ . '/../core.php';
wy_session_start();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

if(!wy_github_enabled())
{
	wy_oauth_redirect_error('disabled');
}

$state = isset($_GET['state']) ? (string)$_GET['state'] : '';
$code = isset($_GET['code']) ? (string)$_GET['code'] : '';
$gh_error = isset($_GET['error']) ? (string)$_GET['error'] : '';

$s = wy_oauth_state_take($state);
if(!$s)
{
	wy_oauth_redirect_error('state');
}
if($gh_error !== '')
{
	wy_oauth_redirect_error($gh_error === 'access_denied' ? 'denied' : 'failed');
}
if($code === '')
{
	wy_oauth_redirect_error('failed');
}

$token = wy_github_exchange_token($code);
if(!$token)
{
	wy_oauth_redirect_error('failed');
}
$profile = wy_github_profile($token);
if(!$profile)
{
	wy_oauth_redirect_error('failed');
}

$action = (string)$s['action'];
$bound = wy_oauth_find($profile['id']);

if($action === 'login')
{
	if($bound)
	{
		$user = wy_find_user_by_uid($bound['uid']);
		if(!$user || intval($user['status']) !== 1)
		{
			wy_oauth_redirect_error('disabled_account');
		}
		if(wy_verify_blocked($user) !== '')
		{
			wy_oauth_redirect_error('unverified');
		}
		wy_oauth_touch($user['uid'], $profile);
		wy_login_success($user, 'auth');
		session_regenerate_id(true);
		$_SESSION['csrf'] = wy_rand_hex(32);
		$ver = isset($user['token_version']) ? intval($user['token_version']) : 1;
		wy_set_auth_cookie(wy_ticket_make($user['uid'], $user['username'], $ver));
		wy_audit('auth', $user['uid'], 'oauth_login_ok');
		header('Location: ../index.php');
		exit;
	}

	// 未绑定：按后台策略自动注册统一账号，或提示先登录绑定
	if(wy_github_setting('register', '1') !== '1')
	{
		wy_oauth_redirect_error('unbound');
	}
	if(wy_oauth_rate_limited('oauth_register', 5, 86400))
	{
		wy_oauth_redirect_error('rate');
	}
	$email = wy_github_primary_email($token);
	if($email === '')
	{
		wy_oauth_redirect_error('no_email');
	}
	$stmt = wy_db()->prepare('SELECT uid FROM users WHERE email = ? AND email IS NOT NULL AND email != \'\' LIMIT 1');
	$stmt->execute(array($email));
	if($stmt->fetch())
	{
		wy_oauth_redirect_error('email_exists');
	}
	$created = wy_oauth_create_user($profile, $email);
	if($created['error'] === 'email_exists')
	{
		wy_oauth_redirect_error('email_exists');
	}
	if($created['error'] !== '' || intval($created['uid']) <= 0)
	{
		wy_oauth_redirect_error('failed');
	}
	$user = wy_find_user_by_uid($created['uid']);
	if(!$user)
	{
		wy_oauth_redirect_error('failed');
	}
	wy_login_success($user, 'auth');
	session_regenerate_id(true);
	$_SESSION['csrf'] = wy_rand_hex(32);
	$ver = isset($user['token_version']) ? intval($user['token_version']) : 1;
	wy_set_auth_cookie(wy_ticket_make($user['uid'], $user['username'], $ver));
	wy_audit('auth', $user['uid'], 'oauth_register');
	wy_audit('auth', $user['uid'], 'oauth_login_ok');
	header('Location: ../index.php');
	exit;
}
elseif($action === 'bind')
{
	$user = wy_current_user();
	if(!$user || intval($user['uid']) !== intval($s['uid']))
	{
		wy_oauth_redirect_error('state', 'profile');
	}
	if($bound || wy_oauth_get($user['uid']))
	{
		wy_oauth_redirect_error($bound ? 'conflict' : 'bound', 'profile');
	}
	try {
		wy_oauth_bind_user($user['uid'], 'github', $profile['id'], $profile['login'], $profile['avatar_url']);
	} catch(PDOException $e) {
		wy_oauth_redirect_error('conflict', 'profile');
	}
	wy_audit('auth', $user['uid'], 'oauth_bind');
	header('Location: ../profile.php?saved=oauth');
	exit;
}
elseif($action === 'admin_bind')
{
	$ticket_id = intval($s['ticket_id']);
	$uid = intval($s['uid']);
	$stmt = wy_db()->prepare('SELECT * FROM oauth_bind_ticket WHERE id = ? AND used = 0 AND expire > ? LIMIT 1');
	$stmt->execute(array($ticket_id, time()));
	if(!$stmt->fetch())
	{
		wy_oauth_redirect_error('invalid');
	}
	if($bound || wy_oauth_get($uid))
	{
		wy_oauth_redirect_error($bound ? 'conflict' : 'bound');
	}
	$target = wy_find_user_by_uid($uid);
	if(!$target || intval($target['status']) !== 1)
	{
		wy_oauth_redirect_error('invalid');
	}
	$pdo = wy_db();
	try {
		$pdo->beginTransaction();
		wy_oauth_bind_user($uid, 'github', $profile['id'], $profile['login'], $profile['avatar_url']);
		$stmt = $pdo->prepare('UPDATE oauth_bind_ticket SET used = 1 WHERE id = ? AND used = 0');
		$stmt->execute(array($ticket_id));
		if($stmt->rowCount() !== 1)
		{
			throw new RuntimeException('ticket already used');
		}
		$pdo->commit();
	} catch(Throwable $e) {
		if($pdo->inTransaction()) $pdo->rollBack();
		wy_oauth_redirect_error('invalid');
	}
	wy_audit('auth', $uid, 'oauth_admin_bind');
	header('Location: ../login.php?oauth_bound=1');
	exit;
}

wy_oauth_redirect_error('failed');
