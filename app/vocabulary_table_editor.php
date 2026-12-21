<?php

/**
 * Vocabulary table editing utilities.
 *
 * This file converts stored vocabulary source content into an editable table
 * and rebuilds the source content after grid editing.
 *
 * VocLab stores vocabulary sources as CSV or TSV text in source_content.
 * These helpers make it possible to edit that text as rows and columns
 * without changing the underlying storage model.
 */


/**
 * Converts stored CSV or TSV source content into table headers and row data.
 *
 * Adds the optional otherProperties column to existing vocabularies.
 * Empty source content or unreadable temporary streams return an empty table.
 */
function parse_source_content_to_table(
    string $source_content,
    string $source_format
): array
{
    $delimiter = vocabulary_table_get_delimiter($source_format);

    $source_content = trim($source_content);

    if ($source_content === '') {
        return [
            'headers' => [],
            'rows' => []
        ];
    }

    $handle = fopen('php://temp', 'r+');

    if ($handle === false) {
        return [
            'headers' => [],
            'rows' => []
        ];
    }

    fwrite($handle, $source_content);
    rewind($handle);

    $headers = fgetcsv($handle, 0, $delimiter, '"', '');

    if ($headers === false || $headers === null) {
        fclose($handle);

        return [
            'headers' => [],
            'rows' => []
        ];
    }

    $headers = array_map(function ($header) {
        return trim((string) $header);
    }, $headers);

    $headers = array_values(array_filter($headers, function ($header) {
        return $header !== '';
    }));

    $rows = [];

    while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
        if (vocabulary_table_row_is_empty($row)) {
            continue;
        }

        $item = [];

        foreach ($headers as $index => $header) {
            $item[$header] = isset($row[$index])
                ? (string) $row[$index]
                : '';
        }

        $rows[] = $item;
    }

    fclose($handle);

    // Add the optional column to existing vocabularies when editing.
    if (!in_array('otherProperties', $headers, true)) {
        $headers[] = 'otherProperties';

        foreach ($rows as &$item) {
            $item['otherProperties'] = '';
        }

        unset($item);
    }

    return [
        'headers' => $headers,
        'rows' => $rows
    ];
}


/**
 * Rebuilds CSV or TSV source content from editable table headers and rows.
 *
 * Headers and rows are normalized before serialization, and empty rows are
 * skipped so the resulting source remains clean.
 */
function build_source_content_from_table(array $headers, array $rows, string $source_format): string
{
	$delimiter = vocabulary_table_get_delimiter($source_format);

	$headers = vocabulary_table_normalize_headers($headers);
	$rows = vocabulary_table_normalize_rows($rows);

	$handle = fopen('php://temp', 'r+');

	if ($handle === false) {
		return '';
	}

	fputcsv($handle, $headers, $delimiter, '"', '');

	foreach ($rows as $row) {
		if (!is_array($row)) {
			continue;
		}

		if (vocabulary_table_associative_row_is_empty($row)) {
			continue;
		}

		$output_row = [];

		foreach ($headers as $header) {
			$output_row[] = isset($row[$header]) ? (string) $row[$header] : '';
		}

		fputcsv($handle, $output_row, $delimiter, '"', '');
	}

	rewind($handle);

	$content = stream_get_contents($handle);

	fclose($handle);

	if ($content === false) {
		return '';
	}

	return $content;
}


/**
 * Returns the delimiter used by the given source format.
 *
 * TSV and TBL formats use tab characters; all other formats default to commas.
 */
function vocabulary_table_get_delimiter(string $source_format): string
{
	$source_format = strtolower(trim($source_format));

	if ($source_format === 'tbl' || $source_format === 'tsv') {
		return "\t";
	}

	return ',';
}


/**
 * Normalizes table headers by trimming values, removing empty names and
 * keeping only the first occurrence of duplicated headers.
 */
function vocabulary_table_normalize_headers(array $headers): array
{
	$normalized = [];

	foreach ($headers as $header) {
		$header = trim((string) $header);

		if ($header === '') {
			continue;
		}

		if (!in_array($header, $normalized, true)) {
			$normalized[] = $header;
		}
	}

	return $normalized;
}


/**
 * Normalizes editable table rows into associative string-based arrays.
 *
 * Empty keys are ignored and null values are converted to empty strings.
 */
function vocabulary_table_normalize_rows(array $rows): array
{
	$normalized = [];

	foreach ($rows as $row) {
		if (!is_array($row)) {
			continue;
		}

		$item = [];

		foreach ($row as $key => $value) {
			$key = trim((string) $key);

			if ($key === '') {
				continue;
			}

			if ($value === null) {
				$value = '';
			}

			$item[$key] = (string) $value;
		}

		$normalized[] = $item;
	}

	return $normalized;
}


/**
 * Checks whether a numeric CSV/TSV row contains only empty values.
 */
function vocabulary_table_row_is_empty(array $row): bool
{
	foreach ($row as $value) {
		if (trim((string) $value) !== '') {
			return false;
		}
	}

	return true;
}


/**
 * Checks whether an associative editable table row contains only empty values.
 */
function vocabulary_table_associative_row_is_empty(array $row): bool
{
	foreach ($row as $value) {
		if (trim((string) $value) !== '') {
			return false;
		}
	}

	return true;
}