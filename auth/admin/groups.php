<?php
// wenyinos 认证中心 · 后台：组管理
require __DIR__ . '/_layout.php';

// 站点选项从 apps 表动态读取（新增站点接入零改码；停用的应用自动隐藏）
$APPS = array();
foreach(wy_db()->query('SELECT app_id, name FROM apps WHERE status = 1 ORDER BY app_id ASC')->fetchAll() as $row)
{
	$APPS[$row['app_id']] = $row['name'] . '（' . $row['app_id'] . '）';
}

$notice = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	admin_csrf_check();
	$action = isset($_POST['action']) ? (string)$_POST['action'] : '';

	if($action === 'save')
	{
		$id = intval($_POST['id']);
		$g = wy_db()->prepare('SELECT * FROM groups WHERE id = ?');
		$g->execute(array($id));
		$group = $g->fetch();
		if(!$group)
		{
			$error = '组不存在';
		}
		else
		{
			$apps_arr = isset($_POST['apps']) && is_array($_POST['apps']) ? array_intersect(array_keys($APPS), $_POST['apps']) : array();
			$apps = implode(',', $apps_arr);
			$bbs_gid = intval($_POST['bbs_gid']);
			$zentao_group = intval($_POST['zentao_group']);
			$sort = intval($_POST['sort']);
			$remark = trim((string)$_POST['remark']);

			$stmt = wy_db()->prepare('UPDATE groups SET apps = ?, bbs_gid = ?, zentao_group = ?, sort = ?, remark = ? WHERE id = ?');
			$stmt->execute(array($apps, $bbs_gid, $zentao_group, $sort, $remark, $id));
			wy_audit('auth', $admin_user['uid'], 'admin_group_save');

			// 该组所有成员的站点准入全量重算
			$members = wy_db()->prepare('SELECT uid FROM user_group WHERE group_id = ?');
			$members->execute(array($id));
			foreach($members->fetchAll() as $row) wy_rebuild_user_apps($row['uid']);

			$notice = '组「' . $group['name'] . '」已保存，成员站点准入已重算';
		}
	}
	elseif($action === 'create')
	{
		$name = trim((string)$_POST['name']);
		if(!preg_match('/^[a-z0-9_\-]{2,30}$/', $name))
		{
			$error = '组名需为 2-30 位小写字母/数字/下划线';
		}
		else
		{
			$apps_arr = isset($_POST['apps']) && is_array($_POST['apps']) ? array_intersect(array_keys($APPS), $_POST['apps']) : array();
			$stmt = wy_db()->prepare('INSERT INTO groups (name, apps, bbs_gid, zentao_group, sort, remark) VALUES (?, ?, ?, ?, ?, ?)');
			$stmt->execute(array($name, implode(',', $apps_arr), intval($_POST['bbs_gid']), intval($_POST['zentao_group']), intval($_POST['sort']), trim((string)$_POST['remark'])));
			wy_audit('auth', $admin_user['uid'], 'admin_group_create');
			$notice = '组已创建';
		}
	}
	elseif($action === 'delete')
	{
		$id = intval(isset($_POST['id']) ? $_POST['id'] : 0);
		$gStmt = wy_db()->prepare('SELECT id, name FROM groups WHERE id = ? LIMIT 1');
		$gStmt->execute(array($id));
		$gRow = $gStmt->fetch();
		$member_count = wy_db()->prepare('SELECT COUNT(*) AS n FROM user_group WHERE group_id = ?');
		$member_count->execute(array($id));
		if(!$gRow)
		{
			$error = '组不存在';
		}
		elseif($gRow['name'] === wy_config('super_group') || $id === 4)
		{
			$error = '禁止删除系统内置组（超级管理 / 默认注册用户组）';
		}
		elseif(intval($member_count->fetch()['n']) > 0)
		{
			$error = '组内仍有成员，先移出成员再删除';
		}
		else
		{
			$stmt = wy_db()->prepare('DELETE FROM groups WHERE id = ?');
			$stmt->execute(array($id));
			// 防护：若被删组正是注册默认组，回落为「注册用户」(id 4)，防止新注册用户无组
			if(intval(wy_setting('register_group', '4')) === $id) wy_setting_set('register_group', '4');
			wy_audit('auth', $admin_user['uid'], 'admin_group_delete');
			$notice = '组已删除';
		}
	}
}

