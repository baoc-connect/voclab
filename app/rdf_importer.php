<?php

/**
 * RDF vocabulary import utilities.
 *
 * This module converts RDF vocabularies into the
 * internal VocLab CSV format.
 */

require_once __DIR__ . '/../assets/vendor/hardf/autoload.php';
require_once __DIR__ . '/vocabulary_parser.php';
require_once __DIR__ . '/multivalue.php';
require_once __DIR__ . '/vocabulary_settings.php';

use pietercolpaert\hardf\TriGParser;
use pietercolpaert\hardf\RdfXmlParser;
use pietercolpaert\hardf\Util;



/**
 * Parses RDF content using Hardf.
 *
 * Supported formats: Turtle, N-Triples and RDF/XML.
 */
function rdf_import_parse(
    string $content,
    string $format,
    ?callable $prefix_callback = null
): array
{
	$formats = [
		'ttl' => 'Turtle',
		'turtle' => 'Turtle',
		'nt' => 'N-Triples',
		'ntriples' => 'N-Triples',
		'n-triples' => 'N-Triples',
		'rdf' => 'RDF/XML',
		'xml' => 'RDF/XML',
		'rdfxml' => 'RDF/XML',
		'rdf/xml' => 'RDF/XML',
		'rdf-xml' => 'RDF/XML',
		'application/rdf+xml' => 'RDF/XML'
	];

	$format = strtolower(trim($format));

	if (!isset($formats[$format])) {
		throw new InvalidArgumentException(
			'Unsupported RDF format.'
		);
	}

	// RDF/XML uses its own parser.
	if ($formats[$format] === 'RDF/XML') {

		$parser = new RdfXmlParser();

		return $parser->parse($content, null, $prefix_callback);
	}

	// Initialize a single incremental RDF parser.
	$parser = new TriGParser(
		['format' => $formats[$format]],
		null,
		$prefix_callback
	);

	$triples = [];
	$chunk_size = 16384;
	$content_length = strlen($content);
	$offset = 0;

	// Parse Turtle and N-Triples in bounded chunks.
	while ($offset < $content_length) {

		$end = min(
			$offset + $chunk_size,
			$content_length
		);

		// Extend the chunk to the next line boundary.
		if ($end < $content_length) {

			$newline = strpos($content, "\n", $end);

			$end = $newline !== false
				? $newline + 1
				: $content_length;
		}

		$chunk = substr(
			$content,
			$offset,
			$end - $offset
		);

		$offset = $end;

		$parsed = $parser->parseChunk(
			$chunk,
			$offset >= $content_length
		);

		foreach ($parsed as $triple) {
			$triples[] = $triple;
		}
	}

	// Finalize empty documents.
	if ($content_length === 0) {
		return $parser->parseChunk('', true);
	}

	return $triples;
}


/**
 * Indexes RDF resources by subject and predicate.
 */
function rdf_import_index_resources(array $triples): array
{
	$resources = [];

	foreach ($triples as $triple) {
		$subject = $triple['subject'];
		$predicate = $triple['predicate'];
		$object = $triple['object'];

		if (!isset($resources[$subject])) {
			$resources[$subject] = [];
		}

		if (!isset($resources[$subject][$predicate])) {
			$resources[$subject][$predicate] = [];
		}

		$resources[$subject][$predicate][] = $object;
	}

	return $resources;
}


/**
 * Identifies resources belonging to supported SKOS classes.
 */
function rdf_import_identify_resources(array $resources): array
{
	$rdf_type = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$result = [
		'schemes' => [],
		'concepts' => [],
		'collections' => [],
		'ordered_collections' => []
	];

	foreach ($resources as $uri => $properties) {
		$types = $properties[$rdf_type] ?? [];

		if (in_array($skos . 'ConceptScheme', $types, true)) {
			$result['schemes'][] = $uri;
		}

		if (in_array($skos . 'Concept', $types, true)) {
			$result['concepts'][] = $uri;
		}

		if (in_array($skos . 'OrderedCollection', $types, true)) {
			$result['ordered_collections'][] = $uri;
		} elseif (in_array($skos . 'Collection', $types, true)) {
			$result['collections'][] = $uri;
		}
	}

	return $result;
}


/**
 * Selects the first concept scheme and its associated concepts.
 *
 * Explicitly deprecated concepts are excluded from the import.
 */
function rdf_import_select_resources(
	array $resources,
	array $identified
): array
{
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$warnings = [];
	$schemes = $identified['schemes'];
	$selected_scheme = $schemes[0] ?? null;
	$discarded_schemes = array_slice($schemes, 1);

	$selected_concepts = [];
	$discarded_concepts = [];
	$deprecated_concepts = [];
	$top_concept_schemes = [];

	// Index inverse top concept relationships.
	foreach ($schemes as $scheme) {
		$top_concepts =
			$resources[$scheme][$skos . 'hasTopConcept'] ?? [];

		foreach ($top_concepts as $concept) {
			$top_concept_schemes[$concept][] = $scheme;
		}
	}

	// Select concepts according to scheme membership.
	foreach ($identified['concepts'] as $concept) {

		$memberships = array_merge(
			$resources[$concept][$skos . 'inScheme'] ?? [],
			$resources[$concept][$skos . 'topConceptOf'] ?? [],
			$top_concept_schemes[$concept] ?? []
		);

		$memberships = array_unique($memberships);

		if (
			$selected_scheme === null ||
			empty($memberships) ||
			in_array($selected_scheme, $memberships, true)
		) {

			// Exclude explicitly deprecated concepts.
			if (rdf_import_is_deprecated(
				$resources[$concept] ?? []
			)) {

				$deprecated_concepts[] = $concept;

				continue;
			}

			$selected_concepts[] = $concept;

		} else {

			$discarded_concepts[] = $concept;
		}
	}

	// Report missing concept scheme.
	if ($selected_scheme === null) {
		$warnings[] = [
			'key' => 'rdf_import_scheme_missing',
			'params' => []
		];
	}

	// Report discarded concept schemes.
	if (!empty($discarded_schemes)) {
		$warnings[] = [
			'key' => 'rdf_import_schemes_discarded',
			'params' => [
				'count' => count($discarded_schemes)
			]
		];
	}

	// Report concepts discarded due to scheme membership.
	if (!empty($discarded_concepts)) {
		$warnings[] = [
			'key' => 'rdf_import_concepts_discarded',
			'params' => [
				'count' => count($discarded_concepts)
			]
		];
	}

	// Report deprecated concepts.
	if (!empty($deprecated_concepts)) {
		$warnings[] = [
			'key' => 'rdf_import_deprecated_concepts_discarded',
			'params' => [
				'count' => count($deprecated_concepts)
			]
		];
	}

	return [
		'scheme' => $selected_scheme,
		'concepts' => $selected_concepts,
		'collections' => $identified['collections'],
		'ordered_collections' => $identified['ordered_collections'],
		'discarded_schemes' => $discarded_schemes,
		'discarded_concepts' => $discarded_concepts,
		'deprecated_concepts' => $deprecated_concepts,
		'warnings' => $warnings
	];
}


