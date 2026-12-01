<?php

declare(strict_types=1);

namespace pietercolpaert\hardf;

/**
 * RDF/XML parser for Hardf.
 *
 * Parses RDF/XML documents into Hardf-compatible RDF triples.
 */
class RdfXmlParser
{

    public const DEFAULT_MAX_INPUT_SIZE = 20 * 1024 * 1024;

    public const DEFAULT_MAX_DEPTH = 100;

    public const DEFAULT_MAX_TRIPLES = 250000;

    public const DEFAULT_MAX_LITERAL_SIZE = 1024 * 1024;

    public const RDF =
        'http://www.w3.org/1999/02/22-rdf-syntax-ns#';

    public const XML =
        'http://www.w3.org/XML/1998/namespace';

    public const RDF_TYPE = self::RDF.'type';
    public const RDF_FIRST = self::RDF.'first';
    public const RDF_REST = self::RDF.'rest';
    public const RDF_NIL = self::RDF.'nil';
    public const RDF_XML_LITERAL = self::RDF.'XMLLiteral';
    public const RDF_STATEMENT = self::RDF.'Statement';
    public const RDF_SUBJECT = self::RDF.'subject';
    public const RDF_PREDICATE = self::RDF.'predicate';
    public const RDF_OBJECT = self::RDF.'object';

    private array $options = [];

    private array $triples = [];

    private int $blankNodeCounter = 0;

    private array $blankNodes = [];

    private array $rdfIds = [];

    private $tripleCallback = null;

    private $prefixCallback = null;

    private array $prefixes = [];

    private string $chunkBuffer = '';

    private bool $receivingChunks = false;    

    /**
     * Creates an RDF/XML parser with configurable resource limits
     * and optional triple and prefix callbacks.
     */
    public function __construct(
        array $options = [],
        ?callable $tripleCallback = null,
        ?callable $prefixCallback = null
    ) {
        $defaults = [
            'baseIRI' => null,
            'maxInputSize' => self::DEFAULT_MAX_INPUT_SIZE,
            'maxDepth' => self::DEFAULT_MAX_DEPTH,
            'maxTriples' => self::DEFAULT_MAX_TRIPLES,
            'maxLiteralSize' => self::DEFAULT_MAX_LITERAL_SIZE,
        ];

        $this->options = array_replace(
            $defaults,
            $options
        );

        $this->validateOptions();

        $this->setTripleCallback($tripleCallback);

        $this->setPrefixCallback($prefixCallback);
    }



    /**
     * Resets the internal parsing state.
     */
    private function reset(): void
    {
        $this->triples = [];

        $this->rdfIds = [];

        $this->prefixes = [];

        $this->_resetBlankNodeIds();
    }



    /**
     * Adds an RDF triple to the resulting graph.
     */
    private function addTriple(
        string $subject,
        string $predicate,
        string $object
    ): void {
        if (
            count($this->triples) >=
            $this->options['maxTriples']
        ) {

            throw new \RuntimeException(
                'Maximum number of RDF triples exceeded: '.
                $this->options['maxTriples'].'.'
            );
        }

        $this->triples[] = [
            'subject' => $subject,
            'predicate' => $predicate,
            'object' => $object,
            'graph' => '',
        ];
    }



    /**
     * Creates or retrieves a blank node identifier.
     */
    private function createBlankNode(
        ?string $nodeId = null
    ): string {
        if ($nodeId !== null &&
            isset($this->blankNodes[$nodeId])) {
            return $this->blankNodes[$nodeId];
        }

        $identifier = '_:b'.$this->blankNodeCounter++;

        if ($nodeId !== null) {
            $this->blankNodes[$nodeId] = $identifier;
        }

        return $identifier;
    }

    /**
     * Creates an XMLReader instance with secure settings.
     */
    private function createReader(string $input): \XMLReader
    {
        $this->validateInputSize($input);

        if (!class_exists(\XMLReader::class)) {
            throw new \RuntimeException(
                'The XMLReader PHP extension is required.'
            );
        }

        if (trim($input) === '') {
            throw new \InvalidArgumentException(
                'The RDF/XML document is empty.'
            );
        }

        $reader = new \XMLReader();

        if (!$reader->XML($input, null, LIBXML_NONET)) {
            throw new \RuntimeException(
                'Unable to initialize the XML reader.'
            );
        }

        $reader->setParserProperty(
            \XMLReader::LOADDTD,
            false
        );

        $reader->setParserProperty(
            \XMLReader::SUBST_ENTITIES,
            false
        );

        $reader->setParserProperty(
            \XMLReader::VALIDATE,
            false
        );

        return $reader;
    }

    /**
     * Parses an RDF/XML document.
     */
    private function parseInput(string $input): array
    {
        $this->reset();

        $previousErrorMode = libxml_use_internal_errors(true);

        libxml_clear_errors();

        $reader = null;

        try {
            $reader = $this->createReader($input);

            $this->parseDocument($reader);

            $errors = libxml_get_errors();

            foreach ($errors as $error) {
                if ($error->level >= LIBXML_ERR_ERROR) {
                    throw new \RuntimeException(
                        'XML parsing error at line '.
                        $error->line.': '.
                        trim($error->message)
                    );
                }
            }

            return $this->triples;

        } finally {
            if ($reader !== null) {
                $reader->close();
            }

            libxml_clear_errors();

            libxml_use_internal_errors($previousErrorMode);
        }
    }



