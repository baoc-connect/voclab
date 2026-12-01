<?php

/**
 * RDF export utilities for VocLab vocabularies.
 *
 * This file converts the internal vocabulary model into RDF triples and
 * serializes them as Turtle or RDF/XML. It supports SKOS concept schemes,
 * concepts, collections, multilingual labels and notes, semantic relations,
 * external equivalence links and compact URI rendering.
 */

require_once __DIR__ . '/vocabulary_utils.php';


/**
 * Exports a vocabulary model to the requested RDF serialization format.
 *
 * Supported output formats are Turtle by default and RDF/XML when the format
 * value is "rdfxml".
 */
function export_vocabulary_to_rdf(array $vocabulary, array $model, string $format): string
{
	$format = strtolower(trim($format));

	$triples = build_vocabulary_rdf_triples($vocabulary, $model);

	if ($format === 'rdfxml') {
		return serialize_vocabulary_rdfxml($vocabulary, $triples);
	}

	return serialize_vocabulary_turtle($vocabulary, $triples);
}


/**
 * Builds the RDF triples representing the complete vocabulary.
 *
 * The generated graph includes the concept scheme, concepts, collections,
 * labels, notes and semantic relations.
 */
function build_vocabulary_rdf_triples(array $vocabulary, array $model): array
{
	$triples = [];

	$scheme_uri = normalize_scheme_uri((string) ($vocabulary['base_uri'] ?? ''));

	add_resource_triple($triples, $scheme_uri, 'rdf:type', 'skos:ConceptScheme');

	add_concept_scheme_triples($triples, $scheme_uri, $vocabulary, $model);

	foreach ($model['resources'] ?? [] as $resource) {
		if (($resource['resource_type'] ?? '') === 'concept') {
			add_concept_triples($triples, $scheme_uri, $resource, $model);
		}
	}

	foreach ($model['resources'] ?? [] as $resource) {
		if (($resource['resource_type'] ?? '') === 'collection') {
			add_collection_triples($triples, $resource, $model);
		}
	}

	return $triples;
}


/**
 * Normalizes the concept scheme URI used as the RDF subject for the vocabulary.
 */
function normalize_scheme_uri(string $base_uri): string
{
	return trim($base_uri);
}


/**
 * Adds RDF triples for the SKOS ConceptScheme.
 *
 * If the uploaded table contains a conceptscheme resource, its metadata is
 * used. Otherwise, the vocabulary title is used as a fallback preferred label.
 */
function add_concept_scheme_triples(array &$triples, string $scheme_uri, array $vocabulary, array $model): void
{
	$concept_scheme_resource = null;

	foreach ($model['resources'] ?? [] as $resource) {
		if (($resource['resource_type'] ?? '') === 'conceptscheme') {
			$concept_scheme_resource = $resource;
			break;
		}
	}

	if ($concept_scheme_resource !== null) {
		add_common_literal_triples($triples, $scheme_uri, $concept_scheme_resource);

		return;
	}

	$language = '';

	if (!empty($model['available_languages'][0])) {
		$language = (string) $model['available_languages'][0];
	}

	$title = trim((string) ($vocabulary['title'] ?? ''));

	if ($title !== '') {
		add_literal_triple($triples, $scheme_uri, 'skos:prefLabel', $title, $language);
	}
}


/**
 * Adds RDF triples for a SKOS concept.
 *
 * The function exports labels, notes, broader/narrower relations,
 * associative relations, top concept links and SKOS mapping properties.
 */
