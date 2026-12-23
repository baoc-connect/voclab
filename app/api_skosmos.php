<?php

/**
 * Skosmos-compatible response builders.
 */

declare(strict_types=1);


/**
 * Selects a label and its actual language.
 *
 * Falls back to the base language, an untagged label,
 * another available language and finally the catalogue title.
 */
function voclab_api_skosmos_label(
    array $labels,
    string $language,
    string $fallback
): array
{
    $normalized = [];

    foreach ($labels as $tag => $values) {
        foreach ($values as $value) {
            $value = trim((string) $value);

            if ($value !== '') {
                $normalized[strtolower((string) $tag)][] = $value;
            }
        }
    }

    $preferred = array_unique([
        $language,
        explode('-', $language)[0],
        ''
    ]);

    foreach ($preferred as $tag) {
        if (!empty($normalized[$tag])) {
            return [
                'value' => $normalized[$tag][0],
                'language' => $tag === '' ? null : $tag
            ];
        }
    }

    foreach ($normalized as $tag => $values) {
        return [
            'value' => $values[0],
            'language' => $tag === '' ? null : $tag
        ];
    }

    return [
        'value' => $fallback,
        'language' => null
    ];
}


/**
 * Builds the Skosmos vocabulary catalogue.
 */
function voclab_api_skosmos_vocabularies(string $language): array
{
    $items = [];

    foreach (
        voclab_api_public_vocabularies()
        as $catalogue_vocabulary
    ) {
        $details = voclab_api_public_vocabulary_details(
            (int) $catalogue_vocabulary['id']
        );

        if ($details === null) {
            continue;
        }

        $vocabulary = $details['vocabulary'];
        $labels = [];

        foreach ($details['model']['resources'] ?? [] as $resource) {
            if (($resource['resource_type'] ?? '') === 'conceptscheme') {
                $labels = $resource['prefLabel'] ?? [];
                break;
            }
        }

        $label = voclab_api_skosmos_label(
            $labels,
            $language,
            (string) $vocabulary['title']
        );

        $items[] = [
            // Preserve the actual language when a fallback label is used.
            '@context' => [
                '@language' => $label['language']
            ],
            'uri' => trim((string) $vocabulary['base_uri']),
            'id' => (string) $vocabulary['alias'],
            'title' => $label['value']
        ];
    }

    return [
        '@context' => [
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'id' => 'onki:vocabularyIdentifier',
            'title' => 'rdfs:label',
            'vocabularies' => [
                '@id' => 'onki:hasVocabulary',
                '@container' => '@set'
            ]
        ],
        'uri' => '',
        'vocabularies' => $items
    ];
}

/**
 * Converts multilingual values to JSON-LD literal objects.
 */
function voclab_api_skosmos_literals(array $values_by_language): array
{
    $literals = [];

    foreach ($values_by_language as $language => $values) {
        foreach ($values as $value) {
            $value = trim((string) $value);

            if ($value === '') {
                continue;
            }

            $literal = ['value' => $value];

            if ($language !== '') {
                $literal['lang'] = strtolower((string) $language);
            }

            $literals[] = $literal;
        }
    }

    return $literals;
}


/**
 * Builds the general information response for one vocabulary.
 */
function voclab_api_skosmos_vocabulary(
    array $details,
    string $language
): array
{
    $vocabulary = $details['vocabulary'];
    $model = $details['model'];
    $scheme_resource = [];

    foreach ($model['resources'] ?? [] as $resource) {
        if (($resource['resource_type'] ?? '') === 'conceptscheme') {
            $scheme_resource = $resource;
            break;
        }
    }

    $label = voclab_api_skosmos_label(
        $scheme_resource['prefLabel'] ?? [],
        $language,
        (string) $vocabulary['title']
    );

    $languages = array_values(array_unique(array_filter(
        array_map(
            static fn(string $tag): string => strtolower(trim($tag)),
            explode(',', (string) $vocabulary['available_languages'])
        ),
        static fn(string $tag): bool => $tag !== ''
    )));

    $scheme = [
        '@context' => [
            '@language' => $label['language']
        ],
        'uri' => trim((string) $vocabulary['base_uri']),
        'type' => 'skos:ConceptScheme',
        'prefLabel' => $label['value']
    ];

    foreach (['definition', 'scopeNote'] as $field) {
        $literals = voclab_api_skosmos_literals(
            $scheme_resource[$field] ?? []
        );

        if ($literals !== []) {
            $scheme[$field] = $literals;
        }
    }

    $description = trim(
        (string) ($vocabulary['description'] ?? '')
    );

    if (!isset($scheme['definition']) && $description !== '') {
        $scheme['definition'] = [
            ['value' => $description]
        ];
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'type' => '@type',
            'lang' => '@language',
            'value' => '@value',
            'id' => 'onki:vocabularyIdentifier',
            'title' => 'rdfs:label',
            'prefLabel' => 'skos:prefLabel',
            'definition' => [
                '@id' => 'skos:definition',
                '@container' => '@set'
            ],
            'scopeNote' => [
                '@id' => 'skos:scopeNote',
                '@container' => '@set'
            ],
            'defaultLanguage' => 'onki:defaultLanguage',
            'languages' => [
                '@id' => 'onki:language',
                '@container' => '@set'
            ],
            'conceptschemes' => [
                '@id' => 'onki:hasConceptScheme',
                '@container' => '@set'
            ]
        ],
        'uri' => '',
        'id' => (string) $vocabulary['alias'],
        'title' => $label['value'],
        'defaultLanguage' => $languages[0] ?? 'en',
        'languages' => $languages,
        'conceptschemes' => [$scheme]
    ];
}

/**
 * Builds a Skosmos resource type response.
 */
function voclab_api_skosmos_types(
    array $resource_types,
    string $language
): array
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

    // Built-in type labels are currently available in Spanish and English.
    $label_language = explode('-', $language)[0] === 'es'
        ? 'es'
        : 'en';

    $types = [];

    foreach ($resource_types as $resource_type) {
        if (!isset($definitions[$resource_type])) {
            continue;
        }

        $definition = $definitions[$resource_type];

        $types[] = [
            'uri' => 'http://www.w3.org/2004/02/skos/core#'
                . $definition['name'],
            'label' => $definition[$label_language]
        ];
    }

    return [
        '@context' => [
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'label' => 'rdfs:label',
            'superclass' => [
                '@id' => 'rdfs:subClassOf',
                '@type' => '@id'
            ],
            'types' => 'onki:hasType',
            '@language' => $label_language
        ],
        'uri' => '',
        'types' => $types
    ];
}