    /**
     * Returns the IRI associated with the current XML element.
     */
    private function getElementIRI(\XMLReader $reader): string
    {
        if ($reader->namespaceURI === '') {
            throw new \RuntimeException(
                'RDF elements must have a namespace.'
            );
        }

        return $reader->namespaceURI.$reader->localName;
    }

    
    /**
     * Determines the RDF subject of the current node element.
     */
    private function getNodeSubject(\XMLReader $reader): string
    {
        $about = $reader->getAttributeNs(
            'about',
            self::RDF
        );

        $nodeId = $reader->getAttributeNs(
            'nodeID',
            self::RDF
        );

        $id = $reader->getAttributeNs(
            'ID',
            self::RDF
        );

        $identifiers = array_filter(
            [$about, $nodeId, $id],
            static fn ($value) => $value !== null
        );

        if (count($identifiers) > 1) {
            throw new \RuntimeException(
                'Conflicting RDF node identifiers.'
            );
        }

        if ($id !== null) {
            return $this->resolveRdfID(
                $id,
                $this->getBaseIRI($reader)
            );
        }

        if ($about !== null) {
            return $this->resolveIRI(
                $about,
                $this->getBaseIRI($reader)
            );
        }

        if ($nodeId !== null) {
            $this->validateNCName($nodeId);
        }

        return $this->createBlankNode($nodeId);
    }




    /**
     * Reads the lexical value of a literal property.
     */
    private function readLiteral(\XMLReader $reader): string
    {
        if ($reader->isEmptyElement) {
            return '';
        }

        $depth = $reader->depth;
        $value = '';

        while ($this->readNext($reader)) {

            switch ($reader->nodeType) {

                case \XMLReader::TEXT:
                case \XMLReader::CDATA:
                case \XMLReader::WHITESPACE:
                case \XMLReader::SIGNIFICANT_WHITESPACE:

                    $this->appendLiteralContent(
                        $value,
                        $reader->value
                    );

                    break;

                case \XMLReader::COMMENT:
                case \XMLReader::PI:

                    break;

                case \XMLReader::END_ELEMENT:

                    if ($reader->depth === $depth) {
                        return $value;
                    }

                    break;

                case \XMLReader::ELEMENT:

                    throw new \RuntimeException(
                        'Nested RDF resources are not supported yet.'
                    );

                case \XMLReader::ENTITY_REF:

                    throw new \RuntimeException(
                        'Entity references are not allowed.'
                    );

                default:

                    throw new \RuntimeException(
                        'Unsupported XML node in literal property.'
                    );
            }
        }

        throw new \RuntimeException(
            'Unexpected end of XML while reading a literal.'
        );
    }

    

    /**
     * Parses an RDF property element.
     */
    private function parseProperty(
        \XMLReader $reader,
        string $subject,
        int &$liCounter
    ): void {
        $predicate = $this->getPropertyIRI(
            $reader,
            $liCounter
        );

        $resource = $reader->getAttributeNs(
            'resource',
            self::RDF
        );

        $datatype = $reader->getAttributeNs(
            'datatype',
            self::RDF
        );

        $language = $reader->xmlLang;

        $parseType = $reader->getAttributeNs(
            'parseType',
            self::RDF
        );

        $nodeId = $reader->getAttributeNs(
            'nodeID',
            self::RDF
        );

        $id = $reader->getAttributeNs(
            'ID',
            self::RDF
        );

        $baseIRI = $this->getBaseIRI($reader);

        $attributes = $this->getPropertyAttributes(
            $reader,
            [
                'resource',
                'datatype',
                'parseType',
                'nodeID',
                'ID',
            ]
        );

        $statement = null;

        if ($id !== null) {

            $statement = $this->resolveRdfID(
                $id,
                $baseIRI
            );
        }

        // Special RDF/XML parseType constructions.
        if ($parseType !== null) {

            if (
                $resource !== null ||
                $datatype !== null ||
                $nodeId !== null ||
                !empty($attributes)
            ) {
                throw new \RuntimeException(
                    'Conflicting attributes with rdf:parseType.'
                );
            }

            switch ($parseType) {

                case 'Resource':

                    $object = $this->parseResourceContent(
                        $reader
                    );

                    break;

                case 'Collection':

                    $object = $this->parseCollectionContent(
                        $reader
                    );

                    break;
                    
                case 'Literal':

                    $object = Util::createLiteral(
                        $this->parseLiteralContent($reader),
                        self::RDF_XML_LITERAL
                    );

                    break;

                default:

                    throw new \RuntimeException(
                        'Unsupported rdf:parseType: '.$parseType
                    );
            }

            $this->addPropertyTriple(
                $subject,
                $predicate,
                $object,
                $statement
            );

            return;
        }

        // Regular RDF property constructions.
        $objectAttributes = array_filter(
            [
                $resource,
                $datatype,
                $nodeId,
            ],
            static fn ($value) => $value !== null
        );

        if (count($objectAttributes) > 1) {
            throw new \RuntimeException(
                'Conflicting RDF property attributes.'
            );
        }

        if ($datatype !== null && !empty($attributes)) {
            throw new \RuntimeException(
                'Typed literals cannot have RDF property attributes.'
            );
        }

        $allowNestedNode = (
            $resource === null &&
            $datatype === null &&
            $nodeId === null &&
            empty($attributes)
        );

        $content = $this->readPropertyContent(
            $reader,
            $allowNestedNode
        );

        $value = $content['literal'];

        if ($resource !== null) {

            if ($value !== '') {
                throw new \RuntimeException(
                    'Resource properties cannot contain '.
                    'literal values.'
                );
            }

            $object = $this->resolveIRI(
                $resource,
                $baseIRI
            );

        } elseif ($nodeId !== null) {

            if ($value !== '') {
                throw new \RuntimeException(
                    'Blank node references cannot contain '.
                    'literal values.'
                );
            }

            $this->validateNCName($nodeId);

            $object = $this->createBlankNode($nodeId);

        } elseif ($content['resource'] !== null) {

            $object = $content['resource'];

        } elseif (!empty($attributes)) {

            if ($value !== '') {
                throw new \RuntimeException(
                    'RDF property attributes cannot be combined '.
                    'with literal content.'
                );
            }

            $object = $this->createBlankNode();

        } elseif ($datatype !== null) {

            $object = Util::createLiteral(
                $value,
                $this->resolveIRI(
                    $datatype,
                    $baseIRI
                )
            );

        } elseif ($language !== null && $language !== '') {

            $object = Util::createLiteral(
                $value,
                $language
            );

        } else {

            $object = Util::createLiteral($value);
        }

        $this->addPropertyTriple(
            $subject,
            $predicate,
            $object,
            $statement
        );

        if (!empty($attributes)) {

            $this->addPropertyAttributes(
                $object,
                $attributes,
                $language,
                $baseIRI
            );
        }
    }