function add_concept_triples(array &$triples, string $scheme_uri, array $resource, array $model): void
{
	$concept_uri = (string) ($resource['uri'] ?? '');

	if ($concept_uri === '') {
		return;
	}

	add_resource_triple($triples, $concept_uri, 'rdf:type', 'skos:Concept');
	add_resource_triple($triples, $concept_uri, 'skos:inScheme', $scheme_uri);

	add_common_literal_triples($triples, $concept_uri, $resource);

	if (empty($resource['broader'])) {
		add_resource_triple($triples, $concept_uri, 'skos:topConceptOf', $scheme_uri);
		add_resource_triple($triples, $scheme_uri, 'skos:hasTopConcept', $concept_uri);
	}

	foreach ($resource['broader'] ?? [] as $broader_code) {
		if (!isset($model['resources'][$broader_code])) {
			continue;
		}

		$broader_resource = $model['resources'][$broader_code];

		if (($broader_resource['resource_type'] ?? '') !== 'concept') {
			continue;
		}

		$broader_uri = (string) ($broader_resource['uri'] ?? '');

		if ($broader_uri === '') {
			continue;
		}

		add_resource_triple($triples, $concept_uri, 'skos:broader', $broader_uri);
		add_resource_triple($triples, $broader_uri, 'skos:narrower', $concept_uri);
	}

	foreach ($resource['related'] ?? [] as $related_code) {
		if (!isset($model['resources'][$related_code])) {
			continue;
		}

		$related_resource = $model['resources'][$related_code];

		if (($related_resource['resource_type'] ?? '') !== 'concept') {
			continue;
		}

		$related_uri = (string) ($related_resource['uri'] ?? '');

		if ($related_uri === '') {
			continue;
		}

		add_resource_triple($triples, $concept_uri, 'skos:related', $related_uri);
		add_resource_triple($triples, $related_uri, 'skos:related', $concept_uri);
	}

	// Export SKOS mapping relationships to external concepts.
	$mapping_properties = [
		'exactMatch',
		'closeMatch',
		'broadMatch',
		'narrowMatch',
		'relatedMatch'
	];

	foreach ($mapping_properties as $property) {
		foreach ($resource[$property] ?? [] as $target_uri) {
			add_resource_triple(
				$triples,
				$concept_uri,
				'skos:' . $property,
				(string) $target_uri
			);
		}
	}
}


/**
 * Adds RDF triples for a SKOS collection.
 *
 * Collection members are resolved from the internal model and exported as
 * skos:member relations.
 */
function add_collection_triples(array &$triples, array $resource, array $model): void
{
	$collection_uri = (string) ($resource['uri'] ?? '');

	if ($collection_uri === '') {
		return;
	}

	add_resource_triple($triples, $collection_uri, 'rdf:type', 'skos:Collection');

	add_common_literal_triples($triples, $collection_uri, $resource);

	foreach ($resource['members'] ?? [] as $member_code) {
		if (!isset($model['resources'][$member_code])) {
			continue;
		}

		$member_resource = $model['resources'][$member_code];

		$member_type = (string) ($member_resource['resource_type'] ?? '');

		if ($member_type !== 'concept' && $member_type !== 'collection') {
			continue;
		}

		$member_uri = (string) ($member_resource['uri'] ?? '');

		if ($member_uri === '') {
			continue;
		}

		add_resource_triple($triples, $collection_uri, 'skos:member', $member_uri);
	}

}


/**
 * Adds common multilingual literal properties shared by schemes, concepts
 * and collections.
 */
function add_common_literal_triples(array &$triples, string $uri, array $resource): void
{
	add_lang_literal_triples($triples, $uri, 'skos:prefLabel', $resource['prefLabel'] ?? []);
	add_lang_literal_triples($triples, $uri, 'skos:altLabel', $resource['altLabel'] ?? []);
	add_lang_literal_triples($triples, $uri, 'skos:hiddenLabel', $resource['hiddenLabel'] ?? []);
	add_lang_literal_triples($triples, $uri, 'skos:notation', $resource['notation'] ?? []);
	add_lang_literal_triples($triples, $uri, 'skos:definition', $resource['definition'] ?? []);
	add_lang_literal_triples($triples, $uri, 'skos:scopeNote', $resource['scopeNote'] ?? []);
}


/**
 * Adds one RDF literal triple for each language-tagged value.
 */
