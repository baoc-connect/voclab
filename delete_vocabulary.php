<?php

/**
 * Vocabulary deletion endpoint.
 *
 * This script handles POST requests to delete an existing vocabulary. It
 * requires an authenticated user, validates the CSRF token, checks that the
 * vocabulary exists and verifies that the current user has permission to
 * manage it before deleting the record.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/i18n.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	redirect('index.php');
}

verify_csrf_token();

$vocabulary_id = (int) ($_POST['id'] ?? 0);

if ($vocabulary_id <= 0) {
	die(t('vocabulary_invalid_id'));
}

$vocabulary = get_vocabulary_basic_by_id($vocabulary_id);

if ($vocabulary === null) {
	die(t('vocabulary_not_found'));
}

if (!user_can_manage_vocabulary($user, $vocabulary_id)) {
	die(t('vocabulary_delete_no_permission'));
}

delete_vocabulary($vocabulary_id);

redirect('index.php');