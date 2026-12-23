<?php

/**
 * Shared read-only API queries.
 */

declare(strict_types=1);

require_once __DIR__ . '/vocabularies.php';


/**
 * Indicates that a resource URI has multiple public representations.
 */
class VoclabApiAmbiguityException extends RuntimeException
{
}


/**
 * Returns valid public vocabularies, optionally filtered by scheme URI.
 *
 * Always uses anonymous visibility rules, regardless of browser sessions.
 */
function voclab_api_public_vocabularies(array $uris = []): array
{
    $vocabularies = get_public_vocabularies_for_user(null);

    if ($uris === []) {
        return $vocabularies;
    }

    return array_values(array_filter(
        $vocabularies,
        static function (array $vocabulary) use ($uris): bool {
            return in_array(
                trim((string) $vocabulary['base_uri']),
                $uris,
                true
            );
        }
    ));
}


/**
 * Loads the complete public vocabulary and its parsed model.
 *
 * Visibility is checked again before returning the stored content.
 */
function voclab_api_public_vocabulary_details(int $id): ?array
{
    require_once __DIR__ . '/vocabulary_parser.php';
    require_once __DIR__ . '/other_properties.php';

    $vocabulary = get_vocabulary_basic_by_id($id);

    if (
        $vocabulary === null
        || (int) $vocabulary['is_public'] !== 1
        || $vocabulary['validation_status'] !== 'valid'
    ) {
        return null;
    }

    $namespaces = voclab_other_properties_namespaces(
        voclab_decode_settings($vocabulary['settings'] ?? null),
        $vocabulary['prefix'],
        $vocabulary['base_uri']
    );

    $model = parse_vocabulary_content(
        $vocabulary['source_content'],
        $vocabulary['source_format'],
        $vocabulary['base_uri'],
        $namespaces
    );

    return [
        'vocabulary' => $vocabulary,
        'model' => $model
    ];
}


/**
 * Finds public concepts by URI, optionally restricted to schemes or alias.
 *
 * Explicit URI requests must resolve to a single vocabulary per concept.
 */
function voclab_api_find_concepts(
    array $uris,
    array $scheme_uris = [],
    ?string $alias = null
): array
{
    if ($uris === [] && $scheme_uris === []) {
        return [];
    }

    $matches = [];
    $uri_owners = [];

    foreach (
        voclab_api_public_vocabularies($scheme_uris)
        as $catalogue_vocabulary
    ) {
        if (
            $alias !== null
            && strtolower((string) $catalogue_vocabulary['alias']) !== $alias
        ) {
            continue;
        }

        $details = voclab_api_public_vocabulary_details(
            (int) $catalogue_vocabulary['id']
        );

        if ($details === null) {
            continue;
        }

        $model = $details['model'];

        foreach ($model['concepts'] ?? [] as $code) {
            $resource = $model['resources'][$code] ?? null;

            if ($resource === null) {
                continue;
            }

            $uri = $resource['uri'];

            if ($uris !== [] && !in_array($uri, $uris, true)) {
                continue;
            }

            $owner = (int) $details['vocabulary']['id'];

            if (
                $uris !== []
                && isset($uri_owners[$uri])
                && $uri_owners[$uri] !== $owner
            ) {
                throw new VoclabApiAmbiguityException(
                    'A requested concept URI occurs in multiple public '
                    . 'vocabularies. Use the alias parameter to select one.'
                );
            }

            $uri_owners[$uri] = $owner;

            $matches[] = [
                'resource' => $resource,
                'vocabulary' => $details['vocabulary'],
                'model' => $model
            ];
        }
    }

    return $matches;
}


/**
 * Returns top concepts from one public vocabulary.
 *
 * A scheme URI shared by multiple vocabularies requires an alias.
 */
