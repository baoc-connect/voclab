<?php

declare(strict_types=1);

require_once __DIR__.'/../autoload.php';

use pietercolpaert\hardf\RdfXmlParser;

$header = '<?xml version="1.0" encoding="UTF-8"?>';

$root = '<rdf:RDF
    xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
    xmlns:ex="https://example.org/property/">';

$end = '</rdf:RDF>';

$tests = [

    'Valid RDF/XML' => [
        'reject' => false,
        'xml' => $header.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>Valid document</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'External local entity' => [
        'reject' => true,
        'xml' => $header.'
            <!DOCTYPE rdf:RDF [
                <!ENTITY external SYSTEM "file:///nonexistent-rdfxml-test">
            ]>
        '.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>&external;</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'External HTTP entity' => [
        'reject' => true,
        'xml' => $header.'
            <!DOCTYPE rdf:RDF [
                <!ENTITY external SYSTEM "http://127.0.0.1:9/test">
            ]>
        '.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>&external;</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'External DTD' => [
        'reject' => true,
        'xml' => $header.'
            <!DOCTYPE rdf:RDF SYSTEM "http://127.0.0.1:9/test.dtd">
        '.$root.$end,
    ],

    'Internal DTD' => [
        'reject' => true,
        'xml' => $header.'
            <!DOCTYPE rdf:RDF [
                <!ENTITY example "Example text">
            ]>
        '.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>&example;</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'Nested entity expansion' => [
        'reject' => true,
        'xml' => $header.'
            <!DOCTYPE rdf:RDF [
                <!ENTITY a "Example">
                <!ENTITY b "&a;&a;&a;">
                <!ENTITY c "&b;&b;&b;">
            ]>
        '.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>&c;</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'Undefined XML entity' => [
        'reject' => true,
        'xml' => $header.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>&undefined;</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'Malformed XML' => [
        'reject' => true,
        'xml' => $header.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>Malformed XML
            </rdf:Description>
        '.$end,
    ],

    'Multiple document roots' => [
        'reject' => true,
        'xml' => $header.$root.$end.$root.$end,
    ],

    'Empty document' => [
        'reject' => true,
        'xml' => '',
    ],

    'Plain text document' => [
        'reject' => true,
        'xml' => 'This is not an XML document.',
    ],

    'Unexpected text in rdf:RDF' => [
        'reject' => true,
        'xml' => $header.$root.'
            Unexpected literal content
        '.$end,
    ],

    'Unexpected attribute in rdf:RDF' => [
        'reject' => true,
        'xml' => $header.'
            <rdf:RDF
                xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
                xmlns:ex="https://example.org/property/"
                ex:label="Invalid attribute"/>
        ',
    ],

    'Unexpected CDATA in rdf:RDF' => [
        'reject' => true,
        'xml' => $header.$root.'
            <![CDATA[Unexpected literal content]]>
        '.$end,
    ],

    'Predefined XML entities' => [
        'reject' => false,
        'xml' => $header.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>A &amp; B &lt; C &gt; D</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'Numeric character references' => [
        'reject' => false,
        'xml' => $header.$root.'
            <rdf:Description rdf:about="https://example.org/c001">
                <ex:label>&#65; &#x42;</ex:label>
            </rdf:Description>
        '.$end,
    ],

    'Valid document after rejected documents' => [
        'reject' => false,
        'xml' => $header.$root.'
            <rdf:Description rdf:about="https://example.org/c002">
                <ex:label>Second valid document</ex:label>
            </rdf:Description>
        '.$end,
    ],
];

$parser = new RdfXmlParser();

$passed = 0;
$failed = 0;
$errors = 0;

echo "RDF/XML security and robustness tests\n";
echo "====================================\n\n";

foreach ($tests as $name => $test) {

    try {

        $triples = $parser->parse($test['xml']);

        if ($test['reject']) {

            ++$failed;

            echo "[FAIL] ".$name.
                 " — Invalid document accepted.\n";

        } else {

            ++$passed;

            echo "[PASS] ".$name.
                 " — ".count($triples)." triples.\n";
        }

    } catch (RuntimeException | InvalidArgumentException $e) {

        if ($test['reject']) {

            ++$passed;

            echo "[PASS] ".$name.
                 " — Document rejected: ".
                 $e->getMessage()."\n";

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