function add_lang_literal_triples(array &$triples, string $subject_uri, string $property, array $values_by_language): void
{
	foreach ($values_by_language as $language => $values) {
		$language = trim((string) $language);

		if (!is_array($values)) {
			$values = [$values];
		}

		foreach ($values as $value) {
			add_literal_triple($triples, $subject_uri, $property, (string) $value, $language);
		}
	}
}


/**
 * Adds a resource-to-resource RDF triple.
 */
function add_resource_triple(array &$triples, string $subject_uri, string $property, string $object_uri): void
{
	$subject_uri = trim($subject_uri);
	$property = trim($property);
	$object_uri = trim($object_uri);

	if ($subject_uri === '' || $property === '' || $object_uri === '') {
		return;
	}

	if (!isset($triples[$subject_uri])) {
		$triples[$subject_uri] = [
			'resources' => [],
			'literals' => []
		];
	}

	if (!isset($triples[$subject_uri]['resources'][$property])) {
		$triples[$subject_uri]['resources'][$property] = [];
	}

	$triples[$subject_uri]['resources'][$property][$object_uri] = true;
}


/**
 * Adds a literal RDF triple, optionally with a language tag.
 */
function add_literal_triple(array &$triples, string $subject_uri, string $property, string $value, ?string $language = null): void
{
	$subject_uri = trim($subject_uri);
	$property = trim($property);
	$value = trim($value);
	$language = normalize_rdf_language($language);

	if ($subject_uri === '' || $property === '' || $value === '') {
		return;
	}

	if (!isset($triples[$subject_uri])) {
		$triples[$subject_uri] = [
			'resources' => [],
			'literals' => []
		];
	}

	if (!isset($triples[$subject_uri]['literals'][$property])) {
		$triples[$subject_uri]['literals'][$property] = [];
	}

	$language_key = $language ?? '';

	if (!isset($triples[$subject_uri]['literals'][$property][$language_key])) {
		$triples[$subject_uri]['literals'][$property][$language_key] = [];
	}

	$triples[$subject_uri]['literals'][$property][$language_key][md5($value)] = $value;
}


/**
 * Normalizes a language code before it is used as an RDF language tag.
 */
function normalize_rdf_language(?string $language): ?string
{
	$language = strtolower(trim((string) $language));

	if ($language === '') {
		return null;
	}

	if (!preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/i', $language)) {
		return null;
	}

	return $language;
}


/**
 * Serializes the generated RDF triples as Turtle.
 *
 * Standard RDF, RDFS, SKOS and OWL prefixes are always included. A custom
 * vocabulary prefix is also added when the vocabulary metadata defines one.
 */
function serialize_vocabulary_turtle(array $vocabulary, array $triples): string
{
	$lines = [];

	$lines[] = '@prefix rdf: <http://www.w3.org/1999/02/22-rdf-syntax-ns#> .';
	$lines[] = '@prefix rdfs: <http://www.w3.org/2000/01/rdf-schema#> .';
	$lines[] = '@prefix skos: <http://www.w3.org/2004/02/skos/core#> .';
	$lines[] = '@prefix owl: <http://www.w3.org/2002/07/owl#> .';

	$custom_prefix = normalize_vocabulary_prefix((string) ($vocabulary['prefix'] ?? ''));
	$custom_base_uri = normalize_vocabulary_base_uri((string) ($vocabulary['base_uri'] ?? ''));

	if ($custom_prefix !== null && $custom_base_uri !== '') {
		$lines[] = '@prefix ' . $custom_prefix . ': <' . ttl_escape_uri($custom_base_uri) . '> .';
	}

	$lines[] = '';

	foreach ($triples as $subject_uri => $subject_triples) {
		$predicate_lines = [];

		foreach ($subject_triples['resources'] ?? [] as $property => $objects) {
			foreach (array_keys($objects) as $object_uri) {
				$predicate_lines[] = [
					ttl_property($property),
					ttl_resource($object_uri, $custom_prefix, $custom_base_uri)
				];
			}
		}

		foreach ($subject_triples['literals'] ?? [] as $property => $languages) {
			foreach ($languages as $language => $values) {
				foreach ($values as $value) {
					$predicate_lines[] = [
						ttl_property($property),
						ttl_literal($value, $language)
					];
				}
			}
		}

		if (empty($predicate_lines)) {
			continue;
		}

		$lines[] = ttl_resource($subject_uri, $custom_prefix, $custom_base_uri);

		$total = count($predicate_lines);

		foreach ($predicate_lines as $index => $predicate_line) {
			$terminator = ($index === $total - 1) ? ' .' : ' ;';

			$lines[] = '    ' . $predicate_line[0] . ' ' . $predicate_line[1] . $terminator;
		}

		$lines[] = '';
	}

	return implode("\n", $lines);
}


