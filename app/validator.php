<?php

/**
 * Vocabulary validation utilities.
 *
 * This file validates uploaded vocabulary tables before they are stored or
 * exported. It checks the expected column structure, resource types, language
 * tagged values, duplicate codes, SKOS-like relationships, hierarchical
 * cycles, collection hierarchy cycles and URI/IRI/URN values.
 */

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/other_properties.php';
require_once __DIR__ . '/multivalue.php';


/**
 * Validates the full content of an uploaded vocabulary table.
 *
 * The function checks the table structure, validates row-level values, builds
 * an in-memory representation of the resources, verifies relationship targets,
 * detects hierarchical cycles, detects collection membership cycles, and
 * rejects associative relations between resources that belong to the same
 * hierarchical path.
 */
function validate_vocabulary_content(
    string $content,
    string $format,
    array $available_languages,
    array $context = []
): array
{
	$errors = [];
	$warnings = [];

    $error_details = [];
    $recorded_errors = 0;
    $error_resource_code = null;
    $error_field = null;

    /**
     * Records pending errors before changing their validation context.
     */
    $set_error_context = function (
        ?string $resource_code,
        ?string $field
    ) use (
        &$errors,
        &$error_details,
        &$recorded_errors,
        &$error_resource_code,
        &$error_field
    ): void {
        while ($recorded_errors < count($errors)) {
            $error_details[] = [
                'message' => $errors[$recorded_errors],
                'resource_code' => $error_resource_code,
                'field' => $error_field
            ];

            $recorded_errors++;
        }

        $error_resource_code = $resource_code;
        $error_field = $field;
    };

	// Define the exact column order expected by the VocLab vocabulary template.
	$expected_columns = [
		'resource_type',
		'code',
		'prefLabel',
		'altLabel',
		'hiddenLabel',
		'notation',
		'definition',
		'scopeNote',
		'broader',
		'related',
		'memberOf',
		'exactMatch',
		'closeMatch',
		'broadMatch',
		'narrowMatch',
		'relatedMatch'
	];

	// Restrict imported rows to the resource types supported by the application.
	$allowed_resource_types = [
		'concept',
		'collection',
		'conceptscheme'
	];

	$available_languages = normalize_languages_array($available_languages);

	// Parse the uploaded table before applying semantic validation rules.
	$parsed = parse_vocabulary_table($content, $format);

	if (!$parsed['success']) {
		return [
			'is_valid' => false,
			'errors' => $parsed['errors'],
			'warnings' => $warnings,
			'rows' => []
		];
	}

	$header = $parsed['header'];
	$rows = $parsed['rows'];

	// Accept legacy tables and tables with the optional final column.
	$extended_columns = array_merge(
		$expected_columns,
		['otherProperties']
	);

	if ($header !== $expected_columns && $header !== $extended_columns) {
		$errors[] = t('csv_wrong_header');
		$errors[] = t('csv_expected_header') . ': ' .
			implode(',', $extended_columns);
		$errors[] = t('csv_found_header') . ': ' .
			implode(',', $header);
	}

	// Collect identifiers and relationship data for cross-row validation.
	$codes = [];
	$resources = [];
	$broader_graph = [];
	$collection_graph = [];
	$related_relations = [];
	$concept_scheme_count = 0;

	// Validate individual rows and store normalized relationship information.
	foreach ($rows as $row) {
		$line_number = $row['_line_number'];

		$resource_type = strtolower(trim($row['resource_type'] ?? ''));
		$code = trim($row['code'] ?? '');
		$pref_label = trim($row['prefLabel'] ?? '');

        $set_error_context($code, 'resource_type');		

		// Only one explicit concept scheme is allowed per vocabulary.
		if ($resource_type === 'conceptscheme') {
			$concept_scheme_count++;

			if ($concept_scheme_count > 1) {
				$errors[] =
					validator_line($line_number) .
					': ' .
					t('csv_multiple_concept_schemes');
			}
		}


		if ($resource_type === '') {
			$errors[] = validator_line($line_number) . ': ' . t('csv_resource_type_empty');
		} elseif (!in_array($resource_type, $allowed_resource_types, true)) {
			$errors[] =
				validator_line($line_number) .
				': ' .
				t('csv_resource_type_invalid') .
				' "' . $resource_type . '". ' .
				validator_allowed_values() .
				': concept, collection, conceptscheme.';
		}

        $set_error_context($code, 'code');
		
		if ($code === '') {
			$errors[] = validator_line($line_number) . ': ' . t('csv_code_empty');
		} else {
			if (isset($codes[$code])) {
				$errors[] =
					validator_line($line_number) .
					': ' .
					t('csv_code_duplicated') .
					' "' . $code . '". ' .
					validator_already_appears_on_line($codes[$code]) .
					'.';
			} else {
				$codes[$code] = $line_number;
			}
		}

        $set_error_context($code, 'prefLabel');
		
		if ($pref_label === '') {
			$errors[] = validator_line($line_number) . ': ' . t('csv_preflabel_empty');
		} else {
			$pref_label_validation = validate_pref_label($pref_label, $available_languages, $line_number);

			foreach ($pref_label_validation['errors'] as $label_error) {
				$errors[] = $label_error;
			}
		}

		$language_fields = [
			'altLabel' => 'altLabel',
			'hiddenLabel' => 'hiddenLabel',
			'definition' => 'definition',
			'scopeNote' => 'scopeNote'
		];

		foreach ($language_fields as $field_name => $display_name) {
			$set_error_context($code, $field_name);
			$field_value = trim($row[$field_name] ?? '');

			if ($field_value === '') {
				continue;
			}

			$field_validation = validate_language_tagged_field(
				$field_value,
				$available_languages,
				$line_number,
				$display_name
			);

			foreach ($field_validation['errors'] as $field_error) {
				$errors[] = $field_error;
			}
		}

		// Validate external SKOS mapping relationships.
		$mapping_fields = [
			'exactMatch',
			'closeMatch',
			'broadMatch',
			'narrowMatch',
			'relatedMatch'
		];

		foreach ($mapping_fields as $field_name) {
            $set_error_context($code, $field_name);
			$mapping_values = parse_code_list($row[$field_name] ?? '');

			if (empty($mapping_values)) {
				continue;
			}

			// SKOS mapping properties are restricted to concepts.
			if ($resource_type !== 'concept') {

				$errors[] =
					validator_line($line_number) .
					': ' .
					$field_name .
					(current_interface_language() === 'en'
						? ' can only be used with concepts.'
						: ' solo puede utilizarse con conceptos.');

				continue;
			}

			// Mapping targets must be valid URIs, IRIs or URNs.
			foreach ($mapping_values as $mapping_value) {

				if (!is_valid_uri_iri_or_urn($mapping_value)) {

					$errors[] =
						validator_line($line_number) .
						': ' .
						$field_name .
						(current_interface_language() === 'en'
							? ' contains an invalid URI: '
							: ' contiene una URI no válida: ') .
						'"' . $mapping_value . '".';
				}
			}
		}

		if ($code !== '') {
			$resources[$code] = [
				'line_number' => $line_number,
				'resource_type' => $resource_type,
				'prefLabel' => $pref_label,
				'broader' => parse_code_list($row['broader'] ?? ''),
				'related' => parse_code_list($row['related'] ?? ''),
				'memberOf' => parse_code_list($row['memberOf'] ?? '')
			];
		}
	}

    $set_error_context(null, null);
	
	// Validate references between resources after all rows have been indexed.
	foreach ($resources as $code => $resource) {
		foreach (['broader', 'related'] as $property) {
            $set_error_context((string) $code, $property);
			$targets = $resource[$property];

			if ($targets === []) {
				continue;
			}

			$line = validator_line($resource['line_number']);

			if ($resource['resource_type'] !== 'concept') {
				$errors[] = $line . ': ' . $property . ' ' .
					t('csv_semantic_relation_requires_concept_source');

				continue;
			}

			foreach ($targets as $target_code) {
				if (!isset($resources[$target_code])) {
					$errors[] = $line . ': ' .
						t('csv_' . $property . '_missing_target') .
						' "' . $target_code . '".';

					continue;
				}

				if ($resources[$target_code]['resource_type'] !== 'concept') {
					$errors[] = $line . ': ' . $property . ' ' .
						t('csv_semantic_relation_requires_concept_target') .
						' "' . $target_code . '".';

					continue;
				}

				if ($property === 'broader') {
					$broader_graph[$code][] = $target_code;
				} else {
					$related_relations[] = [
						'source' => $code,
						'target' => $target_code,
						'line_number' => $resource['line_number']
					];
				}
			}
		}

        $set_error_context((string) $code, 'memberOf');
		
		foreach ($resource['memberOf'] as $target_code) {
			if (!isset($resources[$target_code])) {
				$errors[] =
					validator_line($resource['line_number']) .
					': ' .
					t('csv_memberof_missing_target') .
					' "' . $target_code . '".';

				continue;
			}

			if (($resources[$target_code]['resource_type'] ?? '') !== 'collection') {
				$errors[] =
					validator_line($resource['line_number']) .
					': ' .
					t('csv_memberof_must_point_to_collection') .
					' "' . $target_code . '".';

				continue;
			}

			if (($resource['resource_type'] ?? '') === 'collection') {
				$collection_graph[$code][] = $target_code;
			}
		}
	}

    $set_error_context(null, 'hierarchy');
	
	// Hierarchical broader relations must not contain cycles.
	$cycle_errors = detect_hierarchical_cycles($broader_graph, $resources);

	foreach ($cycle_errors as $cycle_error) {
		$errors[] = $cycle_error;
	}

    $set_error_context(null, 'memberOf');
	
	// Collection membership relations must not contain cycles.
	$collection_cycle_errors = detect_collection_cycles($collection_graph, $resources);

	foreach ($collection_cycle_errors as $collection_cycle_error) {
		$errors[] = $collection_cycle_error;
	}

	// Related resources should not be in the same direct hierarchical path.
	foreach ($related_relations as $relation) {
		$source = $relation['source'];
		$target = $relation['target'];

		$set_error_context((string) $source, 'related');

		if (are_in_same_hierarchical_path($source, $target, $broader_graph)) {
			$errors[] =
				validator_line($relation['line_number']) .
				': related ' .
				validator_between() .
				' ' .
				format_resource_reference_for_error($source, $resources) .
				' ' .
				validator_and() .
				' ' .
				format_resource_reference_for_error($target, $resources) .
				' ' .
				t('csv_related_same_hierarchical_path');
		}
	}

	// Additional RDF properties affect validation status, not form submission.
	$property_namespaces = null;

	foreach ($rows as $property_row) {

        $set_error_context(
            (string) ($property_row['code'] ?? ''),
            'otherProperties'
        );
	
		$property_text = trim(
			$property_row['otherProperties'] ?? ''
		);

		if ($property_text === '') {
			continue;
		}

		$property_number = 0;

		try {
			if ($property_namespaces === null) {
				$property_namespaces = voclab_get_namespaces(
					$context['settings'] ?? []
				);

				$own_prefix = $context['prefix'] ?? '';
				$own_base_uri = $context['base_uri'] ?? '';

				if ($own_prefix !== '' && $own_base_uri !== '') {
					$property_namespaces =
						voclab_other_properties_namespaces(
							$context['settings'] ?? [],
							$own_prefix,
							$own_base_uri
						);
				}
			}

			$property_entries = voclab_split_other_properties(
				$property_text
			);

			foreach ($property_entries as $property_entry) {
				$property_number++;

				$unknown_prefix = voclab_find_unknown_property_prefix(
					$property_entry,
					$property_namespaces
				);

				if ($unknown_prefix !== null) {
					$errors[] = sprintf(
						t('other_properties_validation_error'),
						(int) ($property_row['_line_number'] ?? 0),
						(string) ($property_row['code'] ?? ''),
						(string) $property_number,
						sprintf(
							t('other_properties_unknown_prefix'),
							$unknown_prefix
						)
					);

					continue;
				}

				try {
					voclab_parse_other_property(
						$property_entry,
						$property_namespaces
					);
				} catch (InvalidArgumentException $exception) {
					$errors[] = sprintf(
						t('other_properties_validation_error'),
						(int) ($property_row['_line_number'] ?? 0),
						(string) ($property_row['code'] ?? ''),
						(string) $property_number,
						$exception->getMessage()
					);
				}
			}
		} catch (InvalidArgumentException | UnexpectedValueException $exception) {
			$errors[] = sprintf(
				t('other_properties_validation_error'),
				(int) ($property_row['_line_number'] ?? 0),
				(string) ($property_row['code'] ?? ''),
				$property_number > 0
					? (string) $property_number
					: '—',
				$exception->getMessage()
			);
		}
	}


    $set_error_context(null, null);

    return [
        'is_valid' => count($errors) === 0,
        'errors' => $errors,
        'error_details' => $error_details,
        'warnings' => $warnings,
        'rows' => $rows
    ];
}


