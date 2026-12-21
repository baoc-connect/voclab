<?php

/**
 * Resource editing utilities for the vocabulary viewer.
 *
 * Resources are edited using their original CSV or TSV values.
 * Changes are prepared in memory before validation and persistence.
 */

require_once __DIR__ . '/vocabularies.php';
require_once __DIR__ . '/vocabulary_table_editor.php';
require_once __DIR__ . '/multivalue.php';
require_once __DIR__ . '/validator.php';


/**
 * Associates a preparation error with an editable field.
 */
class VoclabResourceEditorFieldException extends InvalidArgumentException
{
    public string $field;

    public function __construct(
        string $field,
        string $message,
        int $status = 422
    ) {
        parent::__construct($message, $status);
        $this->field = $field;
    }
}


/**
 * Loads a vocabulary after checking content editing permissions.
 *
 * The user must come from the authenticated server-side session.
 */
function voclab_resource_editor_load_vocabulary(
    ?array $user,
    int $vocabulary_id
): array
{
    if ($user === null) {
        throw new RuntimeException(
            'Authentication is required.',
            401
        );
    }

    if ($vocabulary_id <= 0) {
        throw new InvalidArgumentException(
            'Invalid vocabulary ID.',
            400
        );
    }

    $vocabulary = get_vocabulary_basic_by_id($vocabulary_id);

    if ($vocabulary === null) {
        throw new RuntimeException(
            'Vocabulary not found.',
            404
        );
    }

    if (!user_can_edit_vocabulary($user, $vocabulary_id)) {
        throw new RuntimeException(
            'You do not have permission to edit this vocabulary.',
            403
        );
    }

    return $vocabulary;
}


/**
 * Finds a resource row by its original code.
 *
 * Rejects ambiguous identifiers instead of editing an arbitrary row.
 */
function voclab_resource_editor_find_row_index(
    array $rows,
    string $resource_code
): int
{
    if (trim($resource_code) === '') {
        throw new InvalidArgumentException(
            t('resource_editor_code_required'),
            400
        );
    }

    $matching_index = null;

    foreach ($rows as $index => $row) {
        $row_code = trim((string) ($row['code'] ?? ''));

        if ($row_code !== $resource_code) {
            continue;
        }

        if ($matching_index !== null) {
            throw new RuntimeException(
                'The resource code is duplicated in the vocabulary.',
                409
            );
        }

        $matching_index = $index;
    }

    if ($matching_index === null) {
        throw new RuntimeException(
            'Resource not found.',
            404
        );
    }

    return $matching_index;
}


/**
 * Loads the original table and resource values for editing.
 *
 * This function does not modify or persist vocabulary content.
 */
function voclab_resource_editor_load(
    ?array $user,
    int $vocabulary_id,
    string $resource_code
): array
{
    $vocabulary = voclab_resource_editor_load_vocabulary(
        $user,
        $vocabulary_id
    );

    $table = parse_source_content_to_table(
        (string) $vocabulary['source_content'],
        (string) $vocabulary['source_format']
    );

    if (
        empty($table['headers'])
        || !in_array('code', $table['headers'], true)
        || !in_array('resource_type', $table['headers'], true)
    ) {
        throw new RuntimeException(
            'The vocabulary table cannot be edited.',
            422
        );
    }

    $row_index = voclab_resource_editor_find_row_index(
        $table['rows'],
        $resource_code
    );

    return [
        'vocabulary' => $vocabulary,
        'headers' => $table['headers'],
        'rows' => $table['rows'],
        'row_index' => $row_index,
        'resource' => $table['rows'][$row_index],
        'version' => voclab_resource_editor_version($vocabulary)
    ];
}



/**
 * Calculates narrower concepts from stored broader relationships.
 */
function voclab_resource_editor_get_narrower(
    array $rows,
    string $resource_code
): array
{
    $codes = [];

    foreach ($rows as $row) {
        $resource_type = strtolower(
            trim((string) ($row['resource_type'] ?? ''))
        );

        if ($resource_type !== 'concept') {
            continue;
        }

        $broader = voclab_multivalue_split(
            (string) ($row['broader'] ?? '')
        );

        if (!in_array($resource_code, $broader, true)) {
            continue;
        }

        $code = trim((string) ($row['code'] ?? ''));

        if ($code !== '' && !in_array($code, $codes, true)) {
            $codes[] = $code;
        }
    }

    return $codes;
}


/**
 * Replaces references to a renamed resource in internal relation fields.
 *
 * External mappings and otherProperties are not rewritten.
 */