function voclab_api_top_concepts(
    string $scheme_uri,
    ?string $alias = null
): array
{
    $vocabularies = voclab_api_public_vocabularies([$scheme_uri]);

    if ($alias !== null) {
        $vocabularies = array_values(array_filter(
            $vocabularies,
            static function (array $vocabulary) use ($alias): bool {
                return strtolower((string) $vocabulary['alias']) === $alias;
            }
        ));
    }

    if (count($vocabularies) > 1) {
        throw new VoclabApiAmbiguityException(
            'The scheme URI occurs in multiple public vocabularies. '
            . 'Use the alias parameter to select one.'
        );
    }

    if ($vocabularies === []) {
        return [];
    }

    $details = voclab_api_public_vocabulary_details(
        (int) $vocabularies[0]['id']
    );

    if ($details === null) {
        return [];
    }

    $model = $details['model'];
    $matches = [];

    foreach ($model['hierarchy_roots'] ?? [] as $code) {
        $resource = $model['resources'][$code] ?? null;

        if (
            $resource === null
            || $resource['resource_type'] !== 'concept'
        ) {
            continue;
        }

        $matches[] = [
            'resource' => $resource,
            'vocabulary' => $details['vocabulary'],
            'model' => $model
        ];
    }

    return $matches;
}


/**
 * Returns immediate narrower concepts from one public representation.
 */
function voclab_api_narrower_concepts(
    string $concept_uri,
    ?string $alias = null
): array
{
    $parents = voclab_api_find_concepts(
        [$concept_uri],
        [],
        $alias
    );

    $matches = [];

    foreach ($parents as $parent) {
        $model = $parent['model'];

        foreach ($parent['resource']['narrower'] ?? [] as $code) {
            $resource = $model['resources'][$code] ?? null;

            if (
                $resource === null
                || $resource['resource_type'] !== 'concept'
            ) {
                continue;
            }

            $matches[$resource['uri']] = [
                'resource' => $resource,
                'vocabulary' => $parent['vocabulary'],
                'model' => $model
            ];
        }
    }

    return array_values($matches);
}


/**
 * Returns all ancestors of a public concept.
 *
 * Traverses every broader branch, avoids cycles and excludes
 * the requested concept from the result.
 */
function voclab_api_ancestor_concepts(
    string $concept_uri,
    ?string $alias = null
): array
{
    $concepts = voclab_api_find_concepts(
        [$concept_uri],
        [],
        $alias
    );

    $matches = [];

    foreach ($concepts as $concept) {
        $model = $concept['model'];
        $resource = $concept['resource'];

        $visited = [
            $resource['code'] => true
        ];

        $pending = array_values($resource['broader'] ?? []);
        $position = 0;

        // Process nearer ancestors before more distant ancestors.
        while ($position < count($pending)) {
            $code = $pending[$position];
            $position++;

            if (isset($visited[$code])) {
                continue;
            }

            $visited[$code] = true;

            $ancestor = $model['resources'][$code] ?? null;

            if (
                $ancestor === null
                || $ancestor['resource_type'] !== 'concept'
            ) {
                continue;
            }

            $matches[$ancestor['uri']] = [
                'resource' => $ancestor,
                'vocabulary' => $concept['vocabulary'],
                'model' => $model
            ];

            foreach ($ancestor['broader'] ?? [] as $parent_code) {
                if (!isset($visited[$parent_code])) {
                    $pending[] = $parent_code;
                }
            }
        }
    }

    return array_values($matches);
}


/**
 * Returns all concepts from one public vocabulary.
 *
 * A scheme URI shared by multiple vocabularies requires an alias.
 */
function voclab_api_scheme_concepts(
    string $scheme_uri,
    ?string $alias = null
): array
{
    $vocabularies = voclab_api_public_vocabularies([$scheme_uri]);

    if ($alias !== null) {
        $vocabularies = array_values(array_filter(
            $vocabularies,
            static function (array $vocabulary) use ($alias): bool {
                return strtolower((string) $vocabulary['alias']) === $alias;
            }
        ));
    }

    if (count($vocabularies) > 1) {
        throw new VoclabApiAmbiguityException(
            'The scheme URI occurs in multiple public vocabularies. '
            . 'Use the alias parameter to select one.'
        );
    }

    if ($vocabularies === []) {
        return [];
    }

    $details = voclab_api_public_vocabulary_details(
        (int) $vocabularies[0]['id']
    );

    if ($details === null) {
        return [];
    }

    $model = $details['model'];
    $matches = [];

    foreach ($model['concepts'] ?? [] as $code) {
        $resource = $model['resources'][$code] ?? null;

        if (
            $resource === null
            || $resource['resource_type'] !== 'concept'
        ) {
            continue;
        }

        $matches[] = [
            'resource' => $resource,
            'vocabulary' => $details['vocabulary'],
            'model' => $model
        ];
    }

    return $matches;
}


