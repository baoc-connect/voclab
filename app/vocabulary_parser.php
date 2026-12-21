<?php

/**
 * Vocabulary parsing and model-building utilities.
 *
 * This file converts validated CSV or TSV vocabulary content into the internal
 * VocLab model used by views, graph rendering, statistics and RDF export.
 * It builds resource URIs, parses multilingual values and reconstructs
 * inverse relationships such as narrower concepts and collection members.
 */


require_once __DIR__ . '/multivalue.php';


/**
 * Parses validated vocabulary content into the internal VocLab model.
 *
 * The parser reads the table header, converts each row into a resource object,
 * separates concepts from collections, builds inverse narrower/member
 * relations and identifies hierarchy root concepts.
 */
function parse_vocabulary_content(
    string $content,
    string $format,
    string $base_uri,
    array $namespaces = []
): array
{
	$format = strtolower($format);
	$delimiter = $format === 'tsv' ? "\t" : ',';

	$content = remove_parser_utf8_bom($content);
	$lines = preg_split("/\r\n|\n|\r/", $content);

	$resources = [];
	$concepts = [];
	$collections = [];

	// Collect entries across all resources to share blank-node identifiers.
	$other_property_entries = [];
	$other_property_owners = [];

	if ($lines === false || count($lines) === 0) {
		return empty_vocabulary_model($base_uri);
	}

	$non_empty_lines = [];

	foreach ($lines as $line) {
		if (trim($line) !== '') {
			$non_empty_lines[] = $line;
		}
	}

	if (count($non_empty_lines) === 0) {
		return empty_vocabulary_model($base_uri);
	}

	$raw_header = str_getcsv($non_empty_lines[0], $delimiter, '"', '');
	$raw_header = array_map('trim', $raw_header);

	$header = normalize_parser_vocabulary_header($raw_header);
	

	for ($i = 1; $i < count($non_empty_lines); $i++) {
		$values = str_getcsv($non_empty_lines[$i], $delimiter, '"', '');

		if (count($values) !== count($header)) {
			continue;
		}

		$row = [];

		foreach ($header as $column_index => $column_name) {
			$row[$column_name] = trim($values[$column_index]);
		}

		$resource_type = strtolower(trim($row['resource_type'] ?? ''));
		$code = trim($row['code'] ?? '');

		if ($code === '') {
			continue;
		}

		$resource = [
			'resource_type' => $resource_type,
			'code' => $code,
			'uri' => build_resource_uri($base_uri, $code),
			'prefLabel' => parse_lang_values($row['prefLabel'] ?? ''),
			'altLabel' => parse_lang_values($row['altLabel'] ?? ''),
			'hiddenLabel' => parse_lang_values($row['hiddenLabel'] ?? ''),
			'notation' => parse_lang_values($row['notation'] ?? ''),
			'definition' => parse_lang_values($row['definition'] ?? ''),
			'scopeNote' => parse_lang_values($row['scopeNote'] ?? ''),
			'broader' => parse_parser_code_list($row['broader'] ?? ''),
			'narrower' => [],
			'related' => parse_parser_code_list($row['related'] ?? ''),
			'memberOf' => parse_parser_code_list($row['memberOf'] ?? ''),
			'exactMatch' => parse_parser_code_list($row['exactMatch'] ?? ''),
			'closeMatch' => parse_parser_code_list($row['closeMatch'] ?? ''),
			'broadMatch' => parse_parser_code_list($row['broadMatch'] ?? ''),
			'narrowMatch' => parse_parser_code_list($row['narrowMatch'] ?? ''),
			'relatedMatch' => parse_parser_code_list($row['relatedMatch'] ?? ''),
			'members' => []		
		];

		// Collect additional properties without parsing each entry separately.
		$resource['otherProperties'] = [];

		$other_properties_text = trim(
			$row['otherProperties'] ?? ''
		);

		if ($other_properties_text !== '') {
			require_once __DIR__ . '/other_properties.php';

			foreach (
				voclab_split_other_properties($other_properties_text)
				as $property_entry
			) {
				$other_property_entries[] = $property_entry;
				$other_property_owners[] = $code;
			}
		}

		$resources[$code] = $resource;

		if ($resource_type === 'concept') {
			$concepts[] = $code;
		}

		if ($resource_type === 'collection') {
			$collections[] = $code;
		}
	}

	// Parse all entries in one document to preserve blank-node identity.
	if ($other_property_entries !== []) {
		$parsed_properties = voclab_parse_other_property_entries(
			$other_property_entries,
			$namespaces
		);

		foreach ($parsed_properties as $index => $property) {
			$owner_code = $other_property_owners[$index];
			$resources[$owner_code]['otherProperties'][] = $property;
		}
	}

	foreach ($resources as $code => $resource) {
		foreach ($resource['broader'] as $broader_code) {
			if (isset($resources[$broader_code])) {
				$resources[$broader_code]['narrower'][] = $code;
			}
		}

		foreach ($resource['memberOf'] as $collection_code) {
			if (!isset($resources[$collection_code])) {
				continue;
			}

			if (($resources[$collection_code]['resource_type'] ?? '') !== 'collection') {
				continue;
			}

			$resources[$collection_code]['members'][] = $code;
		}
	}

	foreach ($resources as $code => $resource) {
		$resources[$code]['narrower'] = array_values(array_unique($resource['narrower']));
		$resources[$code]['members'] = array_values(array_unique($resource['members']));
	}

	$hierarchy_roots = [];

	foreach ($concepts as $code) {
		if (!isset($resources[$code])) {
			continue;
		}

		if (count($resources[$code]['broader']) === 0) {
			$hierarchy_roots[] = $code;
		}
	}

	return [
		'base_uri' => $base_uri,
		'resources' => $resources,
		'concepts' => $concepts,
		'collections' => $collections,
		'hierarchy_roots' => $hierarchy_roots
	];
}