function voclab_resource_editor_replace_code_references(
    array $rows,
    string $original_code,
    string $new_code
): array
{
    if ($original_code === $new_code) {
        return $rows;
    }

    $reference_fields = [
        'broader',
        'related',
        'memberOf'
    ];

    foreach ($rows as &$row) {
        foreach ($reference_fields as $field) {
            $values = voclab_multivalue_split(
                (string) ($row[$field] ?? '')
            );

            if (!in_array($original_code, $values, true)) {
                continue;
            }

            foreach ($values as &$value) {
                if ($value === $original_code) {
                    $value = $new_code;
                }
            }

            unset($value);

            $row[$field] = voclab_multivalue_join(
                array_values(array_unique($values))
            );
        }
    }

    unset($row);

    return $rows;
}


/**
 * Prepares resource changes without persisting any content.
 *
 * Submitted CSV fields contain their original storage syntax.
 * The optional narrower field uses the same multivalue syntax.
 * Missing fields retain their current values.
 */
function voclab_resource_editor_prepare(
    ?array $user,
    int $vocabulary_id,
    string $original_code,
    array $submitted_fields
): array
{
    $context = voclab_resource_editor_load(
        $user,
        $vocabulary_id,
        $original_code
    );

    $headers = $context['headers'];
    $rows = $context['rows'];
    $row_index = $context['row_index'];
    $resource = $context['resource'];

    // Reject unexpected fields and non-string values.
    foreach ($submitted_fields as $field => $value) {
        if (
            !in_array($field, $headers, true)
            && $field !== 'narrower'
        ) {
            throw new InvalidArgumentException(
                'Unknown resource field.',
                400
            );
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException(
                'Resource field values must be strings.',
                400
            );
        }
    }

    $original_type = strtolower(
        trim((string) ($resource['resource_type'] ?? ''))
    );

    $original_narrower = voclab_resource_editor_get_narrower(
        $rows,
        $original_code
    );

    // Update only submitted CSV columns.
    foreach ($headers as $header) {
        if (array_key_exists($header, $submitted_fields)) {
            $resource[$header] = $submitted_fields[$header];
        }
    }

    $new_code = trim((string) ($resource['code'] ?? ''));

    if ($new_code === '') {
        throw new VoclabResourceEditorFieldException(
            'code',
            t('resource_editor_code_required'),
            422
        );
    }

    // Reject renaming to an identifier already used by another row.
    foreach ($rows as $index => $row) {
        if ($index === $row_index) {
            continue;
        }

        if (trim((string) ($row['code'] ?? '')) === $new_code) {
            throw new VoclabResourceEditorFieldException(
                'code',
                t('resource_editor_code_used'),
                422
            );
        }
    }

    $resource['code'] = $new_code;
    $rows[$row_index] = $resource;

    // Keep internal references consistent when the identifier changes.
    $rows = voclab_resource_editor_replace_code_references(
        $rows,
        $original_code,
        $new_code
    );

    $new_type = strtolower(
        trim((string) ($resource['resource_type'] ?? ''))
    );

    if (array_key_exists('narrower', $submitted_fields)) {
        $requested_narrower = array_values(array_unique(
            voclab_multivalue_split($submitted_fields['narrower'])
        ));

        if ($new_type !== 'concept' && $requested_narrower !== []) {
            throw new VoclabResourceEditorFieldException(
                'narrower',
                t('resource_editor_narrower_concepts_only'),
                422
            );
        }

        // Resolve every requested child before changing relationships.
        $child_indexes = [];

        foreach ($requested_narrower as $child_code) {
            if (
                $child_code === $original_code
                || $child_code === $new_code
            ) {
                throw new VoclabResourceEditorFieldException(
                    'narrower',
                    t('resource_editor_narrower_self'),
                    422
                );
            }

            try {
                $child_index = voclab_resource_editor_find_row_index(
                    $rows,
                    $child_code
                );
            } catch (RuntimeException $exception) {
                if (!in_array($exception->getCode(), [404, 409], true)) {
                    throw $exception;
                }

                throw new VoclabResourceEditorFieldException(
                    'narrower',
                    sprintf(
                        t('resource_editor_narrower_target_error'),
                        $child_code
                    ),
                    422
                );
            }

            $child_type = strtolower(
                trim((string) (
                    $rows[$child_index]['resource_type'] ?? ''
                ))
            );

            if ($child_type !== 'concept') {
                throw new VoclabResourceEditorFieldException(
                    'narrower',
                    t('resource_editor_narrower_target_type'),
                    422
                );
            }

            $child_indexes[] = $child_index;
        }

        // Reconcile broader relationships with the requested children.
        foreach ($rows as $index => &$row) {
            // Preserve the edited row so validation can reject self-links.
            if ($index === $row_index) {
                continue;
            }

            $broader = voclab_multivalue_split(
                (string) ($row['broader'] ?? '')
            );

            $has_parent = in_array($new_code, $broader, true);

            $must_have_parent = in_array(
                $index,
                $child_indexes,
                true
            );

            if ($has_parent === $must_have_parent) {
                continue;
            }

            if ($must_have_parent) {
                $broader[] = $new_code;
            } else {
                $broader = array_values(array_filter(
                    $broader,
                    static function (string $code) use ($new_code): bool {
                        return $code !== $new_code;
                    }
                ));
            }

            $row['broader'] = voclab_multivalue_join($broader);
        }

        unset($row);
    } elseif (
        $original_type === 'concept'
        && $new_type !== 'concept'
        && $original_narrower !== []
    ) {
        // Require an explicit decision about existing children.
        throw new VoclabResourceEditorFieldException(
            'resource_type',
            'Remove narrower relationships before changing the resource type.',
            422
        );
    }

    $source_content = build_source_content_from_table(
        $headers,
        $rows,
        (string) $context['vocabulary']['source_format']
    );

    if ($source_content === '') {
        throw new RuntimeException(
            'The modified vocabulary could not be generated.',
            500
        );
    }

    return [
        'vocabulary' => $context['vocabulary'],
        'headers' => $headers,
        'rows' => $rows,
        'row_index' => $row_index,
        'resource' => $rows[$row_index],
        'original_code' => $original_code,
        'resource_code' => $new_code,
        'narrower' => voclab_resource_editor_get_narrower(
            $rows,
            $new_code
        ),
        'source_content' => $source_content
    ];
}


