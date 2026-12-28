<?php
// wenyinos 认证中心 · 后台：用户管理
require __DIR__ . '/_layout.php';

$notice = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	admin_csrf_check();
	$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
	$uid = isset($_POST['uid']) ? intval($_POST['uid']) : 0;

	if($action === 'create')
	{
		$username = trim((string)(isset($_POST['username']) ? $_POST['username'] : ''));
		$email = trim((string)(isset($_POST['email']) ? $_POST['email'] : ''));
		$realname = trim((string)(isset($_POST['realname']) ? $_POST['realname'] : ''));
		$password = (string)(isset($_POST['password']) ? $_POST['password'] : '');
		$group_ids = isset($_POST['groups']) && is_array($_POST['groups']) ? array_map('intval', $_POST['groups']) : array();

		if(!preg_match('/^[A-Za-z0-9_\.\-]{2,32}$/', $username))
		{
			$error = '用户名需为 2-32 位字母/数字/下划线';
		}
		elseif(($pw_err = wy_password_policy_error($password, $username)) !== '')
		{
			$error = $pw_err;
		}
		elseif(wy_find_user($username))
		{
			$error = '用户名已存在';
		}
		elseif($email !== '' && wy_find_user($email))
		{
			$error = '邮箱已被使用';
		}
		else
		{
			$stmt = wy_db()->prepare('INSERT INTO users (username, password, email, realname, status, create_date) VALUES (?, ?, NULLIF(?, \'\'), ?, 1, ?)');
			$stmt->execute(array($username, wy_password_hash(md5($password)), $email, $realname, time()));
			$new_uid = wy_db()->lastInsertId();
			foreach($group_ids as $gid)
			{
				$stmt = wy_db()->prepare('INSERT IGNORE INTO user_group (uid, group_id) VALUES (?, ?)');
				$stmt->execute(array($new_uid, $gid));
			}
			wy_rebuild_user_apps($new_uid);
			wy_audit('auth', $admin_user['uid'], 'admin_user_create');
			$notice = '用户 ' . $username . ' 创建成功';
		}
	}
	elseif($action === 'toggle' && $uid > 0)
	{
		$target = wy_find_user_by_uid($uid);
		if($target && $target['uid'] != $admin_user['uid'])
		{
			$new_status = intval($target['status']) === 1 ? 0 : 1;
			$tvSet = wy_has_token_version() ? ', token_version = token_version + 1' : '';
			$sql = $new_status === 0
				? 'UPDATE users SET status = ?' . $tvSet . ', fails = 0, lock_until = 0 WHERE uid = ?'
				: 'UPDATE users SET status = ?, fails = 0, lock_until = 0 WHERE uid = ?';
			$stmt = wy_db()->prepare($sql);
			$stmt->execute(array($new_status, $uid));
			wy_audit('auth', $admin_user['uid'], $new_status === 1 ? 'admin_user_enable' : 'admin_user_disable');
			$notice = '用户状态已更新';
		}
		else
		{
			$error = '不能操作自己';
		}
	}
	elseif($action === 'resetpw' && $uid > 0)
	{
		$newpw = (string)(isset($_POST['newpassword']) ? $_POST['newpassword'] : '');
		$pw_target = wy_find_user_by_uid($uid);
		if(!$pw_target)
		{
			$error = '用户不存在';
		}
		elseif(($pw_err = wy_password_policy_error($newpw, (string)$pw_target['username'])) !== '')
		{
			$error = $pw_err;
		}
		else
		{
			$tvSet = wy_has_token_version() ? ', token_version = token_version + 1' : '';
			$stmt = wy_db()->prepare('UPDATE users SET password = ?' . $tvSet . ', bbs_password = NULL, bbs_salt = NULL, reset_token = NULL, reset_expire = 0, fails = 0, lock_until = 0 WHERE uid = ?');
			$stmt->execute(array(wy_password_hash(md5($newpw)), $uid));
			wy_audit('auth', $admin_user['uid'], 'admin_password_reset');
			$notice = '密码已重置（旧票据与找回链接已立即失效）';
		}
	}
	elseif($action === 'verify' && $uid > 0)
	{
		$stmt = wy_db()->prepare('UPDATE users SET verified = 1, reset_token = NULL, reset_expire = 0 WHERE uid = ?');
		$stmt->execute(array($uid));
		wy_audit('auth', $admin_user['uid'], 'admin_user_verify');
		$notice = '用户已通过验证';
	}
}

$users = wy_db()->query('SELECT * FROM users ORDER BY uid ASC')->fetchAll();
$all_groups = wy_db()->query('SELECT * FROM groups ORDER BY sort ASC, id ASC')->fetchAll();

$stat_total = count($users);
$stat_active = 0;
$stat_pending = 0;
$stat_disabled = 0;
foreach($users as $u)
{
	if(intval($u['status']) === 1) $stat_active++;
	else $stat_disabled++;
	if(intval($u['verified']) !== 1) $stat_pending++;
}

admin_header('用户管理', '管理社区账号、组权限与账号验证状态');
?>

<?php if($notice): ?><div class="alert alert-success py-2"><?php echo wy_h($notice); ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger py-2"><?php echo wy_h($error); ?></div><?php endif; ?>

