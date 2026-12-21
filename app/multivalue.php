<?php

/**
 * Utilities for pipe-separated multivalue fields.
 *
 * Supported escapes:
 * - \| represents a literal pipe.
 * - \\ represents a literal backslash.
 *
 * Other backslash sequences are preserved unchanged.
 */


/**
 * Splits a stored field into decoded, trimmed, non-empty values.
 */
function voclab_multivalue_split(string $text): array
{
    $values = [];
    $buffer = '';
    $length = strlen($text);

    for ($index = 0; $index < $length; $index++) {
        $character = $text[$index];

        if ($character === '\\' && $index + 1 < $length) {
            $next = $text[$index + 1];

            if ($next === '|' || $next === '\\') {
                $buffer .= $next;
                $index++;
                continue;
            }
        }

        if ($character === '|') {
            $value = trim($buffer);

            if ($value !== '') {
                $values[] = $value;
            }

            $buffer = '';
            continue;
        }

        $buffer .= $character;
    }

    $value = trim($buffer);

    if ($value !== '') {
        $values[] = $value;
    }

    return $values;
}


/**
 * Encodes one value for storage in a pipe-separated field.
 */
function voclab_multivalue_escape(string $value): string
{
    return strtr($value, [
        '\\' => '\\\\',
        '|' => '\\|',
    ]);
}


/**
 * Joins decoded values into a stored pipe-separated field.
 *
 * Values must be plain text, without previously applied storage escapes.
 */
function voclab_multivalue_join(array $values): string
{
    $encoded = [];

    foreach ($values as $value) {
        $value = trim((string) $value);

        if ($value === '') {
            continue;
        }

        $encoded[] = voclab_multivalue_escape($value);
    }

    return implode('|', $encoded);
}