/**
 * Identifies the vocabulary state used by an editing form.
 *
 * Includes content and metadata relevant to validation and rendering.
 */
function voclab_resource_editor_version(array $vocabulary): string
{
    $fields = [
        'source_content',
        'source_format',
        'title',
        'description',
        'alias',
        'base_uri',
        'prefix',
        'available_languages',
        'settings',
        'validation_status',
        'updated_at'
    ];

    $state = [];

    foreach ($fields as $field) {
        $state[$field] = $vocabulary[$field] ?? null;
    }

    return hash('sha256', serialize($state));
}


/**
 * Validates and saves a resource together with all affected rows.
 *
 * Must be called after authentication and CSRF verification.
 * Expected editing errors retain submitted values and field information.
 * Unexpected infrastructure errors are rethrown after rollback.
 */
function voclab_resource_editor_save(
    ?array $user,
    int $vocabulary_id,
    string $original_code,
    array $submitted_fields,
    string $expected_version
): array
{
    $pdo = get_pdo();

    if ($pdo->inTransaction()) {
        throw new LogicException(
            'Resource editing requires its own transaction.'
        );
    }

    $warnings = [];

    $pdo->beginTransaction();

    try {
        // Lock the vocabulary before loading and preparing its content.
        $statement = $pdo->prepare(
            'SELECT id
             FROM voclab_vocabularies
             WHERE id = ?
             FOR UPDATE'
        );

        $statement->execute([$vocabulary_id]);

        // Recheck existence and editing permissions on every save.
        $vocabulary = voclab_resource_editor_load_vocabulary(
            $user,
            $vocabulary_id
        );

        if (
            $expected_version === ''
            || !hash_equals(
                voclab_resource_editor_version($vocabulary),
                $expected_version
            )
        ) {
            throw new RuntimeException(
                'The vocabulary has changed since the form was opened. '
                . 'Reload the resource before saving.',
                409
            );
        }

        $prepared = voclab_resource_editor_prepare(
            $user,
            $vocabulary_id,
            $original_code,
            $submitted_fields
        );

        $available_languages = normalize_languages_array(
            explode(
                ',',
                (string) $vocabulary['available_languages']
            )
        );

        $validation = validate_vocabulary_content(
            $prepared['source_content'],
            (string) $vocabulary['source_format'],
            $available_languages,
            [
                'settings' => voclab_decode_settings(
                    $vocabulary['settings'] ?? null
                ),
                'prefix' => (string) $vocabulary['prefix'],
                'base_uri' => (string) $vocabulary['base_uri']
            ]
        );

        $warnings = $validation['warnings'] ?? [];

        if (!$validation['is_valid']) {
            $feedback = voclab_resource_editor_validation_feedback(
                $validation,
                $prepared
            );

            $pdo->rollBack();

            return [
                'success' => false,
                'status' => 422,
                'errors' => $validation['errors'],
                'field_errors' => $feedback['field_errors'],
                'general_errors' => $feedback['general_errors'],
                'warnings' => $warnings,
                'submitted_fields' => $submitted_fields
            ];
        }

        // Persist all modified rows in a single content update.
        update_vocabulary_content(
            $vocabulary_id,
            $prepared['source_content'],
            'valid'
        );

        $saved_vocabulary = get_vocabulary_basic_by_id(
            $vocabulary_id
        );

        if ($saved_vocabulary === null) {
            throw new RuntimeException(
                'The saved vocabulary could not be retrieved.'
            );
        }

        $version = voclab_resource_editor_version(
            $saved_vocabulary
        );

        // Build the response model before committing the transaction.
        $namespaces = voclab_other_properties_namespaces(
            voclab_decode_settings(
                $saved_vocabulary['settings'] ?? null
            ),
            (string) $saved_vocabulary['prefix'],
            (string) $saved_vocabulary['base_uri']
        );

        $model = parse_vocabulary_content(
            (string) $saved_vocabulary['source_content'],
            (string) $saved_vocabulary['source_format'],
            (string) $saved_vocabulary['base_uri'],
            $namespaces
        );

        $model['namespaces'] = $namespaces;

        $pdo->commit();

        return [
            'success' => true,
            'status' => 200,
            'errors' => [],
            'field_errors' => [],
            'general_errors' => [],
            'warnings' => $warnings,
            'resource_code' => $prepared['resource_code'],
            'version' => $version,
            'model' => $model
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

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
            throw $exception;
        }

        $field_errors = [];
        $general_errors = [$exception->getMessage()];

        if ($exception instanceof VoclabResourceEditorFieldException) {
            $field_errors[$exception->field] = [
                $exception->getMessage()
            ];

            $general_errors = [];
        }

        return [
            'success' => false,
            'status' => $status,
            'errors' => [$exception->getMessage()],
            'field_errors' => $field_errors,
            'general_errors' => $general_errors,
            'warnings' => $warnings,
            'submitted_fields' => $submitted_fields
        ];
    }
}