/**
 * Builds a Skosmos label response for a concept.
 *
 * The language parameter filters labels without language fallback.
 * Skosmos returns one preferred label and arrays for other labels.
 */
function voclab_api_skosmos_labels(
    array $resource,
    ?string $language = null
): array
{
    $result = [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'uri' => '@id',
            'prefLabel' => 'skos:prefLabel',
            'altLabel' => 'skos:altLabel',
            'hiddenLabel' => 'skos:hiddenLabel',
            '@language' => $language
        ],
        'uri' => $resource['uri']
    ];

    foreach (['prefLabel', 'altLabel', 'hiddenLabel'] as $field) {
        $labels = [];

        foreach ($resource[$field] ?? [] as $tag => $values) {
            $tag = strtolower((string) $tag);

            if (
                $language !== null
                && $tag !== $language
                && !str_starts_with($tag, $language . '-')
            ) {
                continue;
            }

            foreach ($values as $value) {
                $value = trim((string) $value);

                if ($value !== '') {
                    $labels[] = $value;
                }
            }
        }

        $labels = array_values(array_unique($labels));

        if ($labels === []) {
            continue;
        }

        $result[$field] = $field === 'prefLabel'
            ? $labels[0]
            : $labels;
    }

    return $result;
}

/**
 * Builds a compact concept description for Skosmos navigation.
 */
function voclab_api_skosmos_concept_summary(
    array $resource,
    array $model,
    string $language
): array
{
    $label = voclab_api_skosmos_label(
        $resource['prefLabel'] ?? [],
        $language,
        (string) $resource['code']
    );

    $has_children = false;

    foreach ($resource['narrower'] ?? [] as $code) {
        $child = $model['resources'][$code] ?? null;

        if (
            $child !== null
            && $child['resource_type'] === 'concept'
        ) {
            $has_children = true;
            break;
        }
    }

    $item = [
        '@context' => [
            '@language' => $label['language']
        ],
        'uri' => $resource['uri'],
        'label' => $label['value'],
        'hasChildren' => $has_children
    ];

    foreach ($resource['notation'] ?? [] as $values) {
        foreach ($values as $value) {
            $value = trim((string) $value);

            if ($value !== '') {
                $item['notation'] = $value;
                break 2;
            }
        }
    }

    return $item;
}


/**
 * Builds the top concepts response for one vocabulary.
 */
function voclab_api_skosmos_top_concepts(
    array $details,
    string $language
): array
{
    $model = $details['model'];
    $items = [];

    foreach ($model['hierarchy_roots'] ?? [] as $code) {
        $resource = $model['resources'][$code] ?? null;

        if (
            $resource === null
            || $resource['resource_type'] !== 'concept'
        ) {
            continue;
        }

        $items[] = voclab_api_skosmos_concept_summary(
            $resource,
            $model,
            $language
        );
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'label' => 'skos:prefLabel',
            'notation' => 'skos:notation',
            'hasChildren' => 'onki:hasChildren',
            'topconcepts' => [
                '@id' => 'skos:hasTopConcept',
                '@container' => '@set'
            ]
        ],
        'uri' => trim((string) $details['vocabulary']['base_uri']),
        'topconcepts' => $items
    ];
}


/**
 * Builds immediate relation and hierarchy-child responses.
 */
function voclab_api_skosmos_relations(
    array $match,
    string $operation,
    string $language
): array
{
    $resource = $match['resource'];
    $model = $match['model'];

    $relation = $operation === 'children'
        ? 'narrower'
        : $operation;

    $codes = voclab_api_relation_codes(
        $resource,
        $model,
        $relation
    );

    $items = [];

    foreach ($codes as $code) {
        $target = $model['resources'][$code];

        $summary = voclab_api_skosmos_concept_summary(
            $target,
            $model,
            $language
        );

        $item = [
            '@context' => $summary['@context'],
            'uri' => $summary['uri'],
            'prefLabel' => $summary['label']
        ];

        if ($operation === 'children') {
            $item['hasChildren'] = $summary['hasChildren'];

            if (isset($summary['notation'])) {
                $item['notation'] = $summary['notation'];
            }
        }

        $items[] = $item;
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'prefLabel' => 'skos:prefLabel',
            'notation' => 'skos:notation',
            'hasChildren' => 'onki:hasChildren',
            $relation => [
                '@id' => 'skos:' . $relation,
                '@container' => '@set'
            ]
        ],
        'uri' => $resource['uri'],
        $relation => $items
    ];
}

/**
 * Builds a compact description of a collection or concept member.
 */
function voclab_api_skosmos_group_item(
    array $resource,
    array $model,
    string $language
): array
{
    $label = voclab_api_skosmos_label(
        $resource['prefLabel'] ?? [],
        $language,
        (string) $resource['code']
    );

    $is_collection = $resource['resource_type'] === 'collection';
    $has_members = false;
    $child_groups = [];

    if ($is_collection) {
        foreach ($resource['members'] ?? [] as $code) {
            $member = $model['resources'][$code] ?? null;

            if (
                $member === null
                || !in_array(
                    $member['resource_type'],
                    ['concept', 'collection'],
                    true
                )
            ) {
                continue;
            }

            $has_members = true;

            if ($member['resource_type'] === 'collection') {
                $child_groups[] = $member['uri'];
            }
        }
    }

    $item = [
        '@context' => [
            '@language' => $label['language']
        ],
        'uri' => $resource['uri'],
        'prefLabel' => $label['value'],
        'type' => [
            $is_collection ? 'skos:Collection' : 'skos:Concept'
        ],
        'hasMembers' => $has_members
    ];

    if ($is_collection) {
        $item['childGroups'] = array_values(
            array_unique($child_groups)
        );
    }

    foreach ($resource['notation'] ?? [] as $values) {
        foreach ($values as $value) {
            $value = trim((string) $value);

            if ($value !== '') {
                $item['notation'] = $value;
                break 2;
            }
        }
    }

    return $item;
}


/**
 * Builds the vocabulary collection catalogue.
 */
