<?php

declare(strict_types=1);

namespace pietercolpaert\hardf;

/**
 * RDF/XML parser wrapper implementing the Iterator interface.
 *
 * Supports parsing strings and readable streams.
 *
 * RDF/XML documents are fully validated before their triples
 * are exposed through the iterator.
 *
 * Unlike TriGParserIterator, this implementation does not
 * perform incremental triple generation.
 */
class RdfXmlParserIterator implements \Iterator
{
    private array $options;

    private $prefixCallback;

    private array $triples = [];

    private int $position = 0;

    /**
     * Creates an RDF/XML parser iterator.
     */
    public function __construct(
        array $options = [],
        ?callable $prefixCallback = null
    ) {
        $this->options = $options;

        $this->prefixCallback = $prefixCallback;

        // Validate parser options.
        new RdfXmlParser($options);
    }

    /**
     * Parses an RDF/XML string.
     */
    public function parse(string $input): \Iterator
    {
        $this->reset();

        $parser = new RdfXmlParser(
            $this->options
        );

        $this->triples = $parser->parse(
            $input,
            null,
            $this->prefixCallback
        );

        return $this;
    }

    /**
     * Parses an RDF/XML document from a readable stream.
     *
     * The input stream is not closed by the iterator.
     *
     * @param resource $input
     */
    public function parseStream(
        $input,
        int $chunkSize = 8192
    ): \Iterator {
        $this->reset();

        if (
            !is_resource($input) ||
            get_resource_type($input) !== 'stream'
        ) {
            throw new \InvalidArgumentException(
                'Input must be a stream resource.'
            );
        }

        if ($chunkSize <= 0) {
            throw new \InvalidArgumentException(
                'Chunk size must be a positive integer.'
            );
        }

        $parser = new RdfXmlParser(
            $this->options,
            null,
            $this->prefixCallback
        );

        while (!feof($input)) {

            $chunk = fread(
                $input,
                $chunkSize
            );

            if ($chunk === false) {

                throw new \RuntimeException(
                    'Unable to read the RDF/XML input stream.'
                );
            }

            if ($chunk === '') {

                if (feof($input)) {
                    break;
                }

                throw new \RuntimeException(
                    'The RDF/XML input stream returned no data.'
                );
            }

            $parser->parseChunk($chunk);
        }

        $this->triples = $parser->end();

        return $this;
    }

    /**
     * Returns the current RDF triple.
     */
    public function current(): mixed
    {
        return $this->triples[$this->position] ?? null;
    }

    /**
     * Returns the current iterator position.
     */
    public function key(): mixed
    {
        return $this->position;
    }

    /**
     * Advances to the next RDF triple.
     */
    public function next(): void
    {
        ++$this->position;
    }

    /**
     * Rewinds the iterator.
     */
    public function rewind(): void
    {
        $this->position = 0;
    }

    /**
     * Checks whether the current iterator position is valid.
     */
    public function valid(): bool
    {
        return isset(
            $this->triples[$this->position]
        );
    }

    /**
     * Clears the current iterator state.
     */
    private function reset(): void
    {
        $this->triples = [];

        $this->position = 0;
    }
}