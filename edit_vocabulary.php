<?php

/**
 * Vocabulary editing page.
 *
 * This page lets authorized users update the metadata of an existing
 * vocabulary, edit its internal content or replace its source file.
 *
 * Tabular and RDF source files are supported. RDF documents are
 * converted into the internal VocLab CSV format before validation.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/validator.php';
require_once __DIR__ . '/app/vocabulary_parser.php';
require_once __DIR__ . '/app/vocabulary_utils.php';
require_once __DIR__ . '/app/vocabulary_table_editor.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/source_importer.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

require_login();

$user = current_user();

$vocabulary_id = (int) ($_GET['id'] ?? 0);

if ($vocabulary_id <= 0) {
	die(t('invalid_vocabulary_id'));
}

$vocabulary = get_vocabulary_basic_by_id($vocabulary_id);

if ($vocabulary === null) {
	die(t('vocabulary_not_found'));
}

// Determine vocabulary editing and management permissions.
$can_edit = user_can_edit_vocabulary($user, $vocabulary_id);
$can_manage = user_can_manage_vocabulary($user, $vocabulary_id);

// Only owners, administrators and collaborators can access the editor.
if (!$can_edit) {
	http_response_code(403);
	die(t('vocabulary_edit_no_permission'));
}


/**
 * Normalizes the comma-separated list of vocabulary languages.
 *
 * Empty values are removed and duplicate language codes are discarded.
 */
function edit_normalize_languages(string $languages): array
{
	$items = array_map('trim', explode(',', $languages));

	$items = array_filter($items, function ($language) {
		return $language !== '';
	});

	$items = array_map('strtolower', $items);
	$items = array_unique($items);

	return array_values($items);
}



$errors = [];
$warnings = [];

$form = [
	'title' => $vocabulary['title'] ?? '',
	'description' => $vocabulary['description'] ?? '',
	'base_uri' => $vocabulary['base_uri'] ?? '',
	'prefix' => $vocabulary['prefix'] ?? '',
	'available_languages' => $vocabulary['available_languages'] ?? '',
	'is_public' => (int) ($vocabulary['is_public'] ?? 0)
];

