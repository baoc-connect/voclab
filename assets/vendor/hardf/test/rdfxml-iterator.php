<?php

declare(strict_types=1);

require_once __DIR__.'/../autoload.php';

use pietercolpaert\hardf\RdfXmlParser;
use pietercolpaert\hardf\RdfXmlParserIterator;

$input = '
<rdf:RDF
    xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
    xmlns:skos="http://www.w3.org/2004/02/skos/core#">

    <skos:Concept rdf:about="https://example.org/c001">

        <skos:prefLabel xml:lang="es">Bibliotecas</skos:prefLabel>

        <skos:broader rdf:resource="https://example.org/c002"/>

        <skos:related rdf:nodeID="anonymous01"/>

    </skos:Concept>

    <rdf:Description rdf:nodeID="anonymous01">

        <skos:prefLabel xml:lang="es">Documentación</skos:prefLabel>

    </rdf:Description>

</rdf:RDF>';

$emptyInput = '
<rdf:RDF
    xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
/>';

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

echo "RDF/XML iterator tests\n";
echo "======================\n\n";

// Reference result.

$parser = new RdfXmlParser();

$expected = $parser->parse($input);

check(
    'Reference document',
    count($expected) === 5
);

// Test 1: Iterator interface.

$iterator = new RdfXmlParserIterator();

check(
    'Iterator interface',
    $iterator instanceof Iterator
);

// Test 2: String parsing.

$result = $iterator->parse($input);

check(
    'Parse returns iterator',
    $result instanceof Iterator
);

check(
    'String parsing',
    iterator_to_array($result) === $expected
);

// Test 3: Foreach.

$received = [];

foreach ($iterator as $triple) {

    $received[] = $triple;
}

check(
    'Foreach iteration',
    $received === $expected
);

// Test 4: Iterator rewind.

$iterator->rewind();

check(
    'Rewind',
    $iterator->current() === $expected[0]
);

check(
    'Initial iterator key',
    $iterator->key() === 0
);

$iterator->next();

check(
    'Next triple',
    $iterator->current() === $expected[1]
);

check(
    'Next iterator key',
    $iterator->key() === 1
);

// Test 5: Stream parsing.

$stream = fopen('php://memory', 'r+');

fwrite($stream, $input);

rewind($stream);

$result = $iterator->parseStream($stream);

check(
    'Stream parsing',
    iterator_to_array($result) === $expected
);

check(
    'Input stream remains open',
    is_resource($stream)
);

fclose($stream);

// Test 6: Single-byte chunks.

$stream = fopen('php://memory', 'r+');

fwrite($stream, $input);

rewind($stream);

$result = $iterator->parseStream(
    $stream,
    1
);

check(
    'Single-byte stream chunks',
    iterator_to_array($result) === $expected
);

fclose($stream);

// Test 7: Empty RDF graph.

$result = $iterator->parse($emptyInput);

check(
    'Empty RDF graph',
    iterator_to_array($result) === []
);

// Test 8: Reuse.

$result = $iterator->parse($input);

check(
    'Iterator reuse',
    iterator_to_array($result) === $expected
);

// Test 9: Prefix callback.

$prefixes = [];

$iterator = new RdfXmlParserIterator(
    [],
    function (
        string $prefix,
        string $iri
    ) use (&$prefixes): void {

        $prefixes[$prefix] = $iri;
    }
);

$iterator->parse($input);

check(
    'Prefix callback',
    isset($prefixes['rdf']) &&
    isset($prefixes['skos'])
);

// Test 10: Invalid input.

$rejected = false;

try {

    $iterator->parse('<rdf:RDF>');

} catch (RuntimeException $e) {

    $rejected = true;
}

check(
    'Malformed RDF/XML rejected',
    $rejected
);

check(
    'Iterator cleared after parsing error',
    !$iterator->valid()
);

// Test 11: Invalid stream.

$rejected = false;

try {

    $iterator->parseStream('invalid stream');

} catch (InvalidArgumentException $e) {

    $rejected = true;
}

check(
    'Invalid stream rejected',
    $rejected
);

// Test 12: Invalid chunk size.

$stream = fopen('php://memory', 'r+');

$rejected = false;

try {

    $iterator->parseStream($stream, 0);

} catch (InvalidArgumentException $e) {

    $rejected = true;
}

check(
    'Invalid chunk size rejected',
    $rejected
);

fclose($stream);

// Test 13: Resource limits.

$iterator = new RdfXmlParserIterator([
    'maxTriples' => 2,
]);

$rejected = false;

try {

    $iterator->parse($input);

} catch (RuntimeException $e) {

    $rejected = str_contains(
        $e->getMessage(),
        'Maximum number of RDF triples exceeded'
    );
}

check(
    'Triple limit enforced',
    $rejected
);

// Test 14: Stream input size limit.

$iterator = new RdfXmlParserIterator([
    'maxInputSize' => 100,
]);

$stream = fopen('php://memory', 'r+');

fwrite($stream, $input);

rewind($stream);

$rejected = false;

try {

    $iterator->parseStream($stream, 50);

} catch (RuntimeException $e) {

    $rejected = str_contains(
        $e->getMessage(),
        'Maximum RDF/XML input size exceeded'
    );
}

check(
    'Stream input size limit enforced',
    $rejected
);

fclose($stream);

echo "\nSummary\n";
echo "=======\n";

echo "PASS: ".$passed.PHP_EOL;

echo "FAIL: ".$failed.PHP_EOL;

echo "Executed: ".($passed + $failed).PHP_EOL;

exit($failed > 0 ? 1 : 0);