/**
 * Extracts a candidate resource code from an RDF URI.
 */
function rdf_import_extract_code(string $uri): string
{
	// Blank nodes require a generated code.
	if (str_starts_with($uri, '_:')) {
		return '';
	}

	$code = '';

	// Extract the fragment identifier when available.
	$fragment = strrpos($uri, '#');

	if ($fragment !== false) {
		$code = substr($uri, $fragment + 1);
	} else {
		$path = parse_url($uri, PHP_URL_PATH);

		if (is_string($path) && $path !== '') {
			$position = strrpos($path, '/');

			$code = $position !== false
				? substr($path, $position + 1)
				: $path;

			// Support URNs and other colon-separated identifiers.
			if (!str_contains($path, '/')) {
				$position = strrpos($code, ':');

				if ($position !== false) {
					$code = substr($code, $position + 1);
				}
			}
		}
	}

	// Decode percent-encoded characters.
	return trim(rawurldecode($code));
}


/**
 * Normalizes a resource code for the VocLab CSV format.
 */
function rdf_import_normalize_code(string $code): string
{
	// Replace control characters and the internal value separator.
	$code = preg_replace(
		'/[\x00-\x1F\x7F|]+/u',
		'_',
		$code
	) ?? '';

	return trim($code);
}


/**
 * Generates unique resource codes and builds the URI-to-code mapping.
 */
function rdf_import_generate_codes(array $selected): array
{
	$uri_to_code = [];
	$used_codes = [];
	$warnings = [];

	$generated_count = 0;
	$normalized_count = 0;
	$duplicated_count = 0;

	$resources = [];

	// Process the selected concept scheme first.
	if ($selected['scheme'] !== null) {
		$resources[$selected['scheme']] = 'scheme';
	} else {
		// Reserve a code for the automatically generated scheme.
		$used_codes['scheme'] = true;
	}

	foreach ($selected['concepts'] as $uri) {
		$resources[$uri] ??= 'concept';
	}

	foreach ($selected['collections'] as $uri) {
		$resources[$uri] ??= 'collection';
	}

	foreach ($selected['ordered_collections'] as $uri) {
		$resources[$uri] ??= 'collection';
	}

	$counters = [
		'scheme' => 0,
		'concept' => 0,
		'collection' => 0
	];

	foreach ($resources as $uri => $type) {

		$original_code = rdf_import_extract_code($uri);
		$code = rdf_import_normalize_code($original_code);

		// Generate a code when no usable identifier exists.
		if ($code === '') {
			do {
				$counters[$type]++;

				$code = $type . '_' . $counters[$type];

			} while (isset($used_codes[$code]));

			$generated_count++;

		} elseif ($code !== $original_code) {
			$normalized_count++;
		}

		// Resolve duplicated codes.
		if (isset($used_codes[$code])) {
			$base_code = $code;
			$suffix = 2;

			do {
				$code = $base_code . '_' . $suffix;
				$suffix++;

			} while (isset($used_codes[$code]));

			$duplicated_count++;
		}

		$used_codes[$code] = true;
		$uri_to_code[$uri] = $code;
	}

	if ($generated_count > 0) {
		$warnings[] = [
			'key' => 'rdf_import_codes_generated',
			'params' => [
				'count' => $generated_count
			]
		];
	}

	if ($normalized_count > 0) {
		$warnings[] = [
			'key' => 'rdf_import_codes_normalized',
			'params' => [
				'count' => $normalized_count
			]
		];
	}

	if ($duplicated_count > 0) {
		$warnings[] = [
			'key' => 'rdf_import_codes_duplicated',
			'params' => [
				'count' => $duplicated_count
			]
		];
	}

	return [
		'uri_to_code' => $uri_to_code,
		'scheme_code' => $selected['scheme'] !== null
			? $uri_to_code[$selected['scheme']]
			: 'scheme',
		'warnings' => $warnings
	];
}



/**
 * Normalizes literal values for the VocLab CSV format.
 */
function rdf_import_normalize_literal_value(
	string $value,
	string $language,
	array &$issues
): string
{
	$original_value = $value;

	// Replace line breaks with spaces.
	$value = preg_replace(
		'/\r\n|\r|\n/u',
		' ',
		$value
	) ?? '';

	// Replace control characters.
	$value = preg_replace(
		'/[\x00-\x1F\x7F]/u',
		' ',
		$value
	) ?? '';

	// Prevent untagged values from being interpreted as
	// multilingual values by the VocLab parser.
	if ($language === '') {
		$value = str_replace('@', '＠', $value);
	}

	$value = trim($value);

	if ($value !== $original_value) {
		$issues['literals_normalized'] =
			($issues['literals_normalized'] ?? 0) + 1;
	}

	return $value;
}


/**
 * Converts an RDF literal into a VocLab multilingual value.
 */
