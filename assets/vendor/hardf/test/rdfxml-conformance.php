<?php

declare(strict_types=1);

require_once __DIR__.'/../autoload.php';

use pietercolpaert\hardf\RdfXmlParser;
use pietercolpaert\hardf\TriGParser;
use pietercolpaert\hardf\Util;

const RDF = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';

const MF = 'http://www.w3.org/2001/sw/DataAccess/tests/test-manifest#';

const RDFT = 'http://www.w3.org/ns/rdftest#';

const TEST_BASE =
    'https://w3c.github.io/rdf-tests/rdf/rdf11/rdf-xml/';

/**
 * Reads a local test file.
 */
function readFileContent(string $filename): string
{
    $content = file_get_contents($filename);

    if ($content === false) {
        throw new RuntimeException(
            'Unable to read file: '.$filename
        );
    }

    return $content;
}

/**
 * Indexes RDF triples by subject and predicate.
 */
function indexTriples(array $triples): array
{
    $index = [];

    foreach ($triples as $triple) {

        $index[$triple['subject']]
              [$triple['predicate']][] =
                  $triple['object'];
    }

    return $index;
}

/**
 * Reads the members of an RDF list.
 */
function readRdfList(
    array $index,
    string $head
): array {
    $members = [];
    $visited = [];

    $current = $head;

    while ($current !== RDF.'nil') {

        if (isset($visited[$current])) {
            throw new RuntimeException(
                'Circular RDF list in manifest.'
            );
        }

        $visited[$current] = true;

        $first = $index[$current][RDF.'first'] ?? [];

        $rest = $index[$current][RDF.'rest'] ?? [];

        if (count($first) !== 1 || count($rest) !== 1) {
            throw new RuntimeException(
                'Malformed RDF list in manifest.'
            );
        }

        $members[] = $first[0];

        $current = $rest[0];
    }

    return $members;
}

/**
 * Converts a test IRI into a local filename.
 */
function testLocalPath(
    string $iri,
    string $directory,
    string $base
): string {
    if (!str_starts_with($iri, $base)) {
        throw new RuntimeException(
            'Unexpected test IRI: '.$iri
        );
    }

    $relative = rawurldecode(
        substr($iri, strlen($base))
    );

    $filename = realpath(
        $directory.'/'.$relative
    );

    if (
        $filename === false ||
        !str_starts_with($filename, $directory.'/') ||
        !is_file($filename)
    ) {
        throw new RuntimeException(
            'Invalid test file: '.$relative
        );
    }

    return $filename;
}

/**
 * Loads the active tests from the W3C manifest.
 */
function loadManifest(string $directory): array
{
    $content = readFileContent(
        $directory.'/manifest.ttl'
    );

    $manifestIRI = TEST_BASE.'manifest.ttl';

    $parser = new TriGParser([
        'format' => 'Turtle',
    ]);

    $triples = $parser->parse(
        '@base <'.$manifestIRI."> .\n".$content
    );

    $index = indexTriples($triples);

    $manifest = $index[$manifestIRI] ?? [];

    $base = $manifest[MF.'assumedTestBase'][0]
        ?? TEST_BASE;

    $head = $manifest[MF.'entries'][0] ?? null;

    if ($head === null) {
        throw new RuntimeException(
            'Manifest entries not found.'
        );
    }

    $entries = readRdfList($index, $head);

    $tests = [];

    foreach ($entries as $entry) {

        $properties = $index[$entry] ?? [];

        $types = $properties[RDF.'type'] ?? [];

        $name = $properties[MF.'name'][0] ?? null;

        $action = $properties[MF.'action'][0] ?? null;

        $result = $properties[MF.'result'][0] ?? null;

        if ($action === null) {
            throw new RuntimeException(
                'Missing action for test: '.$entry
            );
        }

        $tests[] = [
            'id' => $entry,

            'name' => $name !== null
                ? Util::getLiteralValue($name)
                : $entry,

            'types' => $types,

            'action_iri' => $action,

            'action_file' => testLocalPath(
                $action,
                $directory,
                $base
            ),

            'result_file' => $result !== null
                ? testLocalPath(
                    $result,
                    $directory,
                    $base
                )
                : null,
        ];
    }

    return $tests;
}

/**
 * Normalizes equivalent RDF literal representations.
 */
