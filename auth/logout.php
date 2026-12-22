<?php
// wenyinos 认证中心 · 登出（销毁中心票据与中心 PHP 会话）
require __DIR__ . '/core.php';
header('Cache-Control: no-store');
wy_session_start();

$ticket = isset($_COOKIE[wy_config('cookie_name')]) ? $_COOKIE[wy_config('cookie_name')] : '';
if($ticket !== '')
{
	$info = wy_ticket_decode_raw($ticket);
	if($info && $info['expire'] >= time())
	{
		wy_ticket_revoke($info['jti'], $info['expire']);
		wy_audit('auth', $info['uid'], 'ticket_revoke');
	}
}
$_SESSION = array();
if(session_status() === PHP_SESSION_ACTIVE)
{
	setcookie(session_name(), '', array(
		'expires'  => time() - 3600,
		'path'     => '/',
		'secure'   => (bool)wy_config('cookie_secure'),
		'httponly' => true,
		'samesite' => 'Lax',
	));
	@session_destroy();
}
wy_clear_auth_cookie();
header('Location: login.php');
exit;
