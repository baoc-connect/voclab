<?php

/**
 * Interface language change endpoint.
 *
 * Validates the CSRF token, stores the selected interface
 * language in the session and redirects the user back
 * to a validated local navigation URL.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/urls.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {

	redirect(app_url());
}

verify_csrf_token();

$language = $_POST['interface_language'] ?? '';

if (!is_string($language)) {

	$language = '';
}

$return_to = safe_return_url(
	$_POST['return_to'] ?? ''
);

set_interface_language($language);

redirect($return_to);