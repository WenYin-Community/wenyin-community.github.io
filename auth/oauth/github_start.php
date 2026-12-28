<?php
// wenyinos 认证中心 · GitHub OAuth 发起授权
// action=login        登录（未登录）
// action=bind         已登录账号绑定 GitHub
// action=admin_bind   管理员生成的一次性链接（带 token）
require __DIR__ . '/../core.php';
wy_session_start();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

if(!wy_github_enabled())
{
	header('Location: ../login.php?oauth_error=disabled');
	exit;
}

$action = isset($_GET['action']) ? (string)$_GET['action'] : 'login';
$uid = 0;
$ticket_id = 0;
$audit_uid = 0;

if($action === 'bind')
{
	$user = wy_current_user();
	if(!$user)
	{
		header('Location: ../login.php');
		exit;
	}
	if(wy_oauth_get($user['uid']))
	{
		header('Location: ../profile.php?oauth_error=bound');
		exit;
	}
	$uid = intval($user['uid']);
	$audit_uid = $uid;
}
elseif($action === 'admin_bind')
{
	$token = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
	if($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token))
	{
		header('Location: ../login.php?oauth_error=invalid');
		exit;
	}
	$stmt = wy_db()->prepare('SELECT * FROM oauth_bind_ticket WHERE token_hash = ? AND used = 0 AND expire > ? LIMIT 1');
	$stmt->execute(array(hash('sha256', $token), time()));
	$ticket = $stmt->fetch();
	if(!$ticket)
	{
		header('Location: ../login.php?oauth_error=invalid');
		exit;
	}
	$target = wy_find_user_by_uid($ticket['uid']);
	if(!$target || intval($target['status']) !== 1)
	{
		header('Location: ../login.php?oauth_error=invalid');
		exit;
	}
	$current = wy_current_user();
	if($current && intval($current['uid']) !== intval($ticket['uid']))
	{
		header('Location: ../profile.php?oauth_error=switch');
		exit;
	}
	if(wy_oauth_get($ticket['uid']))
	{
		header('Location: ../profile.php?oauth_error=bound');
		exit;
	}
	$uid = intval($ticket['uid']);
	$ticket_id = intval($ticket['id']);
	$audit_uid = $uid;
}
else
{
	$action = 'login';
	if(wy_current_user())
	{
		header('Location: ../index.php');
		exit;
	}
}

// 发起授权限速：同 IP 10 分钟最多 30 次
if(wy_oauth_rate_limited('oauth_start', 30, 600))
{
	header('Location: ../login.php?oauth_error=rate');
	exit;
}

wy_audit('auth', $audit_uid, 'oauth_start');
$state = wy_oauth_state_begin($action, $uid, $ticket_id);
header('Location: ' . wy_github_authorize_url($state));
exit;