function rdf_import_literal(
	string $object,
	array &$issues
): ?string
{
	// Only literal objects are supported.
	if (!Util::isLiteral($object)) {
		$issues['non_literal_values'] =
			($issues['non_literal_values'] ?? 0) + 1;

		return null;
	}

	$value = (string) Util::getLiteralValue($object);
	$language = Util::getLiteralLanguage($object);
	$datatype = Util::getLiteralType($object);

	// Report datatypes that cannot be preserved.
	if (
		$datatype !== Util::XSDSTRING &&
		$datatype !== Util::RDFLANGSTRING &&
		$datatype !== Util::RDFDIRLANGSTRING
	) {
		$issues['datatypes_discarded'] =
			($issues['datatypes_discarded'] ?? 0) + 1;
	}

	// RDF 1.2 text direction is not supported by VocLab.
	if ($datatype === Util::RDFDIRLANGSTRING) {
		$issues['literal_directions_discarded'] =
			($issues['literal_directions_discarded'] ?? 0) + 1;
	}

	$value = rdf_import_normalize_literal_value(
		$value,
		$language,
		$issues
	);

	// Discard empty literal values.
	if ($value === '') {
		$issues['empty_literals_discarded'] =
			($issues['empty_literals_discarded'] ?? 0) + 1;

		return null;
	}

	// Append the language tag when available.
	if ($language !== '') {
		return $value . '@' . $language;
	}

	return $value;
}


/**
 * Converts multiple RDF literals into a VocLab CSV field.
 */
function rdf_import_literal_values(
	array $objects,
	array &$issues
): string
{
	$values = [];

	foreach ($objects as $object) {
		$value = rdf_import_literal($object, $issues);

		if ($value !== null) {
			$values[] = $value;
		}
	}

	// Remove duplicated values.
	$values = array_values(array_unique($values));

	return voclab_multivalue_join($values);
}


/**
 * Reads the members of an RDF list.
 *
 * Detects circular and malformed list structures.
 */
function rdf_import_read_list(
	string $head,
	array $resources,
	array &$issues
): array
{
	$rdf = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';

	$members = [];
	$visited = [];
	$current = $head;

	while ($current !== $rdf . 'nil') {

		// Detect circular lists.
		if (isset($visited[$current])) {
			$issues['circular_lists'] =
				($issues['circular_lists'] ?? 0) + 1;

			return [];
		}

		$visited[$current] = true;

		// Check that the list node exists.
		if (!isset($resources[$current])) {
			$issues['malformed_lists'] =
				($issues['malformed_lists'] ?? 0) + 1;

			return [];
		}

		$properties = $resources[$current];

		$first = array_values(array_unique(
			$properties[$rdf . 'first'] ?? []
		));

		$rest = array_values(array_unique(
			$properties[$rdf . 'rest'] ?? []
		));

		// Each list node must contain exactly one
		// rdf:first and one rdf:rest value.
		if (count($first) !== 1 || count($rest) !== 1) {
			$issues['malformed_lists'] =
				($issues['malformed_lists'] ?? 0) + 1;

			return [];
		}

		$members[] = $first[0];
		$current = $rest[0];
	}

	return $members;
}


/**
 * Extracts members from regular and ordered SKOS collections.
 */
function rdf_import_collection_members(
	string $uri,
	array $resources,
	array &$issues
): array
{
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$properties = $resources[$uri] ?? [];

	// Retrieve directly declared collection members.
	$members = $properties[$skos . 'member'] ?? [];

	// Retrieve members from RDF lists.
	$lists = array_unique(
		$properties[$skos . 'memberList'] ?? []
	);

	foreach ($lists as $head) {

		$list_members = rdf_import_read_list(
			$head,
			$resources,
			$issues
		);

		foreach ($list_members as $member) {
			$members[] = $member;
		}
	}

	// Remove duplicated members.
	return array_values(array_unique($members));
}



/**
 * Builds an inverse index of collection memberships.
 */
function rdf_import_index_memberships(
	array $selected,
	array $resources,
	array &$issues
): array
{
	$memberships = [];

	// Both collection types are handled identically.
	$collections = array_values(array_unique(array_merge(
		$selected['collections'],
		$selected['ordered_collections']
	)));

	foreach ($collections as $collection) {

		$members = rdf_import_collection_members(
			$collection,
			$resources,
			$issues
		);

		foreach ($members as $member) {

			if (!isset($memberships[$member])) {
				$memberships[$member] = [];
			}

			$memberships[$member][] = $collection;
		}
	}

	// Remove duplicated collection memberships.
	foreach ($memberships as $member => $collections) {
		$memberships[$member] = array_values(
			array_unique($collections)
		);
	}

	return $memberships;
}



/**
 * Builds an index of direct hierarchical relationships.
 *
 * Both broader and narrower statements are normalized
 * into broader relationships.
 */
function rdf_import_index_broader(
	array $selected,
	array $resources,
	array &$issues
): array
{
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$broader = [];

	$concepts = array_fill_keys(
		$selected['concepts'],
		true
	);

	foreach ($selected['concepts'] as $uri) {

		$properties = $resources[$uri] ?? [];

		// Process direct broader relationships.
		foreach (
			$properties[$skos . 'broader'] ?? []
			as $target
		) {
			if (!isset($concepts[$target])) {
				$issues['broader_discarded'] =
					($issues['broader_discarded'] ?? 0) + 1;

				continue;
			}

			$broader[$uri][$target] = true;
		}

		// Convert narrower into inverse broader relationships.
		foreach (
			$properties[$skos . 'narrower'] ?? []
			as $target
		) {
			if (!isset($concepts[$target])) {
				$issues['narrower_discarded'] =
					($issues['narrower_discarded'] ?? 0) + 1;

				continue;
			}

			$broader[$target][$uri] = true;
		}
	}

	// Convert relationship sets into URI lists.
	foreach ($broader as $uri => $targets) {
		$broader[$uri] = array_keys($targets);
	}

	return $broader;
}



/**
 * Builds an index of associative relationships.
 *
 * Since skos:related is symmetric, each pair of concepts
 * is stored only once, preserving the first direction found.
 */