/**
 * Parses a vocabulary table from CSV or TSV content.
 *
 * The first row is treated as the header and normalized to VocLab canonical
 * column names. Each subsequent row is converted into an associative array
 * and keeps its original line number for error reporting.
 */
function parse_vocabulary_table(string $content, string $format): array
{
	$errors = [];
	$format = strtolower($format);

	if (!in_array($format, ['csv', 'tsv'], true)) {
		return [
			'success' => false,
			'errors' => [t('csv_format_not_recognized')],
			'header' => [],
			'rows' => []
		];
	}

	$delimiter = $format === 'tsv' ? "\t" : ',';

	// Remove a possible UTF-8 BOM before reading the header row.
	$content = remove_utf8_bom($content);
	$lines = preg_split("/\r\n|\n|\r/", $content);

	if ($lines === false || count($lines) === 0) {
		return [
			'success' => false,
			'errors' => [t('csv_empty_or_unreadable')],
			'header' => [],
			'rows' => []
		];
	}

	$non_empty_lines = [];

	foreach ($lines as $line) {
		if (trim($line) !== '') {
			$non_empty_lines[] = $line;
		}
	}

	if (count($non_empty_lines) === 0) {
		return [
			'success' => false,
			'errors' => [t('csv_no_data_lines')],
			'header' => [],
			'rows' => []
		];
	}

	// Read and normalize the header before validating individual rows.
	$raw_header = str_getcsv($non_empty_lines[0], $delimiter, '"', '');
	$raw_header = array_map('trim', $raw_header);

	$header = normalize_vocabulary_header($raw_header);

	$rows = [];
	$expected_count = count($header);

	for ($i = 1; $i < count($non_empty_lines); $i++) {
		$line_number = $i + 1;
		$values = str_getcsv($non_empty_lines[$i], $delimiter, '"', '');

		if (count($values) !== $expected_count) {
			$errors[] =
				validator_line($line_number) .
				': ' .
				t('csv_wrong_column_count') .
				' ' .
				validator_expected_found_columns($expected_count, count($values)) .
				'.';

			continue;
		}

		$row = [];

		foreach ($header as $column_index => $column_name) {
			$row[$column_name] = trim($values[$column_index]);
		}

		$row['_line_number'] = $line_number;
		$rows[] = $row;
	}

	return [
		'success' => count($errors) === 0,
		'errors' => $errors,
		'header' => $header,
		'rows' => $rows
	];
}


