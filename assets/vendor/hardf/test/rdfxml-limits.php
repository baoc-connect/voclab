<?php

declare(strict_types=1);

require_once __DIR__.'/../autoload.php';

use pietercolpaert\hardf\RdfXmlParser;

$header = '<?xml version="1.0" encoding="UTF-8"?>';

$root = '<rdf:RDF
    xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
    xmlns:ex="https://example.org/property/">';

$end = '</rdf:RDF>';

$validDocument = $header.$root.'
    <rdf:Description rdf:about="https://example.org/c001">
        <ex:label>Example</ex:label>
    </rdf:Description>
'.$end;

$largeLiteral = $header.$root.'
    <rdf:Description rdf:about="https://example.org/c001">
        <ex:label>'.str_repeat('A', 1000).'</ex:label>
    </rdf:Description>
'.$end;

$largeAttribute = $header.$root.'
    <rdf:Description
        rdf:about="https://example.org/c001"
        ex:label="'.str_repeat('A', 1000).'"/>
'.$end;

$largeXmlLiteral = $header.$root.'
    <rdf:Description rdf:about="https://example.org/c001">
        <ex:label rdf:parseType="Literal">
            <ex:content>'.str_repeat('A', 1000).'</ex:content>
        </ex:label>
    </rdf:Description>
'.$end;

$manyTriples = $header.$root.'
    <rdf:Description rdf:about="https://example.org/c001">'.
        str_repeat(
            '<ex:label>Example</ex:label>',
            20
        ).'
    </rdf:Description>
'.$end;

$deepDocument = $header.$root.'
    <rdf:Description rdf:about="https://example.org/c001">'.
        str_repeat(
            '<ex:related rdf:parseType="Resource">',
            20
        ).
        '<ex:label>Deep resource</ex:label>'.
        str_repeat('</ex:related>', 20).'
    </rdf:Description>
'.$end;

$tests = [

    'Default limits' => [
        'options' => [],
        'xml' => $validDocument,
        'reject' => false,
    ],

    'Maximum input size exceeded' => [
        'options' => ['maxInputSize' => 100],
        'xml' => $validDocument,
        'reject' => true,
    ],

    'Input size exactly at limit' => [
        'options' => [
            'maxInputSize' => strlen($validDocument),
        ],
        'xml' => $validDocument,
        'reject' => false,
    ],

    'Maximum number of triples exceeded' => [
        'options' => ['maxTriples' => 10],
        'xml' => $manyTriples,
        'reject' => true,
    ],

    'Number of triples exactly at limit' => [
        'options' => ['maxTriples' => 20],
        'xml' => $manyTriples,
        'reject' => false,
    ],

    'Maximum nesting depth exceeded' => [
        'options' => ['maxDepth' => 10],
        'xml' => $deepDocument,
        'reject' => true,
    ],

    'Allowed nesting depth' => [
        'options' => ['maxDepth' => 50],
        'xml' => $deepDocument,
        'reject' => false,
    ],

    'Maximum literal size exceeded' => [
        'options' => ['maxLiteralSize' => 100],
        'xml' => $largeLiteral,
        'reject' => true,
    ],

    'Literal size exactly at limit' => [
        'options' => ['maxLiteralSize' => 1000],
        'xml' => $largeLiteral,
        'reject' => false,
    ],

    'Maximum attribute literal size exceeded' => [
        'options' => ['maxLiteralSize' => 100],
        'xml' => $largeAttribute,
        'reject' => true,
    ],

    'Maximum XML literal size exceeded' => [
        'options' => ['maxLiteralSize' => 100],
        'xml' => $largeXmlLiteral,
        'reject' => true,
    ],

    'Invalid zero limit' => [
        'options' => ['maxTriples' => 0],
        'xml' => $validDocument,
        'reject' => true,
    ],

    'Invalid negative limit' => [
        'options' => ['maxDepth' => -1],
        'xml' => $validDocument,
        'reject' => true,
    ],

    'Invalid string limit' => [
        'options' => ['maxTriples' => '100'],
        'xml' => $validDocument,
        'reject' => true,
    ],

    'Invalid relative base IRI' => [
        'options' => ['baseIRI' => 'relative/path'],
        'xml' => $validDocument,
        'reject' => true,
    ],
];

$passed = 0;
$failed = 0;
$errors = 0;

echo "RDF/XML resource limit tests\n";
echo "============================\n\n";

foreach ($tests as $name => $test) {

    try {

        $parser = new RdfXmlParser(
            $test['options']
        );

        $triples = $parser->parse(
            $test['xml']
        );

        if ($test['reject']) {

            ++$failed;

            echo "[FAIL] ".$name.
                " — Document accepted.\n";

        } else {

            ++$passed;

            echo "[PASS] ".$name.
                " — ".count($triples)." triples.\n";
        }

    } catch (
        RuntimeException |
        InvalidArgumentException $e
    ) {

        if ($test['reject']) {

            ++$passed;

            echo "[PASS] ".$name.
                " — ".$e->getMessage()."\n";

        } else {

            ++$failed;

            echo "[FAIL] ".$name.
                " — ".$e->getMessage()."\n";
        }

    } catch (Throwable $e) {

        ++$errors;

        echo "[ERROR] ".$name.
            " — ".$e->getMessage()."\n";
    }
}

echo "\nSummary\n";
echo "=======\n";

echo "PASS: ".$passed."\n";
echo "FAIL: ".$failed."\n";
echo "ERROR: ".$errors."\n";
echo "Executed: ".count($tests)."\n";

exit($failed > 0 || $errors > 0 ? 1 : 0);