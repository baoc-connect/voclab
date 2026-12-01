<?php

declare(strict_types=1);

require_once __DIR__.'/../autoload.php';

use pietercolpaert\hardf\RdfXmlParser;

const RDF = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';

const SKOS = 'http://www.w3.org/2004/02/skos/core#';

if ($argc < 2) {
    fwrite(
        STDERR,
        "Usage: php rdfxml-benchmark.php vocabulary.rdf\n"
    );

    exit(1);
}

$filename = $argv[1];

if (!is_file($filename)) {
    fwrite(STDERR, "Input file not found.\n");

    exit(1);
}

echo "RDF/XML benchmark\n";
echo "=================\n\n";

echo "File: ".basename($filename).PHP_EOL;

echo "PHP version: ".PHP_VERSION.PHP_EOL;

echo "Libxml version: ".LIBXML_DOTTED_VERSION.PHP_EOL;

echo "Memory limit: ".ini_get('memory_limit').PHP_EOL;

$size = filesize($filename);

echo "File size: ".
    number_format($size / 1048576, 2).
    " MiB\n";

$parser = new RdfXmlParser();

if ($size > RdfXmlParser::DEFAULT_MAX_INPUT_SIZE) {
    fwrite(STDERR, "Input exceeds parser size limit.\n");
    exit(1);
}

$input = file_get_contents($filename);

if ($input === false) {
    fwrite(STDERR, "Unable to read input file.\n");

    exit(1);
}

$initialMemory = memory_get_usage(false);

if (function_exists('memory_reset_peak_usage')) {
    memory_reset_peak_usage();
}

$startTime = hrtime(true);

try {

    $triples = $parser->parse($input);

} catch (Throwable $e) {

    echo "\n[ERROR] ".$e->getMessage().PHP_EOL;

    exit(1);
}

$elapsed = (hrtime(true) - $startTime) / 1000000000;

$finalMemory = memory_get_usage(false);

$peakMemory = memory_get_peak_usage(false);

$tripleCount = count($triples);

echo "\nParser performance\n";
echo "------------------\n";

echo "Triples: ".$tripleCount.PHP_EOL;

echo "Parsing time: ".
    number_format($elapsed, 4).
    " seconds\n";

echo "Triples per second: ".
    number_format($tripleCount / max($elapsed, 0.000001), 0).
    PHP_EOL;

echo "Initial memory: ".
    number_format($initialMemory / 1048576, 2).
    " MiB\n";

echo "Final memory: ".
    number_format($finalMemory / 1048576, 2).
    " MiB\n";

echo "PHP peak memory: ".
    number_format($peakMemory / 1048576, 2).
    " MiB\n";

echo "Additional memory: ".
    number_format(($finalMemory - $initialMemory) / 1048576, 2).
    " MiB\n";

// Analyse the resulting RDF graph.

$concepts = [];

$schemes = [];

$collections = [];

$orderedCollections = [];

$predicates = [];

foreach ($triples as $triple) {

    $subject = $triple['subject'];

    $predicate = $triple['predicate'];

    $object = $triple['object'];

    $predicates[$predicate] =
        ($predicates[$predicate] ?? 0) + 1;

    if ($predicate === RDF.'type') {

        switch ($object) {

            case SKOS.'Concept':

                $concepts[$subject] = true;

                break;

            case SKOS.'ConceptScheme':

                $schemes[$subject] = true;

                break;

            case SKOS.'Collection':

                $collections[$subject] = true;

                break;

            case SKOS.'OrderedCollection':

                $orderedCollections[$subject] = true;

                break;
        }
    }
}

echo "\nSKOS vocabulary statistics\n";
echo "--------------------------\n";

echo "Concepts: ".count($concepts).PHP_EOL;

echo "Concept schemes: ".count($schemes).PHP_EOL;

echo "Collections: ".count($collections).PHP_EOL;

echo "Ordered collections: ".
    count($orderedCollections).
    PHP_EOL;

echo "Preferred labels: ".
    ($predicates[SKOS.'prefLabel'] ?? 0).
    PHP_EOL;

echo "Alternative labels: ".
    ($predicates[SKOS.'altLabel'] ?? 0).
    PHP_EOL;

echo "Hidden labels: ".
    ($predicates[SKOS.'hiddenLabel'] ?? 0).
    PHP_EOL;

echo "Definitions: ".
    ($predicates[SKOS.'definition'] ?? 0).
    PHP_EOL;

echo "Broader relations: ".
    ($predicates[SKOS.'broader'] ?? 0).
    PHP_EOL;

echo "Narrower relations: ".
    ($predicates[SKOS.'narrower'] ?? 0).
    PHP_EOL;

echo "Related relations: ".
    ($predicates[SKOS.'related'] ?? 0).
    PHP_EOL;

echo "Distinct predicates: ".
    count($predicates).
    PHP_EOL;

echo "\nMost frequent predicates\n";
echo "------------------------\n";

arsort($predicates);

foreach (
    array_slice($predicates, 0, 15, true)
    as $predicate => $count
) {
    echo $count."\t".$predicate.PHP_EOL;
}

echo "\n[OK] RDF/XML parsing completed.\n";