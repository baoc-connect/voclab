<?php

/**
 * Vocabulary settings and namespace utilities.
 */


/**
 * Decodes vocabulary settings.
 *
 * NULL represents a vocabulary without custom settings.
 * Invalid stored settings are rejected instead of silently discarded.
 */
function voclab_decode_settings(?string $json): array
{
    if ($json === null) {
        return [];
    }

    $settings = json_decode(
        $json,
        false,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!$settings instanceof stdClass) {
        throw new UnexpectedValueException(
            'Vocabulary settings must be a JSON object.'
        );
    }

    // Decode nested objects as associative arrays for application use.
    return json_decode(
        $json,
        true,
        512,
        JSON_THROW_ON_ERROR
    );
}


/**
 * Encodes settings without storing predefined namespace definitions.
 */
function voclab_encode_settings(array $settings): string
{
    if (array_key_exists('namespaces', $settings)) {
        $settings['namespaces'] = (object)
            voclab_get_additional_namespaces($settings);
    }

    return json_encode(
        (object) $settings,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_THROW_ON_ERROR
    );
}


/**
 * Checks the supported namespace prefix syntax.
 *
 * Prefixes are case-sensitive and use a conservative ASCII syntax.
 * The colon is not part of the stored prefix.
 */
function voclab_is_valid_namespace_prefix(string $prefix): bool
{
    return preg_match(
        '/\A[A-Za-z][A-Za-z0-9_-]*\z/',
        $prefix
    ) === 1;
}


/**
 * Checks whether a namespace is an absolute IRI.
 *
 * Unicode characters are allowed. Characters forbidden in an
 * RDF IRI reference and malformed percent escapes are rejected.
 */
function voclab_is_valid_namespace_iri(string $iri): bool
{
    if (preg_match('//u', $iri) !== 1) {
        return false;
    }

    if (
        preg_match(
            '/\A[A-Za-z][A-Za-z0-9+.-]*:/',
            $iri
        ) !== 1
    ) {
        return false;
    }

    if (preg_match('/[\x00-\x20\x7F<>"{}|^`\\\\]/u', $iri)) {
        return false;
    }

    return preg_match('/%(?![0-9A-Fa-f]{2})/', $iri) === 0;
}


/**
 * Returns predefined and additional vocabulary namespaces.
 *
 * Standard prefixes cannot be associated with different IRIs.
 */
function voclab_get_namespaces(array $settings): array
{
    $namespaces = $settings['namespaces'] ?? [];
    $standard = voclab_standard_namespaces();

    if (!is_array($namespaces)) {
        throw new UnexpectedValueException(
            'Vocabulary namespaces must be a prefix-to-IRI map.'
        );
    }

    foreach ($namespaces as $prefix => $iri) {
        if (
            !is_string($prefix) ||
            !voclab_is_valid_namespace_prefix($prefix)
        ) {
            throw new UnexpectedValueException(
                'Invalid vocabulary namespace prefix.'
            );
        }

        if (
            !is_string($iri) ||
            !voclab_is_valid_namespace_iri($iri)
        ) {
            throw new UnexpectedValueException(
                'Invalid vocabulary namespace IRI.'
            );
        }

        if (
            array_key_exists($prefix, $standard) &&
            $standard[$prefix] !== $iri
        ) {
            throw new UnexpectedValueException(
                'A standard namespace prefix cannot be redefined: ' .
                $prefix
            );
        }
    }

    return array_merge($standard, $namespaces);
}


/**
 * Expands a prefixed name using the vocabulary namespaces.
 *
 * This function expects a prefixed name, not an arbitrary RDF term.
 * Unknown prefixes are rejected.
 */
function voclab_expand_prefixed_name(
    string $name,
    array $namespaces
): string
{
    $position = strpos($name, ':');

    if ($position === false) {
        throw new InvalidArgumentException(
            'A prefixed name must contain a colon.'
        );
    }

    $prefix = substr($name, 0, $position);
    $local_name = substr($name, $position + 1);

    if (!array_key_exists($prefix, $namespaces)) {
        throw new InvalidArgumentException(
            'Unknown namespace prefix: ' . $prefix
        );
    }

    return $namespaces[$prefix] . $local_name;
}


/**
 * Merges imported namespace declarations into vocabulary settings.
 *
 * Existing definitions and unrelated settings are preserved.
 * Conflicting or unsupported prefix names receive generated aliases.
 */
function voclab_merge_imported_namespaces(
    array $settings,
    array $declarations,
    string $own_prefix,
    string $base_uri
): array
{
    $namespaces = voclab_get_namespaces($settings);
    $occupied = $namespaces;

    // Reserve the vocabulary prefix without changing its meaning.
    $occupied[$own_prefix] = $base_uri;

    $generated_index = 1;

    foreach ($declarations as $declaration) {
        $prefix = (string) $declaration['prefix'];
        $iri = (string) $declaration['uri'];

        if (!voclab_is_valid_namespace_iri($iri)) {
            throw new InvalidArgumentException(
                'Invalid imported namespace IRI: ' . $iri
            );
        }

        // Repeated identical declarations require no additional entry.
        if (
            array_key_exists($prefix, $occupied) &&
            $occupied[$prefix] === $iri
        ) {
            continue;
        }

        if (
            !voclab_is_valid_namespace_prefix($prefix) ||
            array_key_exists($prefix, $occupied)
        ) {
            // Reuse an existing alias for the same namespace when possible.
            $existing_prefix = array_search($iri, $occupied, true);

            if ($existing_prefix !== false) {
                continue;
            }

            do {
                $prefix = 'ns' . $generated_index++;
            } while (array_key_exists($prefix, $occupied));
        }

        $namespaces[$prefix] = $iri;
        $occupied[$prefix] = $iri;
    }

    $settings['namespaces'] = $namespaces;

    return $settings;
}


/**
 * Returns the predefined RDF namespace prefixes.
 */
function voclab_standard_namespaces(): array
{
    return [
        'rdf' => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
        'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
        'skos' => 'http://www.w3.org/2004/02/skos/core#',
        'owl' => 'http://www.w3.org/2002/07/owl#',
        'xsd' => 'http://www.w3.org/2001/XMLSchema#'
    ];
}

/**
 * Returns only additional namespaces for storage and form editing.
 */
function voclab_get_additional_namespaces(array $settings): array
{
    return array_diff_key(
        voclab_get_namespaces($settings),
        voclab_standard_namespaces()
    );
}