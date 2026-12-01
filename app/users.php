<?php

/**
 * User management data access and validation helpers.
 *
 * This file provides reusable functions for retrieving, creating, updating
 * and deleting user accounts, as well as validating user data and parsing
 * batch user input.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/i18n.php';


/**
 * Retrieves all users with the given role, ordered by username.
 */
function get_users_by_role(string $role): array
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT
			id,
			username,
			full_name,
			email,
			password_hash,
			role,
			preferred_language,
			created_at
		FROM voclab_users
		WHERE role = ?
		ORDER BY username
	");

	$stmt->execute([$role]);

	return $stmt->fetchAll();
}


/**
 * Retrieves a single user by its internal identifier.
 */
function get_user_by_id(int $user_id): ?array
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT
			id,
			username,
			full_name,
			email,
			password_hash,
			role,
			preferred_language,
			created_at
		FROM voclab_users
		WHERE id = ?
		LIMIT 1
	");

	$stmt->execute([$user_id]);

	$user = $stmt->fetch();

	if (!$user) {
		return null;
	}

	return $user;
}


/**
 * Checks whether a username is already used by another account.
 *
 * When editing an existing user, the current user ID can be excluded from
 * the duplicate check.
 */
function username_exists(string $username, ?int $exclude_user_id = null): bool
{
	$pdo = get_pdo();

	if ($exclude_user_id === null) {
		$stmt = $pdo->prepare("
			SELECT COUNT(*) AS total
			FROM voclab_users
			WHERE username = ?
		");

		$stmt->execute([$username]);
	} else {
		$stmt = $pdo->prepare("
			SELECT COUNT(*) AS total
			FROM voclab_users
			WHERE username = ?
			AND id <> ?
		");

		$stmt->execute([$username, $exclude_user_id]);
	}

	$row = $stmt->fetch();

	return ((int) $row['total']) > 0;
}


/**
 * Checks whether an email address is already used by another account.
 *
 * When editing an existing user, the current user ID can be excluded from
 * the duplicate check.
 */
function email_exists(string $email, ?int $exclude_user_id = null): bool
{
	$pdo = get_pdo();

	if ($exclude_user_id === null) {
		$stmt = $pdo->prepare("
			SELECT COUNT(*) AS total
			FROM voclab_users
			WHERE email = ?
		");

		$stmt->execute([$email]);
	} else {
		$stmt = $pdo->prepare("
			SELECT COUNT(*) AS total
			FROM voclab_users
			WHERE email = ?
			AND id <> ?
		");

		$stmt->execute([$email, $exclude_user_id]);
	}

	$row = $stmt->fetch();

	return ((int) $row['total']) > 0;
}


/**
 * Counts how many vocabularies are assigned to a given user.
 */
function count_user_vocabularies(int $user_id): int
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT COUNT(*) AS total
		FROM voclab_vocabulary_users
		WHERE user_id = ?
	");

	$stmt->execute([$user_id]);

	$row = $stmt->fetch();

	return (int) $row['total'];
}


/**
 * Creates a new user account from validated data.
 */
function create_user(array $data): void
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		INSERT INTO voclab_users (
			username,
			full_name,
			email,
			password_hash,
			role,
			preferred_language
		) VALUES (
			?,
			?,
			?,
			?,
			?,
			?
		)
	");

	$stmt->execute([
		$data['username'],
		$data['full_name'],
		$data['email'],
		$data['password_hash'],
		$data['role'],
		$data['preferred_language']
	]);
}


/**
 * Updates an existing user account.
 *
 * The password hash is updated only when a non-empty password hash is
 * provided. Otherwise, the existing password remains unchanged.
 */
function update_user(int $user_id, array $data): void
{
	$pdo = get_pdo();

	// Update the password only when a new hash has been provided.
	if (!empty($data['password_hash'])) {
		$stmt = $pdo->prepare("
			UPDATE voclab_users
			SET
				username = ?,
				full_name = ?,
				email = ?,
				password_hash = ?,
				role = ?,
				preferred_language = ?
			WHERE id = ?
		");

		$stmt->execute([
			$data['username'],
			$data['full_name'],
			$data['email'],
			$data['password_hash'],
			$data['role'],
			$data['preferred_language'],
			$user_id
		]);
	} else {
		$stmt = $pdo->prepare("
			UPDATE voclab_users
			SET
				username = ?,
				full_name = ?,
				email = ?,
				role = ?,
				preferred_language = ?
			WHERE id = ?
		");

		$stmt->execute([
			$data['username'],
			$data['full_name'],
			$data['email'],
			$data['role'],
			$data['preferred_language'],
			$user_id
		]);
	}
}


/**
 * Deletes a user account by its internal identifier.
 */
function delete_user_by_id(int $user_id): void
{
	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		DELETE FROM voclab_users
		WHERE id = ?
	");

	$stmt->execute([$user_id]);
}


/**
 * Parses a block of comma-separated user records.
 *
 * Empty lines are ignored. Each non-empty line is returned together with
 * its original line number so validation errors can be reported clearly.
 */
function parse_batch_users(string $text): array
{
	$lines = preg_split("/\r\n|\n|\r/", $text);

	$users = [];

	if ($lines === false) {
		return $users;
	}

	foreach ($lines as $line_number => $line) {
		$line = trim($line);

		if ($line === '') {
			continue;
		}

		// Parse each line as CSV to support quoted values containing commas.
		$fields = str_getcsv($line, ',', '"', "\\");
		$fields = array_map('trim', $fields);

		$users[] = [
			'line_number' => $line_number + 1,
			'fields' => $fields
		];
	}

	return $users;
}


/**
 * Validates user data before creating or updating an account.
 *
 * The function checks required fields, email format, role validity,
 * preferred language, and duplicate username or email values.
 */
function validate_user_data(array $data, ?int $exclude_user_id = null, bool $require_password_hash = true): array
{
	$errors = [];

	if ($data['username'] === '') {
		$errors[] = t('username_required');
	}

	if ($data['full_name'] === '') {
		$errors[] = t('full_name_required');
	}

	if ($data['email'] === '') {
		$errors[] = t('email_required');
	} elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
		$errors[] = t('email_invalid');
	}

	if ($require_password_hash && $data['password_hash'] === '') {
		$errors[] = t('password_hash_required');
	}

	if (!in_array($data['role'], ['admin', 'user'], true)) {
		$errors[] = t('role_invalid');
	}

	if ($data['preferred_language'] === '') {
		$errors[] = t('preferred_language_required');
	}

	if ($data['username'] !== '' && username_exists($data['username'], $exclude_user_id)) {
		$errors[] = t('username_exists') . ' "' . $data['username'] . '".';
	}

	if ($data['email'] !== '' && email_exists($data['email'], $exclude_user_id)) {
		$errors[] = t('email_exists') . ' "' . $data['email'] . '".';
	}

	return $errors;
}