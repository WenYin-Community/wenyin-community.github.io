<?php
// wenyinos 认证中心 · 后台：系统设置（邮件 SMTP / 自助注册 / GitHub 登录 / 人机验证）
require __DIR__ . '/_layout.php';

$notice = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	admin_csrf_check();
	$action = isset($_POST['action']) ? (string)$_POST['action'] : '';

	if($action === 'save_mail')
	{
		$host = trim((string)(isset($_POST['smtp_host']) ? $_POST['smtp_host'] : ''));
		$port = intval(isset($_POST['smtp_port']) ? $_POST['smtp_port'] : 465);
		$sec  = isset($_POST['smtp_secure']) ? (string)$_POST['smtp_secure'] : 'ssl';
		$from = trim((string)(isset($_POST['smtp_from']) ? $_POST['smtp_from'] : ''));
		$fromName = str_replace(array("\r", "\n"), '', trim((string)(isset($_POST['smtp_from_name']) ? $_POST['smtp_from_name'] : '')));
		if($host !== '' && !preg_match('/^[A-Za-z0-9.\-]+$/', $host))
		{
			$error = 'SMTP 主机格式无效';
		}
		elseif($port < 1 || $port > 65535)
		{
			$error = 'SMTP 端口需在 1-65535 之间';
		}
		elseif($from !== '' && !is_email_format($from))
		{
			$error = '发件邮箱格式无效';
		}
		else
		{
			wy_setting_set('smtp_host', $host);
			wy_setting_set('smtp_port', $port);
			wy_setting_set('smtp_secure', in_array($sec, array('ssl', 'tls', 'none'), TRUE) ? $sec : 'ssl');
			wy_setting_set('smtp_user', trim((string)(isset($_POST['smtp_user']) ? $_POST['smtp_user'] : '')));
			if(isset($_POST['smtp_pass']) && (string)$_POST['smtp_pass'] !== '') wy_setting_set('smtp_pass', (string)$_POST['smtp_pass']);
			wy_setting_set('smtp_from', $from);
			wy_setting_set('smtp_from_name', $fromName);
			wy_audit('auth', $admin_user['uid'], 'admin_smtp_save');
			$notice = '邮件设置已保存（密码留空表示不修改）';
		}
	}
	elseif($action === 'save_register')
	{
		$regGroup = intval(isset($_POST['register_group']) ? $_POST['register_group'] : 4);
		$gStmt = wy_db()->prepare('SELECT id, name FROM groups WHERE id = ? LIMIT 1');
		$gStmt->execute(array($regGroup));
		$gRow = $gStmt->fetch();
		if(!$gRow)
		{
			$error = '所选默认注册组不存在';
		}
		elseif($gRow['name'] === wy_config('super_group'))
		{
			$error = '严禁将超级管理组设为默认注册组';
		}
		else
		{
			wy_setting_set('register_enabled', isset($_POST['register_enabled']) && (string)$_POST['register_enabled'] === '1' ? '1' : '0');
			wy_setting_set('register_group', $regGroup);
			wy_setting_set('smtp_verify', isset($_POST['smtp_verify']) && (string)$_POST['smtp_verify'] === '1' ? '1' : '0');
			wy_audit('auth', $admin_user['uid'], 'admin_register_save');
			$notice = '注册设置已保存';
		}
	}
	elseif($action === 'save_captcha')
	{
		wy_setting_set('turnstile_site_key', trim((string)$_POST['turnstile_site_key']));
		if((string)$_POST['turnstile_secret'] !== '') wy_setting_set('turnstile_secret', trim((string)$_POST['turnstile_secret']));
		wy_audit('auth', $admin_user['uid'], 'admin_captcha_save');
		$notice = '人机验证设置已保存（两项均填写后注册页生效；清空 Site Key 即关闭）';
	}
	elseif($action === 'save_oauth')
	{
		$clientId = trim((string)(isset($_POST['oauth_github_client_id']) ? $_POST['oauth_github_client_id'] : ''));
		$callback = trim((string)(isset($_POST['oauth_github_callback']) ? $_POST['oauth_github_callback'] : ''));
		$group = intval(isset($_POST['oauth_github_group']) ? $_POST['oauth_github_group'] : 4);
		$gStmt = wy_db()->prepare('SELECT id, name FROM groups WHERE id = ? LIMIT 1');
		$gStmt->execute(array($group));
		$gRow = $gStmt->fetch();
		if($clientId !== '' && !preg_match('/^[A-Za-z0-9_\-]+$/', $clientId))
		{
			$error = 'GitHub Client ID 格式无效';
		}
		elseif($callback !== '' && !preg_match('#^https?://#i', $callback))
		{
			$error = '回调地址需以 http:// 或 https:// 开头';
		}
		elseif(!$gRow)
		{
			$error = '所选 GitHub 默认组不存在';
		}
		elseif($gRow['name'] === wy_config('super_group'))
		{
			$error = '严禁将超级管理组设为 GitHub 默认组';
		}
		else
		{
			wy_setting_set('oauth_github_client_id', $clientId);
			if(isset($_POST['oauth_github_client_secret']) && (string)$_POST['oauth_github_client_secret'] !== '')
			{
				wy_setting_set('oauth_github_client_secret', trim((string)$_POST['oauth_github_client_secret']));
			}
			wy_setting_set('oauth_github_callback', $callback);
			wy_setting_set('oauth_github_enabled', isset($_POST['oauth_github_enabled']) && (string)$_POST['oauth_github_enabled'] === '1' ? '1' : '0');
			wy_setting_set('oauth_github_register', isset($_POST['oauth_github_register']) && (string)$_POST['oauth_github_register'] === '1' ? '1' : '0');
			wy_setting_set('oauth_github_group', $group);
			wy_audit('auth', $admin_user['uid'], 'admin_oauth_save');
			$notice = 'GitHub 登录设置已保存';
		}
	}
	elseif($action === 'test_mail')
	{
		$to = trim((string)$_POST['test_to']);
		if(!is_email_format($to))
		{
			$error = '测试收件邮箱格式错误';
		}
		else
		{
			$result = wy_smtp_send($to, '【玟茵开源社区】SMTP 测试邮件', '<p style="font-family:sans-serif;font-size:14px;">这是一封来自认证中心后台的测试邮件，收到即表示 SMTP 配置正常。</p>');
			if($result === TRUE) $notice = '测试邮件已发送到 ' . $to . '，请查收';
			else $error = '发送失败：' . $result;
		}
	}
}

