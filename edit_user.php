<?php

/**
 * User editing page.
 *
 * This page is restricted to administrators and provides the form for editing
 * an existing user account. It loads the selected user, validates submitted
 * profile data, optionally updates the password, and prevents the default
 * administrator account from losing its fixed username and administrator role.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/users.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/routing.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

require_admin();

// Resolve the user ID from the clean or legacy URL.
$user_id = resolve_user_id(
    $_GET['id'] ?? $_POST['id'] ?? null
);

if ($user_id <= 0) {

    http_response_code(400);
    die(t('user_invalid_id'));
}

$edited_user = get_user_by_id($user_id);

if ($edited_user === null) {

    http_response_code(404);
    die(t('user_not_found'));
}

$error = '';

$form = [
	'username' => $edited_user['username'],
	'full_name' => $edited_user['full_name'],
	'email' => $edited_user['email'],
	'role' => $edited_user['role'],
	'preferred_language' => $edited_user['preferred_language']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf_token();

    // Check that the submitted ID matches the resolved user ID.
    if (($_POST['id'] ?? null) !== (string) $user_id) {

        http_response_code(409);
        die(t('user_invalid_id'));
    }

    $form['username'] = trim($_POST['username'] ?? '');
	$form['full_name'] = trim($_POST['full_name'] ?? '');
	$form['email'] = trim($_POST['email'] ?? '');
	$form['role'] = strtolower(trim($_POST['role'] ?? ''));
	$form['preferred_language'] = strtolower(trim($_POST['preferred_language'] ?? ''));

	$password = $_POST['password'] ?? '';
	$password_confirm = $_POST['password_confirm'] ?? '';

	if ($edited_user['username'] === 'admin') {
		$form['username'] = 'admin';
		$form['role'] = 'admin';
	}

	$data = [
		'username' => $form['username'],
		'full_name' => $form['full_name'],
		'email' => $form['email'],
		'password_hash' => '',
		'role' => $form['role'],
		'preferred_language' => $form['preferred_language']
	];

	$errors = validate_user_data($data, $user_id, false);

	if ($password !== '' || $password_confirm !== '') {
		if ($password === '' || $password_confirm === '') {
			$errors[] = t('new_password_required');
		} elseif ($password !== $password_confirm) {
			$errors[] = t('passwords_do_not_match');
		} elseif (strlen($password) < 8) {
			$errors[] = t('password_min_length');
		} else {
			$data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
		}
	}

	if (count($errors) > 0) {
		$error = implode(' ', $errors);
	} else {
		update_user($user_id, $data);
		redirect(user_management_url('dashboard'));
	}
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language()) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('edit_user') ?> - <?= e('app_name') ?></title>

	<?php render_vendor_styles(false); ?>
</head>

<body>
	<div class="container-fluid py-3">
		<header class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
			<div>
				<?php render_app_logo(); ?>
			</div>

			<?php render_header_user_area(); ?>
		</header>

		<nav class="d-flex flex-wrap gap-2 mb-4">

			<a
				href="<?= vocabulary_management_url_html('dashboard') ?>"
				class="btn btn-primary"
			>
				<?= e('back_to_dashboard') ?>
			</a>

			<a
				href="<?= user_management_url_html('dashboard') ?>"
				class="btn btn-primary"
			>
				<?= e('back_to_user_management') ?>
			</a>

		</nav>

		<div class="row">
			<div class="col-12">
				<div class="card shadow-sm">
					<div class="card-header">
						<h2 class="h4 mb-0"><?= e('edit_user') ?></h2>
					</div>

					<div class="card-body">
						<?php if ($error !== ''): ?>
							<div class="alert alert-danger">
								<?= htmlspecialchars($error) ?>
							</div>
						<?php endif; ?>

						<form
							method="post"
							action="<?= user_management_url_html('edit', $user_id) ?>"
						>
							<?= csrf_field() ?>

							<input
								type="hidden"
								name="id"
								value="<?= $user_id ?>"
							>

							<div class="mb-3">
								<label for="username" class="form-label"><?= e('username') ?></label>

								<input
									type="text"
									id="username"
									name="username"
									class="form-control"
									value="<?= htmlspecialchars($form['username']) ?>"
									<?= $edited_user['username'] === 'admin' ? 'readonly' : '' ?>
									required
								>
							</div>

							<div class="mb-3">
								<label for="full_name" class="form-label"><?= e('full_name') ?></label>

								<input
									type="text"
									id="full_name"
									name="full_name"
									class="form-control"
									value="<?= htmlspecialchars($form['full_name']) ?>"
									required
								>
							</div>

							<div class="mb-3">
								<label for="email" class="form-label"><?= e('email') ?></label>

								<input
									type="email"
									id="email"
									name="email"
									class="form-control"
									value="<?= htmlspecialchars($form['email']) ?>"
									required
								>
							</div>

							<div class="mb-3">
								<label for="role" class="form-label"><?= e('role') ?></label>

								<select
									id="role"
									name="role"
									class="form-select"
									<?= $edited_user['username'] === 'admin' ? 'disabled' : '' ?>
								>
									<option value="user" <?= $form['role'] === 'user' ? 'selected' : '' ?>>
										<?= e('role_user') ?>
									</option>

									<option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>
										<?= e('role_admin') ?>
									</option>
								</select>

								<?php if ($edited_user['username'] === 'admin'): ?>
									<input type="hidden" name="role" value="admin">
								<?php endif; ?>
							</div>

							<div class="mb-4">
								<label for="preferred_language" class="form-label"><?= e('preferred_language') ?></label>

								<input
									type="text"
									id="preferred_language"
									name="preferred_language"
									class="form-control"
									value="<?= htmlspecialchars($form['preferred_language']) ?>"
									required
								>
							</div>

							<div class="card bg-light border-0 mb-4">
								<div class="card-body">
									<h3 class="h5"><?= e('change_password') ?></h3>

									<p class="text-muted">
										<?= e('leave_password_empty') ?>
									</p>

									<div class="mb-3">
										<label for="password" class="form-label"><?= e('new_password') ?></label>

										<div class="input-group">
											<input
												type="password"
												id="password"
												name="password"
												class="form-control password-toggle-input"
												autocomplete="new-password"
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

									<div class="mb-0">
										<label for="password_confirm" class="form-label"><?= e('confirm_new_password') ?></label>

										<div class="input-group">
											<input
												type="password"
												id="password_confirm"
												name="password_confirm"
												class="form-control password-toggle-input"
												autocomplete="new-password"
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
								</div>
							</div>

							<div class="d-flex flex-wrap gap-2">
								<button type="submit" class="btn btn-primary">
									<?= e('save_changes') ?>
								</button>

								<a
									href="<?= user_management_url_html('dashboard') ?>"
									class="btn btn-outline-secondary"
								>
									<?= e('cancel') ?>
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