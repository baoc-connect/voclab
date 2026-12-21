<?php

/**
 * Vocabulary deletion endpoint.
 *
 * This script handles POST requests to delete an existing vocabulary.
 * It requires authentication, validates the CSRF token, resolves the
 * vocabulary from the clean or legacy URL and checks management
 * permissions before deleting the record.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/vocabularies.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/routing.php';


if (admin_password_is_pending()) {
    redirect('setup_admin.php');
}

require_login();

$user = current_user();


// Only POST requests can delete vocabularies.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(vocabulary_management_url('dashboard'));
}

verify_csrf_token();


// Resolve the vocabulary ID from the clean or legacy URL.
$requested_alias = route_vocabulary_alias();

$vocabulary_id = resolve_vocabulary_id($_POST['id'] ?? null);

if ($vocabulary_id <= 0) {

    if ($requested_alias !== null) {

        http_response_code(404);
        die(t('vocabulary_not_found'));
    }

    http_response_code(400);
    die(t('vocabulary_invalid_id'));
}


// Check that the submitted ID matches the resolved alias.
if (
    $requested_alias !== null
    && ($_POST['id'] ?? null) !== (string) $vocabulary_id
) {
    http_response_code(409);
    die(t('vocabulary_invalid_id'));
}


// Check that the vocabulary exists.
$vocabulary = get_vocabulary_basic_by_id($vocabulary_id);

if ($vocabulary === null) {

    http_response_code(404);
    die(t('vocabulary_not_found'));
}


// Only administrators and owners can delete vocabularies.
if (!user_can_manage_vocabulary($user, $vocabulary_id)) {

    http_response_code(403);
    die(t('vocabulary_delete_no_permission'));
}


// Delete the vocabulary and return to the management dashboard.
delete_vocabulary($vocabulary_id);

redirect(vocabulary_management_url('dashboard'));