/**
 * Returns the resource types present in accessible public vocabularies.
 */
function voclab_api_resource_types(
    array $scheme_uris = [],
    ?string $alias = null
): array
{
    $types = [];

    foreach (
        voclab_api_public_vocabularies($scheme_uris)
        as $catalogue_vocabulary
    ) {
        if (
            $alias !== null
            && strtolower((string) $catalogue_vocabulary['alias']) !== $alias
        ) {
            continue;
        }

        $details = voclab_api_public_vocabulary_details(
            (int) $catalogue_vocabulary['id']
        );

        if ($details === null) {
            continue;
        }

        // Every vocabulary has a scheme, even without an explicit row.
        $types['conceptscheme'] = true;

        foreach ($details['model']['resources'] ?? [] as $resource) {
            $type = $resource['resource_type'] ?? '';

            if (in_array(
                $type,
                ['concept', 'collection', 'conceptscheme'],
                true
            )) {
                $types[$type] = true;
            }
        }
    }

    return array_keys($types);
}


/**
 * Finds public schemes, concepts and collections by canonical URI.
 *
 * Scheme row codes are not used to construct scheme identifiers.
 */
function voclab_api_find_data(
    array $uris,
    ?string $alias = null
): array
{
    if ($uris === []) {
        return [];
    }

    $matches = [];

    foreach (
        voclab_api_public_vocabularies()
        as $catalogue_vocabulary
    ) {
        if (
            $alias !== null
            && strtolower((string) $catalogue_vocabulary['alias']) !== $alias
        ) {
            continue;
        }

        $details = voclab_api_public_vocabulary_details(
            (int) $catalogue_vocabulary['id']
        );

        if ($details === null) {
            continue;
        }

        $vocabulary = $details['vocabulary'];
        $model = $details['model'];
        $candidates = [];

        $scheme_uri = trim((string) $vocabulary['base_uri']);

        if (in_array($scheme_uri, $uris, true)) {
            $candidates[] = [
                'kind' => 'conceptscheme',
                'uri' => $scheme_uri,
                'resource' => null
            ];
        }

        foreach ($model['resources'] ?? [] as $resource) {
            $kind = $resource['resource_type'] ?? '';

            // Explicit scheme rows are handled through the canonical base URI.
            if (!in_array($kind, ['concept', 'collection'], true)) {
                continue;
            }

            if (!in_array($resource['uri'], $uris, true)) {
                continue;
            }

            $candidates[] = [
                'kind' => $kind,
                'uri' => $resource['uri'],
                'resource' => $resource
            ];
        }

        foreach ($candidates as $candidate) {
            $uri = $candidate['uri'];

            if (isset($matches[$uri])) {
                throw new VoclabApiAmbiguityException(
                    'A requested URI has multiple public representations. '
                    . 'Use the alias parameter to select one vocabulary.'
                );
            }

            $matches[$uri] = [
                'kind' => $candidate['kind'],
                'resource' => $candidate['resource'],
                'vocabulary' => $vocabulary,
                'model' => $model
            ];
        }
    }

    return array_values($matches);
}

/**
 * Loads one public, valid vocabulary by alias.
 */
function voclab_api_public_vocabulary_by_alias(string $alias): ?array
{
    $id = get_vocabulary_id_by_alias(strtolower($alias));

    if ($id === null) {
        return null;
    }

    return voclab_api_public_vocabulary_details($id);
}


/**
 * Returns valid concept codes for an immediate semantic relation.
 *
 * Related relationships are interpreted symmetrically.
 */
function voclab_api_relation_codes(
    array $resource,
    array $model,
    string $relation
): array
{
    if (!in_array($relation, ['broader', 'narrower', 'related'], true)) {
        throw new InvalidArgumentException(
            'Unsupported concept relation.'
        );
    }

    $codes = $resource[$relation] ?? [];

    if ($relation === 'related') {
        $source_code = (string) $resource['code'];

        foreach ($model['concepts'] ?? [] as $code) {
            $candidate = $model['resources'][$code] ?? null;

            if ($candidate === null) {
                continue;
            }

            $references = array_map(
                'strval',
                $candidate['related'] ?? []
            );

            if (in_array($source_code, $references, true)) {
                $codes[] = (string) $code;
            }
        }
    }

    $valid = [];

    foreach ($codes as $code) {
        $target = $model['resources'][$code] ?? null;

        if (
            $target !== null
            && $target['resource_type'] === 'concept'
        ) {
            $valid[$target['uri']] = (string) $code;
        }
    }

    return array_values($valid);
}