function normalizeTerm(string $term): string
{
    if (!Util::isLiteral($term)) {
        return $term;
    }

    $value = Util::getLiteralValue($term);

    $language = Util::getLiteralLanguage($term);

    $datatype = Util::getLiteralType($term);

    if ($language !== '') {
        return Util::createLiteral(
            $value,
            strtolower($language)
        );
    }

    if ($datatype === Util::XSDSTRING) {
        return Util::createLiteral($value);
    }

    return Util::createLiteral(
        $value,
        $datatype
    );
}

/**
 * Normalizes an RDF graph and removes duplicate triples.
 */
function normalizeGraph(array $triples): array
{
    $graph = [];

    foreach ($triples as $triple) {

        if (!empty($triple['graph'])) {
            throw new RuntimeException(
                'Unexpected named graph in RDF/XML test.'
            );
        }

        $normalized = [
            $triple['subject'],
            $triple['predicate'],
            normalizeTerm($triple['object']),
        ];

        $key = serialize($normalized);

        $graph[$key] = $normalized;
    }

    return array_values($graph);
}

/**
 * Returns the blank node identifiers of an RDF graph.
 */
function getBlankNodes(array $graph): array
{
    $nodes = [];

    foreach ($graph as $triple) {

        foreach ($triple as $term) {

            if (Util::isBlank($term)) {
                $nodes[$term] = true;
            }
        }
    }

    return array_keys($nodes);
}

/**
 * Generates a structural signature for a blank node.
 */
function blankNodeSignature(
    array $graph,
    string $node
): string {
    $patterns = [];

    foreach ($graph as $triple) {

        if (!in_array($node, $triple, true)) {
            continue;
        }

        $pattern = [];

        foreach ($triple as $term) {

            if ($term === $node) {

                $pattern[] = ['self'];

            } elseif (Util::isBlank($term)) {

                $pattern[] = ['blank'];

            } else {

                $pattern[] = ['term', $term];
            }
        }

        $patterns[] = serialize($pattern);
    }

    sort($patterns, SORT_STRING);

    return serialize($patterns);
}

/**
 * Generates a lookup index for an RDF graph.
 */
function graphIndex(array $graph): array
{
    $index = [];

    foreach ($graph as $triple) {
        $index[serialize($triple)] = true;
    }

    return $index;
}

/**
 * Checks whether a partial blank node mapping
 * is compatible with the expected RDF graph.
 */
function checkPartialMapping(
    array $actual,
    array $expectedIndex,
    array $mapping
): bool {
    foreach ($actual as $triple) {

        $mapped = [];

        $complete = true;

        foreach ($triple as $term) {

            if (Util::isBlank($term)) {

                if (!isset($mapping[$term])) {

                    $complete = false;

                    break;
                }

                $mapped[] = $mapping[$term];

            } else {

                $mapped[] = $term;
            }
        }

        if (
            $complete &&
            !isset($expectedIndex[serialize($mapped)])
        ) {
            return false;
        }
    }

    return true;
}

/**
 * Searches for a valid bijective blank node mapping.
 */
function searchBlankNodeMapping(
    array $actual,
    array $expectedIndex,
    array $nodes,
    array $candidates,
    array $mapping = [],
    array $used = [],
    int $position = 0
): bool {
    if ($position === count($nodes)) {

        return checkPartialMapping(
            $actual,
            $expectedIndex,
            $mapping
        );
    }

    $node = $nodes[$position];

    foreach ($candidates[$node] as $candidate) {

        if (isset($used[$candidate])) {
            continue;
        }

        $mapping[$node] = $candidate;

        $used[$candidate] = true;

        if (
            checkPartialMapping(
                $actual,
                $expectedIndex,
                $mapping
            ) &&
            searchBlankNodeMapping(
                $actual,
                $expectedIndex,
                $nodes,
                $candidates,
                $mapping,
                $used,
                $position + 1
            )
        ) {
            return true;
        }

        unset($mapping[$node]);

        unset($used[$candidate]);
    }

    return false;
}

/**
 * Checks whether two RDF graphs are isomorphic.
 */
function graphsAreIsomorphic(
    array $actual,
    array $expected
): bool {
    $actual = normalizeGraph($actual);

    $expected = normalizeGraph($expected);

    if (count($actual) !== count($expected)) {
        return false;
    }

    $actualNodes = getBlankNodes($actual);

    $expectedNodes = getBlankNodes($expected);

    if (count($actualNodes) !== count($expectedNodes)) {
        return false;
    }

    $expectedIndex = graphIndex($expected);

    $candidates = [];

    foreach ($actualNodes as $node) {

        $signature = blankNodeSignature(
            $actual,
            $node
        );

        $candidates[$node] = [];

        foreach ($expectedNodes as $candidate) {

            if (
                $signature === blankNodeSignature(
                    $expected,
                    $candidate
                )
            ) {
                $candidates[$node][] = $candidate;
            }
        }

        if (empty($candidates[$node])) {
            return false;
        }
    }

    usort(
        $actualNodes,
        static fn ($a, $b) =>
            count($candidates[$a]) <=>
            count($candidates[$b])
    );

    return searchBlankNodeMapping(
        $actual,
        $expectedIndex,
        $actualNodes,
        $candidates
    );
}