function rdf_import_index_related(
	array $selected,
	array $resources,
	array &$issues
): array
{
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$related = [];

	$concepts = array_fill_keys(
		$selected['concepts'],
		true
	);

	foreach ($selected['concepts'] as $uri) {

		$properties = $resources[$uri] ?? [];

		foreach (
			$properties[$skos . 'related'] ?? []
			as $target
		) {
			if (!isset($concepts[$target])) {
				$issues['related_discarded'] =
					($issues['related_discarded'] ?? 0) + 1;

				continue;
			}

			// Skip relationships already stored in either direction.
			if (
				isset($related[$uri][$target]) ||
				isset($related[$target][$uri])
			) {
				continue;
			}

			$related[$uri][$target] = true;
		}
	}

	// Convert relationship sets into URI lists.
	foreach ($related as $uri => $targets) {
		$related[$uri] = array_keys($targets);
	}

	return $related;
}


/**
 * Extracts SKOS mapping relationships for a concept.
 *
 * Each mapping property is preserved independently.
 * Only IRI targets without the internal CSV separator are accepted.
 */
function rdf_import_mapping_values(
	string $uri,
	string $property,
	array $resources,
	array &$issues
): string
{
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$properties = $resources[$uri] ?? [];
	$targets = array_unique(
		$properties[$skos . $property] ?? []
	);

	$values = [];

	foreach ($targets as $target) {

		if (
			!Util::isIRI($target) ||
			str_contains($target, '|')
		) {
			$issues['equivalences_discarded'] =
				($issues['equivalences_discarded'] ?? 0) + 1;

			continue;
		}

		$values[$target] = true;
	}

	return voclab_multivalue_join(array_keys($values));
}



/**
 * Converts internal resource URIs into VocLab codes.
 */
function rdf_import_relation_codes(
	array $uris,
	array $uri_to_code,
	array &$issues,
	string $issue_key = 'unresolved_relations'
): string
{
	$codes = [];

	foreach (array_unique($uris) as $uri) {

		if (!isset($uri_to_code[$uri])) {

			$issues[$issue_key] =
				($issues[$issue_key] ?? 0) + 1;

			continue;
		}

		$codes[] = $uri_to_code[$uri];
	}

	return voclab_multivalue_join(array_unique($codes));
}



/**
 * Filters collections according to their importable members.
 *
 * Originally empty collections are preserved.
 * Nested collections are resolved iteratively.
 */
function rdf_import_filter_collections(
	array $selected,
	array $resources,
	array &$issues
): array
{
	$collections = array_values(array_unique(array_merge(
		$selected['collections'],
		$selected['ordered_collections']
	)));

	$concepts = array_fill_keys(
		$selected['concepts'],
		true
	);

	$members = [];
	$valid_collections = [];

	// Extract members and identify directly importable collections.
	foreach ($collections as $uri) {

		$members[$uri] = rdf_import_collection_members(
			$uri,
			$resources,
			$issues
		);

		// Preserve empty collections.
		if (empty($members[$uri])) {
			$valid_collections[$uri] = true;
			continue;
		}

		// Preserve collections containing imported concepts.
		foreach ($members[$uri] as $member) {
			if (isset($concepts[$member])) {
				$valid_collections[$uri] = true;
				break;
			}
		}
	}

	// Resolve nested collections.
	do {
		$changed = false;

		foreach ($collections as $uri) {

			if (isset($valid_collections[$uri])) {
				continue;
			}

			foreach ($members[$uri] as $member) {

				if (isset($valid_collections[$member])) {
					$valid_collections[$uri] = true;
					$changed = true;
					break;
				}
			}
		}

	} while ($changed);

	// Identify discarded collections.
	$discarded = [];

	foreach ($collections as $uri) {
		if (!isset($valid_collections[$uri])) {
			$discarded[] = $uri;
		}
	}

	// Filter regular collections.
	$selected['collections'] = array_values(array_filter(
		$selected['collections'],
		function ($uri) use ($valid_collections) {
			return isset($valid_collections[$uri]);
		}
	));

	// Filter ordered collections.
	$selected['ordered_collections'] = array_values(array_filter(
		$selected['ordered_collections'],
		function ($uri) use ($valid_collections) {
			return isset($valid_collections[$uri]);
		}
	));

	$selected['discarded_collections'] = $discarded;

	if (!empty($discarded)) {
		$issues['collections_discarded'] = count($discarded);
	}

	if (!empty($selected['ordered_collections'])) {
		$issues['ordered_collections_converted'] =
			count($selected['ordered_collections']);
	}

	return $selected;
}


/**
 * Identifies RDF properties not supported by the VocLab model.
 */
function rdf_import_discarded_properties(
	array $selected,
	array $resources
): array
{
	$rdf = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$supported = array_fill_keys([
		$rdf . 'type',
		$skos . 'prefLabel',
		$skos . 'altLabel',
		$skos . 'hiddenLabel',
		$skos . 'notation',
		$skos . 'definition',
		$skos . 'scopeNote',
		$skos . 'broader',
		$skos . 'narrower',
		$skos . 'related',
		$skos . 'member',
		$skos . 'memberList',
		$skos . 'inScheme',
		$skos . 'hasTopConcept',
		$skos . 'topConceptOf',
		$skos . 'exactMatch',
		$skos . 'closeMatch',
		$skos . 'broadMatch',
		$skos . 'narrowMatch',
		$skos . 'relatedMatch'
	], true);

	$uris = array_merge(
		$selected['concepts'],
		$selected['collections'],
		$selected['ordered_collections']
	);

	if ($selected['scheme'] !== null) {
		array_unshift($uris, $selected['scheme']);
	}

	$uris = array_unique($uris);
	$discarded = [];

	foreach ($uris as $uri) {

		$properties = $resources[$uri] ?? [];

		foreach ($properties as $predicate => $objects) {

			if (isset($supported[$predicate])) {
				continue;
			}

			$discarded[$predicate] =
				($discarded[$predicate] ?? 0) +
				count(array_unique($objects));
		}
	}

	// Sort properties by occurrence count.
	arsort($discarded);

	return $discarded;
}


