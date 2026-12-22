<?php
// wenyinos 认证中心 · 邮件验证（注册验证链接落地页：GET 预览确认，POST+CSRF 原子激活）
require __DIR__ . '/core.php';
require __DIR__ . '/page.php';
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
wy_session_start();

$ok = FALSE;
$valid = FALSE;
$error = '';
$token = $_SERVER['REQUEST_METHOD'] === 'POST'
	? (isset($_POST['token']) ? trim((string)$_POST['token']) : '')
	: (isset($_GET['token']) ? trim((string)$_GET['token']) : '');
$tokenHash = ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) ? ('verify:' . hash('sha256', $token)) : '';
$user = FALSE;

if($tokenHash !== '')
{
	$stmt = wy_db()->prepare('SELECT uid, username FROM users WHERE reset_token = ? AND reset_expire > ? AND status = 1 LIMIT 1');
	$stmt->execute(array($tokenHash, time()));
	$user = $stmt->fetch();
	$valid = (bool)$user;
}

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	if(empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$_POST['csrf']))
	{
		$error = '会话已过期，请刷新页面后重试';
	}
	elseif(!$user)
	{
		$error = '链接无效或已过期';
	}
	else
	{
		$stmt = wy_db()->prepare('UPDATE users SET verified = 1, reset_token = NULL, reset_expire = 0 WHERE uid = ? AND reset_token = ? AND reset_expire > ? AND status = 1');
		$stmt->execute(array($user['uid'], $tokenHash, time()));
		if($stmt->rowCount() === 1)
		{
			wy_audit('auth', $user['uid'], 'verify_mail_ok');
			$ok = TRUE;
		}
		else
		{
			$error = '链接已使用或已过期';
		}
	}
}

if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = wy_rand_hex(32);

wy_page_head('验证邮箱', '账号验证', '验证您的邮箱');
?>

<?php if($ok): ?>
<div class="success-box">
	<i class="fas fa-check-circle"></i> 邮箱验证成功，账号已激活！<br>
	现在即可登录，论坛与项目管理将自动通行。
</div>
<div class="link-row" style="justify-content:center;">
	<a href="login.php">前往登录 <i class="fas fa-arrow-right" style="font-size:11px;"></i></a>
</div>
<?php elseif($valid): ?>
<?php wy_error_box($error); ?>
<form method="post" action="verify.php" autocomplete="off">
	<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
	<input type="hidden" name="token" value="<?php echo wy_h($token); ?>">
	<div class="field-group" style="margin-bottom:24px;">
		<div class="field-hint">点击下方按钮完成账号 <b><?php echo wy_h($user['username']); ?></b> 的邮箱验证并激活。</div>
	</div>
	<button type="submit" class="btn submit">确认激活账号</button>
</form>
<?php else: ?>
<div class="alert alert-danger py-2 small" style="border-radius:8px;">链接无效或已过期，请重新注册获取验证邮件，或联系社区管理员为您的账号通过验证。</div>
<div class="link-row" style="justify-content:center;">
	<a href="login.php"><i class="fas fa-arrow-left" style="font-size:11px;"></i> 返回登录</a>
</div>
<?php endif; ?>

<?php wy_page_foot(); ?>