    /**
     * Parses an RDF node element and returns its subject.
     */
    private function parseNode(\XMLReader $reader): string
    {

        $type = $this->getElementIRI($reader);

        $this->validateElementIRI(
            $type,
            false
        );

        $subject = $this->getNodeSubject($reader);


        $language = $reader->xmlLang;

        $baseIRI = $this->getBaseIRI($reader);

        $attributes = $this->getPropertyAttributes(
            $reader,
            [
                'about',
                'ID',
                'nodeID',
            ]
        );

        if ($type !== self::RDF.'Description') {

            $this->addTriple(
                $subject,
                self::RDF_TYPE,
                $type
            );
        }

        $this->addPropertyAttributes(
            $subject,
            $attributes,
            $language,
            $baseIRI
        );

        if ($reader->isEmptyElement) {
            return $subject;
        }

        $depth = $reader->depth;

        $liCounter = 0;
        
        while ($this->readNext($reader)) {

            if ($reader->nodeType === \XMLReader::END_ELEMENT &&
                $reader->depth === $depth) {

                return $subject;
            }

            if ($reader->nodeType === \XMLReader::ELEMENT &&
                $reader->depth === $depth + 1) {

                $this->parseProperty(
                    $reader,
                    $subject,
                    $liCounter
                );

                continue;
            }

            if ($reader->nodeType === \XMLReader::ENTITY_REF) {
                throw new \RuntimeException(
                    'Entity references are not allowed.'
                );
            }

            if (
                in_array(
                    $reader->nodeType,
                    [
                        \XMLReader::TEXT,
                        \XMLReader::CDATA,
                        \XMLReader::WHITESPACE,
                        \XMLReader::SIGNIFICANT_WHITESPACE,
                    ],
                    true
                ) &&
                trim($reader->value) !== ''
            ) {
                throw new \RuntimeException(
                    'Unexpected text in RDF node element.'
                );
            }
        }

        throw new \RuntimeException(
            'Unexpected end of XML while reading an RDF node.'
        );
    }




    /**
     * Parses the RDF/XML document structure.
     *
     * Supports both rdf:RDF container elements and
     * standalone RDF node elements.
     */
    private function parseDocument(
        \XMLReader $reader
    ): void {
        $rootFound = false;

        $rdfContainer = false;

        while ($this->readNext($reader)) {

            if ($reader->nodeType === \XMLReader::DOC_TYPE) {

                throw new \RuntimeException(
                    'DOCTYPE declarations are not allowed.'
                );
            }

            if ($reader->nodeType === \XMLReader::ENTITY_REF) {

                throw new \RuntimeException(
                    'Entity references are not allowed.'
                );
            }

            // Validate character content inside rdf:RDF.
            if (
                $rdfContainer &&
                $reader->depth === 1 &&
                in_array(
                    $reader->nodeType,
                    [
                        \XMLReader::TEXT,
                        \XMLReader::CDATA,
                        \XMLReader::WHITESPACE,
                        \XMLReader::SIGNIFICANT_WHITESPACE,
                    ],
                    true
                )
            ) {

                if (trim($reader->value, " \t\r\n") !== '') {

                    throw new \RuntimeException(
                        'Unexpected literal content '.
                        'inside the rdf:RDF container.'
                    );
                }

                continue;
            }

            if ($reader->nodeType !== \XMLReader::ELEMENT) {
                continue;
            }

            // Process the document root.
            if ($reader->depth === 0) {

                if ($rootFound) {

                    throw new \RuntimeException(
                        'Multiple document root elements.'
                    );
                }

                $rootFound = true;

                if (
                    $reader->namespaceURI === self::RDF &&
                    $reader->localName === 'RDF'
                ) {

                    $rdfContainer = true;

                    $this->validateRdfRoot($reader);

                } else {

                    $this->parseNode($reader);
                }

                continue;
            }

            // Process child RDF nodes inside rdf:RDF.
            if (
                $rdfContainer &&
                $reader->depth === 1
            ) {

                $this->parseNode($reader);

                continue;
            }

            throw new \RuntimeException(
                'Unexpected RDF/XML document structure.'
            );
        }

        if (!$rootFound && !libxml_get_last_error()) {

            throw new \RuntimeException(
                'No RDF/XML root element found.'
            );
        }
    }