/**
 * Identifies additional RDF classes that cannot be preserved.
 */
function rdf_import_discarded_classes(
	array $selected,
	array $resources
): array
{
	$rdf_type =
		'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';

	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$supported = array_fill_keys([
		$skos . 'ConceptScheme',
		$skos . 'Concept',
		$skos . 'Collection',
		$skos . 'OrderedCollection'
	], true);

	$uris = array_merge(
		$selected['concepts'],
		$selected['collections'],
		$selected['ordered_collections']
	);

	if ($selected['scheme'] !== null) {
		array_unshift($uris, $selected['scheme']);
	}

	$discarded = [];

	foreach (array_unique($uris) as $uri) {

		$types = array_unique(
			$resources[$uri][$rdf_type] ?? []
		);

		foreach ($types as $type) {

			if (isset($supported[$type])) {
				continue;
			}

			$discarded[$type] =
				($discarded[$type] ?? 0) + 1;
		}
	}

	arsort($discarded);

	return $discarded;
}



/**
 * Returns the columns of the VocLab CSV format.
 */
function rdf_import_csv_columns(): array
{
	return [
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
		'relatedMatch',
		'otherProperties'
	];
}


/**
 * Creates an empty VocLab CSV row.
 */
function rdf_import_empty_row(
	string $type,
	string $code
): array
{
	$row = array_fill_keys(
		rdf_import_csv_columns(),
		''
	);

	$row['resource_type'] = $type;
	$row['code'] = $code;

	return $row;
}


/**
 * Builds a VocLab CSV row from an RDF resource.
 */
function rdf_import_resource_row(
	string $uri,
	string $type,
	array $resources,
	array $uri_to_code,
	array $broader,
	array $related,
	array $memberships,
	array &$issues
): array
{
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$row = rdf_import_empty_row(
		$type,
		$uri_to_code[$uri]
	);

	$properties = $resources[$uri] ?? [];

	// Import supported literal properties.
	$literal_properties = [
		'prefLabel',
		'altLabel',
		'hiddenLabel',
		'notation',
		'definition',
		'scopeNote'
	];

	foreach ($literal_properties as $property) {

		$row[$property] = rdf_import_literal_values(
			$properties[$skos . $property] ?? [],
			$issues
		);
	}

	// Hierarchical and associative concept relationships.
	if ($type === 'concept') {

		$row['broader'] = rdf_import_relation_codes(
			$broader[$uri] ?? [],
			$uri_to_code,
			$issues
		);

		$row['related'] = rdf_import_relation_codes(
			$related[$uri] ?? [],
			$uri_to_code,
			$issues
		);
	}

	// Concepts and collections can belong to collections.
	if ($type === 'concept' || $type === 'collection') {

		$row['memberOf'] = rdf_import_relation_codes(
			$memberships[$uri] ?? [],
			$uri_to_code,
			$issues,
			'memberships_discarded'
		);
	}

	// Import SKOS mapping relationships for concepts.
	if ($type === 'concept') {

		$mapping_properties = [
			'exactMatch',
			'closeMatch',
			'broadMatch',
			'narrowMatch',
			'relatedMatch'
		];

		foreach ($mapping_properties as $property) {

			$row[$property] = rdf_import_mapping_values(
				$uri,
				$property,
				$resources,
				$issues
			);
		}
	}

	return $row;
}


/**
 * Creates a concept scheme using vocabulary metadata.
 */
function rdf_import_generate_scheme_row(
	string $code,
	array $metadata,
	array &$issues
): array
{
	$row = rdf_import_empty_row(
		'conceptscheme',
		$code
	);

	// Retrieve the first available vocabulary language.
	$languages = explode(
		',',
		(string) ($metadata['available_languages'] ?? '')
	);

	$languages = array_values(array_filter(
		array_map('trim', $languages),
		static function ($language) {
			return $language !== '';
		}
	));

	$language = strtolower($languages[0] ?? '');

	// Map the vocabulary metadata to SKOS literals.
	$fields = [
		'prefLabel' => 'title',
		'definition' => 'description'
	];

	foreach ($fields as $property => $metadata_key) {

		$value = (string) ($metadata[$metadata_key] ?? '');

		$value = rdf_import_normalize_literal_value(
			$value,
			$language,
			$issues
		);

		if ($value === '') {
			continue;
		}

		$row[$property] = $language !== ''
			? $value . '@' . $language
			: $value;
	}

	return $row;
}


/**
 * Detects changes to the original RDF resource URIs.
 */
function rdf_import_detect_uri_changes(
	array $selected,
	array $uri_to_code,
	string $base_uri
): array
{
	$changes = [];

	foreach ($uri_to_code as $original_uri => $code) {

		// The scheme URI is the vocabulary base URI.
		if ($original_uri === $selected['scheme']) {

			$new_uri = trim($base_uri);

		} else {

			$new_uri = build_resource_uri(
				$base_uri,
				$code
			);
		}

		if ($original_uri !== $new_uri) {
			$changes[$original_uri] = $new_uri;
		}
	}

	return $changes;
}


/**
 * Builds all VocLab CSV rows from the selected RDF resources.
 */
function rdf_import_build_rows(
	array $selected,
	array $resources,
	array $codes,
	array $metadata,
	array &$issues
): array
{
	$rows = [];

	$uri_to_code = $codes['uri_to_code'];

	// Build relationship indexes.
	$broader = rdf_import_index_broader(
		$selected,
		$resources,
		$issues
	);

	$related = rdf_import_index_related(
		$selected,
		$resources,
		$issues
	);

	// Collection list issues have already been counted
	// during collection filtering.
	$membership_issues = [];

	$memberships = rdf_import_index_memberships(
		$selected,
		$resources,
		$membership_issues
	);

	// Build the concept scheme row.
	if ($selected['scheme'] !== null) {

		$rows[] = rdf_import_resource_row(
			$selected['scheme'],
			'conceptscheme',
			$resources,
			$uri_to_code,
			$broader,
			$related,
			$memberships,
			$issues
		);

	} else {

		$rows[] = rdf_import_generate_scheme_row(
			$codes['scheme_code'],
			$metadata,
			$issues
		);
	}

	// Build concept rows.
	foreach ($selected['concepts'] as $uri) {

		$rows[] = rdf_import_resource_row(
			$uri,
			'concept',
			$resources,
			$uri_to_code,
			$broader,
			$related,
			$memberships,
			$issues
		);
	}

	// Merge regular and ordered collections.
	$collections = array_values(array_unique(array_merge(
		$selected['collections'],
		$selected['ordered_collections']
	)));

	// Build collection rows.
	foreach ($collections as $uri) {

		$rows[] = rdf_import_resource_row(
			$uri,
			'collection',
			$resources,
			$uri_to_code,
			$broader,
			$related,
			$memberships,
			$issues
		);
	}

	return $rows;
}


