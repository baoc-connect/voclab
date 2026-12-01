# RDF/XML Parser Extension for Hardf

## 1. Overview

This extension provides native RDF/XML parsing capabilities for Hardf, a PHP library for processing RDF data.

The extension has been developed within the VocLab project to support the import and processing of RDF/XML documents, particularly knowledge organization systems represented using SKOS and related RDF vocabularies.

It complements the existing RDF parsing capabilities of Hardf without requiring modifications to its original classes.

The implementation uses the native PHP XMLReader and DOM extensions. No additional third-party libraries or Composer dependencies are required.

### Main features

- RDF/XML 1.1 parsing.
- Compatibility with Hardf's internal RDF triple representation.
- Support for typed and language-tagged literals.
- Relative IRI resolution and XML base inheritance.
- Blank node generation and identification.
- Nested RDF resources.
- RDF collections and containers.
- RDF statement reification.
- XML literals.
- Triple and namespace callbacks.
- Buffered chunk-based input.
- Iterator-based access to RDF triples.
- Configurable resource consumption limits.
- Restrictions against potentially unsafe XML constructs.
- Validation against the official W3C RDF/XML 1.1 test suite.

## 2. Implementation architecture

The extension consists of two PHP classes:

| Class | Description |
|---|---|
| `RdfXmlParser` | Core RDF/XML parser, responsible for XML processing, RDF triple generation, validation, resource limits and callbacks. |
| `RdfXmlParserIterator` | Iterator wrapper providing access to RDF triples obtained from strings and readable streams. |

Both classes belong to the existing Hardf namespace:

```php
namespace pietercolpaert\hardf;
```

The extension reuses the Hardf `Util` class for RDF term representation and literal construction.

### Processing architecture

```text
RDF/XML document
        |
        v
    XMLReader
        |
        v
 RDF/XML processing
        |
        +-- RDF nodes
        +-- RDF properties
        +-- RDF collections
        +-- RDF containers
        +-- RDF reification
        +-- XML literals (DOM)
        |
        v
 RDF triple generation
        |
        v
 Hardf-compatible triples
        |
        +-- Array
        +-- Callbacks
        +-- Iterator
```

XMLReader provides the main XML processing mechanism. DOM is used specifically for the serialization and canonicalization of XML literals.

## 3. Requirements

The extension requires:

- PHP 8.0 or later.
- PHP XMLReader extension.
- PHP DOM extension for XML literal processing.
- An existing Hardf installation.
- A compatible version of libxml.

The complete test suite and performance benchmarks were executed using:

| Component | Version |
|---|---|
| PHP | 8.5.4 |
| libxml | 2.15.2 |
| Operating system | Ubuntu Linux |

Compatibility with earlier PHP 8.x versions has not been exhaustively tested.

## 4. Installation

Copy the following files into the Hardf source directory:

```text
src/RdfXmlParser.php
src/RdfXmlParserIterator.php
```

The resulting directory structure is:

```text
hardf/
├── autoload.php
├── src/
│   ├── N3Lexer.php
│   ├── N3Parser.php
│   ├── RdfXmlParser.php
│   ├── RdfXmlParserIterator.php
│   ├── TriGParser.php
│   ├── TriGParserIterator.php
│   ├── TriGWriter.php
│   └── Util.php
└── test/
```

The extension follows Hardf's namespace and class naming conventions.

When using a PSR-4-compatible autoloader for the `pietercolpaert\hardf` namespace, no additional autoloader configuration is required.

No modifications to the original Hardf source files are necessary.

## 5. Basic usage

### 5.1. Parsing an RDF/XML document

```php
require_once 'hardf/autoload.php';

use pietercolpaert\hardf\RdfXmlParser;

$parser = new RdfXmlParser();

$content = file_get_contents('vocabulary.rdf');

$triples = $parser->parse($content);

foreach ($triples as $triple) {
    print_r($triple);
}
```

The `parse()` method returns an array containing the RDF triples generated from the input document when no triple callback is specified.

### 5.2. Internal triple representation

The parser uses the same associative array structure as Hardf:

```php
[
    'subject' => 'https://example.org/concept/001',
    'predicate' => 'http://www.w3.org/2004/02/skos/core#prefLabel',
    'object' => '"Libraries"@en',
    'graph' => '',
]
```

Each triple contains four components:

| Component | Description |
|---|---|
| `subject` | Resource IRI or blank node identifier. |
| `predicate` | RDF property IRI. |
| `object` | Resource IRI, blank node or literal. |
| `graph` | Graph identifier, represented as an empty string for RDF/XML documents. |

RDF/XML represents an RDF graph rather than an RDF dataset containing named graphs.

The `graph` component is retained to ensure compatibility with the existing Hardf representation.

### 5.3. Example RDF/XML document

```xml
<?xml version="1.0" encoding="UTF-8"?>

<rdf:RDF
    xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
    xmlns:skos="http://www.w3.org/2004/02/skos/core#"
    xml:base="https://example.org/vocabulary/">

    <skos:Concept rdf:about="c001">

        <skos:prefLabel xml:lang="en">Libraries</skos:prefLabel>

        <skos:prefLabel xml:lang="es">Bibliotecas</skos:prefLabel>

        <skos:narrower rdf:resource="c002"/>

    </skos:Concept>

    <skos:Concept rdf:about="c002">

        <skos:prefLabel xml:lang="en">Academic libraries</skos:prefLabel>

        <skos:broader rdf:resource="c001"/>

    </skos:Concept>

</rdf:RDF>
```

The parser resolves the relative identifiers against the declared XML base IRI and generates seven RDF triples.

## 6. Configuration options

The parser accepts an optional configuration array through its constructor.

```php
$parser = new RdfXmlParser([
    'baseIRI' => 'https://example.org/vocabulary/',
    'maxInputSize' => 20 * 1024 * 1024,
    'maxDepth' => 100,
    'maxTriples' => 250000,
    'maxLiteralSize' => 1024 * 1024,
]);
```

### Available options

| Option | Default value | Description |
|---|---:|---|
| `baseIRI` | `null` | External absolute base IRI used to resolve relative identifiers. |
| `maxInputSize` | 20 MiB | Maximum input document size in bytes. |
| `maxDepth` | 100 | Maximum XML nesting depth, with the document root at depth zero. |
| `maxTriples` | 250,000 | Maximum number of generated RDF triples. |
| `maxLiteralSize` | 1 MiB | Maximum RDF literal lexical size in bytes. |

All resource limits must be positive integers.

An explicitly configured base IRI must be an absolute IRI.

Invalid configuration options generate an `InvalidArgumentException`.

Exceeding a configured processing limit generates a `RuntimeException`, unless the exception is delivered through the triple callback.

Duplicate triples count towards the maximum number of generated triples.

### Default limit constants

The following public constants expose the default resource limits:

```php
RdfXmlParser::DEFAULT_MAX_INPUT_SIZE
RdfXmlParser::DEFAULT_MAX_DEPTH
RdfXmlParser::DEFAULT_MAX_TRIPLES
RdfXmlParser::DEFAULT_MAX_LITERAL_SIZE
```

These constants can be used by applications to validate input documents before invoking the parser.

## 7. Supported RDF/XML constructions

The parser implements the principal RDF/XML 1.1 syntax productions.

| Construction | Supported |
|---|---|
| `rdf:RDF` document container | Yes |
| Standalone RDF node elements | Yes |
| `rdf:Description` | Yes |
| Typed node elements | Yes |
| `rdf:about` | Yes |
| `rdf:ID` on node elements | Yes |
| `rdf:ID` on property elements | Yes |
| `rdf:resource` | Yes |
| `rdf:nodeID` | Yes |
| `rdf:datatype` | Yes |
| `rdf:type` as a property attribute | Yes |
| Implicit blank nodes | Yes |
| Nested RDF resources | Yes |
| Property attributes | Yes |
| Empty property elements | Yes |
| Plain literals | Yes |
| Language-tagged literals | Yes |
| Datatype literals | Yes |
| `xml:lang` inheritance | Yes |
| `xml:base` inheritance | Yes, with limitations |
| Relative IRI resolution | Yes |
| `rdf:parseType="Resource"` | Yes |
| `rdf:parseType="Collection"` | Yes |
| `rdf:parseType="Literal"` | Yes, with limitations |
| Empty RDF collections | Yes |
| `rdf:Bag` | Yes |
| `rdf:Seq` | Yes |
| `rdf:Alt` | Yes |
| Automatic expansion of `rdf:li` | Yes |
| RDF statement reification | Yes |
| Reserved RDF name validation | Yes |
| Duplicate `rdf:ID` detection | Yes |
| XML NCName validation | Yes |
| XML namespace processing | Yes |
| Other `rdf:parseType` values | Not implemented |