    /**
     * Resolves an IRI reference.
     *
     * Initial implementation: absolute IRIs only.
     */
    private function resolveIRI(
        string $iri,
        ?string $baseIRI = null
    ): string {
        $reference = $this->splitIRI($iri);

        // Absolute IRI.
        if ($reference['scheme'] !== null) {
            return $iri;
        }

        if ($baseIRI === null || $baseIRI === '') {
            throw new \RuntimeException(
                'Relative IRI without a base IRI: '.$iri
            );
        }

        $base = $this->splitIRI($baseIRI);

        if ($base['scheme'] === null) {
            throw new \RuntimeException(
                'The base IRI must be absolute: '.$baseIRI
            );
        }

        $target = [
            'scheme' => $base['scheme'],
            'authority' => null,
            'path' => '',
            'query' => null,
            'fragment' => $reference['fragment'],
        ];

        if ($reference['authority'] !== null) {

            $target['authority'] = $reference['authority'];

            $target['path'] = $this->removeDotSegments(
                $reference['path']
            );

            $target['query'] = $reference['query'];

        } else {

            $target['authority'] = $base['authority'];

            if ($reference['path'] === '') {

                $target['path'] = $base['path'];

                $target['query'] =
                    $reference['query'] !== null
                        ? $reference['query']
                        : $base['query'];

            } else {

                if (str_starts_with(
                    $reference['path'],
                    '/'
                )) {

                    $target['path'] =
                        $this->removeDotSegments(
                            $reference['path']
                        );

                } else {

                    $target['path'] =
                        $this->removeDotSegments(
                            $this->mergeIRIPaths(
                                $base,
                                $reference['path']
                            )
                        );
                }

                $target['query'] = $reference['query'];
            }
        }

        return $this->buildIRI($target);
    }


    /**
     * Removes dot segments from an IRI path.
     *
     * Based on RFC 3986, section 5.2.4.
     */
    private function removeDotSegments(string $path): string
    {
        $input = $path;
        $output = '';

        while ($input !== '') {

            if (str_starts_with($input, '../')) {

                $input = substr($input, 3);

            } elseif (str_starts_with($input, './')) {

                $input = substr($input, 2);

            } elseif (str_starts_with($input, '/./')) {

                $input = substr($input, 2);

            } elseif ($input === '/.') {

                $input = '/';

            } elseif (str_starts_with($input, '/../')) {

                $input = substr($input, 3);

                $output = preg_replace(
                    '~/?[^/]*$~',
                    '',
                    $output
                );

            } elseif ($input === '/..') {

                $input = '/';

                $output = preg_replace(
                    '~/?[^/]*$~',
                    '',
                    $output
                );

            } elseif ($input === '.' || $input === '..') {

                $input = '';

            } else {

                $position = strpos(
                    $input,
                    '/',
                    str_starts_with($input, '/') ? 1 : 0
                );

                if ($position === false) {

                    $output .= $input;
                    $input = '';

                } else {

                    $output .= substr($input, 0, $position);

                    $input = substr($input, $position);
                }
            }
        }

        return $output;
    }


    /**
     * Splits an IRI reference into its components.
     */
    private function splitIRI(string $iri): array
    {
        $pattern =
            '~^(?:([a-zA-Z][a-zA-Z0-9+.-]*):)?'.
            '(?://([^/?#]*))?'.
            '([^?#]*)'.
            '(?:\?([^#]*))?'.
            '(?:#(.*))?$~sD';

        if (!preg_match(
            $pattern,
            $iri,
            $matches,
            PREG_UNMATCHED_AS_NULL
        )) {
            throw new \RuntimeException(
                'Invalid IRI reference: '.$iri
            );
        }

        return [
            'scheme' => $matches[1],
            'authority' => $matches[2],
            'path' => $matches[3],
            'query' => $matches[4],
            'fragment' => $matches[5],
        ];
    }


    /**
     * Builds an IRI from its components.
     */
    private function buildIRI(array $parts): string
    {
        $iri = '';

        if ($parts['scheme'] !== null) {
            $iri .= $parts['scheme'].':';
        }

        if ($parts['authority'] !== null) {
            $iri .= '//'.$parts['authority'];
        }

        $iri .= $parts['path'];

        if ($parts['query'] !== null) {
            $iri .= '?'.$parts['query'];
        }

        if ($parts['fragment'] !== null) {
            $iri .= '#'.$parts['fragment'];
        }

        return $iri;
    }



    /**
     * Merges a relative path with the base IRI path.
     */
    private function mergeIRIPaths(
        array $base,
        string $path
    ): string {
        if ($base['authority'] !== null &&
            $base['path'] === '') {

            return '/'.$path;
        }

        $position = strrpos($base['path'], '/');

        if ($position === false) {
            return $path;
        }

        return substr(
            $base['path'],
            0,
            $position + 1
        ).$path;
    }




    /**
     * Returns the effective base IRI of the current element.
     */
    private function getBaseIRI(\XMLReader $reader): ?string
    {
        $baseIRI = $reader->baseURI;

        $configuredBaseIRI = $this->options['baseIRI'] ?? null;

        // No base IRI provided by XMLReader.
        if ($baseIRI === '') {
            return $configuredBaseIRI;
        }

        // Absolute base IRI.
        if (preg_match(
            '/^[a-zA-Z][a-zA-Z0-9+.-]*:/',
            $baseIRI
        )) {
            return $baseIRI;
        }

        // Ignore the implicit working directory provided by libxml.
        $workingDirectory = getcwd();

        if (
            $workingDirectory !== false &&
            rtrim($baseIRI, '/') === rtrim($workingDirectory, '/')
        ) {
            return $configuredBaseIRI;
        }

        // Resolve a relative base IRI when an external base is available.
        if ($configuredBaseIRI !== null && $configuredBaseIRI !== '') {
            return $this->resolveIRI(
                $baseIRI,
                $configuredBaseIRI
            );
        }

        throw new \RuntimeException(
            'Relative XML base without an absolute base IRI: '.
            $baseIRI
        );
    }




