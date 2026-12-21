<?php

/**
 * User management page.
 *
 * This page is restricted to administrators and provides the interface for
 * listing existing users and creating multiple users in batch mode. Submitted
 * user records are parsed, validated, checked for duplicates and inserted only
 * when the complete batch is valid.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/users.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/urls.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

require_admin();

$errors = [];
$messages = [];

$batch_text = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf_token();
	$batch_text = trim($_POST['batch_users'] ?? '');

	if ($batch_text === '') {
		$errors[] = t('batch_empty');
	} else {
		$parsed_users = parse_batch_users($batch_text);

		if (count($parsed_users) === 0) {
			$errors[] = t('batch_no_valid_users');
		}

		$users_to_create = [];
		$batch_usernames = [];
		$batch_emails = [];

		foreach ($parsed_users as $parsed_user) {
			$line_number = $parsed_user['line_number'];
			$fields = $parsed_user['fields'];

			if (count($fields) !== 6) {
				$errors[] = 'Línea ' . $line_number . ': ' . t('batch_exactly_six_fields');
				continue;
			}

			$username = trim($fields[0]);
			$full_name = trim($fields[1]);
			$email = trim($fields[2]);
			$password = trim($fields[3]);
			$role = strtolower(trim($fields[4]));
			$preferred_language = strtolower(trim($fields[5]));

			$data = [
				'username' => $username,
				'full_name' => $full_name,
				'email' => $email,
				'password_hash' => '',
				'role' => $role,
				'preferred_language' => $preferred_language
			];

			if ($username !== '') {
				if (isset($batch_usernames[$username])) {
					$errors[] = 'Línea ' . $line_number . ': ' . t('batch_username_duplicated') . ' "' . $username . '".';
				}

				$batch_usernames[$username] = true;
			}

			if ($email !== '') {
				if (isset($batch_emails[$email])) {
					$errors[] = 'Línea ' . $line_number . ': ' . t('batch_email_duplicated') . ' "' . $email . '".';
				}

				$batch_emails[$email] = true;
			}

			if ($password === '') {
				$errors[] = 'Línea ' . $line_number . ': ' . t('plain_password_required');
			} elseif (strlen($password) < 8) {
				$errors[] = 'Línea ' . $line_number . ': ' . t('password_min_length');
			} else {
				$data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
			}

			$user_errors = validate_user_data($data);

			foreach ($user_errors as $user_error) {
				$errors[] = 'Línea ' . $line_number . ': ' . $user_error;
			}

			$users_to_create[] = $data;
		}

		if (count($errors) === 0) {
			foreach ($users_to_create as $user_data) {
				create_user($user_data);
			}

			$messages[] = t('users_created_successfully') . ': ' . count($users_to_create) . '.';
			$batch_text = '';
		}
	}
}

$admin_users = get_users_by_role('admin');
$normal_users = get_users_by_role('user');

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language()) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('user_management') ?> - <?= e('app_name') ?></title>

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
		</nav>

		<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
			<h2 class="mb-0"><?= e('user_management') ?></h2>
		</div>

		<?php foreach ($messages as $message): ?>
			<div class="alert alert-success">
				<?= htmlspecialchars($message) ?>
			</div>
		<?php endforeach; ?>

		<?php foreach ($errors as $error): ?>
			<div class="alert alert-danger">
				<?= htmlspecialchars($error) ?>
			</div>
		<?php endforeach; ?>

		<div class="card shadow-sm mb-4">
			<div class="card-header">
				<h3 class="h5 mb-0"><?= e('create_users_batch') ?></h3>
			</div>

			<div class="card-body">
				<p>
					<?= e('batch_users_help') ?>
				</p>

				<div class="mb-3">
					<pre class="bg-light border rounded p-3 mb-0">username,full_name,email,password,role,preferred_language</pre>
				</div>

				<p>
					<?= e('example') ?>:
				</p>

				<div class="mb-3">
					<pre class="bg-light border rounded p-3 mb-0">jperez,Juan Pérez,jperez@example.org,ClaveTemporal123,user,es
mlopez,María López,mlopez@example.org,OtraClaveTemporal456,user,es
admin2,Administrador Secundario,admin2@example.org,ClaveAdmin123,admin,en</pre>
				</div>

				<form
					method="post"
					action="<?= user_management_url_html('new') ?>"
				>
					<?= csrf_field() ?>
					<div class="mb-3">
						<label for="batch_users" class="form-label visually-hidden">
							<?= e('create_users_batch') ?>
						</label>

						<textarea
							id="batch_users"
							name="batch_users"
							rows="10"
							class="form-control"
						><?= htmlspecialchars($batch_text) ?></textarea>
					</div>

					<button type="submit" class="btn btn-primary">
						<?= e('create') ?>
					</button>
				</form>
			</div>
		</div>

		<div class="card shadow-sm mb-4">
			<div class="card-header">
				<h3 class="h5 mb-0"><?= e('administrators') ?></h3>
			</div>

			<div class="card-body">
				<?php if (count($admin_users) === 0): ?>
					<p class="mb-0"><?= e('no_administrators') ?></p>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-striped table-hover align-middle mb-0 responsive-table">
							<thead>
								<tr>
									<th><?= e('id') ?></th>
									<th><?= e('username') ?></th>
									<th><?= e('full_name') ?></th>
									<th><?= e('email') ?></th>
									<th><?= e('preferred_language') ?></th>
									<th><?= e('actions') ?></th>
								</tr>
							</thead>

							<tbody>
								<?php foreach ($admin_users as $admin_user): ?>
									<tr>
										<td data-label="<?= e('id') ?>">
											<?= htmlspecialchars($admin_user['id']) ?>
										</td>

										<td data-label="<?= e('username') ?>">
											<?= htmlspecialchars($admin_user['username']) ?>
										</td>

										<td data-label="<?= e('full_name') ?>">
											<?= htmlspecialchars($admin_user['full_name']) ?>
										</td>

										<td data-label="<?= e('email') ?>">
											<?= htmlspecialchars($admin_user['email']) ?>
										</td>

										<td data-label="<?= e('preferred_language') ?>">
											<?= htmlspecialchars($admin_user['preferred_language']) ?>
										</td>

										<td data-label="<?= e('actions') ?>">
											<div class="d-flex flex-wrap gap-2">
												<a
													href="<?= user_management_url_html(
														'edit',
														(int) $admin_user['id']
													) ?>"
													class="btn btn-primary btn-sm"
												>
													<?= e('edit') ?>
												</a>

												<?php if ($admin_user['username'] !== 'admin'): ?>
													<form
														method="post"
														action="<?= user_management_url_html(
															'delete',
															(int) $admin_user['id']
														) ?>"
														class="inline-delete-form"
													>
														<?= csrf_field() ?>
														<input type="hidden" name="id" value="<?= htmlspecialchars((string) $admin_user['id']) ?>">

														<button
															type="button"
															class="btn btn-danger btn-sm delete-button"
															data-title="<?= htmlspecialchars($admin_user['full_name'] . ' (' . $admin_user['username'] . ')') ?>"
														>
															<?= e('remove') ?>
														</button>
													</form>
												<?php endif; ?>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<div class="card shadow-sm mb-4">
			<div class="card-header">
				<h3 class="h5 mb-0"><?= e('normal_users') ?></h3>
			</div>

			<div class="card-body">
				<?php if (count($normal_users) === 0): ?>
					<p class="mb-0"><?= e('no_normal_users') ?></p>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-striped table-hover align-middle mb-0 responsive-table">
							<thead>
								<tr>
									<th><?= e('id') ?></th>
									<th><?= e('username') ?></th>
									<th><?= e('full_name') ?></th>
									<th><?= e('email') ?></th>
									<th><?= e('preferred_language') ?></th>
									<th><?= e('actions') ?></th>
								</tr>
							</thead>

							<tbody>
								<?php foreach ($normal_users as $normal_user): ?>
									<tr>
										<td data-label="<?= e('id') ?>">
											<?= htmlspecialchars($normal_user['id']) ?>
										</td>

										<td data-label="<?= e('username') ?>">
											<?= htmlspecialchars($normal_user['username']) ?>
										</td>

										<td data-label="<?= e('full_name') ?>">
											<?= htmlspecialchars($normal_user['full_name']) ?>
										</td>

										<td data-label="<?= e('email') ?>">
											<?= htmlspecialchars($normal_user['email']) ?>
										</td>

										<td data-label="<?= e('preferred_language') ?>">
											<?= htmlspecialchars($normal_user['preferred_language']) ?>
										</td>

										<td data-label="<?= e('actions') ?>">
											<div class="d-flex flex-wrap gap-2">
												<a
													href="<?= user_management_url_html(
														'edit',
														(int) $normal_user['id']
													) ?>"
													class="btn btn-primary btn-sm"
												>
													<?= e('edit') ?>
												</a>

												<form
													method="post"
													action="<?= user_management_url_html(
														'delete',
														(int) $normal_user['id']
													) ?>"
													class="inline-delete-form"
												>
													<?= csrf_field() ?>
													<input type="hidden" name="id" value="<?= htmlspecialchars((string) $normal_user['id']) ?>">

													<button
														type="button"
														class="btn btn-danger btn-sm delete-button"
														data-title="<?= htmlspecialchars($normal_user['full_name'] . ' (' . $normal_user['username'] . ')') ?>"
													>
														<?= e('remove') ?>
													</button>
												</form>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="modal fade" id="delete-modal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
			<div class="modal-content">
				<div class="modal-header">
					<h2 class="modal-title fs-5"><?= e('confirm_deletion') ?></h2>

					<button
						type="button"
						class="btn-close"
						data-bs-dismiss="modal"
						aria-label="<?= e('cancel') ?>"
					></button>
				</div>

				<div class="modal-body">
					<p>
						<?= e('delete_user_intro') ?>
					</p>

					<p>
						<strong id="delete-modal-title"></strong>
					</p>

					<p class="text-danger mb-0">
						<?= e('delete_irreversible') ?>
					</p>
				</div>

				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
						<?= e('cancel') ?>
					</button>

					<button type="button" id="delete-modal-confirm" class="btn btn-danger">
						<?= e('delete_user_permanently') ?>
					</button>
				</div>
			</div>
		</div>
	</div>

	<?php render_vendor_scripts(false, false); ?>
	<script src="<?= app_url_html('assets/js/confirm_delete.js') ?>"></script>
</body>
</html>