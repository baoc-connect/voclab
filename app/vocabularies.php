<?php

/**
 * Vocabulary data access and permission helpers.
 *
 * This file provides reusable functions for listing, retrieving, creating,
 * updating and deleting vocabularies, as well as checking whether a user can
 * view or manage a given vocabulary.
 */

require_once __DIR__ . '/db.php';


/**
 * Retrieves the vocabularies available to a user.
 *
 * Administrators receive all vocabularies.
 * Regular users receive vocabularies they own or
 * vocabularies assigned to them as collaborators.
 *
 * Each vocabulary is returned only once.
 */
function get_user_vocabularies(array $user): array
{
	$pdo = get_pdo();

	$sql = "
		SELECT
			v.id,
			v.created_by,
			v.title,
			v.description,
			v.base_uri,
			v.prefix,
			v.available_languages,
			v.original_filename,
			v.source_format,
			v.validation_status,
			v.is_public,
			v.created_at,
			v.updated_at,
			u.id AS owner_id,
			u.username AS owner_username,
			u.full_name AS owner_full_name,
			u.email AS owner_email
		FROM voclab_vocabularies v
		LEFT JOIN voclab_users u
			ON v.created_by = u.id
	";

	$params = [];

	// Regular users only receive owned or assigned vocabularies.
	if ($user['role'] !== 'admin') {

		$sql .= "
			WHERE (
				v.created_by = ?
				OR EXISTS (
					SELECT 1
					FROM voclab_vocabulary_users vu
					WHERE vu.vocabulary_id = v.id
					AND vu.user_id = ?
				)
			)
		";

		$params[] = $user['id'];
		$params[] = $user['id'];
	}

	$sql .= "
		ORDER BY v.created_at DESC
	";

	$stmt = $pdo->prepare($sql);

	$stmt->execute($params);

	return $stmt->fetchAll();
}


/**
 * Retrieves valid public vocabularies visible to the current user.
 *
 * Administrators already receive all vocabularies through
 * their main listing.
 *
 * For authenticated regular users, owned and assigned
 * vocabularies are excluded from the public catalogue.
 *
 * Each vocabulary is returned only once.
 */
function get_public_vocabularies_for_user(
	?array $user = null
): array
{
	if ($user !== null && $user['role'] === 'admin') {
		return [];
	}

	$pdo = get_pdo();

	$sql = "
		SELECT
			v.id,
			v.created_by,
			v.title,
			v.description,
			v.base_uri,
			v.prefix,
			v.available_languages,
			v.original_filename,
			v.source_format,
			v.validation_status,
			v.is_public,
			v.created_at,
			v.updated_at,
			u.id AS owner_id,
			u.username AS owner_username,
			u.full_name AS owner_full_name,
			u.email AS owner_email
		FROM voclab_vocabularies v
		LEFT JOIN voclab_users u
			ON v.created_by = u.id
		WHERE v.is_public = 1
		AND v.validation_status = 'valid'
	";

	$params = [];

	// Exclude vocabularies already available in the user's dashboard.
	if ($user !== null) {

		$sql .= "
			AND (
				v.created_by IS NULL
				OR v.created_by <> ?
			)
			AND NOT EXISTS (
				SELECT 1
				FROM voclab_vocabulary_users vu
				WHERE vu.vocabulary_id = v.id
				AND vu.user_id = ?
			)
		";

		$params[] = $user['id'];
		$params[] = $user['id'];
	}

	$sql .= "
		ORDER BY v.title
	";

	$stmt = $pdo->prepare($sql);

	$stmt->execute($params);

	return $stmt->fetchAll();
}


/**
 * Retrieves the complete stored data for a vocabulary by its identifier.
 */
function get_vocabulary_basic_by_id(int $vocabulary_id): ?array
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT
			id,
			created_by,
			title,
			description,
			base_uri,
			prefix,
			available_languages,
			original_filename,
			source_format,
			source_content,
			import_report,
			validation_status,
			is_public,
			created_at,
			updated_at
		FROM voclab_vocabularies
		WHERE id = ?
		LIMIT 1
	");

	$stmt->execute([
		$vocabulary_id
	]);

	$vocabulary = $stmt->fetch();

	if (!$vocabulary) {
		return null;
	}

	return $vocabulary;
}


/**
 * Retrieves a vocabulary prepared for the public/detail view.
 *
 * This wrapper keeps the view layer independent from the lower-level
 * retrieval function and allows future view-specific transformations.
 */
function get_vocabulary_for_view(int $vocabulary_id): ?array
{
	return get_vocabulary_basic_by_id($vocabulary_id);
}




/**
 * Checks whether a user has full management permissions
 * over a vocabulary.
 *
 * Administrators can manage every vocabulary.
 * Regular users can manage only vocabularies they own.
 */
