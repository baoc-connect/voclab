<?php

/**
 * Shared RDF graph preparation for API responses.
 */

declare(strict_types=1);


/**
 * Builds the complete vocabulary graph or a resource description.
 *
 * Resource descriptions include the scheme, immediate semantic neighbours
 * or collection members, and all reachable blank-node descriptions.
 *
 * The returned structure is compatible with the existing RDF serializers.
 */
function voclab_api_rdf_graph(
    array $details,
    ?string $resource_uri = null
): array
{
    require_once __DIR__ . '/rdf_exporter.php';

    $vocabulary = $details['vocabulary'];
    $model = $details['model'];

    $scheme_uri = normalize_scheme_uri(
        (string) $vocabulary['base_uri']
    );

    // A scheme is identified by the base URI, not by its table row code.
    if ($resource_uri !== null && $resource_uri !== $scheme_uri) {
        $found = false;

        foreach ($model['resources'] ?? [] as $resource) {
            if (
                in_array(
                    $resource['resource_type'] ?? '',
                    ['concept', 'collection'],
                    true
                )
                && $resource['uri'] === $resource_uri
            ) {
                $found = true;
                break;
            }
        }

        if (!$found) {
            throw new OutOfBoundsException(
                'Resource not found in this vocabulary.'
            );
        }
    }

    $graph = build_vocabulary_rdf_triples(
        $vocabulary,
        $model
    );

    if ($resource_uri === null) {
        return $graph;
    }

    $selected = [
        $resource_uri => true,
        $scheme_uri => true
    ];

    // Follow named neighbours only from the requested resource.
    // Do not recursively expand the entire vocabulary.
    $neighbour_properties = [
        'skos:broader',
        'skos:narrower',
        'skos:related',
        'skos:member',
        'skos:hasTopConcept'
    ];

    foreach (
        $graph[$resource_uri]['resources'] ?? []
        as $property => $objects
    ) {
        if (!in_array($property, $neighbour_properties, true)) {
            continue;
        }

        foreach (array_keys($objects) as $object_uri) {
            if (isset($graph[$object_uri])) {
                $selected[$object_uri] = true;
            }
        }
    }

    // Traverse blank nodes separately, preserving nested structures
    // and stopping safely when nodes are shared or cyclic.
    $pending = array_keys($selected);
    $position = 0;

    while ($position < count($pending)) {
        $subject = $pending[$position];
        $position++;

        $blank_references = [];

        foreach (
            $graph[$subject]['resources'] ?? []
            as $objects
        ) {
            foreach (array_keys($objects) as $object_uri) {
                if (str_starts_with((string) $object_uri, '_:')) {
                    $blank_references[] = $object_uri;
                }
            }
        }

        foreach (
            $graph[$subject]['otherProperties'] ?? []
            as $property
        ) {
            if (($property['object_type'] ?? '') === 'blank') {
                $blank_references[] = $property['value'];
            }
        }

        foreach ($blank_references as $blank_uri) {
            if (
                isset($selected[$blank_uri])
                || !isset($graph[$blank_uri])
            ) {
                continue;
            }

            $selected[$blank_uri] = true;
            $pending[] = $blank_uri;
        }
    }

    return array_intersect_key($graph, $selected);
}


/**
 * Selects an RDF format using the explicit parameter or Accept header.
 */
function voclab_api_rdf_format(array $supported_formats): ?string
{
    if (array_key_exists('format', $_GET)) {
        $format = $_GET['format'];

        if (!is_string($format)) {
            throw new InvalidArgumentException(
                'The format parameter must be a string.'
            );
        }

        return in_array($format, $supported_formats, true)
            ? $format
            : null;
    }

    $accept = trim((string) ($_SERVER['HTTP_ACCEPT'] ?? '*/*'));

    if ($accept === '') {
        return $supported_formats[0] ?? null;
    }

    $ranges = [];

    foreach (explode(',', $accept) as $position => $entry) {
        $parts = array_map('trim', explode(';', $entry));
        $media_range = strtolower(array_shift($parts));
        $quality = 1.0;
        $valid = true;

        foreach ($parts as $parameter) {
            $pair = explode('=', $parameter, 2);

            if (count($pair) !== 2) {
                $valid = false;
                break;
            }

            $name = strtolower(trim($pair[0]));
            $value = trim($pair[1]);

            if ($name === 'q') {
                if (
                    preg_match(
                        '/\A(?:0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?)\z/',
                        $value
                    ) !== 1
                ) {
                    $valid = false;
                    break;
                }

                $quality = (float) $value;
            } elseif (
                $name !== 'charset'
                || strtolower(trim($value, '"')) !== 'utf-8'
            ) {
                // Unsupported representation parameters cannot match.
                $valid = false;
                break;
            }
        }

        if (!$valid) {
            continue;
        }

        $ranges[] = [
            'media' => $media_range,
            'quality' => $quality,
            'position' => $position,
        ];
    }

    $selected = null;
    $selected_rank = null;

    foreach ($supported_formats as $format) {
        [$type] = explode('/', $format, 2);
        $best_match = null;

        foreach ($ranges as $range) {
            if ($range['media'] === $format) {
                $specificity = 2;
            } elseif ($range['media'] === $type . '/*') {
                $specificity = 1;
            } elseif ($range['media'] === '*/*') {
                $specificity = 0;
            } else {
                continue;
            }

            // The most specific range determines this format's quality.
            if (
                $best_match === null
                || $specificity > $best_match['specificity']
            ) {
                $best_match = $range;
                $best_match['specificity'] = $specificity;
            }
        }

        if ($best_match === null || $best_match['quality'] <= 0) {
            continue;
        }

        $rank = [
            $best_match['quality'],
            $best_match['specificity'],
            -$best_match['position'],
        ];

        if ($selected_rank === null || $rank > $selected_rank) {
            $selected = $format;
            $selected_rank = $rank;
        }
    }

    return $selected;
}