/**
 * Maps vocabulary validation errors to the current resource form.
 */
function voclab_resource_editor_validation_feedback(
    array $validation,
    array $prepared
): array
{
    $field_errors = [];
    $general_errors = [];

    $vocabulary = $prepared['vocabulary'];

    $original_table = parse_source_content_to_table(
        (string) $vocabulary['source_content'],
        (string) $vocabulary['source_format']
    );

    $original_index = voclab_resource_editor_find_row_index(
        $original_table['rows'],
        $prepared['original_code']
    );

    $original_resource = $original_table['rows'][$original_index];
    $resource = $prepared['resource'];

    $broader_changed = (
        voclab_multivalue_split(
            (string) ($original_resource['broader'] ?? '')
        )
        !== voclab_multivalue_split(
            (string) ($resource['broader'] ?? '')
        )
    );

    $original_narrower = voclab_resource_editor_get_narrower(
        $original_table['rows'],
        $prepared['original_code']
    );

    $new_narrower = $prepared['narrower'];

    sort($original_narrower, SORT_STRING);
    sort($new_narrower, SORT_STRING);

    $narrower_changed = $original_narrower !== $new_narrower;

    $member_of_changed = (
        voclab_multivalue_split(
            (string) ($original_resource['memberOf'] ?? '')
        )
        !== voclab_multivalue_split(
            (string) ($resource['memberOf'] ?? '')
        )
    );

    $add = static function (
        string $field,
        string $message
    ) use (&$field_errors): void {
        $field_errors[$field] ??= [];

        if (!in_array($message, $field_errors[$field], true)) {
            $field_errors[$field][] = $message;
        }
    };

    // Structural table errors may not have field-level metadata.
    $details = $validation['error_details'] ?? [];

    if ($details === []) {
        return [
            'field_errors' => [],
            'general_errors' => $validation['errors'] ?? []
        ];
    }

    foreach ($details as $detail) {
        $message = (string) $detail['message'];
        $field = $detail['field'] ?? null;
        $code = $detail['resource_code'] ?? null;

        $is_current_resource = $code !== null
            && (string) $code === $prepared['resource_code'];

        if (
            $is_current_resource
            && is_string($field)
            && in_array($field, $prepared['headers'], true)
        ) {
            $add($field, $message);
            continue;
        }

        // Hierarchy edits can invalidate relations in another resource.
        if (in_array($field, ['hierarchy', 'broader', 'related'], true)) {
            $assigned = false;

            if ($broader_changed) {
                $add('broader', $message);
                $assigned = true;
            }

            if ($narrower_changed) {
                $add('narrower', $message);
                $assigned = true;
            }

            if ($assigned) {
                continue;
            }
        }

        if (
            $field === 'memberOf'
            && $code === null
            && $member_of_changed
        ) {
            $add('memberOf', $message);
            continue;
        }

        $general_errors[] = $message;
    }

    return [
        'field_errors' => $field_errors,
        'general_errors' => array_values(array_unique($general_errors))
    ];
}