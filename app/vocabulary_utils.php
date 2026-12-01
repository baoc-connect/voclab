<?php

/**
 * Vocabulary metadata normalization utilities.
 *
 * This file provides small helper functions for validating vocabulary
 * prefixes and normalizing base URIs before they are stored, parsed or used
 * to build resource identifiers.
 */


/**
 * Checks whether a vocabulary prefix follows the allowed syntax.
 *
 * Empty prefixes are accepted because the prefix is optional.
 */
function is_valid_vocabulary_prefix(string $prefix): bool
{
	$prefix = trim($prefix);

	if ($prefix === '') {
		return true;
	}

	return preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $prefix) === 1;
}


/**
 * Normalizes an optional vocabulary prefix.
 *
 * Empty values are converted to null so they can be stored consistently.
 */
function normalize_vocabulary_prefix(?string $prefix): ?string
{
	$prefix = trim((string) $prefix);

	if ($prefix === '') {
		return null;
	}

	return $prefix;
}


/**
 * Normalizes the vocabulary base URI.
 *
 * Non-empty base URIs are guaranteed to end with either "/" or "#" so local
 * resource codes can be appended safely.
 */
function normalize_vocabulary_base_uri(string $base_uri): string
{
	$base_uri = trim($base_uri);

	if ($base_uri === '') {
		return '';
	}

	if (substr($base_uri, -1) !== '/' && substr($base_uri, -1) !== '#') {
		$base_uri .= '/';
	}

	return $base_uri;
}