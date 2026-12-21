/**
 * Storage parsing for additional RDF properties.
 */
(function () {
    'use strict';

    /**
     * Splits stored properties while respecting Turtle quoting.
     */
    function split(value) {
        const text = String(value ?? '');
        let decoded = '';
        const separators = new Set();

        // Decode storage escapes and record actual separators.
        for (let index = 0; index < text.length; index++) {
            const character = text[index];

            if (character === '\\' && index + 1 < text.length) {
                const next = text[index + 1];

                if (next === '\\' || next === '|') {
                    decoded += next;
                    index++;
                    continue;
                }
            }

            if (character === '|') {
                separators.add(decoded.length);
            }

            decoded += character;
        }

        const values = [];
        let buffer = '';
        let quote = '';
        let insideIri = false;

        for (let index = 0; index < decoded.length; index++) {
            const character = decoded[index];

            if (quote !== '') {
                if (character === '\\' && index + 1 < decoded.length) {
                    buffer += character + decoded[index + 1];
                    index++;
                    continue;
                }

                if (decoded.slice(index, index + quote.length) === quote) {
                    buffer += quote;
                    index += quote.length - 1;
                    quote = '';
                    continue;
                }

                buffer += character;
                continue;
            }

            if (insideIri) {
                buffer += character;

                if (character === '>') {
                    insideIri = false;
                }

                continue;
            }

            if (character === '"' || character === "'") {
                const tripleQuote = character.repeat(3);

                quote = decoded.slice(index, index + 3) === tripleQuote
                    ? tripleQuote
                    : character;

                buffer += quote;
                index += quote.length - 1;
                continue;
            }

            if (character === '<') {
                insideIri = true;
                buffer += character;
                continue;
            }

            if (character === '|' && separators.has(index)) {
                if (buffer.trim() !== '') {
                    values.push(buffer.trim());
                }

                buffer = '';
                continue;
            }

            buffer += character;
        }

        // Preserve incomplete entries so users can correct them in the grid.
        // Server-side validation will report their RDF syntax errors.
        if (buffer.trim() !== '') {
            values.push(buffer.trim());
        }

        return values;
    }

    window.VocLabOtherProperties = Object.freeze({
        split: split
    });
})();
