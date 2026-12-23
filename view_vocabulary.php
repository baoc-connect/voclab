<?php

/**
 * Vocabulary detail and visualization page.
 *
 * This page displays a vocabulary to authorized users or public visitors when
 * the vocabulary is public and valid. It prepares the parsed vocabulary model,
 * selects the preferred display language, and renders the vocabulary metadata,
 * table view, graph visualization, statistics and RDF export options.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/validator.php';
require_once __DIR__ . '/app/vocabulary_parser.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/import_report.php';
require_once __DIR__ . '/app/routing.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

$user = current_user();

// Resolve the vocabulary from its alias or legacy numeric ID.
$requested_alias = route_vocabulary_alias();

$vocabulary_id = resolve_vocabulary_id(
	$_GET['id'] ?? null
);

if ($vocabulary_id <= 0) {

	if ($requested_alias !== null) {

		http_response_code(404);
		die(t('vocabulary_not_found'));
	}

	http_response_code(400);
	die(t('invalid_vocabulary_id'));
}

$vocabulary = get_vocabulary_for_view($vocabulary_id);

if ($vocabulary === null) {

	http_response_code(404);
	die(t('vocabulary_not_found'));
}

// Determine vocabulary editing and viewing permissions.
$can_edit = $user !== null &&
	user_can_edit_vocabulary($user, $vocabulary_id);

$can_view = user_can_view_vocabulary(
	$user,
	$vocabulary_id
);

if (!$can_view) {
	http_response_code(403);
	die(t('vocabulary_view_no_permission'));
}

// Retrieve the persistent RDF import report for authorized editors.
$import_report = null;

if ($can_edit) {

	$import_report = import_report_decode(
		$vocabulary['import_report'] ?? null
	);
}


/**
 * Normalizes the comma-separated list of available vocabulary languages.
 *
 * Empty values are removed, language codes are converted to lowercase and
 * duplicate codes are discarded.
 */
function view_normalize_languages(string $languages): array
{
	$items = array_map('trim', explode(',', $languages));

	$items = array_filter($items, function ($language) {
		return $language !== '';
	});

	$items = array_map('strtolower', $items);
	$items = array_unique($items);

	return array_values($items);
}

$available_languages = view_normalize_languages($vocabulary['available_languages']);

if (count($available_languages) === 0) {
	$available_languages = ['es'];
}

$preferred_language = current_interface_language();

if (!in_array($preferred_language, $available_languages, true)) {
	if ($user !== null) {
		$preferred_language = $user['preferred_language'] ?? $available_languages[0];
	} else {
		$preferred_language = $available_languages[0];
	}
}

if (!in_array($preferred_language, $available_languages, true)) {
	$preferred_language = $available_languages[0];
}

if ($vocabulary['validation_status'] === 'pending') {
	$validation = validate_vocabulary_content(
		$vocabulary['source_content'],
		$vocabulary['source_format'],
		$available_languages,
		[
			'settings' => voclab_decode_settings(
				$vocabulary['settings'] ?? null
			),
			'prefix' => $vocabulary['prefix'],
			'base_uri' => $vocabulary['base_uri']
		]
	);
} else {
	$validation = [
		'is_valid' => true,
		'errors' => [],
		'warnings' => []
	];
}

// Resolve the requested resource from the clean or legacy URL.
$initial_resource_code = null;

if ($requested_alias !== null) {

    $initial_resource_code = route_resource_code();

} elseif (array_key_exists('code', $_GET)) {

    if (!is_string($_GET['code']) || $_GET['code'] === '') {
        http_response_code(400);
        die(t('resource_not_found'));
    }

    $initial_resource_code = $_GET['code'];
}


// Parse the vocabulary content.
$model = null;

if ($vocabulary['validation_status'] === 'valid') {

	require_once __DIR__ . '/app/other_properties.php';

	$model_namespaces = voclab_other_properties_namespaces(
		voclab_decode_settings($vocabulary['settings'] ?? null),
		$vocabulary['prefix'],
		$vocabulary['base_uri']
	);

	$model = parse_vocabulary_content(
		$vocabulary['source_content'],
		$vocabulary['source_format'],
		$vocabulary['base_uri'],
		$model_namespaces
	);

    require_once __DIR__ . '/app/vocabulary_viewer_model.php';

    $model = voclab_viewer_prepare_scheme(
        $model,
        $vocabulary
    );

    $model['available_languages'] = $available_languages;
    $model['display_language'] = $preferred_language;
    $model['title'] = $vocabulary['title'];
	$model['description'] = (string) ($vocabulary['description'] ?? '');
	$model['namespaces'] = $model_namespaces;
}


// Check that the requested resource exists.
if (
    $initial_resource_code !== null
    && (
        $model === null
        || !array_key_exists(
            $initial_resource_code,
            $model['resources']
        )
    )
) {
    http_response_code(404);
    die(t('resource_not_found'));
}