/**
 * Searches labels in public, valid vocabularies.
 *
 * Asterisks are wildcards; all other characters are matched literally.
 */
function voclab_api_search_labels(
    string $query,
    ?string $language = null,
    ?string $alias = null,
    array $fields = ['prefLabel', 'altLabel', 'hiddenLabel'],
    array $scheme_uris = []
): array
{
    $query = trim($query);

    if ($query === '' || preg_match('//u', $query) !== 1) {
        throw new InvalidArgumentException(
            'The query parameter must be a non-empty UTF-8 string.'
        );
    }

    $pattern = '/\A'
        . str_replace('\*', '.*', preg_quote($query, '/'))
        . '\z/isu';

    $matches = [];

    foreach (voclab_api_public_vocabularies($scheme_uris) as $vocabulary) {
        if (
            $alias !== null
            && strtolower((string) $vocabulary['alias']) !== $alias
        ) {
            continue;
        }

        $details = voclab_api_public_vocabulary_details(
            (int) $vocabulary['id']
        );

        if ($details === null) {
            continue;
        }

        foreach ($details['model']['resources'] ?? [] as $resource) {
            if (
                !in_array(
                    $resource['resource_type'] ?? '',
                    ['concept', 'collection'],
                    true
                )
            ) {
                continue;
            }

            foreach ($fields as $field) {
                foreach ($resource[$field] ?? [] as $tag => $values) {
                    $tag = strtolower((string) $tag);

                    if (
                        $language !== null
                        && $tag !== $language
                        && !str_starts_with($tag, $language . '-')
                    ) {
                        continue;
                    }

                    foreach (array_unique($values) as $value) {
                        $value = trim((string) $value);
                        $matched = preg_match($pattern, $value);

                        if ($matched === false) {
                            throw new RuntimeException(
                                'The search pattern could not be evaluated.'
                            );
                        }

                        if ($matched !== 1) {
                            continue;
                        }

                        $matches[] = [
                            'resource' => $resource,
                            'vocabulary' => $details['vocabulary'],
                            'model' => $details['model'],
                            'field' => $field,
                            'value' => $value,
                            'language' => $tag,
                        ];
                    }
                }
            }
        }
    }

    usort(
        $matches,
        static function (array $left, array $right): int {
            return strnatcasecmp($left['value'], $right['value'])
                ?: strcmp(
                    (string) $left['vocabulary']['alias'],
                    (string) $right['vocabulary']['alias']
                )
                ?: strcmp(
                    $left['resource']['uri'],
                    $right['resource']['uri']
                )
                ?: strcmp($left['field'], $right['field'])
                ?: strcmp($left['language'], $right['language']);
        }
    );

    return $matches;
}


/**
 * Keeps one search match per resource and vocabulary.
 *
 * Preferred label matches take precedence over alternative
 * and hidden label matches.
 */
function voclab_api_unique_search_matches(array $matches): array
{
    $priorities = [
        'prefLabel' => 0,
        'altLabel' => 1,
        'hiddenLabel' => 2,
    ];

    $items = [];

    foreach ($matches as $match) {
        $key = (string) $match['vocabulary']['id']
            . "\0"
            . $match['resource']['uri'];

        if (
            !isset($items[$key])
            || $priorities[$match['field']]
                < $priorities[$items[$key]['field']]
        ) {
            $items[$key] = $match;
        }
    }

    return array_values($items);
}

/**
 * Filters search matches before deduplication and pagination.
 */
