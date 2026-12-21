<?php

/**
 * Application routing utilities.
 *
 * Resolves clean URL paths and extracts vocabulary aliases,
 * resource codes, user identifiers and export formats.
 */

require_once __DIR__ . '/urls.php';
require_once __DIR__ . '/vocabularies.php';


/**
 * Returns the requested path relative to the application root.
 */
function request_route_path(): string
{
	$request_uri = $_SERVER['REQUEST_URI'] ?? '/';

	$path = explode('?', $request_uri, 2)[0];

	$base_path = app_base_path();

	if (!str_starts_with($path, $base_path)) {

		return '';
	}

	return trim(
		substr($path, strlen($base_path)),
		'/'
	);
}


/**
 * Decodes a resource code from a URL path segment.
 */
function decode_resource_code(string $segment): ?string
{
	if ($segment === '') {

		return null;
	}

	if (!str_starts_with($segment, '~')) {

		return preg_match(
			'/\A[A-Za-z0-9._-]+\z/',
			$segment
		) === 1
			&& $segment !== '.'
			&& $segment !== '..'
			? $segment
			: null;
	}

	$encoded = substr($segment, 1);

	if (
		$encoded === ''
		|| preg_match('/\A[A-Za-z0-9_-]+\z/', $encoded) !== 1
	) {

		return null;
	}

	$decoded = base64_decode(
		strtr($encoded, '-_', '+/'),
		true
	);

	if ($decoded === false || $decoded === '') {

		return null;
	}

	// Reject non-canonical or malformed encoded segments.
	if (encode_resource_code($decoded) !== $segment) {

		return null;
	}

	return $decoded;
}


/**
 * Extracts the vocabulary alias from the current route.
 */
function route_vocabulary_alias(): ?string
{
	$path = request_route_path();

	$patterns = [

		'#\Avoc/([A-Za-z0-9_-]{1,64})(?:/[A-Za-z0-9._~-]+)?\z#',

		'#\Aadmin/voc/([A-Za-z0-9_-]{1,64})/(?:edit|delete|permissions)\z#',

		'#\Aexport/([A-Za-z0-9_-]{1,64})/(?:csv|tbl|turtle|rdfxml)\z#'
	];

	foreach ($patterns as $pattern) {

		if (preg_match($pattern, $path, $matches) === 1) {

			return strtolower($matches[1]);
		}
	}

	return null;
}


/**
 * Resolves a vocabulary ID from a clean URL.
 *
 * Legacy URLs may still provide the vocabulary ID through
 * GET or POST parameters.
 */
function resolve_vocabulary_id(
	mixed $legacy_id = null
): int
{
	$alias = route_vocabulary_alias();

	if ($alias !== null) {

		return get_vocabulary_id_by_alias($alias) ?? 0;
	}

	if (
		!is_string($legacy_id)
		&& !is_int($legacy_id)
	) {

		return 0;
	}

	if (
		preg_match(
			'/\A[0-9]+\z/',
			(string) $legacy_id
		) !== 1
	) {

		return 0;
	}

	return (int) $legacy_id;
}


/**
 * Extracts the selected resource code from a browsing URL.
 */
function route_resource_code(): ?string
{
	$path = request_route_path();

	if (
		preg_match(
			'#\Avoc/[A-Za-z0-9_-]{1,64}/([A-Za-z0-9._~-]+)\z#',
			$path,
			$matches
		) !== 1
	) {

		return null;
	}

	$code = decode_resource_code($matches[1]);

	if ($code === null) {

		http_response_code(404);
		exit;
	}

	return $code;
}


/**
 * Resolves the user ID from a clean administration URL.
 *
 * Legacy URLs may still provide the user ID through
 * GET or POST parameters.
 */
function resolve_user_id(mixed $legacy_id = null): int
{
	$path = request_route_path();

	if (
		preg_match(
			'#\Aadmin/users/([0-9]+)/(?:edit|delete)\z#',
			$path,
			$matches
		) === 1
	) {

		return (int) $matches[1];
	}

	if (
		!is_string($legacy_id)
		&& !is_int($legacy_id)
	) {

		return 0;
	}

	if (
		preg_match(
			'/\A[0-9]+\z/',
			(string) $legacy_id
		) !== 1
	) {

		return 0;
	}

	return (int) $legacy_id;
}


/**
 * Returns the export format specified in the current route.
 */
function route_export_format(): ?string
{
	$path = request_route_path();

	if (
		preg_match(
			'#\Aexport/[A-Za-z0-9_-]{1,64}/(csv|tbl|turtle|rdfxml)\z#',
			$path,
			$matches
		) === 1
	) {

		return $matches[1];
	}

	return null;
}