The parser is vocabulary-independent and does not require documents to use SKOS or any other particular RDF vocabulary.

It does not perform RDF Schema or OWL reasoning.

## 8. Public API

### 8.1. RdfXmlParser

#### Constructor

```php
public function __construct(
    array $options = [],
    ?callable $tripleCallback = null,
    ?callable $prefixCallback = null
)
```

Creates a parser instance with optional configuration parameters and callbacks.

#### parse()

```php
public function parse(
    string $input,
    ?callable $tripleCallback = null,
    ?callable $prefixCallback = null
): ?array
```

Parses a complete RDF/XML document.

Returns:

- An array of RDF triples when no triple callback is specified.
- `null` when a triple callback is specified.

As in the original `TriGParser` interface, calling `parse()` replaces the previously configured callbacks with the supplied arguments.

Calling `parse()` also discards any incomplete buffered document.

#### parseChunk()

```php
public function parseChunk(
    string $input,
    bool $finalize = false
): ?array
```

Receives a fragment of an RDF/XML document.

Input fragments are accumulated until the document is finalized.

When `$finalize` is `false`:

- Returns an empty array in array mode.
- Returns `null` in callback mode.

When `$finalize` is `true`, the accumulated document is parsed and the resulting triples are returned or delivered through the configured callback.

The cumulative document size is checked against `maxInputSize`.

#### end()

```php
public function end(): ?array
```

Finalizes and processes the accumulated RDF/XML document.

Equivalent to:

```php
$parser->parseChunk('', true);
```

#### setTripleCallback()

```php
public function setTripleCallback(
    ?callable $tripleCallback = null
): void
```

Configures or removes the triple callback.

The configured callback is used by the chunk-based API. A subsequent call to `parse()` replaces this configuration.

#### setPrefixCallback()

```php
public function setPrefixCallback(
    ?callable $prefixCallback = null
): void
```

Configures or removes the namespace callback.

#### _resetBlankNodeIds()

```php
public function _resetBlankNodeIds(): void
```

Resets the internal blank node identifier counter and the mapping of explicit RDF blank node identifiers.

The parser automatically resets this state when processing a new document.

### 8.2. RdfXmlParserIterator

The iterator class implements the standard PHP `Iterator` interface.

#### Constructor

```php
public function __construct(
    array $options = [],
    ?callable $prefixCallback = null
)
```

Creates an iterator with optional parser configuration and a namespace callback.

#### parse()

```php
public function parse(string $input): \Iterator
```

Parses an RDF/XML document supplied as a string and returns the iterator.

#### parseStream()

```php
public function parseStream(
    $input,
    int $chunkSize = 8192
): \Iterator
```

Reads an RDF/XML document from a PHP stream resource.

The stream is read in configurable chunks until the end of the input is reached.

The iterator does not close the input stream. Closing the stream remains the responsibility of the calling application.

#### Standard iterator methods

```php
public function current(): mixed

public function key(): mixed

public function next(): void

public function rewind(): void

public function valid(): bool
```

The iterator can be reused for multiple RDF/XML documents.

## 9. Callback-based processing

### 9.1. Triple callback

The parser supports the callback argument conventions used by Hardf.

```php
$parser = new RdfXmlParser();

$parser->parse(
    $content,

    function (
        ?Exception $error,
        ?array $triple = null,
        ?array $prefixes = null,
        $messageCounter = null
    ): void {

        if ($error !== null) {
            throw $error;
        }

        if ($triple !== null) {

            print_r($triple);

        } else {

            echo "Parsing completed.\n";

            print_r($prefixes);
        }
    }
);
```

### Callback events