$groups = wy_db()->query('SELECT * FROM groups ORDER BY sort ASC, id ASC')->fetchAll();
$member_counts = array();
foreach(wy_db()->query('SELECT group_id, COUNT(*) AS n FROM user_group GROUP BY group_id')->fetchAll() as $row)
{
	$member_counts[intval($row['group_id'])] = intval($row['n']);
}

admin_header('组管理');
?>

<style>
.group-card { border: 1px solid #e8e2f5; border-radius: 12px; }
.group-card .card-header { background: #faf8ff; border-bottom: 1px solid #eee8fa; padding: 14px 18px; }
.group-title { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
.group-name { font-size: 16px; font-weight: 600; color: #2d2640; }
.group-meta { font-size: 12px; color: #8a81a3; }
.badge-g { background: #f0eafc; color: #6d4bb8; font-weight: 500; }
.badge-soft { background: #f5f3f9; color: #6f6784; font-weight: 500; }
.section-label { font-size: 12px; font-weight: 600; color: #6d4bb8; letter-spacing: .4px; margin-bottom: 8px; }
.app-grid { display: flex; flex-wrap: wrap; gap: 8px; }
.app-check { display: flex; align-items: center; gap: 7px; padding: 7px 12px; border: 1px solid #e3ddf0; border-radius: 8px; background: #fff; font-size: 13px; color: #5c5470; cursor: pointer; margin: 0; }
.app-check:hover { border-color: #b7a5dd; background: #faf8ff; }
.field-hint { font-size: 11px; color: #9a91b0; margin-top: 4px; }
.group-footer { border-top: 1px solid #f0ebfa; margin-top: 16px; padding-top: 12px; }
.new-group-card { border-style: dashed; }
[data-theme="dark"] .group-card .card-header { background: #201831; border-color: #30254a; }
[data-theme="dark"] .group-name { color: #f1ecf9; }
[data-theme="dark"] .badge-soft { background: #241b36; color: #c9c0dc; }
[data-theme="dark"] .app-check { background: #181226; border-color: #30254a; color: #c9c0dc; }
[data-theme="dark"] .app-check:hover { border-color: #a580f2; background: #201831; }
[data-theme="dark"] .group-footer { border-color: #30254a; }
[data-theme="dark"] .field-hint { color: #9d90b8; }
@media (max-width: 767px) { .group-card .card-header { padding: 12px 14px; } }
</style>

<?php if($notice): ?><div class="alert alert-success py-2"><?php echo wy_h($notice); ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger py-2"><?php echo wy_h($error); ?></div><?php endif; ?>

<div class="alert alert-light border small mb-4">
	站点勾选决定成员可访问哪些站点；BBS gid / 禅道组为下发到两端分站的角色映射；排序值越小优先级越高（「超级管理」应为 1）。
</div>

<div class="d-flex align-items-center justify-content-between mb-2">
	<h6 class="mb-0">现有组 <span class="text-muted small">（<?php echo count($groups); ?>）</span></h6>
	<span class="text-muted small">排序值越小优先级越高</span>
</div>

<?php foreach($groups as $g):
	$apps_arr = $g['apps'] === '' ? array() : explode(',', $g['apps']);
	$gid = intval($g['id']);
	$member_count = isset($member_counts[$gid]) ? $member_counts[$gid] : 0;
	$is_builtin = ($g['name'] === wy_config('super_group') || $gid === 4);
?>
<div class="card group-card mb-3">
	<div class="card-header d-flex flex-wrap align-items-center gap-2">
		<div class="group-title">
			<span class="group-name"><?php echo wy_h($g['name']); ?></span>
			<span class="badge badge-g">ID <?php echo $gid; ?></span>
			<span class="badge badge-soft">成员 <?php echo $member_count; ?> 人</span>
			<span class="badge badge-soft">排序 <?php echo intval($g['sort']); ?></span>
			<?php if($is_builtin): ?><span class="badge badge-soft">内置组</span><?php endif; ?>
		</div>
		<?php if($member_count === 0 && !$is_builtin): ?>
		<form method="post" class="ms-auto" onsubmit="return confirm('确认删除该组？');">
			<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
			<input type="hidden" name="action" value="delete">
			<input type="hidden" name="id" value="<?php echo $gid; ?>">
			<button class="btn btn-sm btn-outline-danger">删除</button>
		</form>
		<?php endif; ?>
	</div>
	<div class="card-body">
		<form method="post">
			<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
			<input type="hidden" name="action" value="save">
			<input type="hidden" name="id" value="<?php echo $gid; ?>">
			<div class="row g-4">
				<div class="col-lg-6">
					<div class="section-label">站点准入</div>
					<div class="app-grid">
						<?php foreach($APPS as $app_id => $app_name): ?>
						<label class="app-check" for="a<?php echo $gid . wy_h($app_id); ?>">
							<input class="form-check-input" type="checkbox" name="apps[]" value="<?php echo wy_h($app_id); ?>" id="a<?php echo $gid . wy_h($app_id); ?>" <?php echo in_array($app_id, $apps_arr, true) ? 'checked' : ''; ?>>
							<span><?php echo wy_h($app_name); ?></span>
						</label>
						<?php endforeach; ?>
					</div>
					<div class="field-hint">勾选后该组成员可访问对应站点，保存后自动重算成员准入。</div>
				</div>
				<div class="col-lg-6">
					<div class="section-label">分站角色映射</div>
					<div class="row g-2">
						<div class="col-4">
							<label class="form-label small mb-1">BBS gid</label>
							<input class="form-control form-control-sm" name="bbs_gid" value="<?php echo intval($g['bbs_gid']); ?>">
						</div>
						<div class="col-4">
							<label class="form-label small mb-1">禅道组</label>
							<input class="form-control form-control-sm" name="zentao_group" value="<?php echo intval($g['zentao_group']); ?>">
						</div>
						<div class="col-4">
							<label class="form-label small mb-1">排序</label>
							<input class="form-control form-control-sm" name="sort" value="<?php echo intval($g['sort']); ?>">
						</div>
					</div>
					<div class="mt-3">
						<label class="form-label small mb-1">备注</label>
						<input class="form-control form-control-sm" name="remark" value="<?php echo wy_h($g['remark']); ?>" placeholder="选填，用于说明该组用途">
					</div>
				</div>
			</div>
			<div class="group-footer d-flex align-items-center justify-content-between">
				<span class="group-meta">组 ID <?php echo $gid; ?> · 成员 <?php echo $member_count; ?> 人</span>
				<button class="btn btn-sm btn-brand text-white">保存修改</button>
			</div>
		</form>
	</div>
</div>
<?php endforeach; ?>

<div class="card group-card new-group-card mt-4">
	<div class="card-header">
		<div class="group-title">
			<span class="group-name">新建组</span>
			<span class="badge badge-soft">未保存</span>
		</div>
	</div>
	<div class="card-body">
		<form method="post">
			<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
			<input type="hidden" name="action" value="create">
			<div class="row g-4">
				<div class="col-lg-6">
					<label class="form-label small" for="new_name">组名（英文）</label>
					<input class="form-control form-control-sm" id="new_name" name="name" required placeholder="例如：ops">
					<div class="field-hint">2-30 位小写字母 / 数字 / 下划线。</div>
					<div class="section-label mt-3">站点准入</div>
					<div class="app-grid">
						<?php foreach($APPS as $app_id => $app_name): ?>
						<label class="app-check" for="new<?php echo wy_h($app_id); ?>">
							<input class="form-check-input" type="checkbox" name="apps[]" value="<?php echo wy_h($app_id); ?>" id="new<?php echo wy_h($app_id); ?>">
							<span><?php echo wy_h($app_name); ?></span>
						</label>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="col-lg-6">
					<div class="section-label">分站角色映射</div>
					<div class="row g-2">
						<div class="col-4">
							<label class="form-label small mb-1">BBS gid</label>
							<input class="form-control form-control-sm" name="bbs_gid" value="0">
						</div>
						<div class="col-4">
							<label class="form-label small mb-1">禅道组</label>
							<input class="form-control form-control-sm" name="zentao_group" value="0">
						</div>
						<div class="col-4">
							<label class="form-label small mb-1">排序</label>
							<input class="form-control form-control-sm" name="sort" value="50">
						</div>
					</div>
					<div class="mt-3">
						<label class="form-label small mb-1">备注</label>
						<input class="form-control form-control-sm" name="remark" placeholder="选填">
					</div>
				</div>
			</div>
			<div class="group-footer d-flex justify-content-end">
				<button class="btn btn-sm btn-brand text-white">创建组</button>
			</div>
		</form>
	</div>
</div>

<?php admin_footer(); ?>
