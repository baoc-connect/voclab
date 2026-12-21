<?php

/**
 * User deletion endpoint.
 *
 * This script is restricted to administrators and handles POST requests
 * for deleting user accounts. It validates the CSRF token, resolves the
 * user ID from the clean or legacy URL, prevents deletion of the default
 * administrator account and blocks deletion of users that still have
 * associated vocabularies.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/users.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/routing.php';


if (admin_password_is_pending()) {
    redirect('setup_admin.php');
}

require_admin();


// Only POST requests can delete users.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    redirect(user_management_url('dashboard'));
}

verify_csrf_token();


// Resolve the user ID from the clean or legacy URL.
$user_id = resolve_user_id($_POST['id'] ?? null);

if ($user_id <= 0) {

    http_response_code(400);
    die(t('user_invalid_id'));
}


// Check that the submitted ID matches the resolved user ID.
if (($_POST['id'] ?? null) !== (string) $user_id) {

    http_response_code(409);
    die(t('user_invalid_id'));
}


// Check that the user exists.
$delete_user = get_user_by_id($user_id);

if ($delete_user === null) {

    http_response_code(404);
    die(t('user_not_found'));
}


// Prevent deletion of the default administrator account.
if ($delete_user['username'] === 'admin') {

    http_response_code(403);
    die(t('admin_user_cannot_be_deleted'));
}


// Prevent deletion of users with associated vocabularies.
$associated_vocabularies = count_user_vocabularies($user_id);

if ($associated_vocabularies > 0) {

    http_response_code(409);
    die(t('user_delete_has_vocabularies'));
}


// Delete the user and return to the user management dashboard.
delete_user_by_id($user_id);

redirect(user_management_url('dashboard'));