function voclab_api_skosmos_groups(
    array $details,
    string $language
): array
{
    $model = $details['model'];
    $items = [];

    foreach ($model['collections'] ?? [] as $code) {
        $resource = $model['resources'][$code] ?? null;

        if (
            $resource === null
            || $resource['resource_type'] !== 'collection'
        ) {
            continue;
        }

        $items[] = voclab_api_skosmos_group_item(
            $resource,
            $model,
            $language
        );
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'type' => '@type',
            'prefLabel' => 'skos:prefLabel',
            'notation' => 'skos:notation',
            'hasMembers' => 'onki:hasMembers',
            'childGroups' => [
                '@id' => 'skos:member',
                '@type' => '@id',
                '@container' => '@set'
            ],
            'groups' => [
                '@id' => 'onki:hasGroup',
                '@container' => '@set'
            ]
        ],
        'uri' => '',
        'groups' => $items
    ];
}


/**
 * Builds the direct members response for one collection.
 */
function voclab_api_skosmos_group_members(
    array $resource,
    array $model,
    string $language
): array
{
    $items = [];

    foreach ($resource['members'] ?? [] as $code) {
        $member = $model['resources'][$code] ?? null;

        if (
            $member === null
            || !in_array(
                $member['resource_type'],
                ['concept', 'collection'],
                true
            )
        ) {
            continue;
        }

        $item = voclab_api_skosmos_group_item(
            $member,
            $model,
            $language
        );

        // Group membership returns direct members, not nested group contents.
        unset($item['childGroups']);

        $items[$member['uri']] = $item;
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'type' => '@type',
            'prefLabel' => 'skos:prefLabel',
            'notation' => 'skos:notation',
            'hasMembers' => 'onki:hasMembers',
            'members' => [
                '@id' => 'skos:member',
                '@container' => '@set'
            ]
        ],
        'uri' => $resource['uri'],
        'members' => array_values($items)
    ];
}

/**
 * Converts an RDF object into a compact JSON-LD value.
 */
function voclab_api_skosmos_rdf_object(array $property): array
{
    $object_type = $property['object_type'];
    $value = (string) $property['value'];

    if ($object_type === 'iri' || $object_type === 'blank') {
        return [
            'uri' => $object_type === 'iri'
                ? expand_rdf_resource($value)
                : $value
        ];
    }

    $literal = ['value' => $value];

    $language = (string) ($property['language'] ?? '');
    $datatype = (string) ($property['datatype'] ?? '');

    if ($language !== '') {
        $literal['lang'] = strtolower($language);

    } elseif (
        $datatype !== ''
        && $datatype !== 'http://www.w3.org/2001/XMLSchema#string'
    ) {
        $literal['type'] = expand_rdf_resource($datatype);
    }

    return $literal;
}


/**
 * Converts the shared RDF graph into Skosmos-compatible JSON-LD.
 *
 * Preserves additional predicates, literal datatypes and blank nodes.
 */
function voclab_api_skosmos_rdf_data(array $triples): array
{
    $skos = 'http://www.w3.org/2004/02/skos/core#';
    $rdf_type = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';

    $aliases = [
        $rdf_type => 'type',
        $skos . 'prefLabel' => 'prefLabel',
        $skos . 'altLabel' => 'altLabel',
        $skos . 'hiddenLabel' => 'hiddenLabel',
        $skos . 'broader' => 'broader',
        $skos . 'narrower' => 'narrower',
        $skos . 'related' => 'related',
        $skos . 'inScheme' => 'inScheme',
        $skos . 'exactMatch' => 'exactMatch',
        $skos . 'closeMatch' => 'closeMatch',
        $skos . 'broadMatch' => 'broadMatch',
        $skos . 'narrowMatch' => 'narrowMatch',
        $skos . 'relatedMatch' => 'relatedMatch'
    ];

    $nodes = [];

    foreach ($triples as $subject => $statements) {
        $node = [
            'uri' => expand_rdf_resource((string) $subject)
        ];

        $values_by_property = [];

        $append = static function (
            string $predicate,
            array $object
        ) use (
            &$values_by_property,
            $aliases,
            $skos,
            $rdf_type
        ): void {
            $predicate = expand_rdf_resource($predicate);

            $key = $aliases[$predicate] ?? (
                str_starts_with($predicate, $skos)
                    ? 'skos:' . substr($predicate, strlen($skos))
                    : $predicate
            );

            if ($predicate === $rdf_type) {
                if ($object['object_type'] !== 'iri') {
                    throw new UnexpectedValueException(
                        'An RDF type statement must reference an IRI.'
                    );
                }

                $value = expand_rdf_resource(
                    (string) $object['value']
                );

            } else {
                $value = voclab_api_skosmos_rdf_object($object);
            }

            // Deduplicate statements across standard and additional fields.
            $identity = json_encode(
                $value,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            );

            $values_by_property[$key][$identity] = $value;
        };

        foreach ($statements['resources'] ?? [] as $predicate => $objects) {
            foreach (array_keys($objects) as $object_uri) {
                $append(
                    $predicate,
                    [
                        'object_type' => str_starts_with(
                            (string) $object_uri,
                            '_:'
                        ) ? 'blank' : 'iri',
                        'value' => $object_uri
                    ]
                );
            }
        }

        foreach ($statements['literals'] ?? [] as $predicate => $languages) {
            foreach ($languages as $language => $values) {
                foreach ($values as $value) {
                    $append(
                        $predicate,
                        [
                            'object_type' => 'literal',
                            'value' => $value,
                            'language' => $language
                        ]
                    );
                }
            }
        }

        foreach ($statements['otherProperties'] ?? [] as $property) {
            $append($property['predicate'], $property);
        }

        foreach ($values_by_property as $key => $values) {
            $values = array_values($values);

            // Match compact JSON-LD: single values need not be arrays.
            $node[$key] = count($values) === 1
                ? $values[0]
                : $values;
        }

        $nodes[] = $node;
    }

    return [
        '@context' => [
            'skos' => $skos,
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'owl' => 'http://www.w3.org/2002/07/owl#',
            'xsd' => 'http://www.w3.org/2001/XMLSchema#',
            'uri' => '@id',
            'type' => '@type',
            'lang' => '@language',
            'value' => '@value',
            'graph' => '@graph',
            'label' => 'rdfs:label',
            'prefLabel' => 'skos:prefLabel',
            'altLabel' => 'skos:altLabel',
            'hiddenLabel' => 'skos:hiddenLabel',
            'broader' => 'skos:broader',
            'narrower' => 'skos:narrower',
            'related' => 'skos:related',
            'inScheme' => 'skos:inScheme',
            'exactMatch' => 'skos:exactMatch',
            'closeMatch' => 'skos:closeMatch',
            'broadMatch' => 'skos:broadMatch',
            'narrowMatch' => 'skos:narrowMatch',
            'relatedMatch' => 'skos:relatedMatch'
        ],
        'graph' => $nodes
    ];
}


