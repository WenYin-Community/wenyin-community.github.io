<?php
// wenyinos 认证中心 · 后台：用户详情与组分配
require __DIR__ . '/_layout.php';

$uid = isset($_GET['uid']) ? intval($_GET['uid']) : 0;
$target = $uid > 0 ? wy_find_user_by_uid($uid) : false;
if(!$target)
{
	admin_header('用户不存在', '该用户可能已被删除');
	echo '<div class="alert alert-danger">用户不存在</div>';
	admin_footer();
	exit;
}

$notice = '';
$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	admin_csrf_check();
	$post_action = isset($_POST['admin_action']) ? (string)$_POST['admin_action'] : 'assign';

	if($post_action === 'oauth_bind_link')
	{
		if(wy_oauth_get($uid))
		{
			$error = '该账号已绑定 GitHub，请先解绑后再生成绑定链接';
		}
		elseif(intval($target['status']) !== 1)
		{
			$error = '该账号已禁用，无法绑定';
		}
		else
		{
			$token = wy_rand_hex(64);
			$stmt = wy_db()->prepare('INSERT INTO oauth_bind_ticket (uid, token_hash, expire, used, create_date) VALUES (?, ?, ?, 0, ?)');
			$stmt->execute(array($uid, hash('sha256', $token), time() + 1800, time()));
			wy_audit('auth', $admin_user['uid'], 'admin_oauth_bind_link');
			$notice = '绑定链接已生成（30 分钟内有效，仅可使用一次）：' . wy_base_url() . '/oauth/github_start.php?action=admin_bind&token=' . $token;
		}
	}
	elseif($post_action === 'oauth_unbind_admin')
	{
		$deleted = wy_oauth_unbind_user($uid);
		if($deleted > 0)
		{
			wy_audit('auth', $admin_user['uid'], 'admin_oauth_unbind');
			$notice = '已解除该账号的 GitHub 绑定';
		}
		else
		{
			$error = '该账号未绑定 GitHub';
		}
	}
	else
	{
		$group_ids = isset($_POST['groups']) && is_array($_POST['groups']) ? array_values(array_unique(array_filter(array_map('intval', $_POST['groups'])))) : array();

		$superStmt = wy_db()->prepare('SELECT id FROM groups WHERE name = ? LIMIT 1');
		$superStmt->execute(array(wy_config('super_group')));
		$superRow = $superStmt->fetch();
		$superGid = $superRow ? intval($superRow['id']) : 0;

		$removingSuper = ($superGid > 0 && wy_is_super($uid) && !in_array($superGid, $group_ids, TRUE));
		if($removingSuper && $uid == $admin_user['uid'])
		{
			$error = '禁止移除自己的超级管理组，以防后台锁死';
		}
		elseif($removingSuper)
		{
			$cntStmt = wy_db()->prepare('SELECT COUNT(DISTINCT ug.uid) AS n FROM user_group ug JOIN users u ON u.uid = ug.uid WHERE ug.group_id = ? AND u.status = 1 AND ug.uid != ?');
			$cntStmt->execute(array($superGid, $uid));
			if(intval($cntStmt->fetch()['n']) <= 0)
			{
				$error = '禁止移除系统最后一个有效超级管理员';
			}
		}

		if($error === '')
		{
			$validGids = array();
			if(!empty($group_ids))
			{
				$in = implode(',', array_fill(0, count($group_ids), '?'));
				$vStmt = wy_db()->prepare("SELECT id FROM groups WHERE id IN ($in)");
				$vStmt->execute($group_ids);
				foreach($vStmt->fetchAll() as $vr) $validGids[] = intval($vr['id']);
			}

			$hasTokenVer = wy_has_token_version();
			$pdo = wy_db();
			$pdo->beginTransaction();
			try {
				$stmt = $pdo->prepare('DELETE FROM user_group WHERE uid = ?');
				$stmt->execute(array($uid));
				foreach($validGids as $gid)
				{
					$stmt = $pdo->prepare('INSERT IGNORE INTO user_group (uid, group_id) VALUES (?, ?)');
					$stmt->execute(array($uid, $gid));
				}
				wy_rebuild_user_apps($uid);
				if($hasTokenVer)
				{
					$stmt = $pdo->prepare('UPDATE users SET token_version = token_version + 1 WHERE uid = ?');
					$stmt->execute(array($uid));
				}
				wy_audit('auth', $admin_user['uid'], 'admin_group_assign');
				$pdo->commit();
				$notice = $hasTokenVer
					? '组分配已保存（站点准入已同步展开，旧票据已失效）'
					: '组分配已保存（站点准入已同步展开；提示：数据库尚缺 users.token_version 列，请尽快执行升级 SQL 以启用旧票据即时失效）';
			} catch(Throwable $e) {
				if($pdo->inTransaction()) $pdo->rollBack();
				error_log('[wyauth] admin_group_assign failed: ' . $e->getMessage());
				$error = '保存失败，请重试';
			}
		}
	}
}

$member_ids = array();
foreach(wy_user_groups($uid) as $g) $member_ids[] = intval($g['id']);
$all_groups = wy_db()->query('SELECT * FROM groups ORDER BY sort ASC, id ASC')->fetchAll();
$apps = wy_user_apps($uid);
$oauth_row = wy_oauth_get($uid);

