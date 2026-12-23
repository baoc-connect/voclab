<?php

/**
 * Shared API parameter validation.
 */

declare(strict_types=1);


/**
 * Reads a non-negative integer query parameter.
 */
function voclab_api_integer_parameter(
    string $name,
    int $default
): int
{
    if (!array_key_exists($name, $_GET)) {
        return $default;
    }

    $value = $_GET[$name];

    if (
        !is_string($value)
        || preg_match('/\A(?:0|[1-9][0-9]*)\z/', $value) !== 1
    ) {
        throw new InvalidArgumentException(
            'The ' . $name . ' parameter must be a non-negative integer.'
        );
    }

    $integer = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0]]
    );

    if ($integer === false) {
        throw new InvalidArgumentException(
            'The ' . $name . ' parameter is outside the supported range.'
        );
    }

    return $integer;
}


/**
 * Reads a pipe-separated list of non-empty strings.
 */
function voclab_api_list_parameter(string $name): array
{
    if (!array_key_exists($name, $_GET)) {
        return [];
    }

    $value = $_GET[$name];

    if (!is_string($value)) {
        throw new InvalidArgumentException(
            'The ' . $name . ' parameter must be a string.'
        );
    }

    $values = array_values(array_unique(array_filter(
        array_map('trim', explode('|', $value)),
        static fn(string $item): bool => $item !== ''
    )));

    if ($values === []) {
        throw new InvalidArgumentException(
            'The ' . $name . ' parameter must not be empty.'
        );
    }

    return $values;
}


/**
 * Reads the optional VocLab vocabulary alias selector.
 */
function voclab_api_alias_parameter(): ?string
{
    if (!array_key_exists('alias', $_GET)) {
        return null;
    }

    $alias = $_GET['alias'];

    if (
        !is_string($alias)
        || preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $alias) !== 1
    ) {
        throw new InvalidArgumentException(
            'The alias parameter must be a valid vocabulary alias.'
        );
    }

    return strtolower($alias);
}


/**
 * Reads a language parameter with an optional default value.
 */
function voclab_api_language_parameter(
    string $name,
    ?string $default = null
): string
{
    $value = $_GET[$name] ?? $default;

    if (
        !is_string($value)
        || strlen($value) > 63
        || preg_match(
            '/\A[A-Za-z]{2,8}(?:-[A-Za-z0-9]{1,8})*\z/',
            $value
        ) !== 1
    ) {
        throw new InvalidArgumentException(
            'The ' . $name . ' parameter must contain a language tag.'
        );
    }

    return strtolower($value);
}