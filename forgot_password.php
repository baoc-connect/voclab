<?php

/**
 * Password recovery request page.
 *
 * Allows users to request a password reset link by email.
 *
 * For security reasons, the confirmation message does not reveal
 * whether the specified email address belongs to an existing account.
 */

require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/password_reset.php';

start_session_if_needed();

$error = '';
$success = false;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf_token();

	$email = trim((string) ($_POST['email'] ?? ''));

	if ($email === '') {
		$error = t('email_required');
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = t('email_invalid');
	} else {
		request_password_reset(
			$email,
			t('password_reset_email_subject'),
			t('password_reset_email_body')
		);

		$success = true;
	}
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language(), ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('forgot_password') ?> - <?= e('app_name') ?></title>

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
						<h2 class="h4 mb-0"><?= e('forgot_password') ?></h2>
					</div>

					<div class="card-body">

						<p class="text-muted">
							<?= e('password_reset_request_intro') ?>
						</p>

						<?php if ($error !== ''): ?>
							<div class="alert alert-danger">
								<?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
							</div>
						<?php endif; ?>

						<?php if ($success): ?>

							<div class="alert alert-success">
								<?= e('password_reset_request_success') ?>
							</div>

						<?php else: ?>

							<form
								method="post"
								action="<?= authentication_url_html('forgot_password') ?>"
							>
								<?= csrf_field() ?>

								<div class="mb-4">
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

								<div class="d-grid">
									<button type="submit" class="btn btn-primary">
										<?= e('send_password_reset_link') ?>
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
</body>
</html>