<?php

/**
 * User deletion endpoint.
 *
 * This script is restricted to administrators and handles POST requests for
 * deleting user accounts. It validates the CSRF token, checks that the target
 * user exists, prevents deletion of the default administrator account and
 * blocks deletion of users that still have associated vocabularies.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/users.php';
require_once __DIR__ . '/app/i18n.php';

if (admin_password_is_pending()) {
	redirect('setup_admin.php');
}

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	redirect('manage_users.php');
}

verify_csrf_token();

$user_id = (int) ($_POST['id'] ?? 0);

if ($user_id <= 0) {
	die(t('user_invalid_id'));
}

$delete_user = get_user_by_id($user_id);

if ($delete_user === null) {
	die(t('user_not_found'));
}

if ($delete_user['username'] === 'admin') {
	die(t('admin_user_cannot_be_deleted'));
}

$associated_vocabularies = count_user_vocabularies($user_id);

if ($associated_vocabularies > 0) {
	die(t('user_delete_has_vocabularies'));
}

delete_user_by_id($user_id);

redirect('manage_users.php');