// Provide routing information to the vocabulary viewer.
if ($model !== null) {

    $model['routing'] = [
        'initial_code' => $initial_resource_code,
        'clean_urls' => true,
        'vocabulary_url' => vocabulary_url($vocabulary['alias']),
        'legacy_url' => app_url(
            'view_vocabulary.php',
            ['id' => $vocabulary_id]
        )
    ];
}

// Expose UI permissions without replacing server-side authorization.
if ($model !== null) {
    $model['permissions'] = [
        'can_edit' => $can_edit
    ];
}

// Keep CSV column names while providing translated field labels.
$resource_editor_field_labels = [
    'resource_type' => t('type'),
    'code' => t('resource_editor_field_code'),
    'prefLabel' => t('preferred_labels'),
    'altLabel' => t('alternative_labels'),
    'hiddenLabel' => t('hidden_labels'),
    'notation' => t('notation'),
    'definition' => t('definition'),
    'scopeNote' => t('scope_note'),
    'broader' => t('broader_concepts'),
    'narrower' => t('narrower_concepts'),
    'related' => t('related_concepts'),
    'memberOf' => t('groups_belonging'),
    'exactMatch' => t('exact_match'),
    'closeMatch' => t('close_match'),
    'broadMatch' => t('broad_match'),
    'narrowMatch' => t('narrow_match'),
    'relatedMatch' => t('related_match'),
    'otherProperties' => t('other_properties')
];