/**
 * Validates the prefLabel field for one resource.
 *
 * A preferred label must include language tags, use only available languages,
 * avoid duplicate languages, and contain at least one label in an available
 * vocabulary language.
 */
function validate_pref_label(string $pref_label, array $available_languages, int $line_number): array
{
	$errors = [];
	$labels = parse_language_tagged_values($pref_label);
	$languages_found = [];

	if (count($labels) === 0) {
		$errors[] = validator_line($line_number) . ': ' . t('csv_preflabel_without_language');

		return [
			'errors' => $errors
		];
	}

	foreach ($labels as $label) {
		if ($label['language'] === '') {
			$errors[] =
				validator_line($line_number) .
				': ' .
				t('csv_preflabel_without_language') .
				' "' . $label['value'] . '".';

			continue;
		}

		if (!in_array($label['language'], $available_languages, true)) {
			$errors[] =
				validator_line($line_number) .
				': ' .
				t('csv_preflabel_language_not_available') .
				' "' . $label['language'] . '".';
		}

		if (isset($languages_found[$label['language']])) {
			$errors[] =
				validator_line($line_number) .
				': ' .
				t('csv_preflabel_duplicate_language') .
				' "' . $label['language'] . '".';
		}

		$languages_found[$label['language']] = true;
	}

	$has_available_language = false;

	foreach (array_keys($languages_found) as $language) {
		if (in_array($language, $available_languages, true)) {
			$has_available_language = true;
			break;
		}
	}

	if (!$has_available_language) {
		$errors[] = validator_line($line_number) . ': ' . t('csv_preflabel_no_available_language');
	}

	return [
		'errors' => $errors
	];
}


