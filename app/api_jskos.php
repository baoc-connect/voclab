<?php

/**
 * JSKOS response builders.
 */

declare(strict_types=1);


/**
 * Builds a JSKOS concept scheme using multilingual resource metadata.
 *
 * Catalogue metadata is used when the scheme resource has no labels
 * or definition. The scheme URI remains the vocabulary base URI.
 */
function voclab_api_jskos_scheme(
    array $vocabulary,
    array $model = []
): array
{
    $scheme = [
        '@context' => 'https://gbv.github.io/jskos/context.json',
        'uri' => trim((string) $vocabulary['base_uri']),
        'type' => [
            'http://www.w3.org/2004/02/skos/core#ConceptScheme'
        ]
    ];

    $scheme_resource = null;

    foreach ($model['resources'] ?? [] as $resource) {
        if (($resource['resource_type'] ?? '') === 'conceptscheme') {
            $scheme_resource = $resource;
            break;
        }
    }

    if ($scheme_resource !== null) {
        foreach (
            ['prefLabel', 'altLabel', 'hiddenLabel', 'definition', 'scopeNote']
            as $field
        ) {
            $values_by_language = [];

            foreach ($scheme_resource[$field] ?? [] as $language => $values) {
                $values = array_values(array_filter(
                    array_map(
                        static fn($value): string => trim((string) $value),
                        $values
                    ),
                    static fn(string $value): bool => $value !== ''
                ));

                if ($values === []) {
                    continue;
                }

                // Preserve untagged literals using an undetermined language.
                $language = $language === '' ? 'und' : $language;

                $values_by_language[$language] ??= [];

                $values_by_language[$language] = array_values(array_unique(
                    array_merge($values_by_language[$language], $values)
                ));
            }

            if ($values_by_language === []) {
                continue;
            }

            if ($field === 'prefLabel') {
                $scheme[$field] = [];

                foreach ($values_by_language as $language => $values) {
                    $scheme[$field][$language] = $values[0];
                }
            } else {
                $scheme[$field] = $values_by_language;
            }
        }

        $notations = [];

        foreach ($scheme_resource['notation'] ?? [] as $values) {
            foreach ($values as $value) {
                $value = trim((string) $value);

                if ($value !== '') {
                    $notations[] = $value;
                }
            }
        }

        if ($notations !== []) {
            $scheme['notation'] = array_values(array_unique($notations));
        }
    }

    if (empty($scheme['prefLabel'])) {
        $scheme['prefLabel'] = [
            'und' => (string) $vocabulary['title']
        ];
    }

    $description = trim(
        (string) ($vocabulary['description'] ?? '')
    );

    if (empty($scheme['definition']) && $description !== '') {
        $scheme['definition'] = [
            'und' => [$description]
        ];
    }

    return $scheme;
}



/**
 * Builds a JSKOS concept from the internal vocabulary model.
 */
function voclab_api_jskos_concept(
    array $resource,
    array $vocabulary,
    array $model
): array
{
    $concept = [
        '@context' => 'https://gbv.github.io/jskos/context.json',
        'uri' => $resource['uri'],
        'type' => [
            'http://www.w3.org/2004/02/skos/core#Concept'
        ],
        'inScheme' => [
            ['uri' => trim((string) $vocabulary['base_uri'])]
        ]
    ];

    foreach (
        ['prefLabel', 'altLabel', 'hiddenLabel', 'definition', 'scopeNote']
        as $field
    ) {
        $labels = [];

        foreach ($resource[$field] ?? [] as $language => $values) {
            $language = $language === '' ? 'und' : $language;

            foreach ($values as $value) {
                $value = trim((string) $value);

                if ($value !== '') {
                    $labels[$language][] = $value;
                }
            }
        }

        foreach ($labels as $language => $values) {
            $values = array_values(array_unique($values));

            $labels[$language] = $field === 'prefLabel'
                ? $values[0]
                : $values;
        }

        if ($labels !== []) {
            $concept[$field] = $labels;
        }
    }

    $notations = [];

    foreach ($resource['notation'] ?? [] as $values) {
        foreach ($values as $value) {
            $value = trim((string) $value);

            if ($value !== '') {
                $notations[] = $value;
            }
        }
    }

    if ($notations !== []) {
        $concept['notation'] = array_values(array_unique($notations));
    }

    foreach (['broader', 'narrower', 'related'] as $relation) {
        $targets = [];

        foreach ($resource[$relation] ?? [] as $code) {
            $target = $model['resources'][$code] ?? null;

            if (
                $target !== null
                && $target['resource_type'] === 'concept'
            ) {
                $targets[$target['uri']] = [
                    'uri' => $target['uri']
                ];
            }
        }

        $concept[$relation] = array_values($targets);
    }

    if (empty($resource['broader'])) {
        $concept['topConceptOf'] = $concept['inScheme'];
    }

    return $concept;
}


/**
 * Builds a JSKOS description of a supported resource type.
 */