$viewer_i18n = [
	'resource_editor_edit' => t('resource_editor_edit'),	
	'az' => t('az'),
	'hierarchy' => t('hierarchy'),
	'groups' => t('groups'),
	'graph' => t('graph'),
	'open_graph' => t('open_graph'),
	'graph_modal_title' => t('graph_modal_title'),
	'graph_modal_help' => t('graph_modal_help'),
	'graph_broader_narrower' => t('graph_broader_narrower'),
	'graph_related' => t('graph_related'),
	'graph_help' => t('graph_help'),

	'language' => t('language'),
	'search' => t('search'),
	'clear' => t('clear'),
	'no_results' => t('no_results'),
	'no_data' => t('no_data'),

	'preferred_labels' => t('preferred_labels'),
	'alternative_labels' => t('alternative_labels'),
	'hidden_labels' => t('hidden_labels'),
	'notation' => t('notation'),
	'definition' => t('definition'),
	'scope_note' => t('scope_note'),

	'broader_concepts' => t('broader_concepts'),
	'narrower_concepts' => t('narrower_concepts'),
	'related_concepts' => t('related_concepts'),

	'groups_belonging' => t('groups_belonging'),
	'group_members' => t('group_members'),
	'subgroups' => t('subgroups'),
	'group_concept_members' => t('group_concept_members'),
	'no_root_collections' => t('no_root_collections'),

	'skos_mappings' => t('skos_mappings'),
	'other_properties' => t('other_properties'),
	'rdf_property' => t('rdf_property'),
	'rdf_value' => t('rdf_value'),	
	'rdf_blank_node' => t('rdf_blank_node'),
	'rdf_blank_node_reference' => t('rdf_blank_node_reference'),	
	'exact_match' => t('exact_match'),
	'close_match' => t('close_match'),
	'broad_match' => t('broad_match'),
	'narrow_match' => t('narrow_match'),
	'related_match' => t('related_match'),

	'type' => t('type'),
	'uri' => t('uri'),

    'viewer_scheme' => t('viewer_scheme'),
    'viewer_top_concepts' => t('viewer_top_concepts'),
	
	'search_placeholder' => t('search_placeholder'),
	'clear_search' => t('clear_search'),
	'all' => t('all'),
	'all_languages' => t('all_languages'),

	'concepts' => t('concepts'),
	'collections' => t('collections'),
	'schemes' => t('schemes'),
	'resources' => t('resources'),

	'no_concepts' => t('no_concepts'),
	'no_collections' => t('no_collections'),
	'no_root_concepts' => t('no_root_concepts'),
	'no_resources' => t('no_resources'),
	'resource_not_found' => t('resource_not_found'),

	'search_results' => t('search_results'),
	'search_query' => t('search_query'),
	'without_language' => t('without_language'),
	'opens_new_window' => t('opens_new_window'),

	'copy_resource_uri' => t('copy_resource_uri'),
    'resource_uri_copied' => t('resource_uri_copied'),
    'resource_uri_copy_failed' => t('resource_uri_copy_failed'),	

	'definitions' => t('definitions'),
	'scope_notes' => t('scope_notes'),
	'notes' => t('notes'),
	'examples' => t('examples'),

	'exact_matches' => t('exact_matches'),
	'close_matches' => t('close_matches'),
	'broad_matches' => t('broad_matches'),
	'narrow_matches' => t('narrow_matches'),
	'related_matches' => t('related_matches'),

	'languages' => t('languages'),
	'details' => t('details'),
	'metadata' => t('metadata'),
	
	'statistics' => t('statistics'),
	'global_statistics' => t('global_statistics'),
	'concept_statistics' => t('concept_statistics'),

	'stats_modal_intro' => t('stats_modal_intro'),
	'stats_download_help' => t('stats_download_help'),

	'stats_section_metadata' => t('stats_section_metadata'),
	'stats_section_resources' => t('stats_section_resources'),
	'stats_section_labels' => t('stats_section_labels'),
	'stats_section_documentation' => t('stats_section_documentation'),
	'stats_section_relations' => t('stats_section_relations'),
	'stats_section_indicators' => t('stats_section_indicators'),

	'stats_metric_title' => t('stats_metric_title'),
	'stats_metric_description' => t('stats_metric_description'),
	'stats_metric_base_uri' => t('stats_metric_base_uri'),
	'stats_metric_export_date' => t('stats_metric_export_date'),
	'stats_metric_total_resources' => t('stats_metric_total_resources'),
	'stats_metric_concepts' => t('stats_metric_concepts'),
	'stats_metric_collections' => t('stats_metric_collections'),
	'stats_metric_concept_schemes' => t('stats_metric_concept_schemes'),
	'stats_metric_languages' => t('stats_metric_languages'),
	'stats_metric_preferred_labels' => t('stats_metric_preferred_labels'),
	'stats_metric_alternative_labels' => t('stats_metric_alternative_labels'),
	'stats_metric_hidden_labels' => t('stats_metric_hidden_labels'),
	'stats_metric_notations' => t('stats_metric_notations'),
	'stats_metric_definitions' => t('stats_metric_definitions'),
	'stats_metric_scope_notes' => t('stats_metric_scope_notes'),
	'stats_metric_hierarchical_relations' => t('stats_metric_hierarchical_relations'),
	'stats_metric_associative_relations' => t('stats_metric_associative_relations'),
	'stats_metric_mapping_relations' => t('stats_metric_mapping_relations'),
	'stats_metric_root_concepts' => t('stats_metric_root_concepts'),
	'stats_metric_leaf_concepts' => t('stats_metric_leaf_concepts'),
	'stats_metric_non_leaf_concepts' => t('stats_metric_non_leaf_concepts'),
	'stats_metric_orphan_concepts' => t('stats_metric_orphan_concepts'),
	'stats_metric_max_depth' => t('stats_metric_max_depth'),
	'stats_metric_average_children' => t('stats_metric_average_children'),
	'stats_metric_equivalence_rate' => t('stats_metric_equivalence_rate'),
	'stats_metric_connection_rate' => t('stats_metric_connection_rate'),
	'stats_metric_enrichment_rate' => t('stats_metric_enrichment_rate'),
	'stats_metric_annotation_rate' => t('stats_metric_annotation_rate'),
	'stats_metric_ambiguity_rate' => t('stats_metric_ambiguity_rate'),
	'stats_metric_mapping_rate' => t('stats_metric_mapping_rate'),

	'stats_desc_title' => t('stats_desc_title'),
	'stats_desc_description' => t('stats_desc_description'),
	'stats_desc_base_uri' => t('stats_desc_base_uri'),
	'stats_desc_export_date' => t('stats_desc_export_date'),
	'stats_desc_total_resources' => t('stats_desc_total_resources'),
	'stats_desc_concepts' => t('stats_desc_concepts'),
	'stats_desc_collections' => t('stats_desc_collections'),
	'stats_desc_concept_schemes' => t('stats_desc_concept_schemes'),
	'stats_desc_languages' => t('stats_desc_languages'),
	'stats_desc_preferred_labels' => t('stats_desc_preferred_labels'),
	'stats_desc_alternative_labels' => t('stats_desc_alternative_labels'),
	'stats_desc_hidden_labels' => t('stats_desc_hidden_labels'),
	'stats_desc_notations' => t('stats_desc_notations'),
	'stats_desc_definitions' => t('stats_desc_definitions'),
	'stats_desc_scope_notes' => t('stats_desc_scope_notes'),
	'stats_desc_hierarchical_relations' => t('stats_desc_hierarchical_relations'),
	'stats_desc_associative_relations' => t('stats_desc_associative_relations'),
	'stats_desc_mapping_relations' => t('stats_desc_mapping_relations'),
	'stats_desc_root_concepts' => t('stats_desc_root_concepts'),
	'stats_desc_leaf_concepts' => t('stats_desc_leaf_concepts'),
	'stats_desc_non_leaf_concepts' => t('stats_desc_non_leaf_concepts'),
	'stats_desc_orphan_concepts' => t('stats_desc_orphan_concepts'),
	'stats_desc_max_depth' => t('stats_desc_max_depth'),
	'stats_desc_average_children' => t('stats_desc_average_children'),
	'stats_desc_equivalence_rate' => t('stats_desc_equivalence_rate'),
	'stats_desc_connection_rate' => t('stats_desc_connection_rate'),
	'stats_desc_enrichment_rate' => t('stats_desc_enrichment_rate'),
	'stats_desc_annotation_rate' => t('stats_desc_annotation_rate'),
	'stats_desc_ambiguity_rate' => t('stats_desc_ambiguity_rate'),
	'stats_desc_mapping_rate' => t('stats_desc_mapping_rate'),

	'stats_csv_section' => t('stats_csv_section'),
	'stats_csv_metric' => t('stats_csv_metric'),
	'stats_csv_description' => t('stats_csv_description'),
	'stats_csv_value' => t('stats_csv_value'),

	'stats_csv_code' => t('stats_csv_code'),
	'stats_csv_label' => t('stats_csv_label'),
	'stats_csv_type' => t('stats_csv_type'),
	'stats_csv_depth' => t('stats_csv_depth'),
	'stats_csv_is_root' => t('stats_csv_is_root'),
	'stats_csv_is_leaf' => t('stats_csv_is_leaf'),
	'stats_csv_pref_labels' => t('stats_csv_pref_labels'),
	'stats_csv_alt_labels' => t('stats_csv_alt_labels'),
	'stats_csv_hidden_labels' => t('stats_csv_hidden_labels'),
	'stats_csv_notations' => t('stats_csv_notations'),
	'stats_csv_scope_notes' => t('stats_csv_scope_notes'),
	'stats_csv_definitions' => t('stats_csv_definitions'),
	'stats_csv_equivalences' => t('stats_csv_equivalences'),
	'stats_csv_broader' => t('stats_csv_broader'),
	'stats_csv_narrower' => t('stats_csv_narrower'),
	'stats_csv_related' => t('stats_csv_related'),
	'stats_csv_hierarchical_relations' => t('stats_csv_hierarchical_relations'),
	'stats_csv_associative_relations' => t('stats_csv_associative_relations'),	
];

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language()) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title><?= htmlspecialchars($vocabulary['title']) ?> - <?= e('app_name') ?></title>

	<?php render_vendor_styles(false); ?>
