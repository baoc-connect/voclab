<?php

/**
 * Entry point for the read-only API interfaces.
 *
 * Routes JSKOS and Skosmos requests and returns JSON responses.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/urls.php';
define('VOCLAB_API_REQUEST', true);
require_once __DIR__ . '/app/api_rdf.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');


/**
 * Sends a JSON response and finishes the request.
 */
function voclab_api_json(mixed $data, int $status = 200): never
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_THROW_ON_ERROR
    );

    http_response_code($status);

    echo $json;

    exit;
}


$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($method !== 'GET') {
    header('Allow: GET, OPTIONS');

    voclab_api_json(
        ['message' => 'HTTP method not allowed.'],
        405
    );
}


// Resolve the requested route relative to the installation.
$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$request_path = explode('?', $request_uri, 2)[0];
$base_path = app_base_path();

if (!str_starts_with($request_path, $base_path)) {
    voclab_api_json(
        ['message' => 'API endpoint not found.'],
        404
    );
}

$route = trim(
    substr($request_path, strlen($base_path)),
    '/'
);

// Resolve vocabulary-specific Skosmos routes.
$skosmos_vocabulary_alias = null;
$skosmos_index_letter = null;

if (
    preg_match(
        '#\Aapi/skosmos/([A-Za-z0-9_-]{1,64})/index/([^/]+)\z#',
        $route,
        $route_matches
    ) === 1
) {
    $skosmos_vocabulary_alias = strtolower($route_matches[1]);
    $skosmos_index_letter = rawurldecode($route_matches[2]);
    $route = 'api/skosmos/{alias}/index/{letter}';

} elseif (
    preg_match(
'#\Aapi/skosmos/([A-Za-z0-9_-]{1,64})/(types|label|topConcepts|broader|narrower|related|children|groups|groupMembers|data|broaderTransitive|narrowerTransitive|hierarchy|search|index|vocabularyStatistics|labelStatistics|mappings)\z#',
        $route,
        $route_matches
    ) === 1
) {
    $skosmos_vocabulary_alias = strtolower($route_matches[1]);
    $route = 'api/skosmos/{alias}/' . $route_matches[2];

} elseif (
    preg_match(
        '#\Aapi/skosmos/([A-Za-z0-9_-]{1,64})\z#',
        $route,
        $route_matches
    ) === 1
    && !in_array(
        strtolower($route_matches[1]),
        ['vocabularies', 'types', 'search', 'label', 'data'],
        true
    )
) {
    $skosmos_vocabulary_alias = strtolower($route_matches[1]);
    $route = 'api/skosmos/{alias}';
}