/**
 * Serializes the generated RDF triples as RDF/XML.
 */
function serialize_vocabulary_rdfxml(array $vocabulary, array $triples): string
{
	$custom_prefix = normalize_vocabulary_prefix((string) ($vocabulary['prefix'] ?? ''));
	$custom_base_uri = normalize_vocabulary_base_uri((string) ($vocabulary['base_uri'] ?? ''));

	$lines = [];

	$lines[] = '<?xml version="1.0" encoding="UTF-8"?>';
	$lines[] = '<rdf:RDF';
	$lines[] = '  xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"';
	$lines[] = '  xmlns:rdfs="http://www.w3.org/2000/01/rdf-schema#"';
	$lines[] = '  xmlns:skos="http://www.w3.org/2004/02/skos/core#"';
	$lines[] = '  xmlns:owl="http://www.w3.org/2002/07/owl#"';

	if ($custom_prefix !== null && $custom_base_uri !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9._-]*$/', $custom_prefix)) {
		$lines[] = '  xmlns:' . $custom_prefix . '="' . xml_escape_attr($custom_base_uri) . '"';
	}

	$lines[] = '>';

	foreach ($triples as $subject_uri => $subject_triples) {
		$lines[] = '  <rdf:Description rdf:about="' . xml_escape_attr($subject_uri) . '">';

		foreach ($subject_triples['resources'] ?? [] as $property => $objects) {
			foreach (array_keys($objects) as $object_uri) {
				$lines[] = '    <' . rdfxml_property($property) . ' rdf:resource="' . xml_escape_attr(expand_rdf_resource($object_uri)) . '"/>';
			}
		}

		foreach ($subject_triples['literals'] ?? [] as $property => $languages) {
			foreach ($languages as $language => $values) {
				foreach ($values as $value) {
					$lang_attr = $language !== '' ? ' xml:lang="' . xml_escape_attr($language) . '"' : '';
					$xml_property = rdfxml_property($property);

					$lines[] = '    <' . $xml_property . $lang_attr . '>' . xml_escape_text($value) . '</' . $xml_property . '>';
				}
			}
		}

		$lines[] = '  </rdf:Description>';
	}

	$lines[] = '</rdf:RDF>';
	$lines[] = '';

	return implode("\n", $lines);
}


/**
 * Converts an internal property name into its Turtle representation.
 */
function ttl_property(string $property): string
{
	if ($property === 'rdf:type') {
		return 'a';
	}

	return $property;
}


/**
 * Converts a resource URI or compact name into a Turtle resource reference.
 *
 * When possible, vocabulary resources are rendered using the custom vocabulary
 * prefix configured for the exported vocabulary.
 */
function ttl_resource(string $resource, ?string $custom_prefix = null, string $custom_base_uri = ''): string
{
	$resource = trim($resource);

	if ($resource === '') {
		return '<>';
	}

	if (is_compact_rdf_resource($resource)) {
		return $resource;
	}

	if ($custom_prefix !== null && $custom_base_uri !== '') {
		$compact_resource = ttl_compact_with_vocabulary_prefix(
			$resource,
			$custom_prefix,
			$custom_base_uri
		);

		if ($compact_resource !== null) {
			return $compact_resource;
		}
	}

	return '<' . ttl_escape_uri($resource) . '>';
}