| Event | Arguments |
|---|---|
| Generated triple | `null, $triple, null, null` |
| Successful completion | `null, null, $prefixes, null` |
| Parsing exception | `$exception, null` |

The fourth argument is retained for compatibility with Hardf. RDF/XML processing does not use message counters.

### 9.2. Namespace callback

Namespace declarations can be obtained through a prefix callback:

```php
$parser = new RdfXmlParser();

$prefixes = [];

$triples = $parser->parse(
    $content,
    null,

    function (
        string $prefix,
        string $iri
    ) use (&$prefixes): void {

        $prefixes[$prefix] = $iri;
    }
);
```

The resulting prefix map can be used by applications to identify namespace declarations encountered in the document.

For default namespaces, the prefix is represented by an empty string.

When a prefix is redefined within an XML document, the final prefix map retains the last encountered declaration. It is not a complete representation of XML namespace scope.

### 9.3. Callback execution model

All RDF/XML parsing and validation is completed before the generated triples and collected namespaces are delivered through callbacks.

Consequently, triples from documents rejected by the parser are not delivered to the calling application.

This execution model differs from Hardf's incremental Turtle parsing mechanism.

## 10. Chunk-based processing

The parser supports the reception of input documents in multiple fragments.

```php
$parser = new RdfXmlParser();

$stream = fopen('vocabulary.rdf', 'rb');

try {

    while (!feof($stream)) {

        $chunk = fread($stream, 8192);

        if ($chunk === false) {
            throw new RuntimeException(
                'Unable to read input stream.'
            );
        }

        $parser->parseChunk($chunk);
    }

    $triples = $parser->end();

} finally {

    fclose($stream);
}
```

The last input fragment can also be identified explicitly:

```php
$parser->parseChunk($firstChunk);

$parser->parseChunk($secondChunk);

$triples = $parser->parseChunk(
    $lastChunk,
    true
);
```

Chunk boundaries do not need to correspond to XML element boundaries or UTF-8 character boundaries.

The input document is buffered until finalization, including when individual UTF-8 characters are divided across multiple chunks.

This interface provides compatibility with the Hardf chunk-based API but does not implement incremental RDF triple generation.

## 11. Iterator-based processing

### 11.1. Parsing a string

```php
use pietercolpaert\hardf\RdfXmlParserIterator;

$iterator = new RdfXmlParserIterator();

foreach ($iterator->parse($content) as $triple) {

    print_r($triple);
}
```

### 11.2. Parsing a stream

```php
$iterator = new RdfXmlParserIterator();

$stream = fopen('vocabulary.rdf', 'rb');

try {

    foreach (
        $iterator->parseStream($stream)
        as $triple
    ) {

        print_r($triple);
    }

} finally {

    fclose($stream);
}
```

### 11.3. Iterator configuration

```php
$iterator = new RdfXmlParserIterator([
    'maxTriples' => 100000,
    'maxInputSize' => 10 * 1024 * 1024,
]);
```

All parser resource limits are also enforced when using the iterator.

Unlike `TriGParserIterator`, the RDF/XML iterator exposes triples after the complete input document has been processed and validated.

It does not provide lazy triple generation or constant-memory RDF/XML processing.

## 12. Error handling

The parser uses exceptions to report invalid documents, unsupported constructions and resource limit violations.

```php
try {

    $parser = new RdfXmlParser();

    $triples = $parser->parse($content);

} catch (InvalidArgumentException $e) {

    echo "Configuration error: ".$e->getMessage();

} catch (RuntimeException $e) {

    echo "Parsing error: ".$e->getMessage();
}
```

Typical parsing errors include:

- Malformed XML documents.
- Empty input documents.
- Invalid RDF/XML syntax.
- Invalid use of reserved RDF names.
- Conflicting RDF attributes.
- Invalid XML NCNames.
- Duplicate RDF identifiers.
- Relative IRIs without an available base IRI.
- Unsupported `rdf:parseType` values.
- Prohibited DTD declarations.
- Resource limit violations.

Where available, XML parsing errors include the line number reported by libxml.

When a triple callback is configured, parsing exceptions are delivered through the callback instead of being thrown directly by the normal parsing interface.

## 13. Security and resource management