/**
 * Validates a multilingual field that uses the value@language syntax.
 *
 * The function is used for altLabel, hiddenLabel, definition and scopeNote.
 */
function validate_language_tagged_field(
	string $field_value,
	array $available_languages,
	int $line_number,
	string $field_name
): array {
	$errors = [];
	$values = parse_language_tagged_values($field_value);

	foreach ($values as $value) {
		if ($value['language'] === '') {
			$errors[] =
				validator_line($line_number) .
				': ' .
				$field_name .
				' ' .
				t('csv_field_without_language') .
				' "' . $value['value'] . '".';

			continue;
		}

		if (!in_array($value['language'], $available_languages, true)) {
			$errors[] =
				validator_line($line_number) .
				': ' .
				$field_name .
				' ' .
				t('csv_field_language_not_available') .
				' "' . $value['language'] . '".';
		}
	}

	return [
		'errors' => $errors
	];
}


/**
 * Parses pipe-separated value@language items.
 *
 * The language tag is extracted from the last "@" character so values may
 * still contain the symbol earlier in the text.
 */
function parse_language_tagged_values(string $text): array
{
	$items = parse_pipe_list($text);
	$values = [];

	foreach ($items as $item) {
		$last_at = strrpos($item, '@');

		if ($last_at === false) {
			$values[] = [
				'value' => $item,
				'language' => ''
			];

			continue;
		}

		$value = trim(substr($item, 0, $last_at));
		$language = strtolower(trim(substr($item, $last_at + 1)));

		$values[] = [
			'value' => $value,
			'language' => $language
		];
	}

	return $values;
}


