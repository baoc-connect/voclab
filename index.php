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
require_once __DIR__ . '/app/vocabulary_listing.php';
require_once __DIR__ . '/app/routing.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

// The vocabulary management dashboard requires authentication.
if (request_route_path() === 'admin/voc') {
    require_login();
}
$user = current_user();

// Retrieve the RDF import result from the session.
$rdf_import_result = null;

if ($user !== null) {
	$rdf_import_result = $_SESSION['rdf_import_result'] ?? null;
}

// Remove the temporary import result after retrieving it.
unset($_SESSION['rdf_import_result']);


$public_vocabularies = [];
$private_vocabularies = [];
$user_vocabularies = [];

if ($user === null) {

	// Anonymous public catalogue.
	$public_vocabularies = get_public_vocabularies_for_user();

} elseif ($user['role'] === 'admin') {

	// Administrators receive all vocabularies.
	$vocabularies = get_user_vocabularies($user);

	foreach ($vocabularies as $vocabulary) {

		if ((int) $vocabulary['is_public'] === 1) {

			$public_vocabularies[] = $vocabulary;

		} else {

			$private_vocabularies[] = $vocabulary;
		}
	}

} else {

	// Owned and shared vocabularies.
	$user_vocabularies = get_user_vocabularies($user);

	// Public vocabularies outside the user's dashboard.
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

				<a
					href="<?= vocabulary_management_url_html('new') ?>"
					class="btn btn-primary"
				>
					<?= e('new_vocabulary') ?>
				</a>

				<?php if ($user['role'] === 'admin'): ?>

					<a
						href="<?= user_management_url_html('dashboard') ?>"
						class="btn btn-secondary"
					>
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
								href="<?= vocabulary_browse_url_html(
									(int) $rdf_import_result['vocabulary_id'],
									get_vocabulary_alias_by_id(
										(int) $rdf_import_result['vocabulary_id']
									)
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

		<?php

		if ($user === null) {

			// Anonymous visitor.
			render_vocabulary_listing(
				$public_vocabularies,
				'public_vocabularies',
				'public',
				null,
				'no_public_vocabularies'
			);

		} elseif ($user['role'] === 'admin') {

			// Administrator: public vocabularies.
			render_vocabulary_listing(
				$public_vocabularies,
				'public_vocabularies',
				'admin',
				$user,
				'no_public_vocabularies'
			);

			// Administrator: private vocabularies.
			render_vocabulary_listing(
				$private_vocabularies,
				'private_vocabularies',
				'admin',
				$user,
				'no_private_vocabularies'
			);

		} else {

			// Regular user: other public vocabularies.
			render_vocabulary_listing(
				$public_vocabularies,
				'public_vocabularies',
				'public',
				null,
				'no_public_vocabularies'
			);

			// Regular user: owned and shared vocabularies.
			render_vocabulary_listing(
				$user_vocabularies,
				'my_vocabularies',
				'user',
				$user,
				'no_vocabularies'
			);

		}

		?>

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

	<script src="<?= app_url_html(
		'assets/js/vocabulary_listing.js',
		['v' => filemtime(__DIR__ . '/assets/js/vocabulary_listing.js')]
	) ?>"></script>

	<?php if ($user !== null): ?>

		<script src="<?= app_url_html(
			'assets/js/confirm_delete.js'
		) ?>"></script>

	<?php endif; ?>
</body>
</html>