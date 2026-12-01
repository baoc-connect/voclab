<?php

/**
 * Main application dashboard and public catalogue page.
 *
 * This page is the entry point for VocLab. It redirects to the administrator
 * setup page when the default admin password is still pending, loads the
 * vocabularies available to the current user, and renders either the private
 * dashboard or the public vocabulary catalogue depending on authentication
 * status and user role.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/import_report.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

$user = current_user();

// Retrieve the RDF import result from the session.
$rdf_import_result = null;

if ($user !== null) {
	$rdf_import_result = $_SESSION['rdf_import_result'] ?? null;
}

// Remove the temporary import result after retrieving it.
unset($_SESSION['rdf_import_result']);


if ($user === null) {
	$vocabularies = [];
	$public_vocabularies = get_public_vocabularies_for_user();
} else {
	$vocabularies = get_user_vocabularies($user);
	$public_vocabularies = get_public_vocabularies_for_user($user);
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language(), ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('app_name') ?></title>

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

		<?php if ($user === null): ?>
			<section class="mb-4">
				<div class="alert alert-light border">
					<strong><?= e('public_catalogue') ?></strong>
					<br>
					<?= e('public_catalogue_intro') ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ($user !== null): ?>
			<nav class="d-flex flex-wrap gap-2 mb-4">
				<a href="new_vocabulary.php" class="btn btn-primary">
					<?= e('new_vocabulary') ?>
				</a>

				<?php if ($user['role'] === 'admin'): ?>
					<a href="manage_users.php" class="btn btn-secondary">
						<?= e('manage_users') ?>
					</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>


		<?php if ($rdf_import_result !== null): ?>

			<?php

				$has_warnings = !empty(
					$rdf_import_result['warnings']
				);

				$alert_class = $has_warnings
					? 'alert-warning'
					: 'alert-success';

				$alert_title = $has_warnings
					? 'rdf_import_success_with_warnings'
					: 'rdf_import_success';

			?>

			<section class="mb-4">

				<div
					class="alert <?= $alert_class ?> alert-dismissible fade show"
					role="alert"
				>

					<h2 class="h5 alert-heading">
						<?= e($alert_title) ?>
					</h2>

					<?php render_import_report($rdf_import_result); ?>

					<?php if (
						!empty($rdf_import_result['vocabulary_id']) &&
						user_can_edit_vocabulary(
							$user,
							(int) $rdf_import_result['vocabulary_id']
						)
					): ?>

						<div class="mt-3">

							<a
								href="view_vocabulary.php?id=<?= urlencode(
									(string) $rdf_import_result['vocabulary_id']
								) ?>"
								class="btn btn-sm btn-outline-dark"
							>
								<?= e('view') ?>
							</a>

						</div>

					<?php endif; ?>

					<button
						type="button"
						class="btn-close"
						data-bs-dismiss="alert"
						aria-label="<?= e('close') ?>"
					></button>

				</div>

			</section>

		<?php endif; ?>		


		<?php if ($user !== null): ?>
			<section class="mb-5">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<h2 class="mb-0">
						<?php if ($user['role'] === 'admin'): ?>
							<?= e('all_vocabularies') ?>
						<?php else: ?>
							<?= e('my_vocabularies') ?>
						<?php endif; ?>
					</h2>
				</div>

				<?php if (empty($vocabularies)): ?>
					<div class="alert alert-info">
						<?= e('no_vocabularies') ?>
					</div>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-striped table-hover align-middle responsive-table">
							<thead>
								<tr>
									<th><?= e('title') ?></th>
									<th><?= e('description') ?></th>
									<th><?= e('owner') ?></th>
									<th><?= e('languages') ?></th>
									<th><?= e('status') ?></th>
									<th><?= e('visibility') ?></th>
									<th><?= e('updated_at') ?></th>
									<th><?= e('actions') ?></th>
								</tr>
							</thead>

							<tbody>
								<?php foreach ($vocabularies as $vocabulary): ?>
									<tr>
										<td data-label="<?= e('title') ?>">
											<strong><?= htmlspecialchars($vocabulary['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
											<br>
											<small class="text-muted">
												<?= htmlspecialchars($vocabulary['prefix'] ?? '', ENT_QUOTES, 'UTF-8') ?>
											</small>
										</td>

										<td data-label="<?= e('description') ?>">
											<?= htmlspecialchars($vocabulary['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td data-label="<?= e('owner') ?>">
											<?php if (!empty($vocabulary['owner_id'])): ?>

												<?= htmlspecialchars(
													$vocabulary['owner_full_name'] ?: $vocabulary['owner_username'],
													ENT_QUOTES,
													'UTF-8'
												) ?>

												<?php if (!empty($vocabulary['owner_full_name'])): ?>
													<br>
													<small class="text-muted">
														<?= htmlspecialchars(
															$vocabulary['owner_username'] ?? '',
															ENT_QUOTES,
															'UTF-8'
														) ?>
													</small>
												<?php endif; ?>

											<?php else: ?>

												<em><?= e('no_associated_user') ?></em>

											<?php endif; ?>
										</td>

										<td data-label="<?= e('languages') ?>">
											<?= htmlspecialchars($vocabulary['available_languages'] ?? '', ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td data-label="<?= e('status') ?>">
											<?php
												$status = $vocabulary['validation_status'] ?? 'pending';
												$badge_class = $status === 'valid'
													? 'bg-success'
													: 'bg-warning text-dark';
											?>
											<span class="badge <?= $badge_class ?>">
												<?= htmlspecialchars(get_translated_vocabulary_status_label($status), ENT_QUOTES, 'UTF-8') ?>
											</span>
										</td>

										<td data-label="<?= e('visibility') ?>">
											<?php if ((int) ($vocabulary['is_public'] ?? 0) === 1): ?>
												<span class="badge bg-primary"><?= e('public') ?></span>
											<?php else: ?>
												<span class="badge bg-secondary"><?= e('private') ?></span>
											<?php endif; ?>
										</td>

										<td data-label="<?= e('updated_at') ?>">
											<?= htmlspecialchars($vocabulary['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td data-label="<?= e('actions') ?>">
											<div class="d-flex flex-wrap gap-1">
												<?php if (($vocabulary['validation_status'] ?? '') === 'valid'): ?>
													<a
														href="view_vocabulary.php?id=<?= urlencode((string) $vocabulary['id']) ?>"
														class="btn btn-sm btn-primary"
													>
														<?= e('view') ?>
													</a>
												<?php else: ?>
													<a
														href="view_vocabulary.php?id=<?= urlencode((string) $vocabulary['id']) ?>"
														class="btn btn-sm btn-warning"
													>
														<?= e('review') ?>
													</a>
												<?php endif; ?>

												<?php if (user_can_edit_vocabulary($user, (int) $vocabulary['id'])): ?>
													<a
														href="edit_vocabulary.php?id=<?= urlencode((string) $vocabulary['id']) ?>"
														class="btn btn-sm btn-primary"
													>
														<?= e('edit') ?>
													</a>
												<?php endif; ?>

												<?php if (user_can_manage_vocabulary($user, (int) $vocabulary['id'])): ?>

													<a
														href="vocabulary_permissions.php?id=<?= urlencode((string) $vocabulary['id']) ?>"
														class="btn btn-sm btn-primary"
													>
														<?= e('permissions') ?>
													</a>

													<form
														method="post"
														action="delete_vocabulary.php"
														class="d-inline"
														onsubmit="return confirm('<?= e('confirm_delete_vocabulary') ?>');"
													>
														<?= csrf_field() ?>

														<input
															type="hidden"
															name="id"
															value="<?= htmlspecialchars((string) $vocabulary['id'], ENT_QUOTES, 'UTF-8') ?>"
														>

														<button type="submit" class="btn btn-sm btn-danger">
															<?= e('delete') ?>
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
			</section>
		<?php endif; ?>

		<?php if ($user === null || $user['role'] !== 'admin'): ?>
			<section class="mb-5">
				<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
					<h2 class="mb-0">
						<?= e('public_vocabularies') ?>
					</h2>
				</div>

				<?php if (count($public_vocabularies) === 0): ?>
					<div class="alert alert-info">
						<?= e('no_public_vocabularies') ?>
					</div>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-striped table-hover align-middle responsive-table">
							<thead>
								<tr>
									<th><?= e('id') ?></th>
									<th><?= e('title') ?></th>
									<th><?= e('owner') ?></th>
									<th><?= e('languages') ?></th>
									<th><?= e('format') ?></th>
									<th><?= e('date') ?></th>
									<th><?= e('actions') ?></th>
								</tr>
							</thead>

							<tbody>
								<?php foreach ($public_vocabularies as $vocabulary): ?>
									<tr>
										<td data-label="<?= e('id') ?>">
											<?= htmlspecialchars((string) $vocabulary['id'], ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td data-label="<?= e('title') ?>">
											<strong><?= htmlspecialchars($vocabulary['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
										</td>

										<td data-label="<?= e('owner') ?>">
											<?php if (!empty($vocabulary['owner_full_name'])): ?>
												<?= htmlspecialchars($vocabulary['owner_full_name'], ENT_QUOTES, 'UTF-8') ?>
												<br>
												<small class="text-muted">
													<?= htmlspecialchars($vocabulary['owner_username'] ?? '', ENT_QUOTES, 'UTF-8') ?>
												</small>
											<?php else: ?>
												<em><?= e('no_associated_user') ?></em>
											<?php endif; ?>
										</td>

										<td data-label="<?= e('languages') ?>">
											<?= htmlspecialchars($vocabulary['available_languages'] ?? '', ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td data-label="<?= e('format') ?>">
											<span class="badge text-bg-light">
												<?= htmlspecialchars($vocabulary['source_format'] ?? '', ENT_QUOTES, 'UTF-8') ?>
											</span>
										</td>

										<td data-label="<?= e('date') ?>">
											<?= htmlspecialchars($vocabulary['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td data-label="<?= e('actions') ?>">
											<a
												href="view_vocabulary.php?id=<?= urlencode((string) $vocabulary['id']) ?>"
												class="btn btn-primary btn-sm"
											>
												<?= e('view') ?>
											</a>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	</div>

	<?php if ($user !== null): ?>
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
							<?= e('delete_vocabulary_intro') ?>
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
							<?= e('delete_permanently') ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<?php render_vendor_scripts(false, false); ?>

	<?php if ($user !== null): ?>
		<script src="assets/js/confirm_delete.js"></script>
	<?php endif; ?>
</body>
</html>