/**
 * Splits a pipe-separated field, decoding escaped pipes and backslashes.
 */
function parse_pipe_list(string $text): array
{
    return voclab_multivalue_split($text);
}


/**
 * Parses a pipe-separated list of resource codes.
 */
function parse_code_list(string $text): array
{
	return parse_pipe_list($text);
}


/**
 * Normalizes the list of vocabulary languages used during validation.
 */
function normalize_languages_array(array $languages): array
{
	$normalized = [];

	foreach ($languages as $language) {
		$language = strtolower(trim((string) $language));

		if ($language !== '') {
			$normalized[] = $language;
		}
	}

	$normalized = array_unique($normalized);

	return array_values($normalized);
}


/**
 * Removes an UTF-8 byte order mark from the beginning of a string.
 */
function remove_utf8_bom(string $content): string
{
	if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
		return substr($content, 3);
	}

	return $content;
}


/**
 * Detects cycles in the broader relationship graph.
 */
function detect_hierarchical_cycles(array $broader_graph, array $resources): array
{
	$errors = [];
	$visited = [];
	$stack = [];

	foreach (array_keys($resources) as $code) {
		detect_cycle_visit($code, $broader_graph, $visited, $stack, $errors, $resources);
	}

	return array_values(array_unique($errors));
}


/**
 * Detects cycles in the collection membership graph.
 */