switch ($route) {
    case 'api/jskos/status':
        try {
            $config = require __DIR__ . '/config/config.php';

            $base_url = rtrim(
                trim((string) ($config['app_url'] ?? '')),
                '/'
            );

            $url_parts = parse_url($base_url);

            if (
                $url_parts === false
                || !in_array(
                    strtolower($url_parts['scheme'] ?? ''),
                    ['http', 'https'],
                    true
                )
                || empty($url_parts['host'])
                || isset($url_parts['query'])
                || isset($url_parts['fragment'])
                || isset($url_parts['user'])
                || isset($url_parts['pass'])
            ) {
                throw new RuntimeException(
                    'The configured application URL is invalid.'
                );
            }

            $api_url = $base_url . '/api/jskos';

            // Advertise implemented operations using SDK capability names.
            voclab_api_json([
                'schemes' => $api_url . '/voc',
                'top' => $api_url . '/voc/top',
                'concepts' => $api_url . '/concepts',
                'data' => $api_url . '/data',
                'narrower' => $api_url . '/concepts/narrower',
                'ancestors' => $api_url . '/concepts/ancestors',
                'types' => $api_url . '/types',
                'search' => $api_url . '/concepts/search',
                'suggest' => $api_url . '/concepts/suggest',                
                'config' => [
                    'title' => 'VocLab API',
                    'readOnly' => true
                ]
            ]);

        } catch (Throwable $exception) {
            error_log(
                'VocLab API status failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The API status could not be generated.'],
                500
            );
        }

    case 'api/jskos/voc/concepts':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $scheme_uris = voclab_api_list_parameter('uri');
            $alias = voclab_api_alias_parameter();

            if (count($scheme_uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept scheme.'
                );
            }

            $limit = voclab_api_integer_parameter('limit', 100);
            $offset = voclab_api_integer_parameter('offset', 0);

            if ($limit > 10000) {
                throw new InvalidArgumentException(
                    'The limit parameter must not exceed 10000.'
                );
            }

            $matches = voclab_api_scheme_concepts(
                $scheme_uris[0],
                $alias
            );

            $total = count($matches);
            $page = array_slice($matches, $offset, $limit);
            $concepts = [];

            foreach ($page as $match) {
                $concepts[] = voclab_api_jskos_concept(
                    $match['resource'],
                    $match['vocabulary'],
                    $match['model']
                );
            }

            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($concepts);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API scheme concept query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The scheme concept query could not be completed.'],
                500
            );
        }

    case 'api/jskos/voc/top':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $scheme_uris = voclab_api_list_parameter('uri');
            $alias = voclab_api_alias_parameter();

            if (count($scheme_uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept scheme.'
                );
            }

            $limit = voclab_api_integer_parameter('limit', 10000);
            $offset = voclab_api_integer_parameter('offset', 0);

            if ($limit > 10000) {
                throw new InvalidArgumentException(
                    'The limit parameter must not exceed 10000.'
                );
            }

            $matches = voclab_api_top_concepts(
                $scheme_uris[0],
                $alias
            );

            $total = count($matches);
            $page = array_slice($matches, $offset, $limit);
            $concepts = [];

            foreach ($page as $match) {
                $concepts[] = voclab_api_jskos_concept(
                    $match['resource'],
                    $match['vocabulary'],
                    $match['model']
                );
            }

            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($concepts);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API top concept query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The top concept query could not be completed.'],
                500
            );
        }      

    case 'api/jskos/voc':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $uris = voclab_api_list_parameter('uri');
            $alias = voclab_api_alias_parameter();

            $limit = voclab_api_integer_parameter('limit', 500);
            $offset = voclab_api_integer_parameter('offset', 0);

            if ($limit > 10000) {
                throw new InvalidArgumentException(
                    'The limit parameter must not exceed 10000.'
                );
            }

            $vocabularies = voclab_api_public_vocabularies($uris);

            if ($alias !== null) {
                $vocabularies = array_values(array_filter(
                    $vocabularies,
                    static function (array $vocabulary) use ($alias): bool {
                        return strtolower(
                            (string) $vocabulary['alias']
                        ) === $alias;
                    }
                ));
            }

            $total = count($vocabularies);
            $page = array_slice($vocabularies, $offset, $limit);
            $schemes = [];

            foreach ($page as $catalogue_vocabulary) {
                $details = voclab_api_public_vocabulary_details(
                    (int) $catalogue_vocabulary['id']
                );

                if ($details === null) {
                    continue;
                }

                $schemes[] = voclab_api_jskos_scheme(
                    $details['vocabulary'],
                    $details['model']
                );
            }

            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($schemes);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API vocabulary query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The vocabulary query could not be completed.'],
                500
            );
        }


    case 'api/jskos/concepts/ancestors':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $uris = voclab_api_list_parameter('uri');
            $alias = voclab_api_alias_parameter();

            if (count($uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept.'
                );
            }

            $limit = voclab_api_integer_parameter('limit', 10000);
            $offset = voclab_api_integer_parameter('offset', 0);

            if ($limit > 10000) {
                throw new InvalidArgumentException(
                    'The limit parameter must not exceed 10000.'
                );
            }

            $matches = voclab_api_ancestor_concepts(
                $uris[0],
                $alias
            );

            $total = count($matches);
            $page = array_slice($matches, $offset, $limit);
            $concepts = [];

            foreach ($page as $match) {
                $concepts[] = voclab_api_jskos_concept(
                    $match['resource'],
                    $match['vocabulary'],
                    $match['model']
                );
            }

            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($concepts);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API ancestor concept query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The ancestor concept query could not be completed.'],
                500
            );
        }

    case 'api/jskos/types':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $scheme_uris = voclab_api_list_parameter('uri');
            $alias = voclab_api_alias_parameter();

            $resource_types = voclab_api_resource_types(
                $scheme_uris,
                $alias
            );

            $types = array_map(
                'voclab_api_jskos_type',
                $resource_types
            );

            header('X-Total-Count: ' . count($types));
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($types);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API resource type query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The resource type query could not be completed.'],
                500
            );
        }

    case 'api/jskos/data':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $uris = voclab_api_list_parameter('uri');
            $alias = voclab_api_alias_parameter();

            $matches = voclab_api_find_data(
                $uris,
                $alias
            );

            $items = [];

            foreach ($matches as $match) {
                switch ($match['kind']) {
                    case 'conceptscheme':
                        $items[] = voclab_api_jskos_scheme(
                            $match['vocabulary'],
                            $match['model']
                        );
                        break;

                    case 'collection':
                        $items[] = voclab_api_jskos_collection(
                            $match['resource'],
                            $match['vocabulary'],
                            $match['model']
                        );
                        break;

                    case 'concept':
                        $items[] = voclab_api_jskos_concept(
                            $match['resource'],
                            $match['vocabulary'],
                            $match['model']
                        );
                        break;
                }
            }

            header('X-Total-Count: ' . count($items));
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($items);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API data query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The data query could not be completed.'],
                500
            );
        }
        
    case 'api/jskos/concepts':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $uris = voclab_api_list_parameter('uri');
            $scheme_uris = voclab_api_list_parameter('voc');
            $alias = voclab_api_alias_parameter();

            $limit = voclab_api_integer_parameter('limit', 100);
            $offset = voclab_api_integer_parameter('offset', 0);

            if ($limit > 10000) {
                throw new InvalidArgumentException(
                    'The limit parameter must not exceed 10000.'
                );
            }

            $matches = voclab_api_find_concepts(
                $uris,
                $scheme_uris,
                $alias
            );

            $total = count($matches);
            $page = array_slice($matches, $offset, $limit);
            $concepts = [];

            foreach ($page as $match) {
                $concepts[] = voclab_api_jskos_concept(
                    $match['resource'],
                    $match['vocabulary'],
                    $match['model']
                );
            }

            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($concepts);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API concept query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The concept query could not be completed.'],
                500
            );
        }

    case 'api/jskos/concepts/narrower':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_jskos.php';
            require_once __DIR__ . '/app/api_parameters.php';

            $uris = voclab_api_list_parameter('uri');
            $alias = voclab_api_alias_parameter();

            if (count($uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept.'
                );
            }

            $limit = voclab_api_integer_parameter('limit', 10000);
            $offset = voclab_api_integer_parameter('offset', 0);

            if ($limit > 10000) {
                throw new InvalidArgumentException(
                    'The limit parameter must not exceed 10000.'
                );
            }

            $matches = voclab_api_narrower_concepts(
                $uris[0],
                $alias
            );

            $total = count($matches);
            $page = array_slice($matches, $offset, $limit);
            $concepts = [];

            foreach ($page as $match) {
                $concepts[] = voclab_api_jskos_concept(
                    $match['resource'],
                    $match['vocabulary'],
                    $match['model']
                );
            }

            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($concepts);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab API narrower concept query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The narrower concept query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/vocabularies':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            // Skosmos requires lang for the vocabulary catalogue.
            $language = voclab_api_language_parameter('lang');

            $result = voclab_api_skosmos_vocabularies(
                $language
            );

            header(
                'X-Total-Count: '
                . count($result['vocabularies'])
            );

            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($result);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos vocabulary query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The vocabulary query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/{alias}':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $available_languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $available_languages[0] ?? 'en'
            );

            $result = voclab_api_skosmos_vocabulary(
                $details,
                $language
            );

            header('Content-Type: application/ld+json; charset=utf-8');

            voclab_api_json($result);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos vocabulary metadata query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The vocabulary query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/types':
    case 'api/skosmos/{alias}/types':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $alias = $skosmos_vocabulary_alias;
            $default_language = null;

            if ($alias !== null) {
                $details = voclab_api_public_vocabulary_by_alias($alias);

                if ($details === null) {
                    voclab_api_json(
                        ['message' => 'Vocabulary not found.'],
                        404
                    );
                }

                $languages = array_values(array_filter(
                    array_map(
                        'trim',
                        explode(
                            ',',
                            (string) $details['vocabulary']['available_languages']
                        )
                    ),
                    static fn(string $tag): bool => $tag !== ''
                ));

                $default_language = $languages[0] ?? 'en';
            }

            // Global types requires lang; vocabulary types has a default.
            $language = voclab_api_language_parameter(
                'lang',
                $default_language
            );

            $resource_types = voclab_api_resource_types(
                [],
                $alias
            );

            $result = voclab_api_skosmos_types(
                $resource_types,
                $language
            );

            header('Content-Type: application/ld+json; charset=utf-8');
            header('X-Total-Count: ' . count($result['types']));
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($result);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos resource type query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The resource type query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/label':
    case 'api/skosmos/{alias}/label':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $uris = voclab_api_list_parameter('uri');

            if (count($uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept.'
                );
            }

            $alias = $skosmos_vocabulary_alias
                ?? voclab_api_alias_parameter();

            if (
                $alias !== null
                && voclab_api_public_vocabulary_by_alias($alias) === null
            ) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $language = array_key_exists('lang', $_GET)
                ? voclab_api_language_parameter('lang')
                : null;

            $matches = voclab_api_find_concepts(
                $uris,
                [],
                $alias
            );

            if ($matches === []) {
                voclab_api_json(
                    ['message' => 'Concept not found.'],
                    404
                );
            }

            $result = voclab_api_skosmos_labels(
                $matches[0]['resource'],
                $language
            );

            header('Content-Type: application/ld+json; charset=utf-8');

            voclab_api_json($result);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos label query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The label query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/{alias}/topConcepts':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $scheme_uri = trim(
                (string) $details['vocabulary']['base_uri']
            );

            $requested_schemes = voclab_api_list_parameter('scheme');

            if (count($requested_schemes) > 1) {
                throw new InvalidArgumentException(
                    'The scheme parameter must identify exactly one concept scheme.'
                );
            }

            if (
                $requested_schemes !== []
                && $requested_schemes[0] !== $scheme_uri
            ) {
                voclab_api_json(
                    ['message' => 'Concept scheme not found in this vocabulary.'],
                    404
                );
            }

            $languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $languages[0] ?? 'en'
            );

            $result = voclab_api_skosmos_top_concepts(
                $details,
                $language
            );

            header('Content-Type: application/ld+json; charset=utf-8');
            header('X-Total-Count: ' . count($result['topconcepts']));
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($result);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos top concept query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The top concept query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/{alias}/broaderTransitive':
    case 'api/skosmos/{alias}/narrowerTransitive':
    case 'api/skosmos/{alias}/hierarchy':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $uris = voclab_api_list_parameter('uri');

            if (count($uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept.'
                );
            }

            $languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $languages[0] ?? 'en'
            );

            $resource = null;
            $model = $details['model'];

            foreach ($model['concepts'] ?? [] as $code) {
                $candidate = $model['resources'][$code] ?? null;

                if (
                    $candidate !== null
                    && $candidate['uri'] === $uris[0]
                ) {
                    $resource = $candidate;
                    break;
                }
            }

            if ($resource === null) {
                voclab_api_json(
                    ['message' => 'Concept not found.'],
                    404
                );
            }

            if ($route === 'api/skosmos/{alias}/hierarchy') {
                $result = voclab_api_skosmos_hierarchy(
                    $resource,
                    $details,
                    $language
                );
            } else {
                // Select the direction from the requested endpoint.
                $relation = $route === 'api/skosmos/{alias}/broaderTransitive'
                    ? 'broader'
                    : 'narrower';

                $result = voclab_api_skosmos_transitive(
                    $resource,
                    $model,
                    $language,
                    $relation
                );
            }

            header('Content-Type: application/ld+json; charset=utf-8');
            voclab_api_json($result);
        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );
        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos transitive hierarchy query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The transitive hierarchy query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/{alias}/broader':
    case 'api/skosmos/{alias}/narrower':
    case 'api/skosmos/{alias}/related':
    case 'api/skosmos/{alias}/children':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $uris = voclab_api_list_parameter('uri');

            if (count($uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept.'
                );
            }

            $languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $languages[0] ?? 'en'
            );

            $resource = null;

            foreach ($details['model']['concepts'] ?? [] as $code) {
                $candidate = $details['model']['resources'][$code] ?? null;

                if (
                    $candidate !== null
                    && $candidate['uri'] === $uris[0]
                ) {
                    $resource = $candidate;
                    break;
                }
            }

            if ($resource === null) {
                voclab_api_json(
                    ['message' => 'Concept not found.'],
                    404
                );
            }

            $operation = substr(
                $route,
                strrpos($route, '/') + 1
            );

            $result = voclab_api_skosmos_relations(
                [
                    'resource' => $resource,
                    'model' => $details['model']
                ],
                $operation,
                $language
            );

            $relation = $operation === 'children'
                ? 'narrower'
                : $operation;

            header('Content-Type: application/ld+json; charset=utf-8');
            header('X-Total-Count: ' . count($result[$relation]));
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($result);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos relation query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The relation query could not be completed.'],
                500
            );
        }

    case 'api/skosmos/{alias}/groups':
    case 'api/skosmos/{alias}/groupMembers':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $languages[0] ?? 'en'
            );

            if ($route === 'api/skosmos/{alias}/groups') {
                $result = voclab_api_skosmos_groups(
                    $details,
                    $language
                );

                $total = count($result['groups']);

            } else {
                $uris = voclab_api_list_parameter('uri');

                if (count($uris) !== 1) {
                    throw new InvalidArgumentException(
                        'The uri parameter must identify exactly one collection.'
                    );
                }

                $resource = null;

                foreach ($details['model']['collections'] ?? [] as $code) {
                    $candidate = $details['model']['resources'][$code] ?? null;

                    if (
                        $candidate !== null
                        && $candidate['uri'] === $uris[0]
                    ) {
                        $resource = $candidate;
                        break;
                    }
                }

                if ($resource === null) {
                    voclab_api_json(
                        ['message' => 'Collection not found.'],
                        404
                    );
                }

                $result = voclab_api_skosmos_group_members(
                    $resource,
                    $details['model'],
                    $language
                );

                $total = count($result['members']);
            }

            header('Content-Type: application/ld+json; charset=utf-8');
            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($result);

        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos collection query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The collection query could not be completed.'],
                500
            );
        }