    /**
     * Validates an XML NCName.
     */
    private function validateNCName(string $value): void
    {
        $start =
            'A-Z_a-z'.
            '\x{C0}-\x{D6}'.
            '\x{D8}-\x{F6}'.
            '\x{F8}-\x{2FF}'.
            '\x{370}-\x{37D}'.
            '\x{37F}-\x{1FFF}'.
            '\x{200C}-\x{200D}'.
            '\x{2070}-\x{218F}'.
            '\x{2C00}-\x{2FEF}'.
            '\x{3001}-\x{D7FF}'.
            '\x{F900}-\x{FDCF}'.
            '\x{FDF0}-\x{FFFD}'.
            '\x{10000}-\x{EFFFF}';

        $characters =
            $start.
            '\-\.0-9'.
            '\x{B7}'.
            '\x{300}-\x{36F}'.
            '\x{203F}-\x{2040}';

        $pattern =
            '/^['.$start.']['.$characters.']*$/uD';

        if (preg_match($pattern, $value) !== 1) {
            throw new \RuntimeException(
                'Invalid XML NCName: '.$value
            );
        }
    }



    /**
     * Resolves and registers an rdf:ID identifier.
     */
    private function resolveRdfID(
        string $id,
        ?string $baseIRI
    ): string {
        $this->validateNCName($id);

        $iri = $this->resolveIRI(
            '#'.$id,
            $baseIRI
        );

        if (isset($this->rdfIds[$iri])) {
            throw new \RuntimeException(
                'Duplicate rdf:ID: '.$iri
            );
        }

        $this->rdfIds[$iri] = true;

        return $iri;
    }





    /**
     * Reads the content of an RDF property element.
     *
     * A property may contain either a literal value
     * or a single nested RDF node.
     */
    private function readPropertyContent(
        \XMLReader $reader,
        bool $allowNestedNode = true
    ): array {
        $result = [
            'literal' => '',
            'resource' => null,
        ];

        if ($reader->isEmptyElement) {
            return $result;
        }

        $depth = $reader->depth;

        while ($this->readNext($reader)) {

            switch ($reader->nodeType) {

                case \XMLReader::TEXT:
                case \XMLReader::CDATA:
                case \XMLReader::WHITESPACE:
                case \XMLReader::SIGNIFICANT_WHITESPACE:


                    $this->appendLiteralContent(
                        $result['literal'],
                        $reader->value
                    );

                    break;

                case \XMLReader::COMMENT:
                case \XMLReader::PI:

                    break;

                case \XMLReader::ELEMENT:

                    if (!$allowNestedNode) {
                        throw new \RuntimeException(
                            'Nested RDF resources are not allowed '.
                            'with the specified property attributes.'
                        );
                    }

                    if ($reader->depth !== $depth + 1) {
                        throw new \RuntimeException(
                            'Unexpected nested XML element.'
                        );
                    }

                    if ($result['resource'] !== null) {
                        throw new \RuntimeException(
                            'An RDF property cannot contain '.
                            'multiple nested resources.'
                        );
                    }

                    if (trim($result['literal']) !== '') {
                        throw new \RuntimeException(
                            'Mixed literal and resource content '.
                            'is not allowed in an RDF property.'
                        );
                    }

                    $result['resource'] = $this->parseNode(
                        $reader
                    );

                    break;

                case \XMLReader::END_ELEMENT:

                    if ($reader->depth === $depth) {

                        if ($result['resource'] !== null) {

                            if (trim($result['literal']) !== '') {
                                throw new \RuntimeException(
                                    'Mixed literal and resource '.
                                    'content is not allowed.'
                                );
                            }

                            $result['literal'] = '';
                        }

                        return $result;
                    }

                    break;

                case \XMLReader::ENTITY_REF:

                    throw new \RuntimeException(
                        'Entity references are not allowed.'
                    );

                default:

                    throw new \RuntimeException(
                        'Unsupported XML node in RDF property.'
                    );
            }
        }

        throw new \RuntimeException(
            'Unexpected end of XML while reading an RDF property.'
        );
    }




    /**
     * Extracts RDF property attributes from the current XML element.
     *
     * Structural RDF/XML attributes are excluded from the result.
     */
    private function getPropertyAttributes(
        \XMLReader $reader,
        array $structuralAttributes = []
    ): array {
        $attributes = [];

        if (!$reader->hasAttributes) {
            return $attributes;
        }

        try {
            if (!$reader->moveToFirstAttribute()) {
                return $attributes;
            }

            do {
                $namespace = $reader->namespaceURI;
                $localName = $reader->localName;
                $value = $reader->value;

                // Namespace declarations.
                if (
                    $namespace === 'http://www.w3.org/2000/xmlns/' ||
                    $reader->name === 'xmlns' ||
                    $reader->prefix === 'xmlns'
                ) {
                    continue;
                }

                // XML attributes and reserved XML attribute names.
                if (
                    $namespace === self::XML ||
                    (
                        $namespace === '' &&
                        strncasecmp($localName, 'xml', 3) === 0
                    )
                ) {
                    continue;
                }

                // Structural RDF/XML attributes.
                if (
                    $namespace === self::RDF &&
                    in_array(
                        $localName,
                        $structuralAttributes,
                        true
                    )
                ) {
                    continue;
                }

                // Unqualified attributes cannot be RDF properties.
                if ($namespace === '') {
                    throw new \RuntimeException(
                        'Unqualified RDF property attribute: '.
                        $localName
                    );
                }

                if ($namespace === self::RDF) {

                    $reservedNames = [
                        'RDF',
                        'Description',
                        'ID',
                        'about',
                        'nodeID',
                        'resource',
                        'datatype',
                        'parseType',
                        'li',
                        'aboutEach',
                        'aboutEachPrefix',
                        'bagID',
                    ];

                    if (in_array(
                        $localName,
                        $reservedNames,
                        true
                    )) {
                        throw new \RuntimeException(
                            'Invalid RDF property attribute: '.
                            $reader->name
                        );
                    }
                }

                $attributes[] = [
                    'predicate' => $namespace.$localName,
                    'value' => $value,
                ];

            } while ($reader->moveToNextAttribute());

        } finally {
            $reader->moveToElement();
        }

        return $attributes;
    }    