function voclab_api_jskos_type(string $type): array
{
    $definitions = [
        'concept' => [
            'name' => 'Concept',
            'es' => 'Concepto',
            'en' => 'Concept'
        ],
        'collection' => [
            'name' => 'Collection',
            'es' => 'Colección',
            'en' => 'Collection'
        ],
        'conceptscheme' => [
            'name' => 'ConceptScheme',
            'es' => 'Esquema de conceptos',
            'en' => 'Concept scheme'
        ]
    ];

    if (!isset($definitions[$type])) {
        throw new InvalidArgumentException(
            'Unsupported resource type.'
        );
    }

    $definition = $definitions[$type];

    return [
        '@context' => 'https://gbv.github.io/jskos/context.json',
        'uri' => 'http://www.w3.org/2004/02/skos/core#'
            . $definition['name'],
        'prefLabel' => [
            'es' => $definition['es'],
            'en' => $definition['en']
        ]
    ];
}


/**
 * Builds a collection description using JSKOS common fields.
 *
 * Preserves the RDF Collection type and direct membership.
 * Nested collections remain references and are not flattened.
 */
function voclab_api_jskos_collection(
    array $resource,
    array $vocabulary,
    array $model
): array
{
    // Reuse the existing conversion of labels, notes and notation.
    $description = voclab_api_jskos_concept(
        $resource,
        $vocabulary,
        $model
    );

    $collection = array_intersect_key(
        $description,
        array_flip([
            '@context',
            'uri',
            'prefLabel',
            'altLabel',
            'hiddenLabel',
            'notation',
            'definition',
            'scopeNote',
            'inScheme'
        ])
    );

    $collection['type'] = [
        'http://www.w3.org/2004/02/skos/core#Collection'
    ];

    $members = [];

    foreach ($resource['members'] ?? [] as $code) {
        $member = $model['resources'][$code] ?? null;

        if ($member === null) {
            continue;
        }

        $member_type = $member['resource_type'] ?? '';

        if (!in_array($member_type, ['concept', 'collection'], true)) {
            continue;
        }

        $uri = $member['uri'];

        $members[$uri] = [
            'uri' => $uri,
            'type' => [
                'http://www.w3.org/2004/02/skos/core#'
                . ($member_type === 'concept' ? 'Concept' : 'Collection')
            ]
        ];
    }

    $collection['memberSet'] = array_values($members);

    return $collection;
}


/**
 * Selects a literal using a language priority list.
 */
function voclab_api_jskos_suggestion_literal(
    array $values,
    array $languages
): string
{
    $ordered_tags = [];

    foreach ($languages as $language) {
        $language = strtolower(trim((string) $language));

        if ($language === '') {
            continue;
        }

        $candidates = array_unique([
            $language,
            explode('-', $language, 2)[0],
        ]);

        foreach ($candidates as $candidate) {
            foreach (array_keys($values) as $tag) {
                if (strtolower((string) $tag) === $candidate) {
                    $ordered_tags[] = $tag;
                }
            }

            foreach (array_keys($values) as $tag) {
                if (
                    str_starts_with(
                        strtolower((string) $tag),
                        $candidate . '-'
                    )
                ) {
                    $ordered_tags[] = $tag;
                }
            }
        }
    }

    $ordered_tags[] = '';
    $ordered_tags = array_unique(array_merge(
        $ordered_tags,
        array_keys($values)
    ));

    foreach ($ordered_tags as $tag) {
        foreach ($values[$tag] ?? [] as $value) {
            $value = trim((string) $value);

            if ($value !== '') {
                return $value;
            }
        }
    }

    return '';
}

/**
 * Builds an OpenSearch suggestion response from concept matches.
 */
function voclab_api_jskos_suggestions(
    string $search,
    array $matches,
    array $languages,
    array $use
): array
{
    $labels = [];
    $descriptions = [];
    $uris = [];

    foreach ($matches as $match) {
        $resource = $match['resource'];

        $preferred_languages = $languages !== []
            ? $languages
            : explode(
                ',',
                (string) $match['vocabulary']['available_languages']
            );

        $label = voclab_api_jskos_suggestion_literal(
            $resource['prefLabel'] ?? [],
            $preferred_languages
        );

        if ($label === '') {
            $label = (string) $resource['code'];
        }

        $notation = voclab_api_jskos_suggestion_literal(
            $resource['notation'] ?? [],
            $preferred_languages
        );

        if (
            in_array('notation', $use, true)
            && !in_array('label', $use, true)
        ) {
            $title = $notation !== '' ? $notation : $label;
        } elseif (
            in_array('notation', $use, true)
            && $notation !== ''
            && $notation !== $label
        ) {
            $title = $notation . ' ' . $label;
        } else {
            $title = $label;
        }

        $description = voclab_api_jskos_suggestion_literal(
            $resource['definition'] ?? [],
            $preferred_languages
        );

        if ($description === '') {
            $description = voclab_api_jskos_suggestion_literal(
                $resource['scopeNote'] ?? [],
                $preferred_languages
            );
        }

        $labels[] = $title;
        $descriptions[] = $description;
        $uris[] = $resource['uri'];
    }

    return [$search, $labels, $descriptions, $uris];
}