/**
 * Serializes vocabulary rows into the VocLab CSV format.
 */
function rdf_import_generate_csv(array $rows): string
{
	$stream = fopen('php://temp', 'w+');

	if ($stream === false) {
		throw new RuntimeException(
			'Unable to create temporary CSV stream.'
		);
	}

	try {
		$columns = rdf_import_csv_columns();

		// Write the CSV header.
		if (fputcsv($stream, $columns, ',', '"', "\\") === false) {
			throw new RuntimeException(
				'Unable to write CSV header.'
			);
		}

		// Write vocabulary rows.
		foreach ($rows as $row) {

			$values = [];

			foreach ($columns as $column) {
				$values[] = (string) ($row[$column] ?? '');
			}

			if (fputcsv($stream, $values, ',', '"', "\\") === false) {
				throw new RuntimeException(
					'Unable to write CSV row.'
				);
			}
		}

		rewind($stream);

		$content = stream_get_contents($stream);

		if ($content === false) {
			throw new RuntimeException(
				'Unable to read generated CSV content.'
			);
		}

		return $content;

	} finally {
		fclose($stream);
	}
}


/**
 * Counts collection memberships that cannot be imported.
 */
function rdf_import_check_memberships(
	array $selected,
	array $resources,
	array &$issues
): void
{
	$collections = array_values(array_unique(array_merge(
		$selected['collections'],
		$selected['ordered_collections']
	)));

	$valid_members = array_fill_keys(
		array_merge(
			$selected['concepts'],
			$collections
		),
		true
	);

	$list_issues = [];

	foreach ($collections as $collection) {

		$members = rdf_import_collection_members(
			$collection,
			$resources,
			$list_issues
		);

		foreach ($members as $member) {

			if (!isset($valid_members[$member])) {

				$issues['memberships_discarded'] =
					($issues['memberships_discarded'] ?? 0) + 1;
			}
		}
	}
}


/**
 * Identifies supported properties used on incompatible resource types.
 */
function rdf_import_incompatible_properties(
	array $selected,
	array $resources
): array
{
	$skos = 'http://www.w3.org/2004/02/skos/core#';

	$groups = [
		'conceptscheme' => $selected['scheme'] !== null
			? [$selected['scheme']]
			: [],
		'concept' => $selected['concepts'],
		'collection' => array_merge(
			$selected['collections'],
			$selected['ordered_collections']
		)
	];

	$incompatible = [
		'conceptscheme' => [
			'broader',
			'narrower',
			'related',
			'member',
			'memberList',
			'exactMatch',
			'closeMatch',
			'broadMatch',
			'narrowMatch',
			'relatedMatch'
		],
		'concept' => [
			'member',
			'memberList',
			'hasTopConcept'
		],
		'collection' => [
			'broader',
			'narrower',
			'related',
			'hasTopConcept',
			'topConceptOf',
			'exactMatch',
			'closeMatch',
			'broadMatch',
			'narrowMatch',
			'relatedMatch'
		]
	];

	$discarded = [];

	foreach ($groups as $type => $uris) {

		foreach (array_unique($uris) as $uri) {

			foreach ($incompatible[$type] as $property) {

				$predicate = $skos . $property;

				$objects =
					$resources[$uri][$predicate] ?? [];

				if (empty($objects)) {
					continue;
				}

				$discarded[$predicate] =
					($discarded[$predicate] ?? 0) +
					count(array_unique($objects));
			}
		}
	}

	arsort($discarded);

	return $discarded;
}


/**
 * Builds the final list of RDF import warnings.
 */
function rdf_import_build_warnings(
	array $selected,
	array $codes,
	array $issues,
	array $discarded_properties,
	array $discarded_classes,
	array $incompatible_properties,
	array $uri_changes
): array
{
	$warnings = array_merge(
		$selected['warnings'] ?? [],
		$codes['warnings'] ?? []
	);

	// Convert accumulated issues into translatable warnings.
	foreach ($issues as $issue => $count) {

		if ($count <= 0) {
			continue;
		}

		$warnings[] = [
			'key' => 'rdf_import_' . $issue,
			'params' => [
				'count' => $count
			]
		];
	}

	// Report unsupported RDF properties.
	foreach ($discarded_properties as $property => $count) {

		$warnings[] = [
			'key' => 'rdf_import_property_discarded',
			'params' => [
				'property' => $property,
				'count' => $count
			]
		];
	}

	// Report additional unsupported RDF classes.
	foreach ($discarded_classes as $class => $count) {

		$warnings[] = [
			'key' => 'rdf_import_class_discarded',
			'params' => [
				'class' => $class,
				'count' => $count
			]
		];
	}

	// Report properties used on incompatible resource types.
	foreach ($incompatible_properties as $property => $count) {

		$warnings[] = [
			'key' => 'rdf_import_property_incompatible',
			'params' => [
				'property' => $property,
				'count' => $count
			]
		];
	}

	// Report changes to the original resource URIs.
	if (!empty($uri_changes)) {

		$warnings[] = [
			'key' => 'rdf_import_uris_changed',
			'params' => [
				'count' => count($uri_changes)
			]
		];
	}

	return $warnings;
}


/**
 * Builds RDF import statistics.
 */