/**
 * Attempts to compact a resource URI using the custom vocabulary prefix.
 */
function ttl_compact_with_vocabulary_prefix(string $resource, string $custom_prefix, string $custom_base_uri): ?string
{
	$resource = trim($resource);
	$custom_prefix = trim($custom_prefix);
	$custom_base_uri = trim($custom_base_uri);

	if ($resource === '' || $custom_prefix === '' || $custom_base_uri === '') {
		return null;
	}

	if (!str_starts_with($resource, $custom_base_uri)) {
		return null;
	}

	$local_name = substr($resource, strlen($custom_base_uri));

	if ($local_name === '') {
		return $custom_prefix . ':';
	}

	if (!ttl_is_valid_prefixed_local_name($local_name)) {
		return null;
	}

	return $custom_prefix . ':' . $local_name;
}


/**
 * Checks whether a local name can be safely used in a Turtle prefixed name.
 */
function ttl_is_valid_prefixed_local_name(string $local_name): bool
{
	return preg_match('/^[A-Za-z0-9_][A-Za-z0-9._~-]*$/', $local_name) === 1;
}


/**
 * Converts a text value into a Turtle literal, optionally with a language tag.
 */
function ttl_literal(string $value, ?string $language = null): string
{
	$literal = '"' . ttl_escape_literal($value) . '"';

	$language = normalize_rdf_language($language);

	if ($language !== null) {
		$literal .= '@' . $language;
	}

	return $literal;
}


/**
 * Escapes a string for safe use as a Turtle literal.
 */
function ttl_escape_literal(string $value): string
{
	return str_replace(
		["\\", "\"", "\r", "\n", "\t"],
		["\\\\", "\\\"", "\\r", "\\n", "\\t"],
		$value
	);
}


/**
 * Escapes a URI for safe use inside Turtle angle brackets.
 */
function ttl_escape_uri(string $uri): string
{
	return str_replace(
		["\\", ">", "<", "\r", "\n", "\t"],
		["\\\\", "%3E", "%3C", "", "", ""],
		trim($uri)
	);
}


/**
 * Converts an internal property name into its RDF/XML element name.
 */
function rdfxml_property(string $property): string
{
	if (!preg_match('/^[A-Za-z_][A-Za-z0-9._-]*:[A-Za-z_][A-Za-z0-9._-]*$/', $property)) {
		return 'rdf:value';
	}

	return $property;
}


/**
 * Checks whether a resource value already uses a compact RDF prefix form.
 */
function is_compact_rdf_resource(string $resource): bool
{
	return preg_match('/^[A-Za-z_][A-Za-z0-9._-]*:[A-Za-z_][A-Za-z0-9._-]*$/', $resource) === 1;
}


/**
 * Expands a compact RDF resource name into its full URI when possible.
 */
function expand_rdf_resource(string $resource): string
{
	$namespaces = [
		'rdf' => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
		'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
		'skos' => 'http://www.w3.org/2004/02/skos/core#',
		'owl' => 'http://www.w3.org/2002/07/owl#'
	];

	if (!is_compact_rdf_resource($resource)) {
		return $resource;
	}

	[$prefix, $local_name] = explode(':', $resource, 2);

	if (!isset($namespaces[$prefix])) {
		return $resource;
	}

	return $namespaces[$prefix] . $local_name;
}


/**
 * Escapes text content for safe output in XML.
 */
function xml_escape_text(string $value): string
{
	return htmlspecialchars($value, ENT_XML1 | ENT_NOQUOTES, 'UTF-8');
}


/**
 * Escapes attribute values for safe output in XML.
 */
function xml_escape_attr(string $value): string
{
	return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}