function detect_collection_cycles(array $collection_graph, array $resources): array
{
	$errors = [];
	$visited = [];
	$stack = [];

	foreach (array_keys($resources) as $code) {
		if (($resources[$code]['resource_type'] ?? '') !== 'collection') {
			continue;
		}

		detect_collection_cycle_visit($code, $collection_graph, $visited, $stack, $errors, $resources);
	}

	return array_values(array_unique($errors));
}


/**
 * Recursive depth-first search helper used to detect hierarchical cycles.
 */
function detect_cycle_visit(
	string $code,
	array $broader_graph,
	array &$visited,
	array &$stack,
	array &$errors,
	array $resources
): void {
	if (isset($stack[$code])) {
		$stack_codes = array_keys($stack);
		$position = array_search($code, $stack_codes, true);

		if ($position === false) {
			$cycle_codes = $stack_codes;
		} else {
			$cycle_codes = array_slice($stack_codes, $position);
		}

		$cycle_codes[] = $code;

		$formatted_cycle = [];

		foreach ($cycle_codes as $cycle_code) {
			$formatted_cycle[] = format_resource_reference_for_error($cycle_code, $resources);
		}

		$errors[] = t('csv_hierarchical_cycle') . ' ' . implode(' → ', $formatted_cycle) . '.';

		return;
	}

	if (isset($visited[$code])) {
		return;
	}

	$visited[$code] = true;
	$stack[$code] = true;

	foreach ($broader_graph[$code] ?? [] as $parent_code) {
		detect_cycle_visit($parent_code, $broader_graph, $visited, $stack, $errors, $resources);
	}

	unset($stack[$code]);
}


/**
 * Recursive depth-first search helper used to detect collection membership cycles.
 */
function detect_collection_cycle_visit(
	string $code,
	array $collection_graph,
	array &$visited,
	array &$stack,
	array &$errors,
	array $resources
): void {
	if (isset($stack[$code])) {
		$stack_codes = array_keys($stack);
		$position = array_search($code, $stack_codes, true);

		if ($position === false) {
			$cycle_codes = $stack_codes;
		} else {
			$cycle_codes = array_slice($stack_codes, $position);
		}

		$cycle_codes[] = $code;

		$formatted_cycle = [];

		foreach ($cycle_codes as $cycle_code) {
			$formatted_cycle[] = format_resource_reference_for_error($cycle_code, $resources);
		}

		$errors[] = t('csv_collection_cycle') . ' ' . implode(' → ', $formatted_cycle) . '.';

		return;
	}

	if (isset($visited[$code])) {
		return;
	}

	$visited[$code] = true;
	$stack[$code] = true;

	foreach ($collection_graph[$code] ?? [] as $parent_code) {
		detect_collection_cycle_visit($parent_code, $collection_graph, $visited, $stack, $errors, $resources);
	}

	unset($stack[$code]);
}


/**
 * Formats a resource reference for human-readable validation errors.
 *
 * The formatted reference includes the preferred label when available, the
 * resource code and the original line number.
 */
function format_resource_reference_for_error(string $code, array $resources): string
{
	if (!isset($resources[$code])) {
		return '[' . validator_element_code_label() . ': ' . $code . ']';
	}

	$resource = $resources[$code];
	$label = get_first_pref_label_for_error($resource);
	$line_number = $resource['line_number'] ?? '?';

	if ($label === '') {
		return '[' . validator_element_code_label() . ': ' . $code . ', ' . validator_line_label() . ' ' . $line_number . ']';
	}

	return '"' . $label . '" [' . validator_element_code_label() . ': ' . $code . ', ' . validator_line_label() . ' ' . $line_number . ']';
}


/**
 * Extracts the first preferred label value for error messages.
 */
function get_first_pref_label_for_error(array $resource): string
{
	$pref_label_text = '';

	if (isset($resource['prefLabel'])) {
		$pref_label_text = (string) $resource['prefLabel'];
	}

	if ($pref_label_text === '') {
		return '';
	}

	$labels = parse_language_tagged_values($pref_label_text);

	if (count($labels) === 0) {
		return '';
	}

	return $labels[0]['value'];
}