function rdf_import_build_stats(
	array $triples,
	array $selected,
	array $rows,
	array $discarded_properties,
	array $uri_changes
): array
{
	return [
		'triples' => count($triples),
		'schemes' => 1,
		'concepts' => count($selected['concepts']),
		'collections' => count(
			$selected['collections']
		) + count(
			$selected['ordered_collections']
		),
		'ordered_collections' => count(
			$selected['ordered_collections']
		),
		'discarded_schemes' => count(
			$selected['discarded_schemes']
		),
		'discarded_concepts' => count(
			$selected['discarded_concepts']
		),
		'deprecated_concepts' => count(
			$selected['deprecated_concepts'] ?? []
		),
		'discarded_collections' => count(
			$selected['discarded_collections'] ?? []
		),
		'discarded_properties' => count(
			$discarded_properties
		),
		'discarded_property_values' => array_sum(
			$discarded_properties
		),
		'changed_uris' => count($uri_changes),
		'rows' => count($rows)
	];
}


/**
 * Imports an RDF vocabulary into the VocLab CSV format.
 *
 * Returns the generated CSV content, import statistics,
 * warnings and errors.
 */
function import_rdf_vocabulary(
	string $content,
	string $format,
	array $metadata
): array
{
	$result = [
		'success' => false,
		'csv' => '',
		'stats' => [],
		'warnings' => [],
		'errors' => []
	];

	$issues = [];

	// Preserve namespace declarations, including prefix redefinitions.
	$namespace_declarations = [];

	// Parse the RDF document.
	try {

		$triples = rdf_import_parse(
			$content,
			$format,
			function ($prefix, $iri) use (&$namespace_declarations): void {
				$namespace_declarations[] = [
					'prefix' => (string) $prefix,
					'uri' => (string) $iri
				];
			}
		);

		$result['namespace_declarations'] = $namespace_declarations;

		// Resolve namespace conflicts before generating editable RDF entries.
		$import_settings = voclab_merge_imported_namespaces(
			$metadata['settings'] ?? [],
			$namespace_declarations,
			(string) ($metadata['prefix'] ?? ''),
			(string) ($metadata['base_uri'] ?? '')
		);

		$import_namespaces = voclab_get_namespaces($import_settings);

		$own_prefix = (string) ($metadata['prefix'] ?? '');
		$own_base_uri = (string) ($metadata['base_uri'] ?? '');

		if ($own_prefix !== '' && $own_base_uri !== '') {
			$import_namespaces[$own_prefix] = $own_base_uri;
		}

		$result['settings'] = $import_settings;		

	} catch (Throwable $exception) {

		$result['errors'][] = [
			'key' => 'rdf_import_parse_error',
			'params' => [
				'message' => $exception->getMessage()
			]
		];

		return $result;
	}

	// Index RDF resources.
	$resources = rdf_import_index_resources($triples);

	// Identify supported SKOS resources.
	$identified = rdf_import_identify_resources(
		$resources
	);

	// Select the concept scheme and associated resources.
	$selected = rdf_import_select_resources(
		$resources,
		$identified
	);

	// Filter collections.
	$selected = rdf_import_filter_collections(
		$selected,
		$resources,
		$issues
	);

	// Check whether any editable SKOS resources remain.
	if (
		empty($selected['concepts']) &&
		empty($selected['collections']) &&
		empty($selected['ordered_collections'])
	) {

		$result['errors'][] = [
			'key' => 'rdf_import_no_resources',
			'params' => []
		];

		return $result;
	}

	// Generate resource codes.
	$codes = rdf_import_generate_codes($selected);

	// Identify unsupported properties.
	$discarded_properties =
		rdf_import_discarded_properties(
			$selected,
			$resources
		);

	// Identify unsupported classes.
	$discarded_classes =
		rdf_import_discarded_classes(
			$selected,
			$resources
		);

	// Identify properties used on incompatible resource types.
	$incompatible_properties =
		rdf_import_incompatible_properties(
			$selected,
			$resources
		);

	// Check collection memberships.
	rdf_import_check_memberships(
		$selected,
		$resources,
		$issues
	);

	// Build vocabulary rows.
	$rows = rdf_import_build_rows(
		$selected,
		$resources,
		$codes,
		$metadata,
		$issues
	);

	// Preserve additional properties before generating CSV and warnings.
	rdf_import_attach_other_properties(
		$rows,
		$triples,
		$codes['uri_to_code'],
		$discarded_properties,
		$discarded_classes,
		$import_namespaces
	);

	// Detect URI changes.
	$uri_changes = rdf_import_detect_uri_changes(
		$selected,
		$codes['uri_to_code'],
		(string) ($metadata['base_uri'] ?? '')
	);

	// Serialize the vocabulary.
	$result['csv'] = rdf_import_generate_csv($rows);

	// Build import statistics.
	$result['stats'] = rdf_import_build_stats(
		$triples,
		$selected,
		$rows,
		$discarded_properties,
		$uri_changes
	);

	// Build import warnings.
	$result['warnings'] = rdf_import_build_warnings(
		$selected,
		$codes,
		$issues,
		$discarded_properties,
		$discarded_classes,
		$incompatible_properties,
		$uri_changes
	);

	$result['success'] = true;

	return $result;
}


/**
 * Checks whether an RDF resource is explicitly deprecated.
 */
function rdf_import_is_deprecated(array $properties): bool
{
	$owl_deprecated =
		'http://www.w3.org/2002/07/owl#deprecated';

	$xsd_boolean =
		'http://www.w3.org/2001/XMLSchema#boolean';

	foreach ($properties[$owl_deprecated] ?? [] as $object) {

		if (!Util::isLiteral($object)) {
			continue;
		}

		if (Util::getLiteralType($object) !== $xsd_boolean) {
			continue;
		}

		$value = trim(
			(string) Util::getLiteralValue($object)
		);

		if (in_array($value, ['true', '1'], true)) {
			return true;
		}
	}

	return false;
}


/**
 * Serializes an RDF term using resolved namespace prefixes.
 *
 * Literal languages, datatypes and escaped characters are preserved.
 */