The extension incorporates security restrictions intended for applications that process RDF/XML documents supplied by external users.

### Implemented protections

- Rejection of DOCTYPE declarations.
- Rejection of external and internal DTD-based constructs.
- Disabled external DTD loading.
- Disabled XML entity substitution.
- Disabled DTD validation.
- Network restrictions through `LIBXML_NONET`.
- Rejection of unexpected entity references.
- Validation of malformed XML documents.
- Validation of RDF/XML document structure.
- Maximum input document size.
- Maximum XML nesting depth.
- Maximum number of generated RDF triples.
- Maximum RDF literal lexical size.
- Cumulative size checking during chunk-based input.

Predefined XML entities and numeric character references remain supported.

The security tests verify that the tested potentially unsafe documents are rejected. They do not constitute an exhaustive security audit or independently demonstrate the absence of all external resource access.

Applications should additionally enforce appropriate PHP memory limits, execution time limits, upload size restrictions and operating system resource controls.

The parser's configurable limits do not constitute strict upper bounds on total process memory consumption.

## 14. RDF/XML 1.1 conformance testing

The implementation was evaluated using the official W3C RDF/XML 1.1 test suite.

The tests are described in the RDF/XML test manifest:

https://w3c.github.io/rdf-tests/rdf/rdf11/rdf-xml/

The testing framework uses the original Hardf `TriGParser` to interpret the Turtle test manifest and the expected N-Triples results.

### Graph comparison methodology

Positive evaluation tests compare the RDF graph generated by `RdfXmlParser` against the expected RDF graph.

The comparison mechanism includes:

- Exact comparison of resource IRIs.
- Exact comparison of RDF literal lexical values.
- Normalization of language tags.
- Normalization of equivalent plain and `xsd:string` literal representations.
- Removal of duplicate triples.
- Graph isomorphism based on bijective blank node mappings.
- Independence from triple ordering.

Negative syntax tests verify that invalid RDF/XML documents are rejected.

Only active tests included in the selected manifest are executed.

### Conformance results

| Indicator | Initial evaluation | Final evaluation |
|---|---:|---:|
| Executed tests | 166 | 166 |
| Passed tests | 144 | 166 |
| Failed tests | 22 | 0 |
| Skipped tests | 0 | 0 |
| Execution errors | 0 | 0 |
| Pass rate | 86.75% | 100% |

The final implementation passed all 166 active tests in the evaluated W3C RDF/XML 1.1 manifest.

These results describe the evaluated test suite and should not be interpreted as formal certification or proof of complete specification compliance.

## 15. Additional automated testing

In addition to the W3C test suite, specific test scripts were developed to evaluate the extension.

| Test suite | Tests passed |
|---|---:|
| W3C RDF/XML 1.1 conformance | 166 |
| Security and robustness | 17 |
| Resource limits | 15 |
| API and callbacks | 18 |
| Chunk-based processing | 18 |
| Iterator functionality | 21 |
| **Total** | **255** |

All 255 automated checks were reported as successful during development.

### Test scripts

```text
test/rdfxml-conformance.php
test/rdfxml-security.php
test/rdfxml-limits.php
test/rdfxml-api.php
test/rdfxml-chunks.php
test/rdfxml-iterator.php
```

### Running the test suite

From the Hardf directory:

```bash
php test/rdfxml-security.php

php test/rdfxml-limits.php

php test/rdfxml-api.php

php test/rdfxml-chunks.php

php test/rdfxml-iterator.php
```

To execute the W3C conformance tests:

```bash
php test/rdfxml-conformance.php /path/to/rdf11/rdf-xml
```

An optional second argument can be used to filter individual tests or groups of tests:

```bash
php test/rdfxml-conformance.php \
    /path/to/rdf11/rdf-xml \
    xmlbase
```

The W3C RDF test collection is available at:

https://github.com/w3c/rdf-tests

## 16. Performance evaluation

The parser was evaluated using three real-world RDF/XML vocabularies.

| Vocabulary | Organization |
|---|---|
| COAR Resource Types | Confederation of Open Access Repositories |
| STW Thesaurus for Economics | ZBW – Leibniz Information Centre for Economics |
| UNESCO Thesaurus | United Nations Educational, Scientific and Cultural Organization |