/**
 * Builds a transitive hierarchy indexed by resource URI.
 *
 * Includes the starting concept and follows every hierarchy branch.
 */
function voclab_api_skosmos_transitive(
    array $resource,
    array $model,
    string $language,
    string $relation
): array
{
    if (!in_array($relation, ['broader', 'narrower'], true)) {
        throw new InvalidArgumentException(
            'Unsupported transitive relation.'
        );
    }

    $property = $relation . 'Transitive';
    $pending = [(string) $resource['code']];
    $visited = [];
    $items = [];
    $position = 0;

    while ($position < count($pending)) {
        $code = $pending[$position++];

        if (isset($visited[$code])) {
            continue;
        }

        $visited[$code] = true;
        $current = $model['resources'][$code] ?? null;

        if (
            $current === null
            || $current['resource_type'] !== 'concept'
        ) {
            continue;
        }

        $label = voclab_api_skosmos_label(
            $current['prefLabel'] ?? [],
            $language,
            (string) $current['code']
        );

        $item = [
            '@context' => [
                '@language' => $label['language'],

                // Ignore the SDK compatibility field in RDF expansion.
                'lang' => null,
            ],
            'uri' => $current['uri'],
            'prefLabel' => $label['value'],
        ];

        // The SDK reads this field instead of the JSON-LD context.
        if ($label['language'] !== null) {
            $item['lang'] = $label['language'];
        }

        $direct_uris = [];

        foreach (
            voclab_api_relation_codes($current, $model, $relation)
            as $target_code
        ) {
            $target = $model['resources'][$target_code];

            $direct_uris[$target['uri']] = true;

            if (!isset($visited[$target_code])) {
                $pending[] = $target_code;
            }
        }

        if ($direct_uris !== []) {
            $item[$relation] = array_keys($direct_uris);
        }

        $items[$current['uri']] = $item;
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'uri' => '@id',
            'prefLabel' => 'skos:prefLabel',
            $relation => [
                '@id' => 'skos:' . $relation,
                '@type' => '@id',
            ],
            $property => [
                '@id' => 'skos:' . $property,
                '@container' => '@index',
            ],
            '@language' => $language,
        ],
        'uri' => $resource['uri'],
        $property => $items,
    ];
}


/**
 * Builds the hierarchical context for a concept.
 *
 * Includes every ancestor branch, direct children along those branches,
 * and the vocabulary's top concepts.
 */
function voclab_api_skosmos_hierarchy(
    array $resource,
    array $details,
    string $language
): array
{
    $model = $details['model'];
    $scheme_uri = trim((string) $details['vocabulary']['base_uri']);

    $ancestors = voclab_api_skosmos_transitive(
        $resource,
        $model,
        $language,
        'broader'
    );

    $path = $ancestors['broaderTransitive'];
    $selected = array_fill_keys(array_keys($path), true);
    $resources_by_uri = [];
    $top_uris = [];

    foreach ($model['concepts'] ?? [] as $code) {
        $candidate = $model['resources'][$code] ?? null;

        if (
            $candidate !== null
            && $candidate['resource_type'] === 'concept'
        ) {
            $resources_by_uri[$candidate['uri']] = $candidate;
        }
    }

    foreach ($model['hierarchy_roots'] ?? [] as $code) {
        $candidate = $model['resources'][$code] ?? null;

        if (
            $candidate === null
            || $candidate['resource_type'] !== 'concept'
        ) {
            continue;
        }

        $top_uris[$candidate['uri']] = true;
        $selected[$candidate['uri']] = true;
    }

    $items = [];

    foreach ($selected as $uri => $_selected) {
        $current = $resources_by_uri[$uri] ?? null;

        if ($current === null) {
            continue;
        }

        $item = voclab_api_skosmos_concept_summary(
            $current,
            $model,
            $language
        );

        $item['prefLabel'] = $item['label'];
        unset($item['label']);

        if (isset($top_uris[$uri])) {
            $item['top'] = $scheme_uri;
            $item['tops'] = [$scheme_uri];
        }

        // Expand only the requested concept and its ancestor branches.
        if (isset($path[$uri])) {
            $broader = [];

            foreach (
                voclab_api_relation_codes($current, $model, 'broader')
                as $parent_code
            ) {
                $parent = $model['resources'][$parent_code];
                $broader[] = $parent['uri'];
            }

            if ($broader !== []) {
                $item['broader'] = $broader;
            }

            $children = [];

            foreach (
                voclab_api_relation_codes($current, $model, 'narrower')
                as $child_code
            ) {
                $children[] = voclab_api_skosmos_concept_summary(
                    $model['resources'][$child_code],
                    $model,
                    $language
                );
            }

            if ($children !== []) {
                $item['narrower'] = $children;
            }

            $item['hasChildren'] = $children !== [];
        }

        $items[$uri] = $item;
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'label' => 'skos:prefLabel',
            'prefLabel' => 'skos:prefLabel',
            'notation' => 'skos:notation',
            'hasChildren' => 'onki:hasChildren',
            'broader' => [
                '@id' => 'skos:broader',
                '@type' => '@id',
            ],
            'narrower' => [
                '@id' => 'skos:narrower',
                '@type' => '@id',
            ],
            'broaderTransitive' => [
                '@id' => 'skos:broaderTransitive',
                '@container' => '@index',
            ],
            'top' => [
                '@id' => 'skos:topConceptOf',
                '@type' => '@id',
            ],
            'tops' => [
                '@id' => 'skos:topConceptOf',
                '@type' => '@id',
            ],
            '@language' => $language,
        ],
        'uri' => $resource['uri'],
        'broaderTransitive' => $items,
    ];
}


/**
 * Converts label matches into Skosmos search results.
 */
