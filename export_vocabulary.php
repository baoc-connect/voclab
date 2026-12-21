<?php

/**
 * Vocabulary export endpoint.
 *
 * This script exports a valid vocabulary in the requested format. It supports
 * CSV and TBL exports directly from the stored source table, and Turtle or
 * RDF/XML exports by parsing the vocabulary model and serializing it as RDF.
 * Access is restricted according to the vocabulary visibility and user
 * permissions.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/vocabulary_table_editor.php';
require_once __DIR__ . '/app/routing.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

$user = current_user();

// Resolve the vocabulary ID from the clean or legacy URL.
$requested_alias = route_vocabulary_alias();

$vocabulary_id = resolve_vocabulary_id($_GET['id'] ?? null);


// Resolve the export format from the clean or legacy URL.
$requested_format = route_export_format()
    ?? ($_GET['format'] ?? 'turtle');

$format = is_string($requested_format)
    ? strtolower(trim($requested_format))
    : '';


// Check the vocabulary identifier.
if ($vocabulary_id <= 0) {

    if ($requested_alias !== null) {

        http_response_code(404);
        die(t('vocabulary_not_found'));
    }

    http_response_code(400);
    die(t('vocabulary_invalid_id'));
}


// Check the requested export format.
if (!in_array($format, ['turtle', 'rdfxml', 'csv', 'tbl'], true)) {

    http_response_code(400);
    die(t('rdf_format_invalid'));
}


$vocabulary = get_vocabulary_for_view($vocabulary_id);

if ($vocabulary === null) {
	http_response_code(404);
	die(t('vocabulary_not_found'));
}

if (!user_can_view_vocabulary($user, $vocabulary_id)) {
	http_response_code(403);
	die(t('vocabulary_view_no_permission'));
}

if ($vocabulary['validation_status'] !== 'valid') {
	http_response_code(400);
	die(t('rdf_export_only_valid'));
}

$filename_base = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($vocabulary['title']));
$filename_base = trim($filename_base, '-');

if ($filename_base === '') {
	$filename_base = 'vocabulary-' . $vocabulary_id;
}

if (in_array($format, ['csv', 'tbl'], true)) {
	$source_content = $vocabulary['source_content'] ?? '';
	$source_format = $vocabulary['source_format'] ?? 'csv';

	$table = parse_source_content_to_table($source_content, $source_format);

	$export_content = build_source_content_from_table(
		$table['headers'],
		$table['rows'],
		$format
	);

	$extension = $format === 'tbl' ? 'tbl' : 'csv';

	$content_type = $format === 'tbl'
		? 'text/tab-separated-values; charset=utf-8'
		: 'text/csv; charset=utf-8';

	header('Content-Type: ' . $content_type);
	header('Content-Disposition: attachment; filename="' . $filename_base . '.' . $extension . '"');
	header('Content-Length: ' . strlen($export_content));
	header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
	header('Pragma: no-cache');

	echo $export_content;
	exit;
}

require_once __DIR__ . '/app/vocabulary_parser.php';
require_once __DIR__ . '/app/rdf_exporter.php';

$available_languages = array_map('trim', explode(',', $vocabulary['available_languages']));

$available_languages = array_filter($available_languages, function ($language) {
	return $language !== '';
});

$available_languages = array_values(array_unique(array_map('strtolower', $available_languages)));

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

$model['available_languages'] = $available_languages;

$rdf = export_vocabulary_to_rdf($vocabulary, $model, $format);

if ($format === 'rdfxml') {
	$content_type = 'application/rdf+xml; charset=utf-8';
	$extension = 'rdf';
} else {
	$content_type = 'text/turtle; charset=utf-8';
	$extension = 'ttl';
}

header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $filename_base . '.' . $extension . '"');
header('Content-Length: ' . strlen($rdf));
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

echo $rdf;
exit;