$grid_table = parse_source_content_to_table(
	$vocabulary['source_content'] ?? '',
	$vocabulary['source_format'] ?? 'csv'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf_token();

	// Only owners and administrators can modify vocabulary metadata.
	if ($can_manage) {

		$form['title'] = trim($_POST['title'] ?? '');
		$form['description'] = trim($_POST['description'] ?? '');
		$form['base_uri'] = trim($_POST['base_uri'] ?? '');
		$form['prefix'] = normalize_vocabulary_prefix(trim($_POST['prefix'] ?? ''));
		$form['available_languages'] = trim($_POST['available_languages'] ?? '');
		$form['is_public'] = isset($_POST['is_public']) ? 1 : 0;
	}

	$available_languages = edit_normalize_languages($form['available_languages']);

	if ($form['title'] === '') {
		$errors[] = t('title_required');
	}

	if ($form['base_uri'] === '') {
		$errors[] = t('base_uri_required');
	} elseif (!filter_var($form['base_uri'], FILTER_VALIDATE_URL)) {
		$errors[] = t('base_uri_invalid');
	}

	if ($form['prefix'] === '') {
		$errors[] = t('prefix_required');
	}

	if (count($available_languages) === 0) {
		$errors[] = t('languages_required');
	}

	$source_content = $vocabulary['source_content'];
	$source_format = $vocabulary['source_format'];
	$original_filename = $vocabulary['original_filename'];

	$replace_source_content = false;

	$source_result = null;

	$uploaded_file = $_FILES['source_file'] ?? null;

	// Only owners and administrators can replace the source file.
	if (
		!$can_manage &&
		$uploaded_file !== null &&
		($uploaded_file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
	) {
		http_response_code(403);
		die(t('vocabulary_edit_no_permission'));
	}

	// Process a replacement source file.
	if (
		$uploaded_file !== null &&
		isset($uploaded_file['error']) &&
		$uploaded_file['error'] !== UPLOAD_ERR_NO_FILE
	) {

		if (empty($errors)) {

			$source_result = source_import_file(
				$uploaded_file,
				[
					'title' => $form['title'],
					'description' => $form['description'],
					'base_uri' => $form['base_uri'],
					'prefix' => $form['prefix'],
					'available_languages' => implode(
						',',
						$available_languages
					)
				]
			);

			if (!$source_result['success']) {

				$errors = array_merge(
					$errors,
					$source_result['errors']
				);

			} else {

				$source_content =
					$source_result['source_content'];

				$source_format =
					$source_result['source_format'];

				$original_filename =
					$source_result['original_filename'];

				$replace_source_content = true;
			}
		}

	// Process changes made through the vocabulary grid editor.
	} else {

		$grid_headers_json = $_POST['grid_headers'] ?? '';
		$grid_data_json = $_POST['grid_data'] ?? '';

		if ($grid_headers_json !== '' && $grid_data_json !== '') {

			$grid_headers = json_decode(
				$grid_headers_json,
				true
			);

			$grid_rows = json_decode(
				$grid_data_json,
				true
			);

			if (!is_array($grid_headers) || !is_array($grid_rows)) {

				$errors[] = t('grid_data_invalid');

			} else {

				$source_content = build_source_content_from_table(
					$grid_headers,
					$grid_rows,
					$source_format
				);

				$replace_source_content = true;
			}
		}
	}

	$validation = [
		'is_valid' => false,
		'errors' => [],
		'warnings' => []
	];

	if (empty($errors)) {
		$validation = validate_vocabulary_content(
			$source_content,
			$source_format,
			$available_languages
		);

		$warnings = $validation['warnings'] ?? [];

		$data = [
			'title' => $form['title'],
			'description' => $form['description'],
			'base_uri' => $form['base_uri'],
			'prefix' => $form['prefix'],
			'available_languages' => implode(',', $available_languages),
			'validation_status' => $validation['is_valid'] ? 'valid' : 'pending',
			'is_public' => $form['is_public']
		];

		if ($replace_source_content) {
			$data['original_filename'] = $original_filename;
			$data['source_format'] = $source_format;
			$data['source_content'] = $source_content;
		}

		try {

			$import_report = null;

			// Generate or clear the report only when a new source
			// file has been successfully processed.
			if (
				$source_result !== null &&
				$source_result['success']
			) {

				$import_report = source_import_build_report(
					$source_result,
					$data['validation_status']
				);

				$data['import_report'] = $import_report;
			}

			// Save changes according to the user's permissions.
			if ($can_manage) {

				// Owners and administrators can update all vocabulary data.
				update_vocabulary(
					$vocabulary_id,
					$data,
					$replace_source_content
				);

			} else {

				// Collaborators can only update vocabulary content.
				if ($replace_source_content) {
					update_vocabulary_content(
						$vocabulary_id,
						$source_content,
						$data['validation_status']
					);
				}
			}


			// Display the report after a successful source replacement.
			if (
				$source_result !== null &&
				$source_result['success']
			) {

				source_import_store_report(
					$vocabulary_id,
					$import_report
				);
			}

			redirect('index.php');

		} catch (Throwable $exception) {

			$errors[] = t('error_updating_vocabulary')
				. ': '
				. $exception->getMessage();
		}
	}

	if ($replace_source_content) {
		$grid_table = parse_source_content_to_table(
			$source_content,
			$source_format
		);
	}
}

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language(), ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= e('edit_vocabulary') ?> - <?= e('app_name') ?></title>

	<?php render_vendor_styles(true); ?>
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
			<a href="index.php" class="btn btn-primary">
				<?= e('back_to_dashboard') ?>
			</a>

			<a
				href="view_vocabulary.php?id=<?= urlencode((string) $vocabulary_id) ?>"
				class="btn btn-secondary"
			>
				<?= e('back_to_vocabulary') ?>
			</a>
		</nav>

		<section class="mb-4">
			<h2><?= e('edit_vocabulary') ?></h2>

			<p class="text-muted mb-0">
				<?= htmlspecialchars($vocabulary['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>
			</p>
		</section>

		<?php if (!empty($errors)): ?>
			<div class="alert alert-danger">
				<ul class="mb-0">
					<?php foreach ($errors as $error): ?>
						<li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if (!empty($warnings)): ?>
			<div class="alert alert-warning">
				<strong><?= e('warnings') ?></strong>

				<ul class="mb-0 mt-2">
					<?php foreach ($warnings as $warning): ?>
						<li><?= htmlspecialchars($warning, ENT_QUOTES, 'UTF-8') ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<form
			method="post"
			action="edit_vocabulary.php?id=<?= urlencode((string) $vocabulary_id) ?>"
			enctype="multipart/form-data"
			id="vocabulary-edit-form"
		>
			<?= csrf_field() ?>

			<ul class="nav nav-tabs mb-4" id="edit-vocabulary-tabs" role="tablist">

				<?php if ($can_manage): ?>
					<li class="nav-item" role="presentation">
						<button
							class="nav-link active"
							id="metadata-tab"
							data-bs-toggle="tab"
							data-bs-target="#metadata-panel"
							type="button"
							role="tab"
							aria-controls="metadata-panel"
							aria-selected="true"
						>
							<?= e('metadata') ?>
						</button>
					</li>
				<?php endif; ?>

				<li class="nav-item" role="presentation">
					<button
						class="nav-link<?= !$can_manage ? ' active' : '' ?>"
						id="content-tab"
						data-bs-toggle="tab"
						data-bs-target="#content-panel"
						type="button"
						role="tab"
						aria-controls="content-panel"
						aria-selected="<?= $can_manage ? 'false' : 'true' ?>"
					>
						<?= e('content') ?>
					</button>
				</li>

			</ul>

			<div class="tab-content" id="edit-vocabulary-tabs-content">

				<?php if ($can_manage): ?>
				<div
					class="tab-pane fade show active"
					id="metadata-panel"
					role="tabpanel"
					aria-labelledby="metadata-tab"
					tabindex="0"
				>
					<div class="card shadow-sm mb-4">
						<div class="card-body">
							<div class="row g-3">
								<div class="col-12 col-lg-8">
									<label for="title" class="form-label">
										<?= e('title') ?>
									</label>

									<input
										type="text"
										id="title"
										name="title"
										class="form-control"
										value="<?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?>"
										required
									>
								</div>

								<div class="col-12 col-lg-4">
									<label for="prefix" class="form-label">
										<?= e('prefix') ?>
									</label>

									<input
										type="text"
										id="prefix"
										name="prefix"
										class="form-control"
										value="<?= htmlspecialchars($form['prefix'], ENT_QUOTES, 'UTF-8') ?>"
										required
									>
								</div>

								<div class="col-12">
									<label for="description" class="form-label">
										<?= e('description') ?>
									</label>

									<textarea
										id="description"
										name="description"
										class="form-control"
										rows="3"
									><?= htmlspecialchars($form['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
								</div>

								<div class="col-12">
									<label for="base_uri" class="form-label">
										<?= e('base_uri') ?>
									</label>

									<input
										type="url"
										id="base_uri"
										name="base_uri"
										class="form-control"
										value="<?= htmlspecialchars($form['base_uri'], ENT_QUOTES, 'UTF-8') ?>"
										required
									>
								</div>

								<div class="col-12 col-lg-6">
									<label for="available_languages" class="form-label">
										<?= e('available_languages') ?>
									</label>

									<input
										type="text"
										id="available_languages"
										name="available_languages"
										class="form-control"
										value="<?= htmlspecialchars($form['available_languages'], ENT_QUOTES, 'UTF-8') ?>"
										required
									>

									<div class="form-text">
										<?= e('available_languages_help') ?>
									</div>
								</div>

								<div class="col-12 col-lg-6">
									<label for="source_file" class="form-label">
										<?= e('replace_source_file') ?>
									</label>

									<input
										type="file"
										id="source_file"
										name="source_file"
										class="form-control"
										accept=".csv,.tsv,.txt,.tbl,.ttl,.nt,.rdf,.xml,.rdfxml"
									>

									<div class="form-text">
										<?= e('replace_source_file_help') ?>
									</div>
									<div id="source-file-format-message" class="form-text"></div>

									<?php if (!empty($vocabulary['original_filename'])): ?>
										<div class="form-text">
											<?= e('current_file') ?>:
											<?= htmlspecialchars($vocabulary['original_filename'], ENT_QUOTES, 'UTF-8') ?>
										</div>
									<?php endif; ?>
								</div>

								<div class="col-12">
									<div class="form-check">
										<input
											type="checkbox"
											id="is_public"
											name="is_public"
											class="form-check-input"
											value="1"
											<?php if ((int) $form['is_public'] === 1): ?>
												checked
											<?php endif; ?>
										>

										<label for="is_public" class="form-check-label">
											<?= e('make_vocabulary_public') ?>
										</label>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<?php endif; ?>

				<div
					class="tab-pane fade<?= !$can_manage ? ' show active' : '' ?>"
					id="content-panel"
					role="tabpanel"
					aria-labelledby="content-tab"
					tabindex="0"
				>
					<div class="card shadow-sm mb-4">
						<div class="card-body">
							<h3 class="h5">
								<?= e('grid_editor') ?>
							</h3>

							<p class="text-muted">
								<?= e('grid_editor_help') ?>
							</p>

							<div class="alert alert-light border">
								<?= e('grid_editor_save_notice') ?>
							</div>

							<div class="row g-2 align-items-end mb-3 vocabulary-grid-toolbar">
								<div class="col-12 col-lg-5">
									<label for="grid-global-search" class="form-label">
										<?= e('search') ?>
									</label>

									<input
										type="text"
										id="grid-global-search"
										class="form-control"
										placeholder="<?= e('grid_search_placeholder') ?>"
									>
								</div>

								<div class="col-12 col-lg-7">
									<div class="grid-editor-actions">
										<button
											type="button"
											id="grid-clear-search"
											class="btn btn-outline-secondary"
										>
											<?= e('clear_search') ?>
										</button>

										<button type="button" id="grid-add-row-first" class="btn btn-outline-primary">
											<?= e('add_row_first') ?>
										</button>

										<button type="button" id="grid-add-row-before" class="btn btn-outline-primary" disabled>
											<?= e('add_row_before') ?>
										</button>

										<button type="button" id="grid-add-row-after" class="btn btn-outline-primary" disabled>
											<?= e('add_row_after') ?>
										</button>

										<button type="button" id="grid-add-row-last" class="btn btn-outline-primary">
											<?= e('add_row_last') ?>
										</button>

										<button
											type="button"
											id="grid-delete-row"
											class="btn btn-outline-danger"
										>
											<?= e('delete_selected_row') ?>
										</button>
									</div>
								</div>
							</div>

							<div
								id="vocabulary-grid-pagination-top"
								class="voclab-grid-pagination voclab-grid-pagination-top mb-2"
								aria-label="<?= e('pagination_top') ?>"
							></div>

							<div id="vocabulary-grid"></div>

							<div
								id="vocabulary-grid-pagination-bottom"
								class="voclab-grid-pagination voclab-grid-pagination-bottom mt-2"
								aria-label="<?= e('pagination_bottom') ?>""
							></div>

							<input type="hidden" name="grid_headers" id="grid_headers">
							<input type="hidden" name="grid_data" id="grid_data">
						</div>
					</div>
				</div>
			</div>

			<div class="d-flex flex-wrap gap-2">
				<button type="submit" class="btn btn-primary">
					<?= e('save_changes') ?>
				</button>

				<a
					href="view_vocabulary.php?id=<?= urlencode((string) $vocabulary_id) ?>"
					class="btn btn-secondary"
				>
					<?= e('cancel') ?>
				</a>
			</div>
		</form>
	</div>

	<div class="modal fade" id="delete-grid-row-modal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h2 class="modal-title h5">
						<?= e('delete_selected_row') ?>
					</h2>

					<button
						type="button"
						class="btn-close"
						data-bs-dismiss="modal"
						aria-label="<?= e('close') ?>"
					></button>
				</div>

				<div class="modal-body">
					<p class="mb-0">
						<?= e('confirm_delete_selected_row') ?>
					</p>
				</div>

				<div class="modal-footer">
					<button
						type="button"
						class="btn btn-secondary"
						data-bs-dismiss="modal"
					>
						<?= e('cancel') ?>
					</button>

					<button
						type="button"
						class="btn btn-danger"
						id="confirm-delete-grid-row"
					>
						<?= e('delete') ?>
					</button>
				</div>
			</div>
		</div>
	</div>

	<script>
		window.VOCABULARY_GRID_HEADERS = <?= json_encode(
			$grid_table['headers'],
			JSON_UNESCAPED_UNICODE |
			JSON_UNESCAPED_SLASHES |
			JSON_HEX_TAG |
			JSON_HEX_APOS |
			JSON_HEX_QUOT |
			JSON_HEX_AMP |
			JSON_INVALID_UTF8_SUBSTITUTE
		) ?>;

		window.VOCABULARY_GRID_ROWS = <?= json_encode(
			$grid_table['rows'],
			JSON_UNESCAPED_UNICODE |
			JSON_UNESCAPED_SLASHES |
			JSON_HEX_TAG |
			JSON_HEX_APOS |
			JSON_HEX_QUOT |
			JSON_HEX_AMP |
			JSON_INVALID_UTF8_SUBSTITUTE
		) ?>;

		window.VOCABULARY_GRID_ALL_LABEL = <?= json_encode(
			t('all'),
			JSON_UNESCAPED_UNICODE |
			JSON_UNESCAPED_SLASHES |
			JSON_HEX_TAG |
			JSON_HEX_APOS |
			JSON_HEX_QUOT |
			JSON_HEX_AMP |
			JSON_INVALID_UTF8_SUBSTITUTE
		) ?>;
	</script>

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


	<?php render_vendor_scripts(true, false); ?>
	<script src="assets/js/vocabulary_grid_editor.js?v=<?= filemtime(__DIR__ . '/assets/js/vocabulary_grid_editor.js') ?>"></script>
</body>
</html>