    /**
     * Generates RDF triples from property attributes.
     */
    private function addPropertyAttributes(
        string $subject,
        array $attributes,
        ?string $language,
        ?string $baseIRI
    ): void {
        foreach ($attributes as $attribute) {

            $predicate = $attribute['predicate'];
            $value = $attribute['value'];

            if ($predicate !== self::RDF_TYPE) {
                $this->validateLiteralSize($value);
            }

            if ($predicate === self::RDF_TYPE) {

                $object = $this->resolveIRI(
                    $value,
                    $baseIRI
                );

            } elseif ($language !== null && $language !== '') {

                $object = Util::createLiteral(
                    $value,
                    $language
                );

            } else {

                $object = Util::createLiteral($value);
            }

            $this->addTriple(
                $subject,
                $predicate,
                $object
            );
        }
    }



    /**
     * Parses the content of an rdf:parseType="Resource" property.
     *
     * Creates a blank node and interprets its child elements
     * as RDF properties.
     */
    private function parseResourceContent(
        \XMLReader $reader
    ): string {
        $subject = $this->createBlankNode();

        if ($reader->isEmptyElement) {
            return $subject;
        }

        $depth = $reader->depth;

        $liCounter = 0;
        
        while ($this->readNext($reader)) {

            if (
                $reader->nodeType === \XMLReader::END_ELEMENT &&
                $reader->depth === $depth
            ) {
                return $subject;
            }

            if (
                $reader->nodeType === \XMLReader::ELEMENT &&
                $reader->depth === $depth + 1
            ) {

                $this->parseProperty(
                    $reader,
                    $subject,
                    $liCounter
                );

                continue;
            }

            if ($reader->nodeType === \XMLReader::ENTITY_REF) {
                throw new \RuntimeException(
                    'Entity references are not allowed.'
                );
            }

            if (
                in_array(
                    $reader->nodeType,
                    [
                        \XMLReader::TEXT,
                        \XMLReader::CDATA,
                        \XMLReader::WHITESPACE,
                        \XMLReader::SIGNIFICANT_WHITESPACE,
                    ],
                    true
                ) &&
                trim($reader->value) !== ''
            ) {
                throw new \RuntimeException(
                    'Unexpected literal content in '.
                    'rdf:parseType="Resource".'
                );
            }
        }

        throw new \RuntimeException(
            'Unexpected end of XML while reading '.
            'rdf:parseType="Resource".'
        );
    }



    /**
     * Builds an RDF list from an ordered array of RDF resources.
     *
     * Returns the identifier of the first list node,
     * or rdf:nil for an empty collection.
     */
    private function buildCollection(array $members): string
    {
        if (empty($members)) {
            return self::RDF_NIL;
        }

        $head = $this->createBlankNode();

        $current = $head;

        $lastIndex = count($members) - 1;

        foreach ($members as $index => $member) {

            $this->addTriple(
                $current,
                self::RDF_FIRST,
                $member
            );

            if ($index === $lastIndex) {

                $this->addTriple(
                    $current,
                    self::RDF_REST,
                    self::RDF_NIL
                );

            } else {

                $next = $this->createBlankNode();

                $this->addTriple(
                    $current,
                    self::RDF_REST,
                    $next
                );

                $current = $next;
            }
        }

        return $head;
    }



    /**
     * Parses the content of an rdf:parseType="Collection"
     * property and returns the RDF list head.
     */
    private function parseCollectionContent(
        \XMLReader $reader
    ): string {
        $members = [];

        if ($reader->isEmptyElement) {
            return self::RDF_NIL;
        }

        $depth = $reader->depth;

        while ($this->readNext($reader)) {

            if (
                $reader->nodeType === \XMLReader::END_ELEMENT &&
                $reader->depth === $depth
            ) {
                return $this->buildCollection($members);
            }

            if (
                $reader->nodeType === \XMLReader::ELEMENT &&
                $reader->depth === $depth + 1
            ) {

                $members[] = $this->parseNode($reader);

                continue;
            }

            if ($reader->nodeType === \XMLReader::ENTITY_REF) {
                throw new \RuntimeException(
                    'Entity references are not allowed.'
                );
            }

            if (
                in_array(
                    $reader->nodeType,
                    [
                        \XMLReader::TEXT,
                        \XMLReader::CDATA,
                        \XMLReader::WHITESPACE,
                        \XMLReader::SIGNIFICANT_WHITESPACE,
                    ],
                    true
                ) &&
                trim($reader->value) !== ''
            ) {
                throw new \RuntimeException(
                    'Unexpected literal content in '.
                    'rdf:parseType="Collection".'
                );
            }
        }

        throw new \RuntimeException(
            'Unexpected end of XML while reading '.
            'rdf:parseType="Collection".'
        );
    }    



