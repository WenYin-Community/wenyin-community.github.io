<?php
// wenyinos 认证中心 · GitHub 新用户完善注册信息（手动填写邮箱 + 社区邮箱验证）
require __DIR__ . '/../core.php';
require __DIR__ . '/../page.php';
wy_session_start();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

if(!wy_github_enabled())
{
	header('Location: ../login.php?oauth_error=disabled');
	exit;
}

$pending = isset($_SESSION['wy_oauth_pending']) ? $_SESSION['wy_oauth_pending'] : NULL;
if(!is_array($pending) || empty($pending['profile']) || empty($pending['expire']) || intval($pending['expire']) < time())
{
	unset($_SESSION['wy_oauth_pending']);
	header('Location: ../login.php?oauth_error=state');
	exit;
}
$profile = $pending['profile'];

$error = '';
$email = '';

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	$email = trim((string)(isset($_POST['email']) ? $_POST['email'] : ''));

	if(empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$_POST['csrf']))
	{
		$error = '会话已过期，请重试';
	}
	elseif(!is_email_format($email))
	{
		$error = '请输入正确的邮箱地址';
	}
	else
	{
		$stmt = wy_db()->prepare('SELECT uid FROM users WHERE email = ? AND email IS NOT NULL AND email != \'\' LIMIT 1');
		$stmt->execute(array(strtolower($email)));
		if($stmt->fetch())
		{
			$error = '该邮箱已被其他账号使用，请更换邮箱，或先登录社区账号后在账号设置中绑定 GitHub';
		}
		elseif(wy_oauth_rate_limited('oauth_register', 5, 86400))
		{
			$error = '注册过于频繁，请稍后再试';
		}
		else
		{
			$created = wy_oauth_create_user($profile, $email);
			if($created['error'] === 'email_exists')
			{
				$error = '该邮箱已被其他账号使用，请更换邮箱，或先登录社区账号后在账号设置中绑定 GitHub';
			}
			elseif($created['error'] !== '' || intval($created['uid']) <= 0)
			{
				$error = '注册失败，请稍后重试';
			}
			else
			{
				$user = wy_find_user_by_uid($created['uid']);
				$mail_sent = FALSE;
				if($user && wy_smtp_verify_enabled() && $user['email'] !== '')
				{
					$result = wy_send_verify_mail($user);
					$mail_sent = ($result === TRUE);
					if(!$mail_sent) error_log('[auth] oauth verify mail failed: ' . $result . ' (uid=' . $created['uid'] . ')');
				}
				wy_audit('auth', $created['uid'], 'oauth_register');
				unset($_SESSION['wy_oauth_pending']);
				header('Location: ../login.php?oauth_pending=1&mail=' . ($mail_sent ? '1' : '0'));
				exit;
			}
		}
	}
}

if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = wy_rand_hex(32);

wy_page_head('完善注册', '欢迎加入', '完善注册信息');
?>

<div class="ref-notice">GitHub 账号 <b>@<?php echo wy_h($profile['login']); ?></b> 已授权。请填写邮箱并完成社区邮箱验证后登录。</div>

<?php wy_error_box($error); ?>

<form method="post" action="github_register.php" autocomplete="off">
	<input type="hidden" name="csrf" value="<?php echo wy_h($_SESSION['csrf']); ?>">
	<div class="field-group">
		<label class="form-label" for="email">邮箱地址</label>
		<input type="email" class="form-control" id="email" name="email" value="<?php echo wy_h($email); ?>" placeholder="用于接收验证邮件与找回密码" required autofocus>
		<div class="field-hint">不会使用 GitHub 邮箱；请填写您本人可收信的邮箱，验证通过后才能登录。</div>
	</div>
	<button type="submit" class="btn submit">创建账号并发送验证邮件</button>
</form>

<div class="link-row">
	<a href="login.php">已有社区账号？先登录后绑定 GitHub</a>
	<a href="login.php">返回登录 <i class="fas fa-arrow-right" style="font-size:11px;"></i></a>
</div>

<?php wy_page_foot('GitHub 注册需完成邮箱验证（或由管理员后台通过）后方可登录'); ?>
