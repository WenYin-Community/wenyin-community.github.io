<?php
// wenyinos 认证中心 · 后台：应用密钥管理
require __DIR__ . '/_layout.php';

$notice = '';
$error = '';
$rotated_app = '';
$rotated_secret = '';
if($_SERVER['REQUEST_METHOD'] === 'POST')
{
	admin_csrf_check();
	$act = isset($_POST['action']) ? (string)$_POST['action'] : '';
	if($act === 'rotate')
	{
		$app_id = isset($_POST['app_id']) ? trim((string)$_POST['app_id']) : '';
		$new_secret = wy_rand_hex(64);
		$stmt = wy_db()->prepare('UPDATE apps SET secret = ? WHERE app_id = ?');
		$stmt->execute(array($new_secret, $app_id));
		if($stmt->rowCount() > 0)
		{
			$rotated_app = $app_id;
			$rotated_secret = $new_secret;
			wy_audit('auth', $admin_user['uid'], 'admin_app_rotate');
			$notice = '应用 ' . $app_id . ' 密钥已轮换（下方仅本次展示一次），务必同步更新分站配置';
		}
	}
}

$apps = wy_db()->query('SELECT * FROM apps ORDER BY app_id ASC')->fetchAll();

admin_header('应用密钥', '管理各分站调用统一认证 API 的 HMAC 签名密钥');
?>

<?php if($notice): ?><div class="alert alert-warning py-2"><?php echo wy_h($notice); ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger py-2"><?php echo wy_h($error); ?></div><?php endif; ?>

<div class="alert alert-light border small mb-4">
	密钥用于分站调用 API 的 HMAC 签名。列表默认脱敏显示，仅在轮换后的本次响应中展示新密钥；轮换后请同步更新对应分站配置。
</div>

<div class="d-flex align-items-center justify-content-between mb-2">
	<h6 class="mb-0">应用列表 <span class="text-muted small">（<?php echo count($apps); ?>）</span></h6>
</div>

<div class="row g-4">
<?php foreach($apps as $app):
	$sec = (string)$app['secret'];
	$displaySec = ($rotated_app === $app['app_id'] && $rotated_secret !== '')
		? $rotated_secret
		: (strlen($sec) > 10 ? substr($sec, 0, 6) . str_repeat('•', 16) . substr($sec, -4) : '••••••');
?>
	<div class="col-lg-6">
		<div class="card h-100">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span><i class="fas fa-plug card-title-icon"></i><?php echo wy_h($app['name']); ?> <span class="text-muted small">（<?php echo wy_h($app['app_id']); ?>）</span></span>
				<span class="badge <?php echo intval($app['status']) === 1 ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo intval($app['status']) === 1 ? '启用' : '停用'; ?></span>
			</div>
			<div class="card-body">
				<label class="form-label small">HMAC Secret</label>
				<div class="input-group input-group-sm mb-3">
					<span class="input-group-text">secret</span>
					<input type="text" class="form-control font-monospace" value="<?php echo wy_h($displaySec); ?>" readonly>
				</div>
				<div class="d-flex align-items-center justify-content-between gap-2">
					<span class="field-hint">轮换后仅本次展示新密钥</span>
					<form method="post" onsubmit="return confirm('确认轮换密钥？分站需同步更新配置。');">
						<input type="hidden" name="csrf" value="<?php echo wy_h(admin_csrf()); ?>">
						<input type="hidden" name="action" value="rotate">
						<input type="hidden" name="app_id" value="<?php echo wy_h($app['app_id']); ?>">
						<button class="btn btn-sm btn-outline-danger">轮换密钥</button>
					</form>
				</div>
			</div>
		</div>
	</div>
<?php endforeach; ?>
</div>

<?php admin_footer(); ?>