function voclab_api_filter_search_matches(
    array $matches,
    array $filters
): array
{
    $vocabularies = $filters['vocab'] === ''
        ? []
        : preg_split('/\s+/', strtolower($filters['vocab']));

    $types = $filters['type'] === ''
        ? []
        : preg_split('/\s+/', $filters['type']);

    $types = array_map(
        static fn(string $type): string => match ($type) {
            'skos:Concept' =>
                'http://www.w3.org/2004/02/skos/core#Concept',
            'skos:Collection' =>
                'http://www.w3.org/2004/02/skos/core#Collection',
            default => $type,
        },
        $types
    );

    $scopes = [];
    $items = [];

    foreach ($matches as $match) {
        $resource = $match['resource'];
        $vocabulary = $match['vocabulary'];

        if (
            $vocabularies !== []
            && !in_array(
                strtolower((string) $vocabulary['alias']),
                $vocabularies,
                true
            )
        ) {
            continue;
        }

        $type = 'http://www.w3.org/2004/02/skos/core#'
            . (
                $resource['resource_type'] === 'collection'
                    ? 'Collection'
                    : 'Concept'
            );

        if ($types !== [] && !in_array($type, $types, true)) {
            continue;
        }

        $vocabulary_id = (int) $vocabulary['id'];

        if (!array_key_exists($vocabulary_id, $scopes)) {
            $model = $match['model'];
            $allowed = null;

            foreach (['parent', 'group'] as $filter) {
                if ($filters[$filter] === '') {
                    continue;
                }

                $expected_type = $filter === 'parent'
                    ? 'concept'
                    : 'collection';

                $source = null;

                foreach ($model['resources'] ?? [] as $candidate) {
                    if (
                        $candidate['uri'] === $filters[$filter]
                        && $candidate['resource_type'] === $expected_type
                    ) {
                        $source = $candidate;
                        break;
                    }
                }

                $codes = [];

                if ($source !== null && $filter === 'group') {
                    // Collection filters include direct members only.
                    foreach ($source['members'] ?? [] as $code) {
                        $codes[(string) $code] = true;
                    }
                } elseif ($source !== null) {
                    // Traverse descendants, excluding the starting concept.
                    $queue = [(string) $source['code']];
                    $visited = [(string) $source['code'] => true];
                    $position = 0;

                    while ($position < count($queue)) {
                        $code = $queue[$position++];
                        $current = $model['resources'][$code];

                        foreach (
                            voclab_api_relation_codes(
                                $current,
                                $model,
                                'narrower'
                            ) as $child_code
                        ) {
                            if (isset($visited[$child_code])) {
                                continue;
                            }

                            $visited[$child_code] = true;
                            $codes[$child_code] = true;
                            $queue[] = $child_code;
                        }
                    }
                }

                $allowed = $allowed === null
                    ? $codes
                    : array_intersect_key($allowed, $codes);
            }

            $scopes[$vocabulary_id] = $allowed;
        }

        $allowed = $scopes[$vocabulary_id];

        if (
            $allowed !== null
            && !isset($allowed[(string) $resource['code']])
        ) {
            continue;
        }

        $items[] = $match;
    }

    return $items;
}


/**
 * Searches concepts by label or notation prefix.
 *
 * Returns one representation per concept URI.
 */
function voclab_api_search_concepts(
    string $search,
    array $scheme_uris = [],
    ?string $alias = null,
    array $types = [],
    array $use = ['notation', 'label']
): array
{
    if (
        $types !== []
        && array_intersect(
            $types,
            [
                'skos:Concept',
                'http://www.w3.org/2004/02/skos/core#Concept',
            ]
        ) === []
    ) {
        return [];
    }

    $fields = [];

    if (in_array('notation', $use, true)) {
        $fields[] = 'notation';
    }

    if (in_array('label', $use, true)) {
        $fields = array_merge(
            $fields,
            ['prefLabel', 'altLabel', 'hiddenLabel']
        );
    }

    $matches = voclab_api_search_labels(
        trim($search) . '*',
        null,
        $alias,
        $fields,
        $scheme_uris
    );

    $items = [];
    $owners = [];

    foreach ($matches as $match) {
        if ($match['resource']['resource_type'] !== 'concept') {
            continue;
        }

        $uri = $match['resource']['uri'];
        $owner = (string) $match['vocabulary']['id'];

        if (isset($owners[$uri]) && $owners[$uri] !== $owner) {
            throw new VoclabApiAmbiguityException(
                'A matching URI has multiple public representations. '
                . 'Use the alias parameter to select one vocabulary.'
            );
        }

        $owners[$uri] = $owner;

        if (!isset($items[$uri])) {
            $items[$uri] = $match;
        }
    }

    return array_values($items);
}