/**
 * Executes a single RDF/XML conformance test.
 */
function runTest(array $test): array
{
    $positive = in_array(
        RDFT.'TestXMLEval',
        $test['types'],
        true
    );

    $negative = in_array(
        RDFT.'TestXMLNegativeSyntax',
        $test['types'],
        true
    );

    if (!$positive && !$negative) {

        return [
            'status' => 'SKIP',
            'message' => 'Unsupported test type.',
        ];
    }

    $input = readFileContent(
        $test['action_file']
    );

    $parser = new RdfXmlParser([
        'baseIRI' => $test['action_iri'],
    ]);

    try {

        $actual = $parser->parse($input);

    } catch (RuntimeException | InvalidArgumentException $e) {

        if ($negative) {

            return [
                'status' => 'PASS',
                'message' => 'Invalid RDF/XML rejected.',
            ];
        }

        return [
            'status' => 'FAIL',
            'message' => $e->getMessage(),
        ];

    } catch (Throwable $e) {

        return [
            'status' => 'ERROR',
            'message' => $e->getMessage(),
        ];
    }

    if ($negative) {

        return [
            'status' => 'FAIL',
            'message' => 'Invalid RDF/XML accepted.',
        ];
    }

    if ($test['result_file'] === null) {

        return [
            'status' => 'ERROR',
            'message' => 'Expected result file missing.',
        ];
    }

    $expectedParser = new TriGParser([
        'format' => 'N-Triples',
    ]);

    $expected = $expectedParser->parse(
        readFileContent($test['result_file'])
    );

    if (graphsAreIsomorphic($actual, $expected)) {

        return [
            'status' => 'PASS',
            'message' => count($actual).' triples.',
        ];
    }

    return [
        'status' => 'FAIL',

        'message' => 'Graph mismatch. Actual: '.
            count(normalizeGraph($actual)).
            '; expected: '.
            count(normalizeGraph($expected)).
            ' distinct triples.',
    ];
}

/*
 * Main execution.
 */

$directory = $argv[1] ??
    getenv('HOME').
    '/rdfxml-testing/rdf-tests-main/rdf/rdf11/rdf-xml';

$directory = realpath($directory);

$filter = $argv[2] ?? '';

if ($directory === false) {

    fwrite(
        STDERR,
        "Test directory not found.\n"
    );

    exit(1);
}

$tests = loadManifest($directory);

$counts = [
    'PASS' => 0,
    'FAIL' => 0,
    'SKIP' => 0,
    'ERROR' => 0,
];

$startTime = microtime(true);

echo "RDF/XML 1.1 conformance tests\n";

echo "============================\n\n";

echo "Manifest entries: ".count($tests)."\n";

echo "Test directory: ".$directory."\n\n";

foreach ($tests as $test) {

    if (
        $filter !== '' &&
        !str_contains($test['id'], $filter) &&
        !str_contains($test['name'], $filter)
    ) {
        continue;
    }

    try {

        $result = runTest($test);

    } catch (Throwable $e) {

        $result = [
            'status' => 'ERROR',
            'message' => $e->getMessage(),
        ];
    }

    $status = $result['status'];

    ++$counts[$status];

    echo '['.$status.'] '.
        $test['name'].' — '.
        str_replace(
            ["\r", "\n"],
            ' ',
            $result['message']
        ).
        PHP_EOL;
}

$elapsed = microtime(true) - $startTime;

$evaluated = $counts['PASS'] + $counts['FAIL'];

echo "\nSummary\n";

echo "=======\n";

foreach ($counts as $status => $count) {

    echo $status.': '.$count.PHP_EOL;
}

echo 'Executed: '.array_sum($counts).PHP_EOL;

if ($evaluated > 0) {

    echo 'Pass rate: '.
        number_format(
            100 * $counts['PASS'] / $evaluated,
            2
        ).
        "%\n";
}

echo 'Elapsed time: '.
    number_format($elapsed, 3).
    " seconds\n";

exit(
    $counts['FAIL'] > 0 ||
    $counts['ERROR'] > 0 ? 1 : 0
);