<?php

/**
 * Additional model preparation for the vocabulary viewer.
 */

declare(strict_types=1);


/**
 * Prepares a concept scheme description without modifying stored content.
 */
function voclab_viewer_prepare_scheme(
    array $model,
    array $vocabulary
): array
{
    $scheme = null;
    $scheme_code = null;

    foreach ($model['resources'] ?? [] as $code => $resource) {
        if (($resource['resource_type'] ?? '') === 'conceptscheme') {
            $scheme = $resource;
            $scheme_code = (string) $code;
            break;
        }
    }

    if ($scheme === null) {
        $scheme = [
            'resource_type' => 'conceptscheme',
            'code' => null,
            'prefLabel' => [],
            'altLabel' => [],
            'hiddenLabel' => [],
            'notation' => [],
            'definition' => [],
            'scopeNote' => [],
            'broader' => [],
            'narrower' => [],
            'related' => [],
            'memberOf' => [],
            'members' => [],
            'otherProperties' => []
        ];
    }

    // The row code does not determine the concept scheme URI.
    $scheme['uri'] = trim((string) $vocabulary['base_uri']);

    $has_labels = false;

    foreach ($scheme['prefLabel'] ?? [] as $values) {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                $has_labels = true;
                break 2;
            }
        }
    }

    if (!$has_labels) {
        $scheme['prefLabel'] = [
            '' => [(string) $vocabulary['title']]
        ];
    }

    $has_definition = false;

    foreach ($scheme['definition'] ?? [] as $values) {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                $has_definition = true;
                break 2;
            }
        }
    }

    $description = trim(
        (string) ($vocabulary['description'] ?? '')
    );

    if (!$has_definition && $description !== '') {
        $scheme['definition'] = [
            '' => [$description]
        ];
    }

    // Keep an explicit scheme row consistent with its exported identity.
    if ($scheme_code !== null) {
        $model['resources'][$scheme_code] = $scheme;
    }

    $model['scheme'] = $scheme;
    $model['scheme_code'] = $scheme_code;

    return $model;
}