function voclab_api_skosmos_search_results(
    array $matches,
    ?string $label_language = null
): array
{
    $items = [];

    foreach ($matches as $match) {
        $resource = $match['resource'];
        $matched_language = $match['language'] !== ''
            ? $match['language']
            : null;

        if (
            $match['field'] === 'prefLabel'
            && $label_language === null
        ) {
            $label = [
                'value' => $match['value'],
                'language' => $matched_language,
            ];
        } else {
            $label = voclab_api_skosmos_label(
                $resource['prefLabel'] ?? [],
                $label_language ?? $matched_language ?? 'en',
                (string) $resource['code']
            );
        }

        $item = [
            '@context' => [
                '@language' => $label['language'],
            ],
            'uri' => $resource['uri'],
            'type' => [
                'http://www.w3.org/2004/02/skos/core#'
                    . (
                        $resource['resource_type'] === 'collection'
                            ? 'Collection'
                            : 'Concept'
                    ),
            ],
            'prefLabel' => $label['value'],
            'lang' => $matched_language ?? $label['language'],
            'vocab' => (string) $match['vocabulary']['alias'],
        ];

        if ($match['field'] !== 'prefLabel') {
            $field = $match['field'];
            $item[$field] = $match['value'];

            $item['@context'][$field] = [
                '@id' => 'skos:' . $field,
                '@language' => $matched_language,
            ];
        } elseif (
            $label['value'] !== $match['value']
            || $label['language'] !== $matched_language
        ) {
            // Preserve the label that matched the search expression.
            $item['matchedPrefLabel'] = $match['value'];

            $item['@context']['matchedPrefLabel'] = [
                '@id' => 'skos:prefLabel',
                '@language' => $matched_language,
            ];
        }

        foreach ($resource['notation'] ?? [] as $values) {
            foreach ($values as $value) {
                $value = trim((string) $value);

                if ($value !== '') {
                    $item['notation'] = $value;
                    break 2;
                }
            }
        }

        $items[] = $item;
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'type' => '@type',
            'prefLabel' => 'skos:prefLabel',
            'matchedPrefLabel' => 'skos:prefLabel',
            'altLabel' => 'skos:altLabel',
            'hiddenLabel' => 'skos:hiddenLabel',
            'notation' => 'skos:notation',
            'results' => [
                '@id' => 'onki:results',
                '@container' => '@list',
            ],
            'lang' => null,
            'vocab' => null,
        ],
        'uri' => '',
        'results' => $items,
    ];
}

/**
 * Returns the alphabetical index group for a label.
 */
function voclab_api_skosmos_index_initial(string $label): string
{
    $label = trim($label);

    if ($label === '') {
        return '';
    }

    $initial = mb_substr($label, 0, 1, 'UTF-8');

    if (preg_match('/\p{L}/u', $initial) === 1) {
        return mb_strtoupper($initial, 'UTF-8');
    }

    if (preg_match('/\p{Nd}/u', $initial) === 1) {
        return '0-9';
    }

    return '!*';
}

/**
 * Collects preferred and alternative concept labels for an index language.
 */
function voclab_api_skosmos_index_labels(
    array $model,
    string $language
): array
{
    $items = [];

    foreach ($model['concepts'] ?? [] as $code) {
        $resource = $model['resources'][$code] ?? null;

        if (
            $resource === null
            || $resource['resource_type'] !== 'concept'
        ) {
            continue;
        }

        foreach (['prefLabel', 'altLabel'] as $field) {
            foreach ($resource[$field] ?? [] as $tag => $values) {
                $tag = strtolower((string) $tag);

                if (
                    $tag !== $language
                    && !str_starts_with($tag, $language . '-')
                ) {
                    continue;
                }

                foreach (array_unique($values) as $value) {
                    $value = trim((string) $value);

                    if ($value === '') {
                        continue;
                    }

                    $items[] = [
                        'resource' => $resource,
                        'field' => $field,
                        'value' => $value,
                        'language' => $tag,
                        'initial' => voclab_api_skosmos_index_initial($value),
                    ];
                }
            }
        }
    }

    return $items;
}

/**
 * Builds the list of available alphabetical index groups.
 */
function voclab_api_skosmos_index_letters(
    array $details,
    string $language
): array
{
    $groups = [];

    foreach (
        voclab_api_skosmos_index_labels($details['model'], $language)
        as $item
    ) {
        $groups[$item['initial']] = true;
    }

    $letters = array_values(array_filter(
        array_keys($groups),
        static fn(string $value): bool =>
            $value !== '0-9' && $value !== '!*'
    ));

    // Use language-aware collation when the intl extension is available.
    $collator = class_exists(\Collator::class)
        ? \Collator::create($language)
        : null;

    usort(
        $letters,
        static function (string $left, string $right) use ($collator): int {
            if ($collator !== null) {
                return $collator->compare($left, $right)
                    ?: strcmp($left, $right);
            }

            return strcmp($left, $right);
        }
    );

    if (isset($groups['!*'])) {
        $letters[] = '!*';
    }

    if (isset($groups['0-9'])) {
        $letters[] = '0-9';
    }

    return [
        '@context' => [
            'skosmos' => 'http://purl.org/net/skosmos#',
            'uri' => '@id',
            'indexLetters' => [
                '@id' => 'skosmos:indexLetters',
                '@container' => '@list',
                '@language' => $language,
            ],
        ],
        'uri' => '',
        'indexLetters' => $letters,
    ];
}

/**
 * Builds the entries for one alphabetical index group.
 */
function voclab_api_skosmos_index_concepts(
    array $details,
    string $language,
    string $letter
): array
{
    $entries = voclab_api_skosmos_index_labels(
        $details['model'],
        $language
    );

    $letter = mb_strtoupper(trim($letter), 'UTF-8');
    $known_initials = array_column($entries, 'initial');

    if (
        !in_array($letter, ['0-9', '!*'], true)
        && preg_match('/\A\p{L}\p{M}*\z/u', $letter) !== 1
        && !in_array($letter, $known_initials, true)
    ) {
        throw new InvalidArgumentException(
            'The index group must be a letter, 0-9 or !*.'
        );
    }

    $entries = array_values(array_filter(
        $entries,
        static fn(array $entry): bool => $entry['initial'] === $letter
    ));

    $collator = class_exists(\Collator::class)
        ? \Collator::create($language)
        : null;

    usort(
        $entries,
        static function (array $left, array $right) use ($collator): int {
            $comparison = $collator !== null
                ? $collator->compare($left['value'], $right['value'])
                : strcmp($left['value'], $right['value']);

            return $comparison
                ?: strcmp($left['value'], $right['value'])
                ?: strcmp(
                    $left['resource']['uri'],
                    $right['resource']['uri']
                )
                ?: strcmp($left['field'], $right['field'])
                ?: strcmp($left['language'], $right['language']);
        }
    );

    $items = [];

    foreach ($entries as $entry) {
        $resource = $entry['resource'];

        if ($entry['field'] === 'prefLabel') {
            $label = [
                'value' => $entry['value'],
                'language' => $entry['language'],
            ];
        } else {
            $label = voclab_api_skosmos_label(
                $resource['prefLabel'] ?? [],
                $entry['language'],
                (string) $resource['code']
            );
        }

        $item = [
            '@context' => [
                '@language' => $label['language'],
            ],
            'uri' => $resource['uri'],
            'prefLabel' => $label['value'],
            'lang' => $entry['language'],
        ];

        if ($entry['field'] === 'altLabel') {
            $item['altLabel'] = $entry['value'];

            $item['@context']['altLabel'] = [
                '@id' => 'skos:altLabel',
                '@language' => $entry['language'],
            ];
        }

        $items[] = $item;
    }

    return [
        '@context' => [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'skosmos' => 'http://purl.org/net/skosmos#',
            'uri' => '@id',
            'prefLabel' => 'skos:prefLabel',
            'altLabel' => 'skos:altLabel',
            'lang' => null,
            'indexConcepts' => [
                '@id' => 'skosmos:indexConcepts',
                '@container' => '@list',
            ],
        ],
        'uri' => '',
        'indexConcepts' => $items,
    ];
}


