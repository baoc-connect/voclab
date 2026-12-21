<?php

/**
 * Initial administrator setup page.
 *
 * This page is displayed only when the default administrator account exists
 * but still has no password.
 *
 * The administrator username is predefined and cannot be changed during
 * initial setup. The user must provide a full name, an email address and
 * a password.
 *
 * The profile information and secure password hash are stored in the
 * database before redirecting to the main dashboard.
 */

require_once __DIR__ . '/app/layout.php';

start_session_if_needed();

$admin = get_admin_user();

if (!$admin) {
	die(t('admin_user_not_found'));
}

if ($admin['password_hash'] !== '') {
	redirect(app_url());
}

$error = '';
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf_token();

	$full_name = trim((string) ($_POST['full_name'] ?? ''));
	$email = trim((string) ($_POST['email'] ?? ''));
	$password = $_POST['password'] ?? '';
	$password_confirm = $_POST['password_confirm'] ?? '';

	if ($full_name === '') {
		$error = t('full_name_required');
	} elseif ($email === '') {
		$error = t('email_required');
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = t('email_invalid');
	} elseif ($password === '' || $password_confirm === '') {
		$error = t('password_required');
	} elseif ($password !== $password_confirm) {
		$error = t('passwords_do_not_match');
	} elseif (strlen($password) < 8) {
		$error = t('password_min_length');
	} else {
		$password_hash = password_hash($password, PASSWORD_DEFAULT);

		$pdo = get_pdo();

		$stmt = $pdo->prepare("
			UPDATE voclab_users
			SET full_name = ?, email = ?, password_hash = ?
			WHERE id = ?
			AND password_hash = ''
		");

		$stmt->execute([
			$full_name,
			$email,
			$password_hash,
			$admin['id']
		]);

		if ($stmt->rowCount() === 1) {
			redirect(app_url());
		}

		$error = t('admin_setup_failed');
	}
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language()) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('initial_admin_setup') ?> - <?= e('app_name') ?></title>

	<?php render_vendor_styles(false); ?>
</head>

<body>
	<div class="container py-5">
		<div class="row justify-content-center">
			<div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
				<div class="text-center mb-4">
					<?php render_app_logo(); ?>
				</div>

				<div class="mb-3">
					<?php render_language_selector(); ?>
				</div>

				<div class="card shadow-sm">
					<div class="card-header">
						<h2 class="h4 mb-0"><?= e('initial_admin_setup') ?></h2>
					</div>

					<div class="card-body">
						<p class="text-muted">
							<?= e('define_initial_admin_credentials') ?>
						</p>

						<?php if ($error !== ''): ?>
							<div class="alert alert-danger">
								<?= htmlspecialchars($error) ?>
							</div>
						<?php endif; ?>

						<form
							method="post"
							action="<?= authentication_url_html('setup_admin') ?>"
						>
							<?= csrf_field() ?>

							<div class="mb-3">
								<label for="username" class="form-label">
									<?= e('username') ?>
								</label>

								<input
									type="text"
									id="username"
									class="form-control"
									value="<?= htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8') ?>"
									autocomplete="username"
									readonly
								>
							</div>

							<div class="mb-3">
								<label for="full_name" class="form-label">
									<?= e('full_name') ?>
								</label>

								<input
									type="text"
									id="full_name"
									name="full_name"
									class="form-control"
									value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>"
									autocomplete="name"
									maxlength="255"
									required
								>
							</div>

							<div class="mb-3">
								<label for="email" class="form-label">
									<?= e('email') ?>
								</label>

								<input
									type="email"
									id="email"
									name="email"
									class="form-control"
									value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
									autocomplete="email"
									maxlength="254"
									required
								>
							</div>							
							
							<div class="mb-3">
								<label for="password" class="form-label"><?= e('password') ?></label>

								<div class="input-group">
									<input
										type="password"
										id="password"
										name="password"
										class="form-control password-toggle-input"
										autocomplete="new-password"
										required
									>

									<button
										type="button"
										class="btn btn-light border password-toggle-button"
										aria-label="<?= e('show_password') ?>"
										data-show-label="<?= e('show_password') ?>"
										data-hide-label="<?= e('hide_password') ?>"
									>
										<i class="bi bi-eye"></i>
									</button>
								</div>
							</div>

							<div class="mb-4">
								<label for="password_confirm" class="form-label"><?= e('confirm_password') ?></label>

								<div class="input-group">
									<input
										type="password"
										id="password_confirm"
										name="password_confirm"
										class="form-control password-toggle-input"
										autocomplete="new-password"
										required
									>

									<button
										type="button"
										class="btn btn-light border password-toggle-button"
										aria-label="<?= e('show_password') ?>"
										data-show-label="<?= e('show_password') ?>"
										data-hide-label="<?= e('hide_password') ?>"
									>
										<i class="bi bi-eye"></i>
									</button>
								</div>
							</div>

							<div class="d-grid">
								<button type="submit" class="btn btn-primary">
									<?= e('save_admin_credentials') ?>
								</button>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
	</div>

	<?php render_vendor_scripts(false, false); ?>
	<script src="<?= app_url_html('assets/js/password_toggle.js') ?>"></script>
</body>
</html>