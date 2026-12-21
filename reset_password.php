<?php

/**
 * Password reset page.
 *
 * Allows users to set a new password using a valid recovery token.
 *
 * The token must exist in the database and must not have expired.
 * Once the password has been updated, the token is invalidated.
 */

require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/password_reset.php';

start_session_if_needed();

// Prevent recovery tokens from being exposed through referrer headers
// or stored in browser and intermediary caches.
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$error = '';
$success = false;

$token = (string) (
	$_SERVER['REQUEST_METHOD'] === 'POST'
		? ($_POST['token'] ?? '')
		: ($_GET['token'] ?? '')
);

$token_valid = validate_password_reset_token($token);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf_token();

	if (!$token_valid) {
		$error = t('password_reset_invalid_token');
	} else {
		$password = $_POST['password'] ?? '';
		$password_confirm = $_POST['password_confirm'] ?? '';

		if ($password === '' || $password_confirm === '') {
			$error = t('password_required');
		} elseif ($password !== $password_confirm) {
			$error = t('passwords_do_not_match');
		} elseif (strlen($password) < 8) {
			$error = t('password_min_length');
		} elseif (complete_password_reset($token, $password)) {
			$success = true;
		} else {
			$error = t('password_reset_invalid_token');
		}
	}
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language(), ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('reset_password') ?> - <?= e('app_name') ?></title>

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
						<h2 class="h4 mb-0">
							<?= e('reset_password') ?>
						</h2>
					</div>

					<div class="card-body">

						<?php if ($success): ?>

							<div class="alert alert-success">
								<?= e('password_reset_success') ?>
							</div>

						<?php elseif (!$token_valid): ?>

							<div class="alert alert-danger">
								<?= e('password_reset_invalid_token') ?>
							</div>

						<?php else: ?>

							<p class="text-muted">
								<?= e('password_reset_new_password_intro') ?>
							</p>

							<?php if ($error !== ''): ?>
								<div class="alert alert-danger">
									<?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
								</div>
							<?php endif; ?>

							<form
								method="post"
								action="<?= authentication_url_html('reset_password') ?>"
							>
								<?= csrf_field() ?>

								<input
									type="hidden"
									name="token"
									value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
								>

								<div class="mb-3">
									<label for="password" class="form-label">
										<?= e('password') ?>
									</label>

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
									<label for="password_confirm" class="form-label">
										<?= e('confirm_password') ?>
									</label>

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
										<?= e('save_password') ?>
									</button>
								</div>
							</form>

						<?php endif; ?>

						<div class="mt-3 text-center">
							<a href="<?= authentication_url_html('login') ?>">
								<?= e('back_to_login') ?>
							</a>
						</div>

					</div>
				</div>
			</div>
		</div>
	</div>

	<?php render_vendor_scripts(false, false); ?>
	<script src="<?= app_url_html('assets/js/password_toggle.js') ?>"></script>
</body>
</html>