/**
 * Builds vocabulary statistics from the exported RDF graph.
 */
function voclab_api_skosmos_vocabulary_statistics(
    array $details,
    string $language
): array
{
    require_once __DIR__ . '/api_rdf.php';

    $graph = voclab_api_rdf_graph($details);

    $rdf_type = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';
    $subclass = 'http://www.w3.org/2000/01/rdf-schema#subClassOf';
    $rdfs_label = 'http://www.w3.org/2000/01/rdf-schema#label';
    $deprecated = 'http://www.w3.org/2002/07/owl#deprecated';
    $boolean = 'http://www.w3.org/2001/XMLSchema#boolean';
    $concept_type = 'http://www.w3.org/2004/02/skos/core#Concept';
    $collection_type = 'http://www.w3.org/2004/02/skos/core#Collection';

    $nodes = [];

    foreach ($graph as $subject => $data) {
        $node = [
            'types' => [],
            'parents' => [],
            'labels' => [],
            'deprecated' => false,
        ];

        foreach ($data['resources'] ?? [] as $predicate => $objects) {
            $predicate = expand_rdf_resource((string) $predicate);

            $field = match ($predicate) {
                $rdf_type => 'types',
                $subclass => 'parents',
                default => null,
            };

            if ($field === null) {
                continue;
            }

            foreach (array_keys($objects) as $object) {
                $node[$field][expand_rdf_resource((string) $object)] = true;
            }
        }

        foreach ($data['literals'] ?? [] as $predicate => $languages) {
            if (expand_rdf_resource((string) $predicate) !== $rdfs_label) {
                continue;
            }

            foreach ($languages as $tag => $values) {
                foreach ($values as $value) {
                    $node['labels'][strtolower((string) $tag)][] =
                        (string) $value;
                }
            }
        }

        foreach ($data['otherProperties'] ?? [] as $property) {
            $predicate = expand_rdf_resource(
                (string) ($property['predicate'] ?? '')
            );

            $object_type = $property['object_type'] ?? '';
            $value = (string) ($property['value'] ?? '');

            if ($object_type === 'iri') {
                $field = match ($predicate) {
                    $rdf_type => 'types',
                    $subclass => 'parents',
                    default => null,
                };

                if ($field !== null) {
                    $node[$field][expand_rdf_resource($value)] = true;
                }
            } elseif ($object_type === 'literal') {
                if ($predicate === $rdfs_label) {
                    $tag = strtolower(
                        (string) ($property['language'] ?? '')
                    );

                    $node['labels'][$tag][] = $value;
                }

                if (
                    $predicate === $deprecated
                    && expand_rdf_resource(
                        (string) ($property['datatype'] ?? '')
                    ) === $boolean
                    && in_array(trim($value), ['true', '1'], true)
                ) {
                    $node['deprecated'] = true;
                }
            }
        }

        $nodes[expand_rdf_resource((string) $subject)] = $node;
    }

    $classes = [];

    foreach ($nodes as $uri => $node) {
        foreach (array_keys($node['types']) as $type) {
            $classes[$type][$uri] = $node['deprecated'];
        }
    }

    $partition = static function (
        string $type,
        bool $is_subtype = false
    ) use (
        $classes,
        $nodes,
        $language,
        $concept_type,
        $collection_type
    ): array {
        if ($type === $concept_type) {
            $labels = [
                'en' => ['Concepts'],
                'es' => ['Conceptos'],
            ];
        } elseif ($type === $collection_type) {
            $labels = [
                'en' => ['Collections'],
                'es' => ['Colecciones'],
            ];
        } else {
            $labels = $nodes[$type]['labels'] ?? [];
        }

        $label = voclab_api_skosmos_label(
            $labels,
            $language,
            $type
        );

        $resources = $classes[$type] ?? [];
        $type_key = $is_subtype ? 'type' : 'class';

        return [
            '@context' => [
                '@language' => $label['language'],
            ],
            $type_key => $type,
            'label' => $label['value'],
            'count' => count($resources),
            'deprecatedCount' => count(array_filter($resources)),
        ];
    };

    $subtypes = [];
    ksort($classes, SORT_STRING);

    foreach (array_keys($classes) as $type) {
        if (in_array($type, [$concept_type, $collection_type], true)) {
            continue;
        }

        $pending = [$type];
        $visited = [];
        $position = 0;
        $supported = false;

        while ($position < count($pending)) {
            $current = $pending[$position++];

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            if (
                in_array(
                    $current,
                    [$concept_type, $collection_type],
                    true
                )
            ) {
                $supported = true;
                break;
            }

            foreach (
                array_keys($nodes[$current]['parents'] ?? [])
                as $parent
            ) {
                $pending[] = $parent;
            }
        }

        if ($supported) {
            $subtypes[] = $partition($type, true);
        }
    }

    $scheme_labels = [];

    foreach ($details['model']['resources'] ?? [] as $resource) {
        if ($resource['resource_type'] === 'conceptscheme') {
            $scheme_labels = $resource['prefLabel'] ?? [];
            break;
        }
    }

    $title = voclab_api_skosmos_label(
        $scheme_labels,
        $language,
        (string) $details['vocabulary']['title']
    );

    return [
        '@context' => [
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'void' => 'http://rdfs.org/ns/void#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'id' => 'onki:vocabularyIdentifier',
            'title' => 'rdfs:label',
            'label' => 'rdfs:label',
            'concepts' => 'void:classPartition',
            'conceptGroups' => 'void:classPartition',
            'subTypes' => [
                '@id' => 'void:classPartition',
                '@container' => '@set',
            ],
            'class' => [
                '@id' => 'void:class',
                '@type' => '@id',
            ],
            'type' => [
                '@id' => 'void:class',
                '@type' => '@id',
            ],
            'count' => 'void:entities',
            'deprecatedCount' => null,
            '@language' => $title['language'],
        ],
        'uri' => '',
        'id' => (string) $details['vocabulary']['alias'],
        'title' => $title['value'],
        'concepts' => $partition($concept_type),
        'conceptGroups' => $partition($collection_type),
        'subTypes' => $subtypes,
    ];
}

