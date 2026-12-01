<?php

/**
 * Interface language change endpoint.
 *
 * This script handles POST requests from the language selector, validates the
 * CSRF token, stores the selected interface language in the current session
 * and redirects the user back to the originating page. External return URLs
 * are rejected to avoid open redirects.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/i18n.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	redirect('index.php');
}

verify_csrf_token();

$language = $_POST['interface_language'] ?? '';
$return_to = $_POST['return_to'] ?? 'index.php';

set_interface_language($language);

if ($return_to === '' || str_starts_with($return_to, 'http://') || str_starts_with($return_to, 'https://')) {
	$return_to = 'index.php';
}

redirect($return_to);