/**
 * Returns an empty vocabulary model for the given base URI.
 */
function empty_vocabulary_model(string $base_uri): array
{
	return [
		'base_uri' => $base_uri,
		'resources' => [],
		'concepts' => [],
		'collections' => [],
		'hierarchy_roots' => []
	];
}


/**
 * Builds the full resource URI from the vocabulary base URI and local code.
 *
 * If the base URI is empty, the code itself is returned. Otherwise, the code
 * is URL-encoded and appended to the base URI.
 */
function build_resource_uri(string $base_uri, string $code): string
{
	$base_uri = trim($base_uri);

	if ($base_uri === '') {
		return $code;
	}

	if (substr($base_uri, -1) !== '/' && substr($base_uri, -1) !== '#') {
		$base_uri .= '/';
	}

	return $base_uri . rawurlencode($code);
}


/**
 * Parses multilingual pipe-separated values using the value@language syntax.
 *
 * Values without a language tag are stored under an empty language key.
 */
function parse_lang_values(string $text): array
{
	$result = [];
	$items = parse_parser_pipe_list($text);

	foreach ($items as $item) {
		$last_at = strrpos($item, '@');

		if ($last_at === false) {
			$value = trim($item);
			$language = '';
		} else {
			$value = trim(substr($item, 0, $last_at));
			$language = strtolower(trim(substr($item, $last_at + 1)));
		}

		if ($value === '') {
			continue;
		}

		if (!isset($result[$language])) {
			$result[$language] = [];
		}

		$result[$language][] = $value;
	}

	return $result;
}


/**
 * Parses a pipe-separated list of resource codes.
 */
function parse_parser_code_list(string $text): array
{
	return parse_parser_pipe_list($text);
}


/**
 * Splits a pipe-separated field, decoding escaped pipes and backslashes.
 */
function parse_parser_pipe_list(string $text): array
{
    return voclab_multivalue_split($text);
}


/**
 * Removes an UTF-8 byte order mark from the beginning of the content.
 */
function remove_parser_utf8_bom(string $content): string
{
	if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
		return substr($content, 3);
	}

	return $content;
}


/**
 * Normalizes imported vocabulary column names to VocLab canonical names.
 *
 * Matching is case-insensitive. Unknown column names are preserved unchanged.
 */
function normalize_parser_vocabulary_header(array $header): array
{
	$canonical_columns = [
		'resource_type' => 'resource_type',
		'code' => 'code',
		'preflabel' => 'prefLabel',
		'altlabel' => 'altLabel',
		'hiddenlabel' => 'hiddenLabel',
		'notation' => 'notation',
		'definition' => 'definition',
		'scopenote' => 'scopeNote',
		'broader' => 'broader',
		'related' => 'related',
		'memberof' => 'memberOf',
		'exactmatch' => 'exactMatch',
		'closematch' => 'closeMatch',
		'broadmatch' => 'broadMatch',
		'narrowmatch' => 'narrowMatch',
		'relatedmatch' => 'relatedMatch',
		'otherproperties' => 'otherProperties'
	];

	$normalized = [];

	foreach ($header as $column_name) {
		$key = strtolower(trim($column_name));

		if (isset($canonical_columns[$key])) {
			$normalized[] = $canonical_columns[$key];
		} else {
			$normalized[] = trim($column_name);
		}
	}

	return $normalized;
}