The evaluated documents contain SKOS, SKOS-XL, RDF Schema, OWL, Dublin Core, ISO 25964 and vocabulary-specific extensions.

### 16.1. Benchmark results

| Metric | COAR | STW | UNESCO |
|---|---:|---:|---:|
| Input size (MiB) | 1.40 | 15.94 | 8.44 |
| Generated triples | 14,687 | 122,414 | 99,700 |
| SKOS concepts | 71 | 7,920 | 4,500 |
| Concept schemes | 1 | 1 | 1 |
| SKOS collections | 0 | 0 | 95 |
| Distinct predicates | 28 | 65 | 36 |
| Parsing time (s) | 0.1237 | 1.8559 | 0.7115 |
| Triples per second | 118,755 | 65,960 | 140,128 |
| PHP peak memory (MiB) | 10.05 | 89.48 | 62.53 |
| Additional PHP memory (MiB) | 8.01 | 72.90 | 53.44 |
| Maximum resident memory (MiB) | 42.70 | 136.69 | 102.00 |

All three documents were successfully processed using the default parser resource limits and a PHP memory limit of 512 MiB.

### 16.2. Combined benchmark results

| Metric | Total |
|---|---:|
| Processed RDF/XML documents | 3 |
| Combined input size | 25.78 MiB |
| Generated RDF triples | 236,801 |
| Explicitly declared SKOS concepts | 12,491 |
| Accumulated parsing time | 2.6911 seconds |

### 16.3. SKOS processing results

| SKOS element | COAR | STW | UNESCO |
|---|---:|---:|---:|
| Preferred labels | 982 | 13,544 | 22,939 |
| Alternative labels | 1,063 | 20,548 | 21,071 |
| Hidden labels | 24 | 12 | 11,470 |
| Definitions | 69 | 58 | 0 |
| Broader relationships | 59 | 14,522 | 4,343 |
| Narrower relationships | 59 | 14,522 | 4,343 |
| Related relationships | 0 | 14,772 | 12,583 |
| Collections | 0 | 0 | 95 |

The results demonstrate successful processing of multilingual vocabularies, hierarchical and associative relationships, SKOS collections and additional RDF metadata.

The reported statistics count explicitly generated triples and explicitly declared resource types. No semantic inference is performed.

The performance measurements are specific to the evaluated input files, PHP environment and execution hardware.

An independent graph-isomorphism comparison against another RDF/XML implementation was not performed for these three vocabularies.

### 16.4. Running the benchmark

```bash
php -d memory_limit=512M \
    test/rdfxml-benchmark.php \
    vocabulary.rdf
```

On Linux, process-level memory consumption can also be measured using:

```bash
/usr/bin/time -v \
    php -d memory_limit=512M \
    test/rdfxml-benchmark.php \
    vocabulary.rdf
```

The benchmark reports parsing time, generated triple count, PHP memory consumption and basic SKOS vocabulary statistics.

## 17. Compatibility with Hardf

The extension has been designed to follow the public API and internal RDF representation conventions of Hardf.

| Functionality | TriGParser | RdfXmlParser |
|---|---|---|
| Constructor options | Supported | Supported |
| String parsing | Supported | Supported |
| Array-based results | Supported | Supported |
| Triple callbacks | Supported | Supported |
| Prefix callbacks | Supported | Supported |
| Error callbacks | Supported | Supported |
| Completion callbacks | Supported | Supported |
| Callback configuration methods | Supported | Supported |
| `parseChunk()` | Incremental | Buffered |
| `end()` | Supported | Supported |
| Blank node counter reset | Supported | Supported |
| Iterator interface | Supported | Supported |
| Stream input | Supported | Supported |
| Lazy triple generation | Supported | Not supported |
| Named graphs | Supported by TriG | Not applicable |
| Message counters | Supported | Not used |

API compatibility does not imply identical internal processing behavior or identical memory consumption.

The original Hardf classes remain unchanged.

## 18. Known limitations

The current implementation has the following limitations:

