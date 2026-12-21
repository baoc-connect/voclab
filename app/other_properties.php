<?php

/**
 * Parsing utilities for additional RDF properties.
 *
 * Each entry represents one predicate-object pair.
 * Storage escapes must be decoded before calling the parser.
 */

require_once __DIR__ . '/vocabulary_settings.php';
require_once __DIR__ . '/rdf_importer.php';


/**
 * Builds the namespace map used by additional RDF properties.
 *
 * Namespace definitions come from the vocabulary settings.
 * The vocabulary's own prefix is associated with its base IRI.
 */
function voclab_other_properties_namespaces(
    array $settings,
    string $prefix,
    string $base_uri
): array
{
    $namespaces = voclab_get_namespaces($settings);

    if (
        !voclab_is_valid_namespace_prefix($prefix) ||
        !voclab_is_valid_namespace_iri($base_uri)
    ) {
        throw new InvalidArgumentException(
            'Invalid vocabulary prefix or base IRI.'
        );
    }

    if (
        isset($namespaces[$prefix]) &&
        $namespaces[$prefix] !== $base_uri
    ) {
        throw new InvalidArgumentException(
            'The vocabulary prefix conflicts with a namespace definition.'
        );
    }

    $namespaces[$prefix] = $base_uri;

    return $namespaces;
}


/**
 * Parses one additional property, including nested blank-node statements.
 *
 * Vocabulary model construction uses the batch parser directly
 * to preserve shared identifiers across all resources.
 */
function voclab_parse_other_property(
    string $entry,
    array $namespaces
): array
{
    $properties = voclab_parse_other_property_entries(
        [$entry],
        $namespaces
    );

    return $properties[0];
}


/**
 * Splits stored additional properties without splitting RDF literals.
 *
 * Decodes VocLab storage escapes before interpreting Turtle quoting.
 * Only unescaped pipes outside literals and IRI references are separators.
 */
function voclab_split_other_properties(string $text): array
{
    $decoded = '';
    $separators = [];
    $length = strlen($text);

    // Decode storage escapes and remember actual separator positions.
    for ($index = 0; $index < $length; $index++) {
        $character = $text[$index];

        if ($character === '\\' && $index + 1 < $length) {
            $next = $text[$index + 1];

            if ($next === '\\' || $next === '|') {
                $decoded .= $next;
                $index++;
                continue;
            }
        }

        if ($character === '|') {
            $separators[strlen($decoded)] = true;
        }

        $decoded .= $character;
    }

    $values = [];
    $buffer = '';
    $quote = '';
    $inside_iri = false;
    $length = strlen($decoded);

    // Interpret Turtle quoting after decoding the storage layer.
    for ($index = 0; $index < $length; $index++) {
        $character = $decoded[$index];

        if ($quote !== '') {
            // An RDF escape protects the following character.
            if ($character === '\\' && $index + 1 < $length) {
                $buffer .= $character . $decoded[$index + 1];
                $index++;
                continue;
            }

            if (
                substr($decoded, $index, strlen($quote)) === $quote
            ) {
                $buffer .= $quote;
                $index += strlen($quote) - 1;
                $quote = '';
                continue;
            }

            $buffer .= $character;
            continue;
        }

        if ($inside_iri) {
            $buffer .= $character;

            if ($character === '>') {
                $inside_iri = false;
            }

            continue;
        }

        if ($character === '"' || $character === "'") {
            $triple_quote = str_repeat($character, 3);

            $quote = substr($decoded, $index, 3) === $triple_quote
                ? $triple_quote
                : $character;

            $buffer .= $quote;
            $index += strlen($quote) - 1;
            continue;
        }

        if ($character === '<') {
            $inside_iri = true;
            $buffer .= $character;
            continue;
        }

        if ($character === '|' && isset($separators[$index])) {
            $value = trim($buffer);

            if ($value !== '') {
                $values[] = $value;
            }

            $buffer = '';
            continue;
        }

        $buffer .= $character;
    }

    if ($quote !== '' || $inside_iri) {
        throw new InvalidArgumentException(
            'Unclosed RDF literal or IRI reference.'
        );
    }

    $value = trim($buffer);

    if ($value !== '') {
        $values[] = $value;
    }

    return $values;
}


/**
 * Returns the first unknown prefix outside literals and IRI references.
 *
 * Quoted literals and complete IRI references are skipped.
 * Blank node identifiers do not require namespace definitions.
 */
