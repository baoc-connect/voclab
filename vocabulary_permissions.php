<?php

/**
 * Vocabulary permissions management page.
 *
 * Allows administrators and vocabulary owners to assign
 * and remove collaborators.
 *
 * The vocabulary owner cannot be removed from the vocabulary.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/routing.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

require_login();

$user = current_user();

// Resolve the vocabulary ID from the clean or legacy URL.
$requested_alias = route_vocabulary_alias();

$vocabulary_id = resolve_vocabulary_id($_GET['id'] ?? null);

if ($vocabulary_id <= 0) {

    if ($requested_alias !== null) {

        http_response_code(404);
        die(t('vocabulary_not_found'));
    }

    http_response_code(400);
    die(t('invalid_vocabulary_id'));
}

$vocabulary = get_vocabulary_basic_by_id($vocabulary_id);

if ($vocabulary === null) {

    http_response_code(404);
    die(t('vocabulary_not_found'));
}

// Only administrators and owners can manage permissions.
if (!user_can_manage_vocabulary($user, $vocabulary_id)) {
	http_response_code(403);
	die(t('vocabulary_permissions_no_permission'));
}

$errors = [];
$success = false;

// Process collaborator assignment and removal requests.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf_token();

    // Prevent permission changes if the alias identifies another vocabulary.
    if (
        $requested_alias !== null
        && ($_POST['id'] ?? null) !== (string) $vocabulary_id
    ) {
        http_response_code(409);
        die(t('invalid_vocabulary_id'));
    }

    $action = $_POST['action'] ?? '';

	try {

		if ($action === 'assign') {

			// Assign the selected users as collaborators.
			$selected_users = $_POST['user_ids'] ?? [];

			if (!is_array($selected_users) || empty($selected_users)) {

				$errors[] = t('no_collaborators_selected');

			} else {

				foreach ($selected_users as $selected_user_id) {

					$user_id = filter_var(
						$selected_user_id,
						FILTER_VALIDATE_INT
					);

					if ($user_id !== false && $user_id > 0) {

						assign_vocabulary_collaborator(
							$vocabulary_id,
							$user_id
						);
					}
				}
			}

		} elseif ($action === 'remove') {

			// Remove an existing collaborator.
			$user_id = filter_var(
				$_POST['user_id'] ?? '',
				FILTER_VALIDATE_INT
			);

			if ($user_id !== false && $user_id > 0) {

				remove_vocabulary_collaborator(
					$vocabulary_id,
					$user_id
				);

			} else {

				$errors[] = t('invalid_user_id');
			}

		} else {

			$errors[] = t('invalid_permissions_action');
		}

		if (empty($errors)) {

			redirect(
				vocabulary_management_url(
					'permissions',
					$vocabulary_id,
					$vocabulary['alias'],
					['success' => 1]
				)
			);
		}

	} catch (Throwable $exception) {

		$errors[] = t('error_updating_permissions');
	}
}

// Retrieve the result of a successful permissions update.
$success = ($_GET['success'] ?? '') === '1';

// Retrieve the vocabulary owner.
$owner = null;

if (!empty($vocabulary['created_by'])) {

	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT
			id,
			username,
			full_name,
			email,
			role
		FROM voclab_users
		WHERE id = ?
	");

	$stmt->execute([
		$vocabulary['created_by']
	]);

	$owner = $stmt->fetch() ?: null;
}

// Retrieve current vocabulary collaborators.
$collaborators = get_vocabulary_collaborators(
	$vocabulary_id
);

// Retrieve users available for assignment.
$available_collaborators = get_available_vocabulary_collaborators(
	$vocabulary_id
);

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language(), ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('permissions') ?> - <?= e('app_name') ?></title>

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
				href="<?= vocabulary_browse_url_html(
					$vocabulary_id,
					$vocabulary['alias']
				) ?>"
				class="btn btn-secondary"
			>
				<?= e('back_to_vocabulary') ?>
			</a>

		</nav>

		<section class="mb-4">

			<h2><?= e('vocabulary_permissions') ?></h2>

			<p class="text-muted mb-2">
				<?= htmlspecialchars(
					$vocabulary['title'] ?? '',
					ENT_QUOTES,
					'UTF-8'
				) ?>
			</p>

			<p class="mb-0">
				<?= e('vocabulary_permissions_intro') ?>
			</p>

		</section>

		<?php if ($success): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">

				<?= e('permissions_updated_successfully') ?>

				<button
					type="button"
					class="btn-close"
					data-bs-dismiss="alert"
					aria-label="<?= e('close') ?>"
				></button>

			</div>
		<?php endif; ?>

		<?php if (!empty($errors)): ?>
			<div class="alert alert-danger" role="alert">

				<ul class="mb-0">
					<?php foreach ($errors as $error): ?>
						<li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
					<?php endforeach; ?>
				</ul>

			</div>
		<?php endif; ?>

		<section class="card shadow-sm mb-4">

			<div class="card-header">
				<h3 class="h5 mb-0">
					<?= e('vocabulary_owner') ?>
				</h3>
			</div>

			<div class="card-body">

				<?php if ($owner !== null): ?>

					<div class="d-flex flex-wrap align-items-center gap-2">

						<strong>
							<?= htmlspecialchars(
								$owner['full_name'] ?: $owner['username'],
								ENT_QUOTES,
								'UTF-8'
							) ?>
						</strong>

						<span class="text-muted">
							(<?= htmlspecialchars(
								$owner['username'],
								ENT_QUOTES,
								'UTF-8'
							) ?>)
						</span>

						<span class="badge bg-primary">
							<?= e('owner') ?>
						</span>

					</div>

					<p class="text-muted mt-2 mb-0">
						<?= e('vocabulary_owner_permissions_help') ?>
					</p>

				<?php else: ?>

					<div class="alert alert-warning mb-0">
						<?= e('vocabulary_without_owner') ?>
					</div>

				<?php endif; ?>

			</div>

		</section>		


		<section class="card shadow-sm mb-4">

			<div class="card-header">
				<h3 class="h5 mb-0">
					<?= e('current_collaborators') ?>
					<span class="badge bg-secondary">
						<?= count($collaborators) ?>
					</span>
				</h3>
			</div>

			<div class="card-body">

				<?php if (empty($collaborators)): ?>

					<p class="text-muted mb-0">
						<?= e('no_current_collaborators') ?>
					</p>

				<?php else: ?>

					<div class="table-responsive">

						<table class="table table-striped table-hover align-middle responsive-table mb-0">

							<thead>
								<tr>
									<th><?= e('username') ?></th>
									<th><?= e('full_name') ?></th>
									<th><?= e('email') ?></th>
									<th><?= e('actions') ?></th>
								</tr>
							</thead>

							<tbody>

								<?php foreach ($collaborators as $collaborator): ?>

									<tr>

										<td data-label="<?= e('username') ?>">
											<?= htmlspecialchars(
												$collaborator['username'],
												ENT_QUOTES,
												'UTF-8'
											) ?>
										</td>

										<td data-label="<?= e('full_name') ?>">
											<?= htmlspecialchars(
												$collaborator['full_name'] ?? '',
												ENT_QUOTES,
												'UTF-8'
											) ?>
										</td>

										<td data-label="<?= e('email') ?>">
											<?= htmlspecialchars(
												$collaborator['email'] ?? '',
												ENT_QUOTES,
												'UTF-8'
											) ?>
										</td>

										<td data-label="<?= e('actions') ?>">

											<form
												method="post"
												action="<?= vocabulary_management_url_html(
													'permissions',
													$vocabulary_id,
													$vocabulary['alias']
												) ?>"
												class="d-inline"
												data-confirm="<?= e('confirm_remove_collaborator') ?>"
												onsubmit="return confirm(this.dataset.confirm);"
											>

												<?= csrf_field() ?>

												<input
													type="hidden"
													name="id"
													value="<?= $vocabulary_id ?>"
												>

												<input
													type="hidden"
													name="action"
													value="remove"
												>

												<input
													type="hidden"
													name="user_id"
													value="<?= (int) $collaborator['id'] ?>"
												>

												<button
													type="submit"
													class="btn btn-sm btn-danger"
												>
													<?= e('remove_collaborator') ?>
												</button>

											</form>

										</td>

									</tr>

								<?php endforeach; ?>

							</tbody>

						</table>

					</div>

				<?php endif; ?>

			</div>

		</section>



		<section class="card shadow-sm mb-4">

			<div class="card-header">
				<h3 class="h5 mb-0">
					<?= e('add_collaborators') ?>
				</h3>
			</div>

			<div class="card-body">

				<?php if (empty($available_collaborators)): ?>

					<p class="text-muted mb-0">
						<?= e('no_available_collaborators') ?>
					</p>

				<?php else: ?>

					<p class="text-muted">
						<?= e('add_collaborators_help') ?>
					</p>

					<form
						method="post"
						action="<?= vocabulary_management_url_html(
							'permissions',
							$vocabulary_id,
							$vocabulary['alias']
						) ?>"
						id="assign-collaborators-form"
					>

						<?= csrf_field() ?>

						<input
							type="hidden"
							name="id"
							value="<?= $vocabulary_id ?>"
						>

						<input
							type="hidden"
							name="action"
							value="assign"
						>

						<div class="mb-3">

							<label
								for="collaborator-search"
								class="form-label"
							>
								<?= e('search_users') ?>
							</label>

							<input
								type="search"
								id="collaborator-search"
								class="form-control"
								placeholder="<?= e('search_users_placeholder') ?>"
								autocomplete="off"
							>

						</div>

						<div class="table-responsive">

							<table class="table table-striped table-hover align-middle responsive-table">

								<thead>
									<tr>
										<th><?= e('select') ?></th>
										<th><?= e('username') ?></th>
										<th><?= e('full_name') ?></th>
										<th><?= e('email') ?></th>
									</tr>
								</thead>

								<tbody id="available-collaborators-list">

									<?php foreach ($available_collaborators as $candidate): ?>

										<tr
											class="collaborator-row"
											data-search="<?= htmlspecialchars(
												implode(' ', [
													$candidate['username'] ?? '',
													$candidate['full_name'] ?? '',
													$candidate['email'] ?? ''
												]),
												ENT_QUOTES,
												'UTF-8'
											) ?>"
										>

											<td data-label="<?= e('select') ?>">

												<input
													type="checkbox"
													class="form-check-input collaborator-checkbox"
													name="user_ids[]"
													value="<?= (int) $candidate['id'] ?>"
													aria-label="<?= htmlspecialchars(
														$candidate['username'],
														ENT_QUOTES,
														'UTF-8'
													) ?>"
												>

											</td>

											<td data-label="<?= e('username') ?>">
												<?= htmlspecialchars(
													$candidate['username'],
													ENT_QUOTES,
													'UTF-8'
												) ?>
											</td>

											<td data-label="<?= e('full_name') ?>">
												<?= htmlspecialchars(
													$candidate['full_name'] ?? '',
													ENT_QUOTES,
													'UTF-8'
												) ?>
											</td>

											<td data-label="<?= e('email') ?>">
												<?= htmlspecialchars(
													$candidate['email'] ?? '',
													ENT_QUOTES,
													'UTF-8'
												) ?>
											</td>

										</tr>

									<?php endforeach; ?>

								</tbody>

							</table>

						</div>

						<div
							id="collaborator-search-no-results"
							class="alert alert-light border d-none"
						>
							<?= e('no_results') ?>
						</div>

						<div class="d-flex flex-wrap align-items-center gap-3">

							<button
								type="submit"
								id="assign-collaborators-button"
								class="btn btn-primary"
							>
								<?= e('assign_selected_collaborators') ?>
							</button>

							<span class="text-muted">
								<?= e('selected_users') ?>:
								<strong id="selected-collaborators-count">0</strong>
							</span>

						</div>

					</form>

				<?php endif; ?>

			</div>

		</section>		


	</div>

	<?php render_vendor_scripts(false, false); ?>

	<script src="<?= app_url_html(
		'assets/js/vocabulary_permissions.js',
		[
			'v' => filemtime(
				__DIR__ . '/assets/js/vocabulary_permissions.js'
			)
		]
	) ?>"></script>

</body>
</html>		