admin_header('用户 · ' . $target['username'], '账号资料、组分配与第三方绑定');
?>

<?php if($notice): ?><div class="alert alert-success py-2"><?php echo wy_h($notice); ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger py-2"><?php echo wy_h($error); ?></div><?php endif; ?>

<nav aria-label="breadcrumb"><ol class="breadcrumb small mb-3"><li class="breadcrumb-item"><a href="index.php">用户管理</a></li><li class="breadcrumb-item active"><?php echo wy_h($target['username']); ?></li></ol></nav>

<div class="row g-4">
	<div class="col-lg-4">
		<div class="card">
			<div class="card-body">
				<div class="d-flex align-items-center gap-3 mb-3">
					<div class="user-avatar"><?php echo wy_h(strtoupper(mb_substr($target['username'], 0, 1, 'UTF-8'))); ?></div>
					<div>
						<div class="h5 mb-1"><?php echo wy_h($target['username']); ?></div>
						<div class="text-muted small">UID <?php echo intval($target['uid']); ?></div>
						<div class="mt-1">
							<?php if(intval($target['status']) === 1): ?><span class="badge text-bg-success">正常</span><?php else: ?><span class="badge text-bg-danger">禁用</span><?php endif; ?>
							<?php if(intval($target['verified']) === 1): ?><span class="badge text-bg-light">已验证</span><?php else: ?><span class="badge text-bg-warning">待验证</span><?php endif; ?>
						</div>
					</div>
				</div>
				<div class="small">
					<div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">姓名</span><span><?php echo wy_h($target['realname']) ?: '—'; ?></span></div>
					<div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">邮箱</span><span class="text-break"><?php echo wy_h((string)$target['email']) ?: '—'; ?></span></div>
					<div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">最后登录</span><span><?php echo $target['last_login'] ? date('Y-m-d H:i', $target['last_login']) : '—'; ?></span></div>
					<div class="d-flex justify-content-between py-2"><span class="text-muted">注册时间</span><span><?php echo $target['create_date'] ? date('Y-m-d', $target['create_date']) : '—'; ?></span></div>
				</div>
				<div class="mt-3">
					<div class="section-label">可访问站点</div>
					<?php if($apps): foreach($apps as $app): ?><span class="badge badge-g"><?php echo wy_h($app); ?></span><?php endforeach; else: ?><span class="text-muted small">无</span><?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<div class="col-lg-8">
		<div class="card mb-4">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span><i class="fab fa-github card-title-icon"></i>GitHub 绑定</span>
				<?php if($oauth_row): ?><span class="badge text-bg-success">已绑定</span><?php else: ?><span class="badge text-bg-secondary">未绑定</span><?php endif; ?>
			</div>
			<div class="card-body">
				<?php if($oauth_row): ?>
					<div class="small text-muted mb-2">已绑定：<b class="text-dark">@<?php echo wy_h($oauth_row['provider_login']); ?></b>（绑定时间：<?php echo $oauth_row['bind_time'] ? date('Y-m-d H:i', $oauth_row['bind_time']) : '—'; ?>）</div>
					<form method="post" onsubmit="return confirm('确定解除该账号的 GitHub 绑定？');">
						<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
						<input type="hidden" name="admin_action" value="oauth_unbind_admin">
						<button class="btn btn-sm btn-outline-danger">解除 GitHub 绑定</button>
					</form>
				<?php else: ?>
					<div class="small text-muted mb-2">未绑定 GitHub。可为无法自助登录的账号生成一次性绑定链接（30 分钟有效），发给用户完成 GitHub 授权后即绑定到本账号。</div>
					<form method="post">
						<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
						<input type="hidden" name="admin_action" value="oauth_bind_link">
						<button class="btn btn-sm btn-brand text-white">生成 GitHub 绑定链接</button>
					</form>
				<?php endif; ?>
			</div>
		</div>

		<div class="card">
			<div class="card-header"><i class="fas fa-layer-group card-title-icon"></i>分配组（决定站点准入与两端角色映射）</div>
			<div class="card-body">
				<form method="post">
					<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
					<?php foreach($all_groups as $g): ?>
					<label class="group-choice" for="g<?php echo intval($g['id']); ?>">
						<input class="form-check-input" type="checkbox" name="groups[]" value="<?php echo intval($g['id']); ?>" id="g<?php echo intval($g['id']); ?>" <?php echo in_array(intval($g['id']), $member_ids, true) ? 'checked' : ''; ?>>
						<span>
							<span class="fw-semibold"><?php echo wy_h($g['name']); ?></span>
							<span class="field-hint d-block">站点：<?php echo $g['apps'] !== '' ? wy_h($g['apps']) : '无'; ?> · BBS gid：<?php echo intval($g['bbs_gid']); ?> · 禅道组：<?php echo intval($g['zentao_group']); ?></span>
						</span>
					</label>
					<?php endforeach; ?>
					<div class="d-flex justify-content-end mt-3"><button class="btn btn-sm btn-brand text-white">保存组分配</button></div>
				</form>
			</div>
		</div>
	</div>
</div>

<?php admin_footer(); ?>
