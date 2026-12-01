<?php

/**
 * Interface internationalization utilities.
 *
 * This file manages the current interface language, loads translation files,
 * provides helper functions for translated strings, and stores the selected
 * language in the user session when changed from the interface.
 */

require_once __DIR__ . '/auth.php';


/**
 * Returns the active interface language.
 *
 * The language is resolved in this order:
 * 1. Language explicitly selected in the current session.
 * 2. Preferred language stored in the authenticated user profile.
 * 3. English as the default fallback language.
 */
function get_current_language(): string
{
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}

	if (!empty($_SESSION['interface_language'])) {
		return normalize_interface_language($_SESSION['interface_language']);
	}

	$user = current_user();

	if ($user !== null && !empty($user['preferred_language'])) {
		return normalize_interface_language($user['preferred_language']);
	}

	return 'en';
}


/**
 * Normalizes a language code to the base language used by VocLab.
 *
 * For example, "es-ES" is normalized to "es".
 */
function normalize_interface_language(string $language): string
{
	$language = strtolower(trim($language));

	if ($language === '') {
		return 'en';
	}

	$parts = explode('-', $language);

	return $parts[0];
}


/**
 * Returns the available interface languages by scanning
 * the translation files in the lang directory.
 *
 * Each language is identified by its ISO 639-1 code,
 * corresponding to the translation file name.
 */
function get_available_interface_languages(): array
{
	$language_dir = __DIR__ . '/../lang';
	$languages = [];

	foreach (glob($language_dir . '/*.php') ?: [] as $file) {
		$language = basename($file, '.php');

		if (preg_match('/^[a-z]{2}$/', $language)) {
			$languages[] = $language;
		}
	}

	sort($languages);

	return $languages;
}

/**
 * Loads the translation array for the current interface language.
 *
 * If the selected language is not supported or its translation file does not
 * exist, the function falls back to English.
 */
function load_translations(): array
{
	$language = get_current_language();

	if (!in_array($language, get_available_interface_languages(), true)) {
		$language = 'en';
	}

	$file = __DIR__ . '/../lang/' . $language . '.php';

	if (!file_exists($file)) {
		$file = __DIR__ . '/../lang/en.php';
	}

	return require $file;
}


/**
 * Returns the translated string for a given translation key.
 *
 * If the key is not found, the key itself is returned to make missing
 * translations visible during development.
 */
function t(string $key): string
{
	static $translations = null;

	if ($translations === null) {
		$translations = load_translations();
	}

	return $translations[$key] ?? $key;
}


/**
 * Returns an HTML-escaped translated string for safe output in templates.
 */
function e(string $key): string
{
	return htmlspecialchars(t($key), ENT_QUOTES, 'UTF-8');
}


/**
 * Returns the current interface language after validating it against the
 * list of supported languages.
 */
function current_interface_language(): string
{
	$language = get_current_language();

	if (!in_array($language, get_available_interface_languages(), true)) {
		return 'en';
	}

	return $language;
}


/**
 * Stores the selected interface language in the current session.
 *
 * Unsupported language codes are replaced with English.
 */
function set_interface_language(string $language): void
{
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}

	$language = normalize_interface_language($language);

	if (!in_array($language, get_available_interface_languages(), true)) {
		$language = 'en';
	}

	$_SESSION['interface_language'] = $language;
}


/**
 * Returns the native language name from its translation file.
 */
function get_interface_language_label(string $language): string
{
	$translations = require __DIR__ . '/../lang/' . $language . '.php';
	return $translations['language_name'] ?? $language;
}


/**
 * Returns a translated string with named parameter substitution.
 */
function t_params(string $key, array $params = []): string
{
	$message = t($key);

	$replacements = [];

	foreach ($params as $name => $value) {
		$replacements['{' . $name . '}'] = (string) $value;
	}

	return strtr($message, $replacements);
}