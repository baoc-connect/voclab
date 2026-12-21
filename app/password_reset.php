<?php

/**
 * Password recovery utilities.
 *
 * Handles the creation, validation and consumption of temporary
 * password reset tokens.
 *
 * Tokens are generated using a cryptographically secure random source.
 * Only their SHA-256 hashes are stored in the database.
 *
 * Password reset links expire after 30 minutes and can only be used once.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';


/**
 * Requests a password reset for the specified email address.
 *
 * The subject and body template are supplied by the calling page
 * to support the application's internationalization system.
 *
 * The body template must contain a %s placeholder for the reset URL.
 *
 * Does not reveal whether the email address belongs to an account.
 */
function request_password_reset(
    string $email,
    string $subject,
    string $body_template
): void
{
    $email = trim($email);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        return;
    }

    $pdo = get_pdo();

    // Remove expired password reset tokens.
    $pdo->exec("
        DELETE FROM voclab_password_resets
        WHERE expires_at < UTC_TIMESTAMP()
    ");

    $stmt = $pdo->prepare("
        SELECT id, email
        FROM voclab_users
        WHERE email = ?
        AND password_hash <> ''
        LIMIT 1
    ");

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if (!$user) {

        return;
    }

    $user_id = (int) $user['id'];

    // Prevent repeated requests for the same account within 60 seconds.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM voclab_password_resets
        WHERE user_id = ?
        AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 60 SECOND)
    ");

    $stmt->execute([$user_id]);

    if ((int) $stmt->fetchColumn() > 0) {

        return;
    }

    // Generate a secure 256-bit token.
    $token = bin2hex(random_bytes(32));

    $token_hash = hash('sha256', $token);

    // Remove any previous tokens belonging to this user.
    $stmt = $pdo->prepare("
        DELETE FROM voclab_password_resets
        WHERE user_id = ?
    ");

    $stmt->execute([$user_id]);

    // Store the token hash with a 30-minute expiration period.
    $stmt = $pdo->prepare("
        INSERT INTO voclab_password_resets
            (user_id, token_hash, expires_at, created_at)
        VALUES
            (
                ?,
                ?,
                DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE),
                UTC_TIMESTAMP()
            )
    ");

    $stmt->execute([
        $user_id,
        $token_hash
    ]);

    // Build the absolute password reset URL.
    $config = require __DIR__ . '/../config/config.php';

    $reset_url = rtrim($config['app_url'], '/')
        . '/'
        . authentication_path('reset_password')
        . '?token='
        . rawurlencode($token);

    $body = sprintf($body_template, $reset_url);

    try {

        send_voclab_email(
            $user['email'],
            $subject,
            $body
        );

    } catch (Throwable $e) {

        // Invalidate the token if the email could not be sent.
        $stmt = $pdo->prepare("
            DELETE FROM voclab_password_resets
            WHERE token_hash = ?
        ");

        $stmt->execute([$token_hash]);

        error_log(
            'VocLab password reset email error: '
            . $e->getMessage()
        );
    }
}


/**
 * Checks whether a password reset token exists and has not expired.
 */
function validate_password_reset_token(string $token): bool
{
	if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
		return false;
	}

	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT id
		FROM voclab_password_resets
		WHERE token_hash = ?
		AND expires_at > UTC_TIMESTAMP()
		LIMIT 1
	");

	$stmt->execute([
		hash('sha256', $token)
	]);

	return (bool) $stmt->fetch();
}


/**
 * Updates the password associated with a valid reset token.
 *
 * The token is locked during verification to prevent concurrent
 * requests from consuming it more than once.
 *
 * After a successful password change, all recovery tokens
 * belonging to the user are deleted.
 */
function complete_password_reset(
	string $token,
	string $new_password
): bool {
	if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
		return false;
	}

	if (strlen($new_password) < 8) {
		return false;
	}

	$pdo = get_pdo();
	$token_hash = hash('sha256', $token);

	$pdo->beginTransaction();

	try {
		$stmt = $pdo->prepare("
			SELECT user_id
			FROM voclab_password_resets
			WHERE token_hash = ?
			AND expires_at > UTC_TIMESTAMP()
			LIMIT 1
			FOR UPDATE
		");

		$stmt->execute([$token_hash]);
		$reset = $stmt->fetch();

		if (!$reset) {
			$pdo->rollBack();
			return false;
		}

		$user_id = (int) $reset['user_id'];

		$password_hash = password_hash(
			$new_password,
			PASSWORD_DEFAULT
		);

        $stmt = $pdo->prepare("
            UPDATE voclab_users
            SET
                password_hash = ?,
                session_version = session_version + 1
            WHERE id = ?
        ");

		$stmt->execute([
			$password_hash,
			$user_id
		]);

		if ($stmt->rowCount() !== 1) {
			$pdo->rollBack();
			return false;
		}

		// Invalidate every password reset token for this user.
		$stmt = $pdo->prepare("
			DELETE FROM voclab_password_resets
			WHERE user_id = ?
		");

		$stmt->execute([$user_id]);

		$pdo->commit();

		return true;

	} catch (Throwable $e) {
		if ($pdo->inTransaction()) {
			$pdo->rollBack();
		}

		throw $e;
	}
}