function rdf_import_other_property_term(
    string $term,
    array $namespaces = []
): string
{
    if (Util::isLiteral($term)) {
        $value = (string) Util::getLiteralValue($term);
        $language = (string) Util::getLiteralLanguage($term);
        $datatype = (string) Util::getLiteralType($term);

        $value = strtr($value, [
            '\\' => '\\\\',
            '"' => '\\"',
            "\r" => '\\r',
            "\n" => '\\n',
            "\t" => '\\t',
            "\x08" => '\\b',
            "\x0C" => '\\f'
        ]);

        $result = '"' . $value . '"';

        if ($language !== '') {
            return $result . '@' . $language;
        }

        if ($datatype !== '' && $datatype !== Util::XSDSTRING) {
            return $result . '^^' .
                rdf_import_compact_iri($datatype, $namespaces);
        }

        return $result;
    }

    if (Util::isIRI($term)) {
        return rdf_import_compact_iri($term, $namespaces);
    }

    return $term;
}


/**
 * Imports additional properties and classes using resolved prefixes.
 *
 * The SKOS type generated by the exporter is not duplicated.
 * Additional statements retain their relative order.
 */
function rdf_import_attach_other_properties(
    array &$rows,
    array $triples,
    array $uri_to_code,
    array &$discarded_properties,
    array &$discarded_classes,
    array $namespaces
): void
{
    $rdf_type = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';
    $skos = 'http://www.w3.org/2004/02/skos/core#';

    $generated_types = [
        'conceptscheme' => $skos . 'ConceptScheme',
        'concept' => $skos . 'Concept',
        'collection' => $skos . 'Collection'
    ];

    $row_indexes = [];

    foreach ($rows as $index => $row) {
        $row_indexes[$row['code']] = $index;
    }

    $entries_by_code = [];
    $preserved_predicates = [];
    $preserved_classes = [];

	// Index blank-node statements while retaining their original indices.
	$blank_triples = [];
	$emitted_blank_triples = [];

	foreach ($triples as $index => $triple) {
		if (str_starts_with($triple['subject'], '_:')) {
			$blank_triples[$triple['subject']][$index] = $triple;
		}
	}

    foreach ($triples as $triple) {
        $subject = $triple['subject'];
        $predicate = $triple['predicate'];
        $object = $triple['object'];

        if (!isset($uri_to_code[$subject])) {
            continue;
        }

        $code = $uri_to_code[$subject];

        if (!array_key_exists($code, $row_indexes)) {
            continue;
        }

        $row_index = $row_indexes[$code];

        if ($predicate === $rdf_type) {
            $row_type = strtolower(
                (string) $rows[$row_index]['resource_type']
            );

            $generated_type = $generated_types[$row_type] ?? null;

            if ($object === $generated_type) {
                continue;
            }

            if (!Util::isIRI($object)) {
                continue;
            }

            $preserved_classes[$object] = true;
        } else {
			// Preserve memberList explicitly because flattened memberships
			// do not retain the original RDF list and its ordering.
			if (
				!array_key_exists($predicate, $discarded_properties) &&
				$predicate !== $skos . 'memberList'
			) {
				continue;
			}

            $preserved_predicates[$predicate] = true;
        }

		$entry =
			rdf_import_compact_iri($predicate, $namespaces) . ' ' .
			rdf_import_other_property_term($object, $namespaces);

		if (str_starts_with($object, '_:')) {
			$entry .= rdf_import_blank_node_statements(
				$object,
				$blank_triples,
				$namespaces,
				$emitted_blank_triples
			);
		}

		$entries_by_code[$code][] = $entry;
    }

    foreach ($entries_by_code as $code => $entries) {
        $rows[$row_indexes[$code]]['otherProperties'] =
            voclab_multivalue_join($entries);
    }

    foreach ($preserved_predicates as $predicate => $unused) {
        unset($discarded_properties[$predicate]);
    }

    foreach ($preserved_classes as $class => $unused) {
        unset($discarded_classes[$class]);
    }
}


/**
 * Formats an IRI using the longest safe namespace match.
 *
 * Complete IRI references are used when no prefix is applicable.
 */
function rdf_import_compact_iri(
    string $iri,
    array $namespaces
): string
{
    $result = null;
    $matched_length = -1;

    foreach ($namespaces as $prefix => $namespace) {
        if (
            !str_starts_with($iri, $namespace) ||
            strlen($namespace) <= $matched_length
        ) {
            continue;
        }

        $local_name = substr($iri, strlen($namespace));

        // Use a conservative Turtle local-name syntax.
        if (
            $local_name !== '' &&
            preg_match(
                '/\A[A-Za-z0-9_][A-Za-z0-9_-]*\z/',
                $local_name
            ) !== 1
        ) {
            continue;
        }

        $result = $prefix . ':' . $local_name;
        $matched_length = strlen($namespace);
    }

    return $result ?? '<' . $iri . '>';
}


/**
 * Serializes reachable blank-node statements as an RDF entry suffix.
 *
 * Shared statements are emitted once across the vocabulary.
 * Cycles are preserved without recursive expansion.
 */
function rdf_import_blank_node_statements(
    string $root,
    array $blank_triples,
    array $namespaces,
    array &$emitted
): string
{
    $pending = [$root];
    $visited = [];
    $statements = [];

    while ($pending !== []) {
        $node = array_pop($pending);

        if (isset($visited[$node])) {
            continue;
        }

        $visited[$node] = true;

        foreach ($blank_triples[$node] ?? [] as $index => $triple) {
            $object = $triple['object'];

            if (str_starts_with($object, '_:')) {
                $pending[] = $object;
            }

            if (isset($emitted[$index])) {
                continue;
            }

            $statements[] =
                $triple['subject'] . ' ' .
                rdf_import_compact_iri(
                    $triple['predicate'],
                    $namespaces
                ) . ' ' .
                rdf_import_other_property_term(
                    $object,
                    $namespaces
                );

            $emitted[$index] = true;
        }
    }

    return $statements === []
        ? ''
        : ' . ' . implode(' . ', $statements);
}