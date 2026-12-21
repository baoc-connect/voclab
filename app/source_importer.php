<?php

/**
 * Vocabulary source file import utilities.
 *
 * This module provides a common source file processing mechanism
 * for vocabulary creation and replacement.
 *
 * Tabular files are preserved in their original representation.
 * RDF documents are converted into the internal VocLab CSV format.
 */

require_once __DIR__ . '/i18n.php';


/**
 * Identifies the source file format from its filename.
 */
function source_import_detect_format(string $filename): ?string
{
	$extension = strtolower(
		pathinfo($filename, PATHINFO_EXTENSION)
	);

	return match ($extension) {
		'csv' => 'csv',
		'tsv', 'txt', 'tbl' => 'tsv',
		'ttl' => 'turtle',
		'nt' => 'ntriples',
		'rdf', 'xml', 'rdfxml' => 'rdfxml',
		default => null
	};
}


/**
 * Checks whether a source format represents RDF data.
 */
function source_import_is_rdf(string $format): bool
{
	return in_array(
		$format,
		['turtle', 'ntriples', 'rdfxml'],
		true
	);
}


/**
 * Processes an uploaded vocabulary source file.
 *
 * Returns the internal source content, format, filename,
 * import statistics, warnings and errors.
 */
function source_import_file(
	array $uploaded_file,
	array $metadata,
	bool $allow_empty_vocabulary = false
): array
{
	$result = [
		'success' => false,
		'original_filename' => '',
		'original_format' => '',
		'source_format' => '',
		'source_content' => '',
		'is_rdf' => false,
		'stats' => [],
		'warnings' => [],
		'errors' => []
	];

	// Check the file upload status.
	$upload_error = $uploaded_file['error']
		?? UPLOAD_ERR_NO_FILE;

	if ($upload_error === UPLOAD_ERR_NO_FILE) {
		if (!$allow_empty_vocabulary) {
			$result['errors'][] = t('source_file_required');

			return $result;
		}

		// Generate a CSV containing only the concept scheme.
		try {
			require_once __DIR__ . '/rdf_importer.php';

			$issues = [];
			$scheme_row = rdf_import_generate_scheme_row('scheme', $metadata, $issues);

			$result['source_content'] = rdf_import_generate_csv([$scheme_row]);
			$result['original_filename'] = 'vocabulary.csv';
			$result['original_format'] = 'csv';
			$result['source_format'] = 'csv';
			$result['success'] = true;
		} catch (Throwable $exception) {
			error_log($exception->getMessage());
			$result['errors'][] = t('error_creating_vocabulary');
		}

		return $result;
	}

	if ($upload_error !== UPLOAD_ERR_OK) {

		$result['errors'][] = t('file_upload_error');

		return $result;
	}

	// Identify the source format.
	$filename = $uploaded_file['name'];

	$format = source_import_detect_format($filename);

	if ($format === null) {

		$result['errors'][] =
			t('new_source_file_invalid_format');

		return $result;
	}

	// Read the uploaded file.
	$content = file_get_contents(
		$uploaded_file['tmp_name']
	);

	if ($content === false || trim($content) === '') {

		$result['errors'][] = t('source_file_empty');

		return $result;
	}

	$result['original_filename'] = $filename;
	$result['original_format'] = $format;
	$result['is_rdf'] = source_import_is_rdf($format);

	// Process tabular source files directly.
	if (!$result['is_rdf']) {

		$result['source_format'] = $format;
		$result['source_content'] = $content;
		$result['success'] = true;

		return $result;
	}

	// Convert RDF documents into the internal CSV representation.
	try {

		require_once __DIR__ . '/rdf_importer.php';

		$import_result = import_rdf_vocabulary(
			$content,
			$format,
			$metadata
		);

		if (!$import_result['success']) {

			$result['errors'][] = t('rdf_import_failed');

			foreach ($import_result['errors'] as $error) {

				$result['errors'][] = t_params(
					$error['key'],
					$error['params'] ?? []
				);
			}

			return $result;
		}

		$result['source_format'] = 'csv';
		$result['source_content'] = $import_result['csv'];
		$result['namespace_declarations'] =	$import_result['namespace_declarations'] ?? [];
		$result['settings'] = $import_result['settings'] ?? [];
		$result['stats'] = $import_result['stats'];
		$result['warnings'] = $import_result['warnings'];
		$result['success'] = true;

	} catch (Throwable $exception) {

		error_log($exception->getMessage());

		$result['errors'][] = t('rdf_import_failed');
	}

	return $result;
}


/**
 * Builds a persistent report for a successful RDF import.
 *
 * Tabular source files do not generate import reports.
 * The import timestamp is stored in UTC using ISO 8601.
 */
function source_import_build_report(
	array $result,
	string $validation_status
): ?array
{
	if (!$result['success'] || !$result['is_rdf']) {
		return null;
	}

	return [
		'filename' => $result['original_filename'],
		'format' => $result['original_format'],
		'imported_at' => gmdate('Y-m-d\TH:i:s\Z'),
		'validation_status' => $validation_status,
		'stats' => $result['stats'],
		'warnings' => $result['warnings']
	];
}



/**
 * Stores an import report temporarily for display on the dashboard.
 *
 * The persistent copy is stored in the vocabulary database record.
 */
function source_import_store_report(
	int $vocabulary_id,
	?array $report
): void
{
	if ($report === null) {
		unset($_SESSION['rdf_import_result']);
		return;
	}

	$_SESSION['rdf_import_result'] = array_merge(
		$report,
		[
			'vocabulary_id' => $vocabulary_id
		]
	);
}