function user_can_manage_vocabulary(
	array $user,
	int $vocabulary_id
): bool
{
	$pdo = get_pdo();

	// Administrators can manage every existing vocabulary.
	if ($user['role'] === 'admin') {

		$stmt = $pdo->prepare("
			SELECT COUNT(*)
			FROM voclab_vocabularies
			WHERE id = ?
		");

		$stmt->execute([
			$vocabulary_id
		]);

		return (int) $stmt->fetchColumn() > 0;
	}

	// Regular users can manage their own vocabularies.
	$stmt = $pdo->prepare("
		SELECT COUNT(*)
		FROM voclab_vocabularies
		WHERE id = ?
		AND created_by = ?
	");

	$stmt->execute([
		$vocabulary_id,
		$user['id']
	]);

	return (int) $stmt->fetchColumn() > 0;
}



/**
 * Checks whether a user can edit vocabulary content.
 *
 * Administrators, owners and explicitly assigned
 * collaborators can edit concepts and collections.
 */
function user_can_edit_vocabulary(
	array $user,
	int $vocabulary_id
): bool
{
	// Administrators and owners have full permissions.
	if (user_can_manage_vocabulary($user, $vocabulary_id)) {
		return true;
	}

	$pdo = get_pdo();

	// Check whether the user is an assigned collaborator.
	$stmt = $pdo->prepare("
		SELECT COUNT(*)
		FROM voclab_vocabulary_users
		WHERE vocabulary_id = ?
		AND user_id = ?
	");

	$stmt->execute([
		$vocabulary_id,
		$user['id']
	]);

	return (int) $stmt->fetchColumn() > 0;
}




/**
 * Checks whether a vocabulary can be viewed by a user.
 *
 * Administrators, owners and collaborators can view
 * their accessible vocabularies.
 *
 * Other users and anonymous visitors can only view
 * valid public vocabularies.
 */
function user_can_view_vocabulary(
	?array $user,
	int $vocabulary_id
): bool
{
	// Users with editing permissions can also view the vocabulary.
	if (
		$user !== null &&
		user_can_edit_vocabulary($user, $vocabulary_id)
	) {
		return true;
	}

	$pdo = get_pdo();

	// Fall back to public access for valid vocabularies.
	$stmt = $pdo->prepare("
		SELECT COUNT(*)
		FROM voclab_vocabularies
		WHERE id = ?
		AND is_public = 1
		AND validation_status = 'valid'
	");

	$stmt->execute([
		$vocabulary_id
	]);

	return (int) $stmt->fetchColumn() > 0;
}





/**
 * Encodes an import report for database storage.
 *
 * A null report is stored as SQL NULL.
 */
function encode_vocabulary_import_report(?array $report): ?string
{
	if ($report === null) {
		return null;
	}

	return json_encode(
		$report,
		JSON_UNESCAPED_UNICODE |
		JSON_UNESCAPED_SLASHES |
		JSON_INVALID_UTF8_SUBSTITUTE |
		JSON_THROW_ON_ERROR
	);
}



/**
 * Creates a vocabulary and assigns it to its owner.
 *
 * The vocabulary record, import report and user assignment are
 * created inside a single transaction.
 */
function create_vocabulary(array $data, int $user_id): int
{
	$pdo = get_pdo();

	// Encode the optional RDF import report.
	$import_report = encode_vocabulary_import_report(
		$data['import_report'] ?? null
	);

	// Keep the vocabulary and ownership assignment consistent.
	$pdo->beginTransaction();

	try {

		$stmt = $pdo->prepare("
			INSERT INTO voclab_vocabularies (
				created_by,
				title,
				description,
				base_uri,
				prefix,
				available_languages,
				original_filename,
				source_format,
				source_content,
				import_report,
				validation_status,
				is_public
			) VALUES (
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?
			)
		");

		$stmt->execute([
			$user_id,
			$data['title'],
			$data['description'],
			$data['base_uri'],
			$data['prefix'],
			$data['available_languages'],
			$data['original_filename'],
			$data['source_format'],
			$data['source_content'],
			$import_report,
			$data['validation_status'],
			$data['is_public']
		]);

		// Link the newly created vocabulary to its owner.
		$vocabulary_id = (int) $pdo->lastInsertId();

		$stmt = $pdo->prepare("
			INSERT INTO voclab_vocabulary_users (
				vocabulary_id,
				user_id
			) VALUES (
				?,
				?
			)
		");

		$stmt->execute([
			$vocabulary_id,
			$user_id
		]);

		$pdo->commit();

		return $vocabulary_id;

	} catch (Throwable $exception) {

		$pdo->rollBack();

		throw $exception;
	}
}


/**
 * Updates vocabulary metadata and optionally its source content.
 *
 * The import report is modified only when the import_report key
 * is explicitly provided:
 *
 * - Array: replace the existing report.
 * - Null: clear the existing report.
 * - Missing key: preserve the existing report.
 */
function update_vocabulary(
	int $vocabulary_id,
	array $data,
	bool $replace_file
): void
{
	$pdo = get_pdo();

	$fields = [
		'title = ?',
		'description = ?',
		'base_uri = ?',
		'prefix = ?',
		'available_languages = ?',
		'validation_status = ?',
		'is_public = ?'
	];

	$params = [
		$data['title'],
		$data['description'],
		$data['base_uri'],
		$data['prefix'],
		$data['available_languages'],
		$data['validation_status'],
		$data['is_public']
	];

	// Replace the internal source content when requested.
	if ($replace_file) {

		$fields[] = 'original_filename = ?';
		$fields[] = 'source_format = ?';
		$fields[] = 'source_content = ?';

		$params[] = $data['original_filename'];
		$params[] = $data['source_format'];
		$params[] = $data['source_content'];

		// Update or clear the report only for a new source upload.
		if (array_key_exists('import_report', $data)) {

			$fields[] = 'import_report = ?';

			$params[] = encode_vocabulary_import_report(
				$data['import_report']
			);
		}
	}

	$fields[] = 'updated_at = NOW()';

	$params[] = $vocabulary_id;

	$sql = "
		UPDATE voclab_vocabularies
		SET " . implode(",\n", $fields) . "
		WHERE id = ?
	";

	$stmt = $pdo->prepare($sql);

	$stmt->execute($params);
}


/**
 * Deletes a vocabulary by its identifier.
 *
 * Related assignment records are expected to be removed by database-level
 * foreign key constraints.
 */
function delete_vocabulary(int $vocabulary_id): void
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		DELETE FROM voclab_vocabularies
		WHERE id = ?
	");

	$stmt->execute([
		$vocabulary_id
	]);
}




/**
 * Retrieves the users assigned to a vocabulary,
 * excluding its owner.
 *
 * The owner is identified separately by created_by.
 */
function get_vocabulary_collaborators(
	int $vocabulary_id
): array
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT
			u.id,
			u.username,
			u.full_name,
			u.email,
			u.role
		FROM voclab_vocabulary_users vu
		INNER JOIN voclab_users u
			ON vu.user_id = u.id
		INNER JOIN voclab_vocabularies v
			ON vu.vocabulary_id = v.id
		WHERE vu.vocabulary_id = ?
		AND (
			v.created_by IS NULL
			OR u.id <> v.created_by
		)
		ORDER BY u.full_name, u.username
	");

	$stmt->execute([
		$vocabulary_id
	]);

	return $stmt->fetchAll();
}



/**
 * Updates vocabulary content without modifying its metadata,
 * source file information, visibility or import report.
 *
 * This function is intended for collaborative content editing.
 */
function update_vocabulary_content(
	int $vocabulary_id,
	string $source_content,
	string $validation_status
): void
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		UPDATE voclab_vocabularies
		SET
			source_content = ?,
			validation_status = ?,
			updated_at = NOW()
		WHERE id = ?
	");

	$stmt->execute([
		$source_content,
		$validation_status,
		$vocabulary_id
	]);
}



/**
 * Assigns a user as a vocabulary collaborator.
 *
 * The owner cannot be assigned as a collaborator.
 * Existing assignments are preserved without duplication.
 */
function assign_vocabulary_collaborator(
	int $vocabulary_id,
	int $user_id
): void
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		INSERT INTO voclab_vocabulary_users (
			vocabulary_id,
			user_id
		)
		SELECT
			v.id,
			u.id
		FROM voclab_vocabularies v
		INNER JOIN voclab_users u
			ON u.id = ?
		WHERE v.id = ?
		AND (
			v.created_by IS NULL
			OR v.created_by <> u.id
		)
		AND NOT EXISTS (
			SELECT 1
			FROM voclab_vocabulary_users vu
			WHERE vu.vocabulary_id = v.id
			AND vu.user_id = u.id
		)
	");

	$stmt->execute([
		$user_id,
		$vocabulary_id
	]);
}


/**
 * Removes a collaborator from a vocabulary.
 *
 * The vocabulary owner cannot be removed through
 * this function.
 */
function remove_vocabulary_collaborator(
	int $vocabulary_id,
	int $user_id
): void
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		DELETE vu
		FROM voclab_vocabulary_users vu
		INNER JOIN voclab_vocabularies v
			ON vu.vocabulary_id = v.id
		WHERE vu.vocabulary_id = ?
		AND vu.user_id = ?
		AND (
			v.created_by IS NULL
			OR v.created_by <> vu.user_id
		)
	");

	$stmt->execute([
		$vocabulary_id,
		$user_id
	]);
}



/**
 * Retrieves users available to be assigned as collaborators.
 *
 * Excludes the vocabulary owner and users already assigned
 * to the vocabulary.
 */
function get_available_vocabulary_collaborators(
	int $vocabulary_id
): array
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT
			u.id,
			u.username,
			u.full_name,
			u.email,
			u.role
		FROM voclab_users u
		INNER JOIN voclab_vocabularies v
			ON v.id = ?
		WHERE (
			v.created_by IS NULL
			OR u.id <> v.created_by
		)
		AND NOT EXISTS (
			SELECT 1
			FROM voclab_vocabulary_users vu
			WHERE vu.vocabulary_id = v.id
			AND vu.user_id = u.id
		)
		ORDER BY u.full_name, u.username
	");

	$stmt->execute([
		$vocabulary_id
	]);

	return $stmt->fetchAll();
}