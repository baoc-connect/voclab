<?php

/**
 * JSON endpoint for loading and saving vocabulary resources.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/i18n.php';
require_once __DIR__ . '/app/vocabulary_resource_editor.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');


/**
 * Sends a JSON response and stops execution.
 */
function voclab_resource_editor_json(
    array $payload,
    int $status = 200
): void
{
    http_response_code($status);

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
        | JSON_HEX_TAG
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_HEX_AMP
        | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}


$method = $_SERVER['REQUEST_METHOD'] ?? '';

try {
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');

        voclab_resource_editor_json([
            'success' => false,
            'errors' => [t('resource_editor_request_error')]
        ], 405);
    }

    $user = current_user();

    if ($user === null || admin_password_is_pending()) {
        voclab_resource_editor_json([
            'success' => false,
            'errors' => [t('resource_editor_access_error')]
        ], 403);
    }

    if ($method === 'POST') {
        start_session_if_needed();

        $posted_token = $_POST['csrf_token'] ?? null;
        $session_token = $_SESSION['csrf_token'] ?? null;

        // Validate explicitly to keep rejection responses in JSON.
        if (
            !is_string($posted_token)
            || !is_string($session_token)
            || $posted_token === ''
            || $session_token === ''
            || !hash_equals($session_token, $posted_token)
        ) {
            voclab_resource_editor_json([
                'success' => false,
                'errors' => [t('resource_editor_request_error')]
            ], 403);
        }
    }

    $request = $method === 'POST' ? $_POST : $_GET;

    $raw_id = $request['id'] ?? null;
    $code = $request['code'] ?? null;

    $vocabulary_id = is_string($raw_id)
        ? filter_var(
            $raw_id,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        )
        : false;

    if (
        $vocabulary_id === false
        || !is_string($code)
        || trim($code) === ''
    ) {
        voclab_resource_editor_json([
            'success' => false,
            'errors' => [t('resource_editor_request_error')]
        ], 400);
    }

    if ($method === 'GET') {
        $context = voclab_resource_editor_load(
            $user,
            $vocabulary_id,
            $code
        );

        voclab_resource_editor_json([
            'success' => true,
            'headers' => $context['headers'],
            'resource' => $context['resource'],
            'narrower' => voclab_multivalue_join(
                voclab_resource_editor_get_narrower(
                    $context['rows'],
                    $code
                )
            ),
            'version' => $context['version']
        ]);
    }

    $fields = $_POST['fields'] ?? null;
    $version = $_POST['version'] ?? null;

    if (
        !is_array($fields)
        || !is_string($version)
        || $version === ''
    ) {
        voclab_resource_editor_json([
            'success' => false,
            'errors' => [t('resource_editor_request_error')]
        ], 400);
    }

    foreach ($fields as $value) {
        if (!is_string($value)) {
            voclab_resource_editor_json([
                'success' => false,
                'errors' => [t('resource_editor_request_error')]
            ], 400);
        }
    }

    // Prepare the destination before attempting persistence.
    $vocabulary = voclab_resource_editor_load_vocabulary(
        $user,
        $vocabulary_id
    );

    $destination_code = trim(
        (string) ($fields['code'] ?? $code)
    );

    $destination = vocabulary_resource_url(
        (string) $vocabulary['alias'],
        $destination_code
    );

    $result = voclab_resource_editor_save(
        $user,
        $vocabulary_id,
        $code,
        $fields,
        $version
    );

    $status = (int) $result['status'];

    // The browser already retains the form values.
    unset($result['submitted_fields']);

    if ($result['success']) {
        $result['redirect_url'] = $destination;
    } elseif ($status === 409) {
        $result['errors'] = [t('resource_editor_conflict')];
    } elseif (in_array($status, [401, 403], true)) {
        $result['errors'] = [t('resource_editor_access_error')];
    }

    voclab_resource_editor_json($result, $status);
} catch (Throwable $exception) {
    $status = (int) $exception->getCode();

    $expected_error = (
        $exception instanceof InvalidArgumentException
        || $exception instanceof RuntimeException
    ) && in_array(
        $status,
        [400, 401, 403, 404, 409, 422],
        true
    );

    if (!$expected_error) {
        error_log(
            'VocLab resource editor error: '
            . $exception->getMessage()
        );

        $status = 500;
    }

    $message_key = $method === 'POST'
        ? 'resource_editor_save_error'
        : 'resource_editor_load_error';

    if (in_array($status, [401, 403], true)) {
        $message_key = 'resource_editor_access_error';
    }

    voclab_resource_editor_json([
        'success' => false,
        'errors' => [t($message_key)]
    ], $status);
}