$groups = wy_db()->query('SELECT * FROM groups ORDER BY sort ASC, id ASC')->fetchAll();

admin_header('系统设置', '统一管理邮件、注册、GitHub 登录与人机验证配置');
?>

<?php if($notice): ?><div class="alert alert-success py-2"><?php echo wy_h($notice); ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger py-2"><?php echo wy_h($error); ?></div><?php endif; ?>

<div class="row g-4">
	<div class="col-xl-6">
		<div class="card h-100">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span><i class="fas fa-envelope card-title-icon"></i>邮件设置（SMTP）</span>
				<span class="badge <?php echo wy_setting('smtp_host', '') !== '' ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo wy_setting('smtp_host', '') !== '' ? '已配置' : '未配置'; ?></span>
			</div>
			<div class="card-body">
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
					<input type="hidden" name="action" value="save_mail">
					<div class="row g-3">
						<div class="col-8"><label class="form-label">SMTP 服务器</label><input class="form-control form-control-sm" name="smtp_host" value="<?php echo wy_h(wy_setting('smtp_host', '')); ?>" placeholder="smtp.exmail.qq.com"></div>
						<div class="col-4"><label class="form-label">端口</label><input class="form-control form-control-sm" name="smtp_port" value="<?php echo wy_h(wy_setting('smtp_port', '465')); ?>"></div>
						<div class="col-4">
							<label class="form-label">加密方式</label>
							<?php $sec = wy_setting('smtp_secure', 'ssl'); ?>
							<select class="form-select form-select-sm" name="smtp_secure">
								<option value="ssl" <?php echo $sec === 'ssl' ? 'selected' : ''; ?>>SSL（465）</option>
								<option value="tls" <?php echo $sec === 'tls' ? 'selected' : ''; ?>>STARTTLS（587）</option>
								<option value="none" <?php echo $sec === 'none' ? 'selected' : ''; ?>>无加密</option>
							</select>
						</div>
						<div class="col-8"><label class="form-label">账号</label><input class="form-control form-control-sm" name="smtp_user" value="<?php echo wy_h(wy_setting('smtp_user', '')); ?>" autocomplete="off"></div>
						<div class="col-12"><label class="form-label">密码 / 授权码（留空不修改）</label><input type="password" class="form-control form-control-sm" name="smtp_pass" value="" autocomplete="new-password"></div>
						<div class="col-6"><label class="form-label">发件人邮箱</label><input class="form-control form-control-sm" name="smtp_from" value="<?php echo wy_h(wy_setting('smtp_from', '')); ?>" placeholder="noreply@wenyinos.com"></div>
						<div class="col-6"><label class="form-label">发件人名称</label><input class="form-control form-control-sm" name="smtp_from_name" value="<?php echo wy_h(wy_setting('smtp_from_name', '玟茵开源社区')); ?>"></div>
					</div>
					<div class="d-flex justify-content-end mt-3"><button class="btn btn-sm btn-brand text-white">保存邮件设置</button></div>
				</form>
				<hr class="my-4">
				<div class="section-label">发送测试邮件</div>
				<form method="post" class="row g-2 align-items-end">
					<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
					<input type="hidden" name="action" value="test_mail">
					<div class="col-8"><label class="form-label">收件邮箱</label><input class="form-control form-control-sm" name="test_to" placeholder="your@email.com"></div>
					<div class="col-4"><button class="btn btn-sm btn-outline-secondary w-100">发送测试</button></div>
				</form>
			</div>
		</div>
	</div>

	<div class="col-xl-6">
		<div class="card h-100">
			<div class="card-header"><i class="fas fa-user-plus card-title-icon"></i>自助注册</div>
			<div class="card-body">
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
					<input type="hidden" name="action" value="save_register">
					<div class="mb-3">
						<label class="form-label">注册开关</label>
						<?php $regen = wy_setting('register_enabled', '1'); ?>
						<div class="choice-grid">
							<label class="choice-item"><input class="form-check-input" type="radio" name="register_enabled" value="1" <?php echo $regen === '1' ? 'checked' : ''; ?>>开放注册</label>
							<label class="choice-item"><input class="form-check-input" type="radio" name="register_enabled" value="0" <?php echo $regen !== '1' ? 'checked' : ''; ?>>关闭注册</label>
						</div>
					</div>
					<div class="mb-3">
						<label class="form-label">新用户默认组</label>
						<?php $reggrp = intval(wy_setting('register_group', '4')); ?>
						<select class="form-select form-select-sm" name="register_group">
							<?php foreach($groups as $g): ?>
							<option value="<?php echo intval($g['id']); ?>" <?php echo $reggrp === intval($g['id']) ? 'selected' : ''; ?>>
								<?php echo wy_h($g['name']); ?> — 站点：<?php echo $g['apps'] !== '' ? wy_h($g['apps']) : '无'; ?>
							</option>
							<?php endforeach; ?>
						</select>
						<div class="field-hint">决定新注册用户初始可访问的站点。</div>
					</div>
					<div class="mb-3">
						<label class="form-label">注册验证方式</label>
						<?php $sv = wy_setting('smtp_verify', '0'); ?>
						<div class="d-flex flex-column gap-2">
							<label class="choice-item align-items-start"><input class="form-check-input mt-1" type="radio" name="smtp_verify" value="1" <?php echo $sv === '1' ? 'checked' : ''; ?><span><b>邮件验证</b><span class="field-hint d-block">注册后自动发送验证邮件，点击链接即通过</span></span></label>
							<label class="choice-item align-items-start"><input class="form-check-input mt-1" type="radio" name="smtp_verify" value="0" <?php echo $sv !== '1' ? 'checked' : ''; ?><span><b>管理员审核</b><span class="field-hint d-block">不发邮件，由管理员在「用户管理」中点击「通过验证」</span></span></label>
						</div>
					</div>
					<div class="d-flex justify-content-between align-items-center">
						<span class="field-hint">注册入口：<a href="../register.php" target="_blank">../register.php</a></span>
						<button class="btn btn-sm btn-brand text-white">保存注册设置</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<div class="col-xl-6">
		<div class="card h-100">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span><i class="fab fa-github card-title-icon"></i>GitHub 登录</span>
				<span class="badge <?php echo wy_github_enabled() ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo wy_github_enabled() ? '已启用' : '未启用'; ?></span>
			</div>
			<div class="card-body">
				<?php
				$oauthEnabled = wy_setting('oauth_github_enabled', '0');
				$oauthRegister = wy_setting('oauth_github_register', '1');
				$oauthGroup = intval(wy_setting('oauth_github_group', '4'));
				$oauthSecretSet = wy_setting('oauth_github_client_secret', '') !== '';
				$oauthCallback = wy_setting('oauth_github_callback', wy_base_url() . '/oauth/github_callback.php');
				?>
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
					<input type="hidden" name="action" value="save_oauth">
					<div class="row g-3">
						<div class="col-12"><label class="form-label">Client ID</label><input class="form-control form-control-sm" name="oauth_github_client_id" value="<?php echo wy_h(wy_setting('oauth_github_client_id', '')); ?>" autocomplete="off"></div>
						<div class="col-12"><label class="form-label">Client Secret（<?php echo $oauthSecretSet ? '已配置，留空不修改' : '未配置'; ?>）</label><input type="password" class="form-control form-control-sm" name="oauth_github_client_secret" value="" autocomplete="new-password"></div>
						<div class="col-12"><label class="form-label">Authorization callback URL</label><input class="form-control form-control-sm" name="oauth_github_callback" value="<?php echo wy_h($oauthCallback); ?>"><div class="field-hint">必须与 GitHub OAuth App 的 Authorization callback URL 完全一致。</div></div>
						<div class="col-md-6">
							<label class="form-label">GitHub 登录开关</label>
							<div class="choice-grid">
								<label class="choice-item"><input class="form-check-input" type="radio" name="oauth_github_enabled" value="1" <?php echo $oauthEnabled === '1' ? 'checked' : ''; ?>>启用</label>
								<label class="choice-item"><input class="form-check-input" type="radio" name="oauth_github_enabled" value="0" <?php echo $oauthEnabled !== '1' ? 'checked' : ''; ?>>关闭</label>
							</div>
						</div>
						<div class="col-md-6">
							<label class="form-label">首次登录</label>
							<div class="choice-grid">
								<label class="choice-item"><input class="form-check-input" type="radio" name="oauth_github_register" value="1" <?php echo $oauthRegister === '1' ? 'checked' : ''; ?>>自动注册</label>
								<label class="choice-item"><input class="form-check-input" type="radio" name="oauth_github_register" value="0" <?php echo $oauthRegister !== '1' ? 'checked' : ''; ?>>仅已绑定</label>
							</div>
						</div>
						<div class="col-12">
							<label class="form-label">GitHub 注册默认组</label>
							<select class="form-select form-select-sm" name="oauth_github_group">
								<?php foreach($groups as $g): ?>
								<option value="<?php echo intval($g['id']); ?>" <?php echo $oauthGroup === intval($g['id']) ? 'selected' : ''; ?>>
									<?php echo wy_h($g['name']); ?> — 站点：<?php echo $g['apps'] !== '' ? wy_h($g['apps']) : '无'; ?>
								</option>
								<?php endforeach; ?>
							</select>
							<div class="field-hint">GitHub 新用户手动填写邮箱并完成社区邮箱验证后，加入此组。</div>
						</div>
					</div>
					<div class="d-flex justify-content-end mt-3"><button class="btn btn-sm btn-brand text-white">保存 GitHub 设置</button></div>
				</form>
				<p class="text-muted small mt-3 mb-0">
					OAuth App 在 <a href="https://github.com/settings/developers" target="_blank" rel="noopener">GitHub Developer Settings</a> 创建。
				</p>
			</div>
		</div>
	</div>

	<div class="col-xl-6">
		<div class="card h-100">
			<div class="card-header"><i class="fas fa-shield-halved card-title-icon"></i>人机验证（Cloudflare Turnstile）</div>
			<div class="card-body">
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
					<input type="hidden" name="action" value="save_captcha">
					<div class="mb-3"><label class="form-label">Site Key</label><input class="form-control form-control-sm" name="turnstile_site_key" value="<?php echo wy_h(wy_setting('turnstile_site_key', '')); ?>" autocomplete="off"></div>
					<div class="mb-3"><label class="form-label">Secret Key（留空不修改）</label><input type="password" class="form-control form-control-sm" name="turnstile_secret" value="" autocomplete="new-password"></div>
					<div class="d-flex justify-content-end"><button class="btn btn-sm btn-brand text-white">保存人机验证设置</button></div>
				</form>
				<p class="text-muted small mt-3 mb-0">
					在 <a href="https://dash.cloudflare.com/" target="_blank" rel="noopener">Cloudflare 控制台</a> → Turnstile 创建站点获取密钥（免费，需填写域名）。两项均填写后注册页生效；清空 Site Key 即关闭。
				</p>
			</div>
		</div>
	</div>
</div>

<?php admin_footer(); ?>
