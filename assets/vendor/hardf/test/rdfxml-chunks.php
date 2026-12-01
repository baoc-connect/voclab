<?php

declare(strict_types=1);

require_once __DIR__.'/../autoload.php';

use pietercolpaert\hardf\RdfXmlParser;

$input = '
<rdf:RDF
    xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
    xmlns:skos="http://www.w3.org/2004/02/skos/core#">

    <skos:Concept rdf:about="https://example.org/c001">

        <skos:prefLabel xml:lang="es">Documentación</skos:prefLabel>

        <skos:broader rdf:resource="https://example.org/c002"/>

        <skos:related rdf:nodeID="anonymous01"/>

    </skos:Concept>

    <rdf:Description rdf:nodeID="anonymous01">

        <skos:prefLabel xml:lang="es">Información</skos:prefLabel>

    </rdf:Description>

</rdf:RDF>';

$passed = 0;
$failed = 0;

function check(
    string $name,
    bool $condition
): void {
    global $passed, $failed;

    if ($condition) {

        ++$passed;

        echo "[PASS] ".$name.PHP_EOL;

    } else {

        ++$failed;

        echo "[FAIL] ".$name.PHP_EOL;
    }
}

echo "RDF/XML chunk API tests\n";
echo "=======================\n\n";

// Reference result.

$parser = new RdfXmlParser();

$expected = $parser->parse($input);

check(
    'Reference document',
    count($expected) === 5
);

// Test 1: Processing multiple chunks.

$chunks = str_split($input, 50);

$emptyResults = true;

foreach ($chunks as $chunk) {

    if ($parser->parseChunk($chunk) !== []) {

        $emptyResults = false;
    }
}

check(
    'Non-final chunks return empty arrays',
    $emptyResults
);

$result = $parser->end();

check(
    'Chunk result matches direct parsing',
    $result === $expected
);

// Test 2: Finalize with the last chunk.

$chunks = str_split($input, 40);

$last = array_pop($chunks);

foreach ($chunks as $chunk) {

    $parser->parseChunk($chunk);
}

$result = $parser->parseChunk(
    $last,
    true
);

check(
    'Final chunk with finalize=true',
    $result === $expected
);

// Test 3: One-byte chunks.
// Includes UTF-8 characters split across fragments.

foreach (str_split($input, 1) as $chunk) {

    $parser->parseChunk($chunk);
}

$result = $parser->end();

check(
    'Single-byte chunks and UTF-8',
    $result === $expected
);

// Test 4: Complete document as a single chunk.

$result = $parser->parseChunk(
    $input,
    true
);

check(
    'Complete document in a single chunk',
    $result === $expected
);

// Test 5: Callback configured in constructor.

$received = [];
$prefixes = [];
$completed = false;

$parser = new RdfXmlParser(
    [],

    function (
        ?Exception $error,
        ?array $triple = null,
        ?array $finalPrefixes = null,
        $messageCounter = null
    ) use (
        &$received,
        &$completed
    ): void {

        if ($error !== null) {
            throw $error;
        }

        if ($triple !== null) {

            $received[] = $triple;

        } else {

            $completed = true;
        }
    },

    function (
        string $prefix,
        string $iri
    ) use (&$prefixes): void {

        $prefixes[$prefix] = $iri;
    }
);

foreach (str_split($input, 30) as $chunk) {

    $parser->parseChunk($chunk);
}

check(
    'No callback triples before finalization',
    empty($received)
);

$result = $parser->end();

check(
    'Constructor triple callback',
    $received === $expected
);

check(
    'Constructor prefix callback',
    isset($prefixes['rdf']) &&
    isset($prefixes['skos'])
);

check(
    'Completion callback after end',
    $completed
);

check(
    'Callback end return value',
    $result === null
);

// Test 6: Callbacks configured using setters.

$received = [];
$prefixes = [];

$parser = new RdfXmlParser();

$parser->setTripleCallback(
    function (
        ?Exception $error,
        ?array $triple = null
    ) use (&$received): void {

        if ($error !== null) {
            throw $error;
        }

        if ($triple !== null) {

            $received[] = $triple;
        }
    }
);

$parser->setPrefixCallback(
    function (
        string $prefix,
        string $iri
    ) use (&$prefixes): void {

        $prefixes[$prefix] = $iri;
    }
);

$parser->parseChunk($input);

$parser->end();

check(
    'Triple callback configured using setter',
    $received === $expected
);

check(
    'Prefix callback configured using setter',
    isset($prefixes['skos'])
);

// Test 7: Cumulative input size limit.

$parser = new RdfXmlParser([
    'maxInputSize' => 100,
]);

$rejected = false;

try {

    $parser->parseChunk(
        str_repeat('A', 60)
    );

    $parser->parseChunk(
        str_repeat('B', 60)
    );

} catch (RuntimeException $e) {

    $rejected = str_contains(
        $e->getMessage(),
        'Maximum RDF/XML input size exceeded'
    );
}

check(
    'Cumulative input size limit',
    $rejected
);

// Test 8: Malformed document.

$parser = new RdfXmlParser();

$rejected = false;

try {

    $parser->parseChunk('<rdf:RDF>');

    $parser->end();

} catch (RuntimeException $e) {

    $rejected = true;
}

check(
    'Malformed chunked document rejected',
    $rejected
);

// Test 9: Reuse after error.

$parser->parseChunk($input);

$result = $parser->end();

check(
    'Reuse after chunk parsing error',
    $result === $expected
);

// Test 10: Direct parse discards incomplete input.

$parser->parseChunk(
    '<incomplete>'
);

$result = $parser->parse($input);

check(
    'Direct parse discards incomplete chunks',
    $result === $expected
);

// Test 11: Blank node reset.

$parser->_resetBlankNodeIds();

$result = $parser->parse($input);

check(
    'Blank node identifier reset',
    $result === $expected
);

echo "\nSummary\n";
echo "=======\n";

echo "PASS: ".$passed.PHP_EOL;

echo "FAIL: ".$failed.PHP_EOL;

echo "Executed: ".($passed + $failed).PHP_EOL;

exit($failed > 0 ? 1 : 0);