<div class="row g-3 mb-4">
	<div class="col-6 col-xl-3">
		<div class="stat-card d-flex align-items-start">
			<div><div class="stat-value"><?php echo $stat_total; ?></div><div class="stat-label">用户总数</div></div>
			<div class="stat-icon ms-auto"><i class="fas fa-users"></i></div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="stat-card d-flex align-items-start">
			<div><div class="stat-value"><?php echo $stat_active; ?></div><div class="stat-label">正常账号</div></div>
			<div class="stat-icon ms-auto"><i class="fas fa-circle-check"></i></div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="stat-card d-flex align-items-start">
			<div><div class="stat-value"><?php echo $stat_pending; ?></div><div class="stat-label">待验证</div></div>
			<div class="stat-icon ms-auto"><i class="fas fa-hourglass-half"></i></div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="stat-card d-flex align-items-start">
			<div><div class="stat-value"><?php echo $stat_disabled; ?></div><div class="stat-label">禁用账号</div></div>
			<div class="stat-icon ms-auto"><i class="fas fa-ban"></i></div>
		</div>
	</div>
</div>

<div class="card mb-4">
	<div class="card-header"><i class="fas fa-user-plus card-title-icon"></i>创建用户</div>
	<div class="card-body">
		<form method="post" class="row g-3">
			<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
			<input type="hidden" name="action" value="create">
			<div class="col-md-3">
				<label class="form-label" for="new_username">用户名</label>
				<input class="form-control form-control-sm" id="new_username" name="username" required>
			</div>
			<div class="col-md-3">
				<label class="form-label" for="new_email">邮箱（可空）</label>
				<input class="form-control form-control-sm" id="new_email" name="email" type="email">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="new_realname">姓名（可空）</label>
				<input class="form-control form-control-sm" id="new_realname" name="realname">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="new_password">初始密码</label>
				<input class="form-control form-control-sm" id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password">
			</div>
			<div class="col-12">
				<label class="form-label">加入组（可多选）</label>
				<div class="choice-grid">
					<?php foreach($all_groups as $g): ?>
					<label class="choice-item" for="cg<?php echo intval($g['id']); ?>">
						<input class="form-check-input" type="checkbox" name="groups[]" value="<?php echo intval($g['id']); ?>" id="cg<?php echo intval($g['id']); ?>">
						<span><?php echo wy_h($g['name']); ?></span>
					</label>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="col-12 d-flex justify-content-end">
				<button class="btn btn-sm btn-brand text-white px-3">创建用户</button>
			</div>
		</form>
	</div>
</div>

<div class="card">
	<div class="card-header d-flex align-items-center justify-content-between">
		<span><i class="fas fa-list card-title-icon"></i>用户列表</span>
		<span class="text-muted small">共 <?php echo $stat_total; ?> 人</span>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0">
			<thead>
				<tr>
					<th class="ps-3">用户</th>
					<th>姓名 / 邮箱</th>
					<th>所属组</th>
					<th>站点准入</th>
					<th>状态 / 验证</th>
					<th>最后登录</th>
					<th class="text-end pe-3">操作</th>
				</tr>
			</thead>
			<tbody>
			<?php foreach($users as $u):
				$ugs = wy_user_groups($u['uid']);
				$uapps = wy_user_apps($u['uid']);
			?>
				<tr>
					<td class="ps-3">
						<div class="fw-semibold"><a href="users.php?uid=<?php echo intval($u['uid']); ?>" class="text-decoration-none"><?php echo wy_h($u['username']); ?></a></div>
						<div class="text-muted small">UID <?php echo intval($u['uid']); ?></div>
					</td>
					<td class="small">
						<div><?php echo wy_h($u['realname']) ?: '<span class="text-muted">—</span>'; ?></div>
						<div class="text-muted"><?php echo wy_h((string)$u['email']) ?: '—'; ?></div>
					</td>
					<td class="small"><?php foreach($ugs as $g): ?><span class="badge badge-g"><?php echo wy_h($g['name']); ?></span><?php endforeach; ?></td>
					<td class="small"><?php echo $uapps ? wy_h(implode('、', $uapps)) : '<span class="text-muted">无</span>'; ?></td>
					<td class="small">
						<?php if(intval($u['status']) === 1): ?><span class="badge text-bg-success">正常</span><?php else: ?><span class="badge text-bg-danger">禁用</span><?php endif; ?>
						<?php if(intval($u['verified']) === 1): ?><span class="badge text-bg-light">已验证</span><?php else: ?><span class="badge text-bg-warning">待验证</span><?php endif; ?>
					</td>
					<td class="small text-muted text-nowrap"><?php echo $u['last_login'] ? date('Y-m-d H:i', $u['last_login']) : '—'; ?></td>
					<td class="text-end pe-3">
						<div class="d-flex flex-wrap gap-1 justify-content-end">
							<?php if(intval($u['verified']) !== 1): ?>
							<form method="post" class="d-inline" onsubmit="return confirm('确认为该用户通过验证？');">
								<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
								<input type="hidden" name="action" value="verify">
								<input type="hidden" name="uid" value="<?php echo intval($u['uid']); ?>">
								<button class="btn btn-sm btn-brand text-white">通过验证</button>
							</form>
							<?php endif; ?>
							<form method="post" class="d-inline" onsubmit="return confirm('确认操作？');">
								<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
								<input type="hidden" name="action" value="toggle">
								<input type="hidden" name="uid" value="<?php echo intval($u['uid']); ?>">
								<button class="btn btn-sm btn-outline-secondary"><?php echo intval($u['status']) === 1 ? '禁用' : '启用'; ?></button>
							</form>
							<form method="post" class="d-inline" onsubmit="var p = prompt('输入新密码（8-64 位，含字母和数字）'); if(!p) return false; this.newpassword.value = p; return true;">
								<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
								<input type="hidden" name="action" value="resetpw">
								<input type="hidden" name="uid" value="<?php echo intval($u['uid']); ?>">
								<input type="hidden" name="newpassword" value="">
								<button class="btn btn-sm btn-outline-secondary">重置密码</button>
							</form>
						</div>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<?php admin_footer(); ?>