case 'api/skosmos/data':
case 'api/skosmos/{alias}/data':
    try {
        require_once __DIR__ . '/app/api_queries.php';
        require_once __DIR__ . '/app/api_parameters.php';
        require_once __DIR__ . '/app/api_skosmos.php';
        require_once __DIR__ . '/app/api_rdf.php';

        $uris = voclab_api_list_parameter('uri');
        $resource_uri = $uris[0] ?? null;

        if ($skosmos_vocabulary_alias !== null) {
            if (count($uris) > 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify at most one resource.'
                );
            }

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }
        } else {
            // Global requests must identify exactly one resource.
            if (count($uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one resource.'
                );
            }

            $alias = voclab_api_alias_parameter();

            if (
                $alias !== null
                && voclab_api_public_vocabulary_by_alias($alias) === null
            ) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $matches = voclab_api_find_data($uris, $alias);

            if ($matches === []) {
                voclab_api_json(
                    ['message' => 'Resource not found.'],
                    404
                );
            }

            $details = [
                'vocabulary' => $matches[0]['vocabulary'],
                'model' => $matches[0]['model'],
            ];
        }

        $supported_formats = [
            'application/json',
            'application/ld+json',
            'text/turtle',
            'application/rdf+xml',
        ];

        // Keep negotiated representations separate in HTTP caches.
        header('Vary: Accept', false);

        $format = voclab_api_rdf_format($supported_formats);

        if ($format === null) {
            voclab_api_json(
                [
                    'message' => 'Unsupported RDF format.',
                    'supportedFormats' => $supported_formats,
                ],
                406
            );
        }

        // A null URI selects the complete vocabulary graph.
        $triples = voclab_api_rdf_graph($details, $resource_uri);

        if (
            $format === 'application/json'
            || $format === 'application/ld+json'
        ) {
            $result = voclab_api_skosmos_rdf_data($triples);

            header('Content-Type: ' . $format . '; charset=utf-8');
            voclab_api_json($result);
        }

        if ($format === 'text/turtle') {
            $body = serialize_vocabulary_turtle(
                $details['vocabulary'],
                $triples
            );
        } else {
            $body = serialize_vocabulary_rdfxml(
                $details['vocabulary'],
                $triples
            );
        }

        header('Content-Type: ' . $format . '; charset=utf-8');
        echo $body;
        exit;
    } catch (InvalidArgumentException $exception) {
        voclab_api_json(
            ['message' => $exception->getMessage()],
            400
        );
    } catch (VoclabApiAmbiguityException $exception) {
        voclab_api_json(
            ['message' => $exception->getMessage()],
            409
        );
    } catch (OutOfBoundsException $exception) {
        voclab_api_json(
            ['message' => $exception->getMessage()],
            404
        );
    } catch (Throwable $exception) {
        error_log(
            'VocLab Skosmos RDF data query failed: '
            . $exception->getMessage()
        );

        voclab_api_json(
            ['message' => 'The RDF data query could not be completed.'],
            500
        );
    }

    case 'api/skosmos/search':
    case 'api/skosmos/{alias}/search':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $query = $_GET['query'] ?? null;

            if (!is_string($query) || trim($query) === '') {
                throw new InvalidArgumentException(
                    'The query parameter must be a non-empty string.'
                );
            }

            $alias = $skosmos_vocabulary_alias
                ?? voclab_api_alias_parameter();

            if (
                $alias !== null
                && voclab_api_public_vocabulary_by_alias($alias) === null
            ) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $language = array_key_exists('lang', $_GET)
                ? voclab_api_language_parameter('lang')
                : null;

            $maxhits = voclab_api_integer_parameter('maxhits', 0);
            $offset = voclab_api_integer_parameter('offset', 0);

            $unique_parameter = $_GET['unique'] ?? '0';

            if (!is_string($unique_parameter)) {
                throw new InvalidArgumentException(
                    'The unique parameter must be 0, 1, false or true.'
                );
            }

            $unique_parameter = strtolower(trim($unique_parameter));

            if (
                !in_array(
                    $unique_parameter,
                    ['0', '1', 'false', 'true'],
                    true
                )
            ) {
                throw new InvalidArgumentException(
                    'The unique parameter must be 0, 1, false or true.'
                );
            }

            $unique = in_array(
                $unique_parameter,
                ['1', 'true'],
                true
            );

            $filters = [];

            foreach (['vocab', 'type', 'parent', 'group'] as $name) {
                $value = $_GET[$name] ?? '';

                if (!is_string($value)) {
                    throw new InvalidArgumentException(
                        'The ' . $name . ' parameter must be a string.'
                    );
                }

                $filters[$name] = trim($value);
            }

            $label_language = array_key_exists('labellang', $_GET)
                ? voclab_api_language_parameter('labellang')
                : null;

            $matches = voclab_api_search_labels(
                $query,
                $language,
                $alias
            );

            $matches = voclab_api_filter_search_matches(
                $matches,
                $filters
            );

            if ($unique) {
                $matches = voclab_api_unique_search_matches($matches);
            }

            // Count after deduplication and before pagination.
            $total = count($matches);

            $matches = array_slice(
                $matches,
                $offset,
                $maxhits > 0 ? $maxhits : null
            );

            $result = voclab_api_skosmos_search_results(
                $matches,
                $label_language
            );

            header('Content-Type: application/json; charset=utf-8');
            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($result);
        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );
        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos search failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The search could not be completed.'],
                500
            );
        }

    case 'api/jskos/concepts/search':
    case 'api/jskos/concepts/suggest':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_jskos.php';

            $search = $_GET['search'] ?? null;

            if (!is_string($search) || trim($search) === '') {
                throw new InvalidArgumentException(
                    'The search parameter must be a non-empty string.'
                );
            }

            // Empty optional filters mean that no restriction applies.
            $scheme_uris = (
                is_string($_GET['voc'] ?? null)
                && trim($_GET['voc']) === ''
            )
                ? []
                : voclab_api_list_parameter('voc');

            $types = (
                is_string($_GET['type'] ?? null)
                && trim($_GET['type']) === ''
            )
                ? []
                : voclab_api_list_parameter('type');
            $alias = voclab_api_alias_parameter();
            $limit = voclab_api_integer_parameter('limit', 100);
            $offset = voclab_api_integer_parameter('offset', 0);

            if (
                $alias !== null
                && voclab_api_public_vocabulary_by_alias($alias) === null
            ) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $use_parameter = $_GET['use'] ?? 'notation,label';

            if (!is_string($use_parameter)) {
                throw new InvalidArgumentException(
                    'The use parameter must contain label or notation.'
                );
            }

            $use = array_values(array_unique(array_map(
                'trim',
                explode(',', strtolower($use_parameter))
            )));

            if (
                $use === []
                || array_diff($use, ['label', 'notation']) !== []
            ) {
                throw new InvalidArgumentException(
                    'The use parameter must contain label or notation.'
                );
            }

            $matches = voclab_api_search_concepts(
                $search,
                $scheme_uris,
                $alias,
                $types,
                $use
            );

            $total = count($matches);
            $matches = array_slice($matches, $offset, $limit);
            $format = 'jskos';
            $languages = [];

            if ($route === 'api/jskos/concepts/suggest') {
                $format = $_GET['format'] ?? 'opensearch';

                if (!is_string($format)) {
                    throw new InvalidArgumentException(
                        'The format parameter must be a string.'
                    );
                }

                if (!in_array($format, ['opensearch', 'jskos'], true)) {
                    voclab_api_json(
                        [
                            'message' => 'Unsupported suggestion format.',
                            'supportedFormats' => ['opensearch', 'jskos'],
                        ],
                        406
                    );
                }

                $language_parameter = $_GET['language'] ?? '';

                if (!is_string($language_parameter)) {
                    throw new InvalidArgumentException(
                        'The language parameter must be a comma-separated language list.'
                    );
                }

                if (trim($language_parameter) !== '') {
                    foreach (explode(',', $language_parameter) as $tag) {
                        $tag = strtolower(trim($tag));

                        if (
                            strlen($tag) > 63
                            || preg_match(
                                '/\A[a-z]{1,8}(?:-[a-z0-9]{1,8})*\z/',
                                $tag
                            ) !== 1
                        ) {
                            throw new InvalidArgumentException(
                                'The language parameter contains an invalid language tag.'
                            );
                        }

                        $languages[] = $tag;
                    }

                    $languages = array_values(array_unique($languages));
                }
            }

            if ($format === 'opensearch') {
                $items = voclab_api_jskos_suggestions(
                    $search,
                    $matches,
                    $languages,
                    $use
                );
            } else {
                $items = [];

                foreach ($matches as $match) {
                    $items[] = voclab_api_jskos_concept(
                        $match['resource'],
                        $match['vocabulary'],
                        $match['model']
                    );
                }
            }

            header('Content-Type: application/json; charset=utf-8');
            header('X-Total-Count: ' . $total);
            header('Access-Control-Expose-Headers: X-Total-Count');

            voclab_api_json($items);
        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );
        } catch (VoclabApiAmbiguityException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                409
            );
        } catch (Throwable $exception) {
            error_log(
                'VocLab JSKOS concept search failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The concept search could not be completed.'],
                500
            );
        }

    case 'api/skosmos/{alias}/index':
    case 'api/skosmos/{alias}/index/{letter}':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $languages[0] ?? 'en'
            );

            if ($skosmos_index_letter === null) {
                $result = voclab_api_skosmos_index_letters(
                    $details,
                    $language
                );
            } else {
                $limit = voclab_api_integer_parameter('limit', 0);
                $offset = voclab_api_integer_parameter('offset', 0);

                $result = voclab_api_skosmos_index_concepts(
                    $details,
                    $language,
                    $skosmos_index_letter
                );

                $total = count($result['indexConcepts']);

                $result['indexConcepts'] = array_slice(
                    $result['indexConcepts'],
                    $offset,
                    $limit > 0 ? $limit : null
                );

                header('X-Total-Count: ' . $total);
                header('Access-Control-Expose-Headers: X-Total-Count');
            }

            header('Content-Type: application/ld+json; charset=utf-8');
            voclab_api_json($result);
        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );
        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos index letters query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The alphabetical index could not be completed.'],
                500
            );
        }        

    case 'api/skosmos/{alias}/vocabularyStatistics':
    case 'api/skosmos/{alias}/labelStatistics':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $languages[0] ?? 'en'
            );

            if ($route === 'api/skosmos/{alias}/labelStatistics') {
                $result = voclab_api_skosmos_label_statistics(
                    $details,
                    $language
                );
            } else {
                $result = voclab_api_skosmos_vocabulary_statistics(
                    $details,
                    $language
                );
            }

            header('Content-Type: application/ld+json; charset=utf-8');
            voclab_api_json($result);
        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );
        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos vocabulary statistics query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The vocabulary statistics could not be completed.'],
                500
            );
        }        

    case 'api/skosmos/{alias}/mappings':
        try {
            require_once __DIR__ . '/app/api_queries.php';
            require_once __DIR__ . '/app/api_parameters.php';
            require_once __DIR__ . '/app/api_skosmos.php';

            $details = voclab_api_public_vocabulary_by_alias(
                $skosmos_vocabulary_alias
            );

            if ($details === null) {
                voclab_api_json(
                    ['message' => 'Vocabulary not found.'],
                    404
                );
            }

            $uris = voclab_api_list_parameter('uri');

            if (count($uris) !== 1) {
                throw new InvalidArgumentException(
                    'The uri parameter must identify exactly one concept.'
                );
            }

            $languages = array_values(array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $details['vocabulary']['available_languages']
                    )
                ),
                static fn(string $tag): bool => $tag !== ''
            ));

            $language = voclab_api_language_parameter(
                'lang',
                $languages[0] ?? 'en'
            );

            $content_language = array_key_exists('clang', $_GET)
                ? voclab_api_language_parameter('clang')
                : $language;

            $external_parameter = $_GET['external'] ?? 'true';

            if (
                !is_string($external_parameter)
                || !in_array(
                    strtolower(trim($external_parameter)),
                    ['0', '1', 'false', 'true'],
                    true
                )
            ) {
                throw new InvalidArgumentException(
                    'The external parameter must be 0, 1, false or true.'
                );
            }

            $external = in_array(
                strtolower(trim($external_parameter)),
                ['1', 'true'],
                true
            );

            $resource = null;

            foreach ($details['model']['concepts'] ?? [] as $code) {
                $candidate = $details['model']['resources'][$code] ?? null;

                if (
                    $candidate !== null
                    && $candidate['uri'] === $uris[0]
                ) {
                    $resource = $candidate;
                    break;
                }
            }

            if ($resource === null) {
                voclab_api_json(
                    ['message' => 'Concept not found.'],
                    404
                );
            }

            $result = voclab_api_skosmos_mappings(
                $resource,
                $details,
                $language,
                $content_language,
                $external
            );

            header('Content-Type: application/json; charset=utf-8');
            voclab_api_json($result);
        } catch (InvalidArgumentException $exception) {
            voclab_api_json(
                ['message' => $exception->getMessage()],
                400
            );
        } catch (Throwable $exception) {
            error_log(
                'VocLab Skosmos mappings query failed: '
                . $exception->getMessage()
            );

            voclab_api_json(
                ['message' => 'The mappings query could not be completed.'],
                500
            );
        }
        
    default:
        voclab_api_json(
            ['message' => 'API endpoint not found.'],
            404
        );
}