/**
 * Checks whether two resources belong to the same hierarchical path.
 */
function are_in_same_hierarchical_path(string $code_a, string $code_b, array $broader_graph): bool
{
	if ($code_a === $code_b) {
		return true;
	}

	if (is_ancestor_or_descendant($code_a, $code_b, $broader_graph)) {
		return true;
	}

	if (is_ancestor_or_descendant($code_b, $code_a, $broader_graph)) {
		return true;
	}

	return false;
}


/**
 * Checks whether one resource is an ancestor of another through broader links.
 */
function is_ancestor_or_descendant(string $child, string $possible_ancestor, array $broader_graph): bool
{
	$visited = [];
	$stack = [$child];

	while (count($stack) > 0) {
		$current = array_pop($stack);

		if (isset($visited[$current])) {
			continue;
		}

		$visited[$current] = true;

		foreach ($broader_graph[$current] ?? [] as $parent) {
			if ($parent === $possible_ancestor) {
				return true;
			}

			$stack[] = $parent;
		}
	}

	return false;
}


/**
 * Validates whether a value has an acceptable URI, IRI or URN structure.
 *
 * HTTP and HTTPS values receive additional URL parsing checks, while URNs are
 * validated with a dedicated pattern.
 */
function is_valid_uri_iri_or_urn(string $value): bool
{
	$value = trim($value);

	if ($value === '') {
		return false;
	}

	if (preg_match('/[\x00-\x20]/u', $value)) {
		return false;
	}

	if (!preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $value)) {
		return false;
	}

	$scheme = strtolower(substr($value, 0, strpos($value, ':')));

	if ($scheme === 'urn') {
		return is_valid_urn($value);
	}

	if ($scheme === 'http' || $scheme === 'https') {
		return is_valid_http_iri($value);
	}

	return true;
}


/**
 * Validates the basic structure of a URN value.
 */
function is_valid_urn(string $value): bool
{
	return preg_match('/^urn:[A-Za-z0-9][A-Za-z0-9-]{0,31}:.+$/u', $value) === 1;
}


/**
 * Validates the basic structure of an HTTP or HTTPS IRI.
 */
function is_valid_http_iri(string $value): bool
{
	$parts = parse_url($value);

	if ($parts === false) {
		return false;
	}

	if (empty($parts['scheme']) || empty($parts['host'])) {
		return false;
	}

	$scheme = strtolower($parts['scheme']);

	if ($scheme !== 'http' && $scheme !== 'https') {
		return false;
	}

	return true;
}


/**
 * Normalizes imported column names to the canonical VocLab header.
 *
 * Matching is case-insensitive, while unknown column names are preserved so
 * header validation can still report the actual imported values.
 */
function normalize_vocabulary_header(array $header): array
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


function validator_line(int|string $line_number): string
{
	return validator_line_label() . ' ' . $line_number;
}


function validator_line_label(): string
{
	return current_interface_language() === 'en' ? 'Line' : 'Línea';
}


function validator_element_code_label(): string
{
	return current_interface_language() === 'en' ? 'element code' : 'código del elemento';
}


function validator_allowed_values(): string
{
	return current_interface_language() === 'en' ? 'Allowed values' : 'Valores permitidos';
}


function validator_already_appears_on_line(int|string $line_number): string
{
	if (current_interface_language() === 'en') {
		return 'It already appears on line ' . $line_number;
	}

	return 'Ya aparece en la línea ' . $line_number;
}


function validator_expected_found_columns(int $expected, int $found): string
{
	if (current_interface_language() === 'en') {
		return 'Expected ' . $expected . ' columns and found ' . $found;
	}

	return 'Se esperaban ' . $expected . ' columnas y se han encontrado ' . $found;
}


function validator_between(): string
{
	return current_interface_language() === 'en' ? 'between' : 'entre';
}


function validator_and(): string
{
	return current_interface_language() === 'en' ? 'and' : 'y';
}