/**
 * Counts distinct concept label triples by property and language.
 */
function voclab_api_skosmos_label_statistics(
    array $details,
    string $language
): array
{
    require_once __DIR__ . '/api_rdf.php';

    $graph = voclab_api_rdf_graph($details);
    $rdf_type = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';
    $concept_type = 'http://www.w3.org/2004/02/skos/core#Concept';

    $properties = [
        'skos:prefLabel' => 'http://www.w3.org/2004/02/skos/core#prefLabel',
        'skos:altLabel' => 'http://www.w3.org/2004/02/skos/core#altLabel',
        'skos:hiddenLabel' => 'http://www.w3.org/2004/02/skos/core#hiddenLabel',
    ];

    $property_names = array_keys($properties);
    $property_lookup = array_flip($properties);
    $counts = [];
    $seen = [];

    foreach (
        explode(',', (string) $details['vocabulary']['available_languages'])
        as $tag
    ) {
        $tag = strtolower(trim($tag));

        if ($tag !== '') {
            $counts[$tag] = array_fill_keys($property_names, 0);
        }
    }

    $record = static function (
        string $subject,
        string $property,
        string $tag,
        string $value,
        string $datatype = ''
    ) use (&$counts, &$seen, $property_names): void {
        $tag = strtolower($tag);

        // Normalize equivalent RDF literal representations.
        if ($tag !== '') {
            $datatype =
                'http://www.w3.org/1999/02/22-rdf-syntax-ns#langString';
        } elseif ($datatype === '') {
            $datatype = 'http://www.w3.org/2001/XMLSchema#string';
        }

        $key = json_encode(
            [$subject, $property, $tag, $datatype, $value],
            JSON_THROW_ON_ERROR
        );

        if (isset($seen[$key])) {
            return;
        }

        $seen[$key] = true;
        $counts[$tag] ??= array_fill_keys($property_names, 0);
        $counts[$tag][$property]++;
    };

    foreach ($graph as $subject => $data) {
        $is_concept = false;

        foreach ($data['resources'] ?? [] as $predicate => $objects) {
            if (expand_rdf_resource((string) $predicate) !== $rdf_type) {
                continue;
            }

            foreach (array_keys($objects) as $object) {
                if (expand_rdf_resource((string) $object) === $concept_type) {
                    $is_concept = true;
                    break;
                }
            }
        }

        foreach ($data['otherProperties'] ?? [] as $property) {
            if (
                ($property['object_type'] ?? '') === 'iri'
                && expand_rdf_resource(
                    (string) ($property['predicate'] ?? '')
                ) === $rdf_type
                && expand_rdf_resource(
                    (string) ($property['value'] ?? '')
                ) === $concept_type
            ) {
                $is_concept = true;
            }
        }

        if (!$is_concept) {
            continue;
        }

        $subject = expand_rdf_resource((string) $subject);

        foreach ($data['literals'] ?? [] as $predicate => $languages) {
            $predicate = expand_rdf_resource((string) $predicate);

            if (!isset($property_lookup[$predicate])) {
                continue;
            }

            foreach ($languages as $tag => $values) {
                foreach ($values as $value) {
                    $record(
                        $subject,
                        $property_lookup[$predicate],
                        (string) $tag,
                        (string) $value
                    );
                }
            }
        }

        foreach ($data['otherProperties'] ?? [] as $property) {
            $predicate = expand_rdf_resource(
                (string) ($property['predicate'] ?? '')
            );

            if (
                ($property['object_type'] ?? '') !== 'literal'
                || !isset($property_lookup[$predicate])
            ) {
                continue;
            }

            $record(
                $subject,
                $property_lookup[$predicate],
                (string) ($property['language'] ?? ''),
                (string) ($property['value'] ?? ''),
                expand_rdf_resource(
                    (string) ($property['datatype'] ?? '')
                )
            );
        }
    }

    ksort($counts, SORT_STRING);
    $items = [];

    foreach ($counts as $tag => $values) {
        $item = [
            'language' => (string) $tag,
            'properties' => [],
        ];

        // Language names are optional and require the intl extension.
        if ($tag !== '' && class_exists(\Locale::class)) {
            $name = \Locale::getDisplayName(
                str_replace('-', '_', (string) $tag),
                $language
            );

            if (is_string($name) && $name !== '') {
                $item['literal'] = $name;
            }
        }

        foreach ($property_names as $property) {
            $item['properties'][] = [
                'property' => $property,
                'labels' => $values[$property],
            ];
        }

        $items[] = $item;
    }

    $scheme_labels = [];

    foreach ($details['model']['resources'] ?? [] as $resource) {
        if ($resource['resource_type'] === 'conceptscheme') {
            $scheme_labels = $resource['prefLabel'] ?? [];
            break;
        }
    }

    $title = voclab_api_skosmos_label(
        $scheme_labels,
        $language,
        (string) $details['vocabulary']['title']
    );

    return [
        '@context' => [
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'void' => 'http://rdfs.org/ns/void#',
            'void-ext' => 'http://ldf.fi/void-ext#',
            'onki' => 'http://schema.onki.fi/onki#',
            'uri' => '@id',
            'id' => 'onki:vocabularyIdentifier',
            'title' => 'rdfs:label',
            'languages' => 'void-ext:languagePartition',
            'language' => [
                '@id' => 'void-ext:language',
                '@language' => null,
            ],
            'properties' => 'void:propertyPartition',
            'property' => [
                '@id' => 'void:property',
                '@type' => '@id',
            ],
            'labels' => 'void:triples',
            'literal' => [
                '@id' => 'rdfs:label',
                '@language' => $language,
            ],
            '@language' => $title['language'],
        ],
        'uri' => '',
        'id' => (string) $details['vocabulary']['alias'],
        'title' => $title['value'],
        'languages' => $items,
    ];
}