function voclab_find_unknown_property_prefix(
    string $entry,
    array $namespaces
): ?string
{
    $pattern = <<<'REGEX'
~<[^<>]*>|"""(?:\\.|(?!""")[^\\])*"""|'''(?:\\.|(?!''')[^\\])*'''|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|(?<![A-Za-z0-9_-])(?<prefix>[A-Za-z][A-Za-z0-9_-]*):~u
REGEX;

    $result = preg_match_all(
        $pattern,
        $entry,
        $matches,
        PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL
    );

    if ($result === false) {
        throw new InvalidArgumentException(
            'Unable to inspect RDF namespace prefixes.'
        );
    }

    foreach ($matches as $match) {
        $prefix = $match['prefix'] ?? null;

        if (
            $prefix !== null &&
            !array_key_exists($prefix, $namespaces)
        ) {
            return $prefix;
        }
    }

    return null;
}


/**
 * Parses additional property entries in a shared blank-node scope.
 *
 * Anonymous nodes remain distinct. Explicit blank-node identifiers
 * can be shared between entries. Nested statements are preserved.
 */
function voclab_parse_other_property_entries(
    array $entries,
    array $namespaces
): array
{
    $entries = array_values($entries);

    if ($entries === []) {
        return [];
    }

    $document = '';

    foreach ($namespaces as $prefix => $iri) {
        if (
            !is_string($prefix) ||
            !voclab_is_valid_namespace_prefix($prefix) ||
            !is_string($iri) ||
            !voclab_is_valid_namespace_iri($iri)
        ) {
            throw new InvalidArgumentException(
                'Invalid namespace definition.'
            );
        }

        $document .= '@prefix ' . $prefix . ': <' . $iri . "> .\n";
    }

    $subjects = [];

    foreach ($entries as $index => $entry) {
        $entry = trim((string) $entry);

        if ($entry === '' || strpbrk($entry, "\r\n") !== false) {
            throw new InvalidArgumentException(
                'Each property entry must contain one non-empty line.'
            );
        }

        $entries[$index] = $entry;
        $subject = 'urn:voclab:property-entry:' . $index;
        $subjects[$subject] = $index;

        $document .= '<' . $subject . '> ' . $entry . "\n.\n";
    }

    try {
        $triples = rdf_import_parse($document, 'turtle');
    } catch (Throwable $exception) {
        throw new InvalidArgumentException(
            'Invalid RDF properties: ' . $exception->getMessage(),
            0,
            $exception
        );
    }

    $roots = [];
    $nested = [];

    foreach ($triples as $triple_index => $triple) {
        $subject = $triple['subject'];

        if (array_key_exists($subject, $subjects)) {
            $roots[$subjects[$subject]][] = $triple;
        } elseif (str_starts_with($subject, '_:')) {
            $nested[$triple_index] = $triple;
        } else {
            throw new InvalidArgumentException(
                'Unexpected subject in additional properties.'
            );
        }
    }

    $result = [];
    $used_nested = [];

    foreach ($entries as $index => $entry) {
        if (count($roots[$index] ?? []) !== 1) {
            throw new InvalidArgumentException(
                'Each entry must contain one predicate and one object.'
            );
        }

        $root = $roots[$index][0];
        $object = $root['object'];

        $property = [
            'source' => $entry,
            'predicate' => $root['predicate'],
            'object_type' => 'iri',
            'value' => $object,
            'language' => '',
            'datatype' => '',
            'rdf_object' => $object,
            'embedded_triples' => [],
            'embedded_properties' => []
        ];

        if (\pietercolpaert\hardf\Util::isLiteral($object)) {
            $property['object_type'] = 'literal';
            $property['value'] =
                \pietercolpaert\hardf\Util::getLiteralValue($object);
            $property['language'] =
                \pietercolpaert\hardf\Util::getLiteralLanguage($object);
            $property['datatype'] =
                \pietercolpaert\hardf\Util::getLiteralType($object);
        } elseif (str_starts_with($object, '_:')) {
            $property['object_type'] = 'blank';

            // Find the blank-node subgraph reachable from this object.
            $pending = [$object];
            $visited = [];

            while ($pending !== []) {
                $node = array_pop($pending);

                if (isset($visited[$node])) {
                    continue;
                }

                $visited[$node] = true;

                foreach ($nested as $triple) {
                    if (
                        $triple['subject'] === $node &&
                        str_starts_with($triple['object'], '_:')
                    ) {
                        $pending[] = $triple['object'];
                    }
                }
            }

            // Keep the parser's statement order.
            foreach ($nested as $triple_index => $triple) {
                if (isset($visited[$triple['subject']])) {
                    $property['embedded_triples'][] = $triple;

                    $property['embedded_properties'][$triple['subject']][] =
                        voclab_describe_embedded_property($triple);

                    $used_nested[$triple_index] = true;
                }
            }
        }

        $result[] = $property;
    }

    if (count($used_nested) !== count($nested)) {
        throw new InvalidArgumentException(
            'Additional properties contain disconnected statements.'
        );
    }

    return $result;
}


/**
 * Describes an embedded RDF object for the resource viewer.
 */
function voclab_describe_embedded_property(array $triple): array
{
    $object = $triple['object'];

    $property = [
        'predicate' => $triple['predicate'],
        'object_type' => 'iri',
        'value' => $object,
        'language' => '',
        'datatype' => ''
    ];

    if (\pietercolpaert\hardf\Util::isLiteral($object)) {
        $property['object_type'] = 'literal';
        $property['value'] =
            \pietercolpaert\hardf\Util::getLiteralValue($object);
        $property['language'] =
            \pietercolpaert\hardf\Util::getLiteralLanguage($object);
        $property['datatype'] =
            \pietercolpaert\hardf\Util::getLiteralType($object);
    } elseif (str_starts_with($object, '_:')) {
        $property['object_type'] = 'blank';
    }

    return $property;
}