- RDF/XML input is fully processed before triples are returned or delivered through callbacks.
- Chunk-based input is buffered until finalization.
- The iterator stores the generated triples in memory.
- Genuine incremental RDF/XML triple generation is not implemented.
- Namespace callbacks expose the final collected prefix mappings rather than every namespace declaration and scope change.
- XML literal serialization may modify namespace prefixes during DOM processing.
- XML base handling partially relies on libxml behavior.
- Some combinations of relative XML base declarations and externally supplied base IRIs may require additional validation.
- Unrecognized `rdf:parseType` values are rejected.
- DTD-containing documents are deliberately rejected for security reasons, including otherwise valid XML documents using internal entity declarations.
- XML literal expansion may allocate memory before all application-level limits have been checked.
- Configurable limits do not guarantee a strict maximum process memory footprint.
- General RDF IRI validation and all possible RDF/XML syntax edge cases have not been exhaustively evaluated.
- RDF Schema and OWL inference are outside the scope of the parser.
- RDF/XML 1.2-specific extensions have not been evaluated.
- Independent graph equivalence testing with other RDF/XML implementations remains outside the completed validation scope.

These limitations should be considered when integrating the extension into applications that require unrestricted XML processing, very large RDF datasets or genuine streaming capabilities.

## 19. Integration with VocLab

The extension has been developed as part of the VocLab vocabulary management platform.

Its intended role is to provide native RDF/XML import capabilities alongside the RDF formats already supported by Hardf.

Within VocLab, the parser is designed to operate as part of the following processing workflow:

```text
RDF document
        |
        v
 RDF format detection
        |
        v
 Hardf RDF parser
        |
        +-- Turtle
        +-- N-Triples
        +-- RDF/XML
        |
        v
 Common RDF triple representation
        |
        v
 SKOS vocabulary extraction
        |
        v
 Internal CSV representation
        |
        v
 Vocabulary validation and editing
```

The RDF/XML parser itself remains independent of the VocLab application.

It does not implement application-specific vocabulary validation, CSV conversion, database persistence or user interface functionality.

## 20. References

- W3C. RDF 1.1 XML Syntax.  
  https://www.w3.org/TR/rdf-syntax-grammar/

- W3C. RDF 1.1 Concepts and Abstract Syntax.  
  https://www.w3.org/TR/rdf11-concepts/

- W3C. RDF 1.1 Test Cases.  
  https://www.w3.org/TR/rdf11-testcases/

- W3C. RDF/XML Syntax Tests.  
  https://w3c.github.io/rdf-tests/rdf/rdf11/rdf-xml/

- W3C. XML Base.  
  https://www.w3.org/TR/xmlbase/

- W3C. SKOS Simple Knowledge Organization System Reference.  
  https://www.w3.org/TR/skos-reference/

- IETF. RFC 3986: Uniform Resource Identifier (URI): Generic Syntax.  
  https://www.rfc-editor.org/rfc/rfc3986

- IETF. RFC 3987: Internationalized Resource Identifiers (IRIs).  
  https://www.rfc-editor.org/rfc/rfc3987

- PHP Documentation. XMLReader.  
  https://www.php.net/manual/en/book.xmlreader.php

- PHP Documentation. Document Object Model.  
  https://www.php.net/manual/en/book.dom.php

- Hardf – PHP RDF library.  
  https://github.com/pietercolpaert/hardf

## 21. Development status

| Component | Status |
|---|---|
| Core RDF/XML parser | Implemented |
| RDF/XML iterator | Implemented |
| Hardf-compatible triple representation | Implemented |
| Configurable resource limits | Implemented |
| Callback API | Implemented |
| Buffered chunk processing | Implemented |
| W3C test suite evaluation | Completed: 166/166 |
| Additional automated testing | Completed |
| Real-world vocabulary benchmarks | Completed |
| Technical documentation | Completed |
| VocLab integration | Pending |

The current implementation represents the initial functional release of the RDF/XML extension developed for VocLab.

## 22. Attribution and licensing

This extension has been developed within the VocLab project as a complementary component for the Hardf PHP RDF library.

Hardf and its original source files remain subject to their original licensing terms.

The RDF/XML extension should be distributed with the appropriate copyright attribution and an explicit license compatible with the original Hardf license.

The extension is an independent development and is not presented as an officially maintained component of the upstream Hardf project.