/**
 * Resolves mapping targets using public local vocabularies.
 *
 * The source vocabulary takes precedence. Ambiguous external
 * representations are left unresolved.
 */
function voclab_api_skosmos_mapping_targets(
    array $details,
    array $uris,
    bool $external
): array
{
    if ($uris === []) {
        return [];
    }

    $wanted = array_fill_keys($uris, true);
    $candidates = [];
    $source_id = (string) $details['vocabulary']['id'];

    $collect = static function (array $candidate_details) use (
        &$candidates,
        $wanted
    ): void {
        $vocabulary = $candidate_details['vocabulary'];
        $id = (string) $vocabulary['id'];

        foreach ($candidate_details['model']['resources'] ?? [] as $resource) {
            if (
                !in_array(
                    $resource['resource_type'] ?? '',
                    ['concept', 'collection'],
                    true
                )
                || !isset($wanted[$resource['uri']])
            ) {
                continue;
            }

            $candidates[$resource['uri']][$id] = [
                'resource' => $resource,
                'vocabulary' => $vocabulary,
            ];
        }
    };

    $collect($details);

    if ($external && count($candidates) < count($wanted)) {
        foreach (voclab_api_public_vocabularies() as $vocabulary) {
            if ((string) $vocabulary['id'] === $source_id) {
                continue;
            }

            $candidate_details = voclab_api_public_vocabulary_details(
                (int) $vocabulary['id']
            );

            if ($candidate_details !== null) {
                $collect($candidate_details);
            }
        }
    }

    $targets = [];

    foreach ($candidates as $uri => $versions) {
        if (isset($versions[$source_id])) {
            $targets[$uri] = $versions[$source_id];
        } elseif (count($versions) === 1) {
            $targets[$uri] = reset($versions);
        }
    }

    return $targets;
}

/**
 * Builds Skosmos mappings and a serialized JSON-LD graph.
 */
function voclab_api_skosmos_mappings(
    array $resource,
    array $details,
    string $language,
    string $content_language,
    bool $external
): array
{
    require_once __DIR__ . '/api_rdf.php';

    $graph = voclab_api_rdf_graph($details, $resource['uri']);
    $source = $graph[$resource['uri']] ?? [];

    $relations = [
        'http://www.w3.org/2004/02/skos/core#exactMatch' => 'skos:exactMatch',
        'http://www.w3.org/2004/02/skos/core#narrowMatch' => 'skos:narrowMatch',
        'http://www.w3.org/2004/02/skos/core#broadMatch' => 'skos:broadMatch',
        'http://www.w3.org/2004/02/skos/core#closeMatch' => 'skos:closeMatch',
        'http://www.w3.org/2004/02/skos/core#relatedMatch' => 'skos:relatedMatch',
        'http://www.w3.org/2000/01/rdf-schema#seeAlso' => 'rdfs:seeAlso',
        'http://www.w3.org/2002/07/owl#sameAs' => 'owl:sameAs',
    ];

    $links = [];

    foreach ($source['resources'] ?? [] as $predicate => $objects) {
        $predicate = expand_rdf_resource((string) $predicate);

        if (!isset($relations[$predicate])) {
            continue;
        }

        foreach (array_keys($objects) as $object) {
            $uri = expand_rdf_resource((string) $object);

            if (!str_starts_with($uri, '_:')) {
                $links[$predicate][$uri] = true;
            }
        }
    }

    foreach ($source['otherProperties'] ?? [] as $property) {
        $predicate = expand_rdf_resource(
            (string) ($property['predicate'] ?? '')
        );

        if (
            ($property['object_type'] ?? '') === 'iri'
            && isset($relations[$predicate])
        ) {
            $uri = expand_rdf_resource((string) $property['value']);
            $links[$predicate][$uri] = true;
        }
    }

    $target_uris = [];

    foreach ($links as $objects) {
        foreach (array_keys($objects) as $uri) {
            $target_uris[$uri] = true;
        }
    }

    $targets = voclab_api_skosmos_mapping_targets(
        $details,
        array_keys($target_uris),
        $external
    );

    $items = [];

    foreach ($relations as $predicate => $type) {
        $objects = array_keys($links[$predicate] ?? []);
        sort($objects, SORT_STRING);

        foreach ($objects as $uri) {
            $target = $targets[$uri] ?? null;

            $label = voclab_api_skosmos_label(
                $target['resource']['prefLabel'] ?? [],
                $content_language,
                $uri
            );

            $member = ['uri' => $uri];
            $notation = null;

            if ($label['value'] !== $uri) {
                $member['prefLabel'] = [
                    $label['language'] ?? '' => $label['value'],
                ];
            }

            foreach ($target['resource']['notation'] ?? [] as $values) {
                foreach ($values as $value) {
                    $value = trim((string) $value);

                    if ($value !== '') {
                        $notation = $value;
                        break 2;
                    }
                }
            }

            if ($notation !== null) {
                $member['notation'] = $notation;
            }

            $item = [
                'uri' => $resource['uri'],
                'notation' => $notation,
                'type' => [$type],
                'prefLabel' => $label['value'],
                'from' => [
                    'memberSet' => [
                        ['uri' => $resource['uri']],
                    ],
                ],
                'to' => [
                    'memberSet' => [$member],
                ],
                'description' => '',
                'hrefLink' => $uri,
                'lang' => $label['language'] ?? '',
                'vocabName' => $target !== null
                    ? (string) $target['vocabulary']['title']
                    : (string) (parse_url($uri, PHP_URL_HOST) ?: ''),
                'typeLabel' => $type,
                'fromScheme' => [
                    'uri' => trim(
                        (string) $details['vocabulary']['base_uri']
                    ),
                ],
            ];

            if ($target !== null) {
                $item['toScheme'] = [
                    'uri' => trim(
                        (string) $target['vocabulary']['base_uri']
                    ),
                ];
            }

            $items[] = $item;
        }
    }

    return [
        'mappings' => $items,
        'graph' => json_encode(
            voclab_api_skosmos_rdf_data($graph),
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        ),
    ];
}

