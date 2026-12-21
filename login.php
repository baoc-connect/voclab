<?php

/**
 * User login page.
 *
 * This page handles authentication for VocLab users. It redirects to the
 * initial administrator setup when needed, prevents already authenticated
 * users from accessing the login form, validates submitted credentials and
 * starts the authenticated session after a successful login.
 */

require_once __DIR__ . '/app/layout.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

if (current_user() !== null) {
	redirect(consume_login_return_url());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf_token();
	$login = trim($_POST['login'] ?? '');
	$password = $_POST['password'] ?? '';

	if ($login === '' || $password === '') {
		$error = t('login_required_fields');
	} else {
		$user = get_user_by_login($login);

		if (!$user || $user['password_hash'] === '') {
			$error = t('wrong_login');
		} elseif (!password_verify($password, $user['password_hash'])) {
			$error = t('wrong_login');
		} else {
			login_user($user);
			redirect(consume_login_return_url());
		}
	}
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language()) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('login') ?> - <?= e('app_name') ?></title>

	<?php render_vendor_styles(false); ?>
</head>

<body>
	<div class="container py-5">
		<div class="row justify-content-center">
			<div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
				<div class="text-center mb-4">
					<?php render_app_logo(); ?>
				</div>

				<div class="card shadow-sm">
					<div class="card-header">
						<h2 class="h4 mb-0"><?= e('login_title') ?></h2>
					</div>

					<div class="card-body">
						<?php if ($error !== ''): ?>
							<div class="alert alert-danger">
								<?= htmlspecialchars($error) ?>
							</div>
						<?php endif; ?>

						<form
							method="post"
							action="<?= authentication_url_html('login') ?>"
						>
							<?= csrf_field() ?>
							<div class="mb-3">
								<label for="login" class="form-label"><?= e('login_identifier') ?></label>
								<input
									type="text"
									id="login"
									name="login"
									class="form-control"
									autocomplete="username"
									required
								>
							</div>

							<div class="mb-4">
								<label for="password" class="form-label"><?= e('password') ?></label>

								<div class="input-group">
									<input
										type="password"
										id="password"
										name="password"
										class="form-control password-toggle-input"
										autocomplete="current-password"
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
									<?= e('enter') ?>
								</button>
							</div>

							<div class="text-center mt-3">
								<a
									href="<?= authentication_url_html('forgot_password') ?>"
									class="text-decoration-none"
								>
									<?= e('forgot_password') ?>
								</a>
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