</head>

<body class="vocabulary-view-page">
	<div class="container-fluid py-3 vocabulary-view-container">
		<header class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
			<div>
				<?php render_app_logo(); ?>
			</div>

			<?php render_header_user_area(); ?>
		</header>

		<nav class="d-flex flex-wrap gap-2 mb-4">
			<a
				href="<?= $user !== null
					? vocabulary_management_url_html('dashboard')
					: app_url_html() ?>"
				class="btn btn-primary"
			>
				<?= e('back_to_dashboard') ?>
			</a>

			<?php if ($can_edit): ?>

				<a
					href="<?= vocabulary_management_url_html(
						'edit',
						(int) $vocabulary['id'],
						$vocabulary['alias']
					) ?>"
					class="btn btn-primary"
				>
					<?= e('edit_vocabulary') ?>
				</a>

				<button
					type="button"
					class="btn btn-primary"
					data-bs-toggle="modal"
					data-bs-target="#import-report-modal"
					<?php if ($import_report === null): ?>
						disabled
						title="<?= e('rdf_import_report_unavailable') ?>"
					<?php endif; ?>
				>
					<?= e('rdf_import_report') ?>
				</button>

			<?php endif; ?>
		</nav>

		<section class="mb-3">
			<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
				<div class="d-flex flex-wrap align-items-end gap-4">
					<div>
						<h2 class="vocabulary-title mb-2">
							<?= htmlspecialchars($vocabulary['title']) ?>
						</h2>

						<?php if (trim((string) $vocabulary['description']) !== ''): ?>
							<p class="text-muted mb-2">
								<?= nl2br(htmlspecialchars($vocabulary['description'])) ?>
							</p>
						<?php endif; ?>

						<div class="d-flex flex-wrap gap-2">
							<?php if ($vocabulary['validation_status'] === 'valid'): ?>
								<span class="badge text-bg-success">
									<?= htmlspecialchars(get_translated_vocabulary_status_label($vocabulary['validation_status'])) ?>
								</span>
							<?php elseif ($vocabulary['validation_status'] === 'pending'): ?>
								<span class="badge text-bg-warning">
									<?= htmlspecialchars(get_translated_vocabulary_status_label($vocabulary['validation_status'])) ?>
								</span>
							<?php else: ?>
								<span class="badge text-bg-secondary">
									<?= htmlspecialchars(get_translated_vocabulary_status_label($vocabulary['validation_status'])) ?>
								</span>
							<?php endif; ?>

							<?php if ((int) $vocabulary['is_public'] === 1): ?>
								<span class="badge text-bg-primary">
									<?= e('public') ?>
								</span>
							<?php else: ?>
								<span class="badge text-bg-secondary">
									<?= e('private') ?>
								</span>
							<?php endif; ?>

							<span class="badge text-bg-dark">
								<?= htmlspecialchars($vocabulary['source_format']) ?>
							</span>

							<?php foreach ($available_languages as $language): ?>
								<span class="badge text-bg-secondary">
									<?= htmlspecialchars($language) ?>
								</span>
							<?php endforeach; ?>
						</div>
					</div>

					<?php if ($vocabulary['validation_status'] !== 'pending'): ?>
						<div class="form-check form-switch flex-shrink-0 ms-md-3">
							<input
								type="checkbox"
								class="form-check-input"
								role="switch"
								id="resource_order"
							>
							<label class="form-check-label" for="resource_order">
								<?= e('sort_by_notation') ?>
							</label>
						</div>
					<?php endif; ?>
				</div>

				<?php if ($vocabulary['validation_status'] === 'valid'): ?>

				<div class="card shadow-sm">
					<div class="card-body py-2">
						<div class="d-flex flex-wrap align-items-center gap-2">

							<span class="fw-semibold">
								<?= e('download') ?>
							</span>

							<a
								href="<?= vocabulary_download_url_html(
									(int) $vocabulary['id'],
									$vocabulary['alias'],
									'turtle'
								) ?>"
								class="btn btn-outline-secondary btn-sm"
							>
								<?= e('rdf_turtle') ?>
							</a>

							<a
								href="<?= vocabulary_download_url_html(
									(int) $vocabulary['id'],
									$vocabulary['alias'],
									'rdfxml'
								) ?>"
								class="btn btn-outline-secondary btn-sm"
							>
								<?= e('rdf_xml') ?>
							</a>

							<a
								href="<?= vocabulary_download_url_html(
									(int) $vocabulary['id'],
									$vocabulary['alias'],
									'csv'
								) ?>"
								class="btn btn-outline-secondary btn-sm"
							>
								<?= e('export_csv') ?>
							</a>

							<a
								href="<?= vocabulary_download_url_html(
									(int) $vocabulary['id'],
									$vocabulary['alias'],
									'tbl'
								) ?>"
								class="btn btn-outline-secondary btn-sm"
							>
								<?= e('export_tbl') ?>
							</a>

						</div>
					</div>
				</div>

			<?php endif; ?>
			</div>
		</section>

		<?php render_vendor_scripts(
			false,
			$vocabulary['validation_status'] !== 'pending'
		); ?>

		<?php if ($vocabulary['validation_status'] === 'pending'): ?>
			<section class="card border-warning shadow-sm">
				<div class="card-header bg-warning-subtle">
					<h3 class="h5 mb-0"><?= e('vocabulary_review') ?></h3>
				</div>

				<div class="card-body">
					<p>
						<?= e('vocabulary_pending_recalculated') ?>
					</p>

					<?php if (count($validation['errors']) === 0): ?>
						<div class="alert alert-success mb-0">
							<?= e('no_validation_errors_now') ?>
						</div>
					<?php else: ?>
						<div class="alert alert-danger">
							<?= e('validation_errors_found') ?>
						</div>

						<ul class="mb-0">
							<?php foreach ($validation['errors'] as $error): ?>
								<li><?= htmlspecialchars($error) ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if (!empty($validation['warnings'])): ?>
						<hr>

						<h4 class="h6"><?= e('warnings') ?></h4>

						<ul class="mb-0">
							<?php foreach ($validation['warnings'] as $warning): ?>
								<li><?= htmlspecialchars($warning) ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</section>
		<?php else: ?>
			<main class="vocabulary-view-main">
				<div class="voclab-layout">
					<div class="voclab-left card shadow-sm">
						<div class="card-body">
							<!--
								Tabler Icons, Copyright (c) 2020-2026 Paweł Kuna.
								MIT license: assets/vendor/tabler-icons/LICENSE.
							-->
							<div
								class="tabs btn-group mb-3 voclab-navigation-icons"
								role="group"
								aria-label="<?= e('views') ?>"
							>
								<button
									type="button"
									class="tab-button btn btn-outline-primary active"
									data-view="az"
									title="<?= e('az') ?>"
									aria-label="<?= e('az') ?>"
								>
									<svg
										class="voclab-nav-icon"
										width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="currentColor" stroke-width="2"
										stroke-linecap="round" stroke-linejoin="round"
										aria-hidden="true" focusable="false"
									>
										<path d="M16 8h4l-4 8h4" />
										<path d="M4 16v-6a2 2 0 1 1 4 0v6" />
										<path d="M4 13h4" />
										<path d="M11 12h2" />
									</svg>
									<span class="visually-hidden"><?= e('az') ?></span>
								</button>

								<button
									type="button"
									class="tab-button btn btn-outline-primary"
									data-view="hierarchy"
									title="<?= e('hierarchy') ?>"
									aria-label="<?= e('hierarchy') ?>"
								>
									<svg
										class="voclab-nav-icon"
										width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="currentColor" stroke-width="2"
										stroke-linecap="round" stroke-linejoin="round"
										aria-hidden="true" focusable="false"
									>
										<path d="M9 6h11" />
										<path d="M12 12h8" />
										<path d="M15 18h5" />
										<path d="M5 6v.01" />
										<path d="M8 12v.01" />
										<path d="M11 18v.01" />
									</svg>
									<span class="visually-hidden"><?= e('hierarchy') ?></span>
								</button>

								<button
									type="button"
									class="tab-button btn btn-outline-primary"
									data-view="groups"
									title="<?= e('collections') ?>"
									aria-label="<?= e('collections') ?>"
								>
									<svg
										class="voclab-nav-icon"
										width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="currentColor" stroke-width="2"
										stroke-linecap="round" stroke-linejoin="round"
										aria-hidden="true" focusable="false"
									>
										<path d="M14 4h6v6h-6l0 -6" />
										<path d="M4 14h6v6h-6l0 -6" />
										<path d="M14 17a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" />
										<path d="M4 7a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" />
									</svg>
									<span class="visually-hidden"><?= e('collections') ?></span>
								</button>

								<button
									type="button"
									class="tab-button btn btn-outline-primary"
									data-view="graph"
									title="<?= e('graph') ?>"
									aria-label="<?= e('graph') ?>"
								>
									<svg
										class="voclab-nav-icon"
										width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="currentColor" stroke-width="2"
										stroke-linecap="round" stroke-linejoin="round"
										aria-hidden="true" focusable="false"
									>
										<path d="M10 19a2 2 0 1 0 -4 0a2 2 0 0 0 4 0" />
										<path d="M18 5a2 2 0 1 0 -4 0a2 2 0 0 0 4 0" />
										<path d="M10 5a2 2 0 1 0 -4 0a2 2 0 0 0 4 0" />
										<path d="M6 12a2 2 0 1 0 -4 0a2 2 0 0 0 4 0" />
										<path d="M18 19a2 2 0 1 0 -4 0a2 2 0 0 0 4 0" />
										<path d="M14 12a2 2 0 1 0 -4 0a2 2 0 0 0 4 0" />
										<path d="M22 12a2 2 0 1 0 -4 0a2 2 0 0 0 4 0" />
										<path d="M6 12h4" />
										<path d="M14 12h4" />
										<path d="M15 7l-2 3" />
										<path d="M9 7l2 3" />
										<path d="M11 14l-2 3" />
										<path d="M13 14l2 3" />
									</svg>
									<span class="visually-hidden"><?= e('graph') ?></span>
								</button>

								<button
									type="button"
									class="tab-button btn btn-outline-primary"
									data-view="statistics"
									id="statistics-button"
									title="<?= e('statistics') ?>"
									aria-label="<?= e('statistics') ?>"
								>
									<svg
										class="voclab-nav-icon"
										width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="currentColor" stroke-width="2"
										stroke-linecap="round" stroke-linejoin="round"
										aria-hidden="true" focusable="false"
									>
										<path d="M4 20h3" />
										<path d="M17 20h3" />
										<path d="M10.5 20h3" />
										<path d="M4 16h3" />
										<path d="M17 16h3" />
										<path d="M10.5 16h3" />
										<path d="M4 12h3" />
										<path d="M17 12h3" />
										<path d="M10.5 12h3" />
										<path d="M4 8h3" />
										<path d="M17 8h3" />
										<path d="M4 4h3" />
									</svg>
									<span class="visually-hidden"><?= e('statistics') ?></span>
								</button>
							</div>

							<div id="left-panel"></div>
						</div>
					</div>

					<div class="voclab-right card shadow-sm" id="right-container" tabindex="-1">
						<div class="card-body">
							<div class="search-box">
								<div class="row g-2 align-items-end">
									<div class="col-12 col-md-3">
										<label for="search_language" class="form-label">
											<?= e('language') ?>
										</label>

										<select id="search_language" class="form-select"></select>
									</div>

									<div class="col-12 col-md-5">
										<label for="search_text" class="form-label">
											<?= e('search') ?>
										</label>

										<input type="text" id="search_text" class="form-control">
									</div>

									<div class="col-12 col-md-4">
										<div class="d-flex flex-wrap gap-2">
											<button type="button" id="search_button" class="btn btn-primary">
												<?= e('search') ?>
											</button>

											<button type="button" id="clear_search_button" class="btn btn-outline-secondary">
												<?= e('clear') ?>
											</button>
										</div>
									</div>
								</div>
							</div>

							<div id="right-panel"></div>
						</div>
					</div>
				</div>
			</main>


            <?php if ($can_edit): ?>
                <div
                    class="modal fade"
                    id="vocabulary-resource-editor-modal"
                    tabindex="-1"
                    aria-labelledby="vocabulary-resource-editor-title"
                    aria-hidden="true"
                    data-endpoint="<?= app_url_html('vocabulary_resource_editor.php') ?>"
                    data-vocabulary-id="<?= (int) $vocabulary_id ?>"
                    data-loading-text="<?= e('resource_editor_loading') ?>"
                    data-load-error-text="<?= e('resource_editor_load_error') ?>"
                    data-saving-text="<?= e('resource_editor_saving') ?>"
                    data-save-error-text="<?= e('resource_editor_save_error') ?>"
					data-narrower-help="<?= e('resource_editor_narrower_help') ?>"
                    data-multivalue-help="<?= e('resource_editor_multivalue_help') ?>"
					data-search-text="<?= e('search') ?>"
                    data-field-labels="<?= htmlspecialchars(
                        json_encode(
                            $resource_editor_field_labels,
                            JSON_UNESCAPED_UNICODE
                            | JSON_INVALID_UTF8_SUBSTITUTE
                        ),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
					data-picker-title="<?= e('resource_picker_title') ?>"
                    data-picker-destination="<?= e('resource_picker_destination') ?>"
                    data-picker-prompt="<?= e('resource_picker_prompt') ?>"
                    data-picker-empty="<?= e('resource_picker_empty') ?>"
                    data-picker-count="<?= e('resource_picker_count') ?>"
                    data-picker-close="<?= e('resource_picker_close') ?>"
					data-bs-backdrop="static"
                    data-bs-keyboard="false"
                >
                    <div class="modal-dialog modal-xl modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <div>
                                    <h2
                                        class="modal-title fs-5"
                                        id="vocabulary-resource-editor-title"
                                    >
                                        <?= e('resource_editor_title') ?>
                                    </h2>

                                    <p
                                        class="text-muted small mb-0"
                                        id="vocabulary-resource-editor-resource"
                                    ></p>
                                </div>

                                <button
                                    type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal"
                                    aria-label="<?= e('resource_editor_cancel') ?>"
                                ></button>
                            </div>

                            <div class="modal-body">
                                <div
                                    id="vocabulary-resource-editor-errors"
                                    class="alert alert-danger d-none"
                                    role="alert"
                                ></div>

                                <form
                                    id="vocabulary-resource-editor-form"
                                    autocomplete="off"
                                >
                                    <?= csrf_field() ?>

                                    <div id="vocabulary-resource-editor-fields">
                                        <p class="text-muted mb-0">
                                            <?= e('resource_editor_placeholder') ?>
                                        </p>
                                    </div>
                                </form>
                            </div>

                            <div class="modal-footer">
                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    id="vocabulary-resource-editor-cancel"
                                    data-bs-dismiss="modal"
                                >
                                    <?= e('resource_editor_cancel') ?>
                                </button>

                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                    id="vocabulary-resource-editor-save"
                                    form="vocabulary-resource-editor-form"
                                    disabled
                                >
                                    <?= e('resource_editor_save') ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>



			<div
				class="modal fade"
				id="vocabulary-graph-modal"
				tabindex="-1"
				aria-labelledby="vocabulary-graph-modal-title"
				aria-hidden="true"
			>
				<div class="modal-dialog modal-fullscreen">
					<div class="modal-content">
						<div class="modal-header">
							<div>
								<h2 class="modal-title fs-5" id="vocabulary-graph-modal-title">
									<?= e('graph_modal_title') ?>
								</h2>

								<p class="text-muted small mb-0">
									<?= e('graph_modal_help') ?>
								</p>
							</div>

							<button
								type="button"
								class="btn-close"
								data-bs-dismiss="modal"
								aria-label="<?= e('close') ?>"
							></button>
						</div>

						<div class="modal-body voclab-graph-modal-body">

							<div class="voclab-graph-modal-toolbar">
								<div class="btn-group btn-group-sm" role="group" aria-label="<?= e('views') ?>">
									<button type="button" class="btn btn-outline-primary active" id="graph-mode-concepts" aria-pressed="true">
										<?= e('concepts') ?>
									</button>
									<button type="button" class="btn btn-outline-primary" id="graph-mode-collections" aria-pressed="false" <?= empty($model['collections']) ? 'disabled' : '' ?>>
										<?= e('collections') ?>
									</button>
								</div>
								<div class="voclab-graph-legend">
									<span>
										<span class="voclab-graph-legend-line voclab-graph-legend-line-hierarchy"></span>
										<?= e('graph_broader_narrower') ?>
									</span>

									<span>
										<span class="voclab-graph-legend-line voclab-graph-legend-line-related"></span>
										<?= e('graph_related') ?>
									</span>

									<span id="graph-membership-legend" class="d-none">
										<span class="voclab-graph-legend-line voclab-graph-legend-line-member"></span>
										<?= e('graph_membership') ?>
									</span>
								</div>

								<div class="d-flex flex-wrap gap-2">
									<button
										type="button"
										class="btn btn-outline-secondary btn-sm"
										id="graph-expand-all-button"
									>
										<?= e('expand_graph') ?>
									</button>

									<button
										type="button"
										class="btn btn-outline-secondary btn-sm"
										id="graph-collapse-all-button"
									>
										<?= e('collapse_graph') ?>
									</button>

									<button
										type="button"
										class="btn btn-outline-secondary btn-sm"
										id="graph-export-svg-button"
									>
										<?= e('export_svg') ?>
									</button>
								</div>
							</div>


							<div id="vocabulary-graph-modal-canvas"></div>
						</div>
					</div>
				</div>
			</div>


			<div
				class="modal fade"
				id="vocabulary-statistics-modal"
				tabindex="-1"
				aria-hidden="true"
			>
				<div class="modal-dialog modal-xl modal-dialog-scrollable">
					<div class="modal-content">

						<div class="modal-header">
							<h5 class="modal-title">
								<?= e('statistics') ?>
							</h5>

							<div class="d-flex gap-2 ms-auto align-items-center">
								<span class="fw-semibold">
									<?= e('download') ?>
								</span>
								<button
									type="button"
									class="btn btn-outline-primary btn-sm"
									id="statistics-global-button"
								>
									<?= e('global_statistics') ?>
								</button>

								<button
									type="button"
									class="btn btn-outline-primary btn-sm"
									id="statistics-concept-button"
								>
									<?= e('concept_statistics') ?>
								</button>
							</div>

							<button
								type="button"
								class="btn-close ms-2"
								data-bs-dismiss="modal"
								aria-label="Close"
							></button>
						</div>

						<div class="modal-body">
							<p class="text-muted">
								<?= e('stats_modal_intro') ?>
							</p>

							<div id="vocabulary-statistics-content"></div>

							<hr>

							<p class="small text-muted mb-0">
								<?= e('stats_download_help') ?>
							</p>
						</div>

					</div>
				</div>
			</div>


			<script>
				const VOCABULARY_DATA = <?= json_encode($model, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
				const VOCABULARY_I18N = <?= json_encode($viewer_i18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
			</script>

			<script src="<?= app_url_html(
				'assets/js/multivalue.js',
				['v' => filemtime(__DIR__ . '/assets/js/multivalue.js')]
			) ?>"></script>

			<script src="<?= app_url_html(
				'assets/js/vocabulary_viewer.js',
				['v' => filemtime(__DIR__ . '/assets/js/vocabulary_viewer.js')]
			) ?>"></script>

            <?php if ($can_edit): ?>
                <script src="<?= app_url_html(
                    'assets/js/vocabulary_resource_editor.js',
                    ['v' => filemtime(
                        __DIR__ . '/assets/js/vocabulary_resource_editor.js'
                    )]
                ) ?>"></script>

                <script src="<?= app_url_html(
                    'assets/js/vocabulary_resource_picker.js',
                    ['v' => filemtime(
                        __DIR__ . '/assets/js/vocabulary_resource_picker.js'
                    )]
                ) ?>"></script>
            <?php endif; ?>

			<script src="<?= app_url_html(
				'assets/js/vocabulary_graph.js',
				['v' => filemtime(__DIR__ . '/assets/js/vocabulary_graph.js')]
			) ?>"></script>

			<script src="<?= app_url_html(
				'assets/js/vocabulary_stats.js',
				['v' => filemtime(__DIR__ . '/assets/js/vocabulary_stats.js')]
			) ?>"></script>
		<?php endif; ?>

		<?php if ($can_edit && $import_report !== null): ?>

			<div
				class="modal fade"
				id="import-report-modal"
				tabindex="-1"
				aria-labelledby="import-report-modal-title"
				aria-hidden="true"
			>
				<div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">

					<div class="modal-content">

						<div class="modal-header">

							<h2
								class="modal-title fs-5"
								id="import-report-modal-title"
							>
								<?= e('rdf_import_report') ?>
							</h2>

							<button
								type="button"
								class="btn-close"
								data-bs-dismiss="modal"
								aria-label="<?= e('close') ?>"
							></button>

						</div>

						<div class="modal-body">

							<?php render_import_report($import_report); ?>

						</div>

						<div class="modal-footer">

							<button
								type="button"
								class="btn btn-secondary"
								data-bs-dismiss="modal"
							>
								<?= e('close') ?>
							</button>

							<button
								type="button"
								class="btn btn-primary"
								id="download-import-report"
								data-filename="<?= import_report_escape(
									import_report_download_filename(
										$import_report,
										$vocabulary['prefix']
									)
								) ?>"
							>
								<?= e('rdf_import_report_download') ?>
							</button>

						</div>

					</div>

				</div>
			</div>

			<script type="application/json" id="import-report-data">
				<?= json_encode(
					import_report_build_text(
						$import_report,
						$vocabulary['title']
					),
					JSON_UNESCAPED_UNICODE |
					JSON_UNESCAPED_SLASHES |
					JSON_HEX_TAG |
					JSON_HEX_APOS |
					JSON_HEX_QUOT |
					JSON_HEX_AMP |
					JSON_INVALID_UTF8_SUBSTITUTE |
					JSON_THROW_ON_ERROR
				) ?>
			</script>

			<script src="<?= app_url_html(
				'assets/js/import_report.js',
				['v' => filemtime(__DIR__ . '/assets/js/import_report.js')]
			) ?>"></script>

		<?php endif; ?>

	</div>
</body>
</html>