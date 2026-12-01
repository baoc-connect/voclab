<?php

declare(strict_types=1);

require_once __DIR__.'/../autoload.php';

use pietercolpaert\hardf\RdfXmlParser;

$input = '
<rdf:RDF
    xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
    xmlns:skos="http://www.w3.org/2004/02/skos/core#">

    <skos:Concept rdf:about="https://example.org/c001">

        <skos:prefLabel xml:lang="es">
            Bibliotecas
        </skos:prefLabel>

        <skos:broader rdf:resource="https://example.org/c002"/>

    </skos:Concept>

</rdf:RDF>';

$invalidInput = '<rdf:RDF>';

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

echo "RDF/XML API tests\n";
echo "=================\n\n";

$parser = new RdfXmlParser();

// Test 1: Traditional array return.
$triples = $parser->parse($input);

check(
    'Array return mode',
    is_array($triples) && count($triples) === 3
);

// Test 2: Triple callback.
$received = [];
$completed = false;
$finalPrefixes = [];
$errors = [];

$result = $parser->parse(
    $input,

    function (
        ?Exception $error,
        ?array $triple = null,
        ?array $prefixes = null,
        $messageCounter = null
    ) use (
        &$received,
        &$completed,
        &$finalPrefixes,
        &$errors
    ): void {

        if ($error !== null) {

            $errors[] = $error;

        } elseif ($triple !== null) {

            $received[] = $triple;

        } else {

            $completed = true;

            $finalPrefixes = $prefixes ?? [];
        }
    }
);

check(
    'Triple callback',
    count($received) === 3
);

check(
    'Callback triples match array result',
    $received === $triples
);

check(
    'Callback return value',
    $result === null
);

check(
    'Successful completion callback',
    $completed === true
);

check(
    'No errors in valid document',
    empty($errors)
);

check(
    'Completion prefix map',
    isset($finalPrefixes['rdf']) &&
    isset($finalPrefixes['skos'])
);

// Test 3: Prefix callback.
$declaredPrefixes = [];

$result = $parser->parse(
    $input,
    null,
    function (
        string $prefix,
        string $iri
    ) use (&$declaredPrefixes): void {

        $declaredPrefixes[$prefix] = $iri;
    }
);

check(
    'Prefix callback',
    isset($declaredPrefixes['rdf']) &&
    isset($declaredPrefixes['skos'])
);

check(
    'Prefix callback with array return',
    is_array($result) && count($result) === 3
);

check(
    'Correct SKOS namespace',
    ($declaredPrefixes['skos'] ?? '') ===
        'http://www.w3.org/2004/02/skos/core#'
);

// Test 4: Error callback.
$receivedError = null;
$unexpectedTriples = 0;
$unexpectedCompletion = false;

$result = $parser->parse(
    $invalidInput,

    function (
        ?Exception $error,
        ?array $triple = null,
        ?array $prefixes = null,
        $messageCounter = null
    ) use (
        &$receivedError,
        &$unexpectedTriples,
        &$unexpectedCompletion
    ): void {

        if ($error !== null) {

            $receivedError = $error;

        } elseif ($triple !== null) {

            ++$unexpectedTriples;

        } else {

            $unexpectedCompletion = true;
        }
    }
);

check(
    'Error callback',
    $receivedError instanceof Exception
);

check(
    'No triples delivered after invalid input',
    $unexpectedTriples === 0
);

check(
    'No completion callback after error',
    !$unexpectedCompletion
);

check(
    'Error callback return value',
    $result === null
);

// Test 5: Exception without callback.
$exceptionThrown = false;

try {

    $parser->parse($invalidInput);

} catch (Exception $e) {

    $exceptionThrown = true;
}

check(
    'Exception without callback',
    $exceptionThrown
);

// Test 6: Parser reuse.
$triples = $parser->parse($input);

check(
    'Parser reuse after exception',
    is_array($triples) && count($triples) === 3
);

// Test 7: Public configuration methods.
check(
    'Public triple callback setter',
    is_callable([$parser, 'setTripleCallback'])
);

check(
    'Public prefix callback setter',
    is_callable([$parser, 'setPrefixCallback'])
);

$parser->setTripleCallback(null);

$parser->setPrefixCallback(null);

echo "\nSummary\n";
echo "=======\n";

echo "PASS: ".$passed.PHP_EOL;
echo "FAIL: ".$failed.PHP_EOL;
echo "Executed: ".($passed + $failed).PHP_EOL;

exit($failed > 0 ? 1 : 0);