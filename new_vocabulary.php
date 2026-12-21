<?php

/**
 * New vocabulary creation page.
 *
 * This page lets authenticated users create a new vocabulary by entering its
 * metadata and uploading a tabular source file (CSV, TSV or TXT) or an RDF
 * vocabulary (Turtle, N-Triples or RDF/XML).
 *
 * RDF documents are converted into the internal VocLab CSV format before
 * validation. The resulting vocabulary is stored and assigned to the
 * current user.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/validator.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/vocabulary_utils.php';
require_once __DIR__ . '/app/source_importer.php';
require_once __DIR__ . '/app/urls.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

require_login();

$user = current_user();

$error = '';

$form = [
	'alias' => '',
	'title' => '',
	'description' => '',
	'base_uri' => '',
	'prefix' => '',
	'available_languages' => 'es,en',
	'is_public' => 0
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

	verify_csrf_token();
	$form['alias'] = strtolower(trim($_POST['alias'] ?? ''));
	$form['title'] = trim($_POST['title'] ?? '');
	$form['description'] = trim($_POST['description'] ?? '');
	$form['base_uri'] = trim($_POST['base_uri'] ?? '');
	$form['prefix'] = trim($_POST['prefix'] ?? '');
	$form['available_languages'] = trim($_POST['available_languages'] ?? '');
	$form['is_public'] = isset($_POST['is_public']) ? 1 : 0;

	// Normalize vocabulary languages.
	$available_languages = array_map(
		'trim',
		explode(',', $form['available_languages'])
	);

	$available_languages = array_filter(
		$available_languages,
		function ($language) {
			return $language !== '';
		}
	);

	$available_languages = array_map(
		'strtolower',
		$available_languages
	);

	$available_languages = array_values(
		array_unique($available_languages)
	);

	// Validate vocabulary metadata.
	if ($form['alias'] === '') {

		$error = t('alias_required');

	} elseif (!is_valid_vocabulary_alias($form['alias'])) {

		$error = t('alias_invalid');

	} elseif (vocabulary_alias_exists($form['alias'])) {

		$error = t('alias_exists');

	} elseif ($form['title'] === '') {

		$error = t('title_required');

	} elseif ($form['base_uri'] === '') {

		$error = t('base_uri_required');

	} elseif (!filter_var(
		$form['base_uri'],
		FILTER_VALIDATE_URL
	)) {

		$error = t('base_uri_invalid');

	} elseif ($form['prefix'] === '') {

		$error = t('prefix_required');

	} elseif (!is_valid_vocabulary_prefix($form['prefix'])) {

		$error = t('prefix_invalid');

	} elseif (
		isset(voclab_standard_namespaces()[$form['prefix']]) &&
		voclab_standard_namespaces()[$form['prefix']] !== $form['base_uri']
	) {

		$error = t('namespaces_standard_reserved');

	} elseif (empty($available_languages)) {

		$error = t('languages_required');

	} else {

		// Prepare normalized vocabulary metadata.
		$metadata = [
			'title' => $form['title'],
			'description' => $form['description'],
			'base_uri' => $form['base_uri'],
			'prefix' => normalize_vocabulary_prefix(
				$form['prefix']
			),
			'available_languages' => implode(
				',',
				$available_languages
			)
		];

		// Import a source file or initialize a vocabulary with its concept scheme.
		$source_result = source_import_file(
			$_FILES['source_file'] ?? [],
			$metadata,
			allow_empty_vocabulary: true
		);

		if (!$source_result['success']) {

			$error = implode(
				' ',
				$source_result['errors']
			);

		} else {

			// Use the namespace definitions already resolved during RDF conversion.
			$imported_settings = $source_result['settings'] ?? [];

			// Validate the internal vocabulary representation.
			$validation = validate_vocabulary_content(
				$source_result['source_content'],
				$source_result['source_format'],
				$available_languages,
				[
					'settings' => $imported_settings,
					'prefix' => $form['prefix'],
					'base_uri' => $form['base_uri']
				]
			);

			$validation_status = $validation['is_valid']
				? 'valid'
				: 'pending';

			$data = array_merge(
				$metadata,
				[
					'alias' => $form['alias'],

					'original_filename' =>
						$source_result['original_filename'],

					'source_format' =>
						$source_result['source_format'],

					'source_content' =>
						$source_result['source_content'],

					'validation_status' =>
						$validation_status,

					'is_public' =>
						$form['is_public']
				]
			);

			$data['settings'] = $imported_settings;

			// Create the vocabulary.
			try {

				// Build the persistent RDF import report.
				$import_report = source_import_build_report(
					$source_result,
					$validation_status
				);

				$data['import_report'] = $import_report;

				$vocabulary_id = create_vocabulary(
					$data,
					(int) $user['id']
				);

				source_import_store_report(
					$vocabulary_id,
					$import_report
				);

				redirect(vocabulary_management_url('dashboard'));

			} catch (Throwable $exception) {

				error_log($exception->getMessage());

				if (is_duplicate_vocabulary_alias($exception)) {

					$error = t('alias_exists');

				} else {

					$error = t('error_creating_vocabulary');
				}
			}
		}
	}
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language()) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('new_vocabulary') ?> - <?= e('app_name') ?></title>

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

		<div class="row">
			<div class="col-12">
				<div class="card shadow-sm">
					<div class="card-header">
						<h2 class="h4 mb-0"><?= e('new_vocabulary') ?></h2>
					</div>

					<div class="card-body">
						<?php if ($error !== ''): ?>
							<div class="alert alert-danger">
								<?= htmlspecialchars($error) ?>
							</div>
						<?php endif; ?>

						<form
							method="post"
							action="<?= vocabulary_management_url_html('new') ?>"
							enctype="multipart/form-data"
						>
							<?= csrf_field() ?>

							<div class="mb-3">
								<label for="alias" class="form-label">
									<?= e('alias') ?>
								</label>

								<input
									type="text"
									id="alias"
									name="alias"
									class="form-control"
									value="<?= htmlspecialchars($form['alias'], ENT_QUOTES, 'UTF-8') ?>"
									maxlength="64"
									pattern="[A-Za-z0-9_\-]+"
									aria-describedby="alias-help"
									required
								>

								<div id="alias-help" class="form-text">
									<?= e('alias_help') ?>
								</div>
							</div>

							<div class="mb-3">
								<label for="title" class="form-label"><?= e('title') ?></label>

								<input
									type="text"
									id="title"
									name="title"
									class="form-control"
									value="<?= htmlspecialchars($form['title']) ?>"
									required
								>
							</div>

							<div class="mb-3">
								<label for="description" class="form-label"><?= e('description') ?></label>

								<textarea
									id="description"
									name="description"
									rows="4"
									class="form-control"
								><?= htmlspecialchars($form['description']) ?></textarea>
							</div>

							<div class="mb-3">
								<label for="base_uri" class="form-label"><?= e('base_uri') ?></label>

								<input
									type="url"
									id="base_uri"
									name="base_uri"
									class="form-control"
									value="<?= htmlspecialchars($form['base_uri']) ?>"
									required
								>
							</div>

							<div class="mb-3">
								<label for="prefix" class="form-label"><?= e('prefix') ?></label>

								<input
									type="text"
									id="prefix"
									name="prefix"
									class="form-control"
									value="<?= htmlspecialchars($form['prefix'], ENT_QUOTES, 'UTF-8') ?>"
									required
								>

								<div class="form-text">
									<?= e('prefix_help') ?>
								</div>
							</div>

							<div class="mb-3">
								<label for="available_languages" class="form-label"><?= e('available_languages') ?></label>

								<input
									type="text"
									id="available_languages"
									name="available_languages"
									class="form-control"
									value="<?= htmlspecialchars($form['available_languages']) ?>"
									required
								>

								<div class="form-text">
									<?= e('available_languages_help') ?>
								</div>
							</div>

							<div class="mb-3">
								<label for="source_file" class="form-label"><?= e('source_file') ?></label>

								<input
									type="file"
									id="source_file"
									name="source_file"
									class="form-control"
									accept=".csv,.tsv,.txt,.tbl,.ttl,.nt,.rdf,.xml,.rdfxml"
								>

								<div class="form-text">
									<?= e('new_source_file_help') ?>
								</div>

								<div id="source-file-format-message" class="form-text"></div>
							</div>

							<div class="form-check mb-4">
								<input
									type="checkbox"
									id="is_public"
									name="is_public"
									class="form-check-input"
									value="1"
									<?= (int) $form['is_public'] === 1 ? 'checked' : '' ?>
								>

								<label for="is_public" class="form-check-label">
									<?= e('make_vocabulary_public') ?>
								</label>
							</div>

							<div class="d-flex flex-wrap gap-2">
								<button type="submit" class="btn btn-primary">
									<?= e('save') ?>
								</button>

								<a
									href="<?= vocabulary_management_url_html('dashboard') ?>"
									class="btn btn-secondary"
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

	<script>
		document.addEventListener('DOMContentLoaded', function () {
			const fileInput = document.getElementById('source_file');
			const message = document.getElementById('source-file-format-message');

			if (!fileInput || !message) {
				return;
			}

			fileInput.addEventListener('change', function () {
				message.textContent = '';
				message.classList.remove('text-success', 'text-danger');

				if (!fileInput.files || fileInput.files.length === 0) {
					return;
				}

				const fileName = fileInput.files[0].name.toLowerCase();

				if (fileName.endsWith('.csv')) {
					message.textContent = 'CSV';
					message.classList.add('text-success');

				} else if (
					fileName.endsWith('.tsv') ||
					fileName.endsWith('.txt') ||
					fileName.endsWith('.tbl')
				) {
					message.textContent = 'TSV';
					message.classList.add('text-success');

				} else if (fileName.endsWith('.ttl')) {
					message.textContent = 'RDF (Turtle)';
					message.classList.add('text-success');

				} else if (fileName.endsWith('.nt')) {
					message.textContent = 'RDF (N-Triples)';
					message.classList.add('text-success');

				} else if (
					fileName.endsWith('.rdf') ||
					fileName.endsWith('.xml') ||
					fileName.endsWith('.rdfxml')
				) {
					message.textContent = 'RDF (RDF/XML)';
					message.classList.add('text-success');

				} else {
					message.textContent = <?= json_encode(t('new_source_file_invalid_format'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
					message.classList.add('text-danger');
				}
			});
		});
	</script>

	<?php render_vendor_scripts(false, false); ?>
</body>
</html>