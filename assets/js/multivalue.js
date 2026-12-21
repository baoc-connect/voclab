/**
 * Utilities for pipe-separated multivalue fields.
 *
 * Escaped pipes and backslashes are decoded on reading
 * and encoded on writing. Other escape sequences are preserved.
 */
(function () {
    'use strict';

    /**
     * Splits stored text into decoded, trimmed, non-empty values.
     */
    function split(value) {
        const text = String(value ?? '');
        const values = [];
        let buffer = '';

        for (let index = 0; index < text.length; index++) {
            const character = text[index];

            if (character === '\\' && index + 1 < text.length) {
                const next = text[index + 1];

                if (next === '|' || next === '\\') {
                    buffer += next;
                    index++;
                    continue;
                }
            }

            if (character === '|') {
                const item = buffer.trim();

                if (item !== '') {
                    values.push(item);
                }

                buffer = '';
                continue;
            }

            buffer += character;
        }

        const item = buffer.trim();

        if (item !== '') {
            values.push(item);
        }

        return values;
    }

    /**
     * Encodes one plain-text value for storage.
     */
    function escape(value) {
        return String(value ?? '')
            .replace(/\\/g, '\\\\')
            .replace(/\|/g, '\\|');
    }

    /**
     * Joins decoded values into a stored pipe-separated field.
     */
    function join(values) {
        return values
            .map(function (value) {
                return String(value ?? '').trim();
            })
            .filter(function (value) {
                return value !== '';
            })
            .map(escape)
            .join('|');
    }

    window.VocLabMultivalue = Object.freeze({
        split: split,
        escape: escape,
        join: join
    });
})();