    /**
     * Parses the content of an rdf:parseType="Literal" property.
     *
     * Returns a serialized XML fragment.
     */
    private function parseLiteralContent(
        \XMLReader $reader
    ): string {
        if ($reader->isEmptyElement) {
            return '';
        }

        if (!class_exists(\DOMDocument::class)) {
            throw new \RuntimeException(
                'The DOM PHP extension is required '.
                'to process RDF XML literals.'
            );
        }

        $document = new \DOMDocument('1.0', 'UTF-8');

        $document->preserveWhiteSpace = true;


        $this->validateLiteralSize(
            $reader->readInnerXml()
        );        
        $element = $reader->expand($document);
        

        if (!$element instanceof \DOMElement) {
            throw new \RuntimeException(
                'Unable to expand the RDF XML literal.'
            );
        }

        $document->appendChild($element);

        $value = '';

        foreach ($element->childNodes as $child) {

            $fragment = $child->C14N(
                true,
                true
            );

            if ($fragment === false) {
                throw new \RuntimeException(
                    'Unable to serialize the RDF XML literal.'
                );
            }

            $this->appendLiteralContent(
                $value,
                $fragment
            );            
        }

        $depth = $reader->depth;

        // Move the XML reader to the property closing element.
        while ($this->readNext($reader)) {

            if ($reader->nodeType === \XMLReader::ENTITY_REF) {
                throw new \RuntimeException(
                    'Entity references are not allowed.'
                );
            }

            if (
                $reader->nodeType === \XMLReader::END_ELEMENT &&
                $reader->depth === $depth
            ) {
                return $value;
            }
        }

        throw new \RuntimeException(
            'Unexpected end of XML while reading '.
            'rdf:parseType="Literal".'
        );
    }    



    /**
     * Returns the predicate IRI of an RDF property element.
     *
     * Validates reserved RDF/XML names and expands rdf:li
     * into sequential container membership properties.
     */
    private function getPropertyIRI(
        \XMLReader $reader,
        int &$liCounter
    ): string {
        $predicate = $this->getElementIRI($reader);

        $this->validateElementIRI(
            $predicate,
            true
        );

        if ($predicate === self::RDF.'li') {

            ++$liCounter;

            return self::RDF.'_'.$liCounter;
        }

        return $predicate;
    }



    /**
     * Generates the RDF reification triples for a statement.
     */
    private function addReification(
        string $statement,
        string $subject,
        string $predicate,
        string $object
    ): void {
        $this->addTriple(
            $statement,
            self::RDF_TYPE,
            self::RDF_STATEMENT
        );

        $this->addTriple(
            $statement,
            self::RDF_SUBJECT,
            $subject
        );

        $this->addTriple(
            $statement,
            self::RDF_PREDICATE,
            $predicate
        );

        $this->addTriple(
            $statement,
            self::RDF_OBJECT,
            $object
        );
    }



    /**
     * Adds an RDF property triple and its optional reification.
     */
    private function addPropertyTriple(
        string $subject,
        string $predicate,
        string $object,
        ?string $statement = null
    ): void {
        $this->addTriple(
            $subject,
            $predicate,
            $object
        );

        if ($statement !== null) {

            $this->addReification(
                $statement,
                $subject,
                $predicate,
                $object
            );
        }
    }




    /**
     * Validates the use of reserved RDF/XML element names.
     */
    private function validateElementIRI(
        string $iri,
        bool $isProperty
    ): void {
        if (!str_starts_with($iri, self::RDF)) {
            return;
        }

        $localName = substr(
            $iri,
            strlen(self::RDF)
        );

        $reservedNames = [
            'RDF',
            'ID',
            'about',
            'parseType',
            'resource',
            'nodeID',
            'datatype',
            'aboutEach',
            'aboutEachPrefix',
            'bagID',
        ];

        if ($isProperty) {

            $reservedNames[] = 'Description';

        } else {

            $reservedNames[] = 'li';
        }

        if (in_array(
            $localName,
            $reservedNames,
            true
        )) {
            throw new \RuntimeException(
                'Invalid RDF '.
                ($isProperty ? 'property' : 'node').
                ' element: '.$iri
            );
        }
    }    



    /**
     * Validates the attributes of an rdf:RDF container element.
     */
    private function validateRdfRoot(
        \XMLReader $reader
    ): void {
        $attributes = $this->getPropertyAttributes($reader);

        if (!empty($attributes)) {

            throw new \RuntimeException(
                'RDF property attributes are not allowed '.
                'on the rdf:RDF container element.'
            );
        }
    }



    /**
     * Validates parser configuration options.
     */
    private function validateOptions(): void
    {
        $limits = [
            'maxInputSize',
            'maxDepth',
            'maxTriples',
            'maxLiteralSize',
        ];

        foreach ($limits as $option) {

            $value = $this->options[$option];

            if (!is_int($value) || $value <= 0) {

                throw new \InvalidArgumentException(
                    'Invalid parser option: '.$option.
                    '. A positive integer is required.'
                );
            }
        }

        $baseIRI = $this->options['baseIRI'];

        if ($baseIRI !== null) {

            if (
                !is_string($baseIRI) ||
                !preg_match(
                    '/^[a-zA-Z][a-zA-Z0-9+.-]*:/',
                    $baseIRI
                )
            ) {

                throw new \InvalidArgumentException(
                    'The baseIRI option must be an absolute IRI.'
                );
            }
        }
    }



    /**
     * Checks the maximum allowed RDF/XML input size.
     */
    private function validateInputSize(string $input): void
    {
        if (strlen($input) > $this->options['maxInputSize']) {

            throw new \RuntimeException(
                'Maximum RDF/XML input size exceeded: '.
                $this->options['maxInputSize'].
                ' bytes.'
            );
        }
    }



    /**
     * Advances the XML reader, checks nesting depth
     * and registers namespace declarations.
     */
    private function readNext(
        \XMLReader $reader
    ): bool {
        if (!$reader->read()) {
            return false;
        }

        if (
            $reader->depth >
            $this->options['maxDepth']
        ) {

            throw new \RuntimeException(
                'Maximum XML nesting depth exceeded: '.
                $this->options['maxDepth'].'.'
            );
        }

        if ($reader->nodeType === \XMLReader::ELEMENT) {

            $this->registerNamespaces($reader);
        }

        return true;
    }



    /**
     * Checks the maximum allowed RDF literal lexical size.
     */
    private function validateLiteralSize(
        string $value
    ): void {
        if (
            strlen($value) >
            $this->options['maxLiteralSize']
        ) {

            throw new \RuntimeException(
                'Maximum RDF literal size exceeded: '.
                $this->options['maxLiteralSize'].
                ' bytes.'
            );
        }
    }    



    /**
     * Appends a fragment to a literal while enforcing size limits.
     */
    private function appendLiteralContent(
        string &$value,
        string $fragment
    ): void {
        if (
            strlen($fragment) >
            $this->options['maxLiteralSize'] - strlen($value)
        ) {

            throw new \RuntimeException(
                'Maximum RDF literal size exceeded: '.
                $this->options['maxLiteralSize'].
                ' bytes.'
            );
        }

        $value .= $fragment;
    }


    /**
     * Sets or clears the RDF triple callback.
     */
    public function setTripleCallback(
        ?callable $tripleCallback = null
    ): void {
        $this->tripleCallback = $tripleCallback;
    }    


    /**
     * Sets or clears the namespace prefix callback.
     */
    public function setPrefixCallback(
        ?callable $prefixCallback = null
    ): void {
        $this->prefixCallback = $prefixCallback;
    }


    /**
     * Registers namespace declarations on the current XML element.
     */
    private function registerNamespaces(
        \XMLReader $reader
    ): void {
        if (
            $reader->nodeType !== \XMLReader::ELEMENT ||
            !$reader->hasAttributes
        ) {
            return;
        }

        try {

            if (!$reader->moveToFirstAttribute()) {
                return;
            }

            do {

                if (
                    $reader->namespaceURI ===
                        'http://www.w3.org/2000/xmlns/' ||
                    $reader->name === 'xmlns' ||
                    $reader->prefix === 'xmlns'
                ) {

                    $prefix = $reader->name === 'xmlns'
                        ? ''
                        : $reader->localName;

                    $iri = $reader->value;

                    $this->prefixes[$prefix] = $iri;

                }

            } while ($reader->moveToNextAttribute());

        } finally {

            $reader->moveToElement();
        }
    }



    /**
     * Parses a complete RDF/XML document.
     *
     * Returns an array of RDF triples when no triple callback
     * is provided, or null when callback mode is enabled.
     */
    public function parse(
        string $input,
        ?callable $tripleCallback = null,
        ?callable $prefixCallback = null
    ): ?array {
        $this->chunkBuffer = '';

        $this->receivingChunks = false;

        $this->setTripleCallback($tripleCallback);

        $this->setPrefixCallback($prefixCallback);

        return $this->executeParse($input);
    }  



    /**
     * Executes parsing using the configured callbacks.
     */
    private function executeParse(string $input): ?array
    {
        try {

            $triples = $this->parseInput($input);

        } catch (\Exception $e) {

            if ($this->tripleCallback === null) {
                throw $e;
            }

            ($this->tripleCallback)($e, null);

            return null;
        }

        $prefixes = $this->prefixes;

        if ($this->prefixCallback !== null) {

            foreach ($prefixes as $prefix => $iri) {

                ($this->prefixCallback)(
                    $prefix,
                    $iri
                );
            }
        }

        if ($this->tripleCallback === null) {
            return $triples;
        }

        foreach ($triples as $triple) {

            ($this->tripleCallback)(
                null,
                $triple,
                null,
                null
            );
        }

        // Successful end of document.
        ($this->tripleCallback)(
            null,
            null,
            $prefixes,
            null
        );

        return null;
    }    



    /**
     * Accepts a chunk of an RDF/XML document.
     *
     * RDF/XML chunks are buffered until the document is finalized.
     * This method provides API compatibility with TriGParser,
     * but does not perform incremental XML parsing.
     */
    public function parseChunk(
        string $input,
        bool $finalize = false
    ): ?array {
        if (!$this->receivingChunks) {

            $this->chunkBuffer = '';

            $this->receivingChunks = true;
        }

        if (
            strlen($input) >
            $this->options['maxInputSize'] -
            strlen($this->chunkBuffer)
        ) {

            $this->chunkBuffer = '';

            $this->receivingChunks = false;

            $exception = new \RuntimeException(
                'Maximum RDF/XML input size exceeded: '.
                $this->options['maxInputSize'].
                ' bytes.'
            );

            if ($this->tripleCallback !== null) {

                ($this->tripleCallback)(
                    $exception,
                    null
                );

                return null;
            }

            throw $exception;
        }

        $this->chunkBuffer .= $input;

        if (!$finalize) {

            return $this->tripleCallback === null
                ? []
                : null;
        }

        $document = $this->chunkBuffer;

        $this->chunkBuffer = '';

        $this->receivingChunks = false;

        return $this->executeParse($document);
    }    



    /**
     * Finalizes the current RDF/XML document.
     */
    public function end(): ?array
    {
        return $this->parseChunk('', true);
    }



    /**
     * Resets the blank node identifier generator.
     */
    public function _resetBlankNodeIds(): void
    {
        $this->blankNodeCounter = 0;

        $this->blankNodes = [];
    }    



}

