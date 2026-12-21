<?php

/**
 * Authentication, authorization and session utilities.
 *
 * This file provides helper functions for user login/logout, session
 * management, access control, administrator checks and CSRF protection.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/urls.php';


/**
 * Redirects the browser to a local application URL
 * and stops script execution.
 */
function redirect(string $url): void
{
    // Resolve legacy administrator setup redirects.
    if (
        $url === 'setup_admin.php'
        || $url === app_url('setup_admin.php')
    ) {

        $url = authentication_url('setup_admin');

    } elseif (!str_starts_with($url, '/')) {

        $url = app_url($url);
    }

    if (!is_local_app_url($url)) {

        $url = app_url();
    }

    $status = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
        ? 303
        : 302;

    header('Location: ' . $url, true, $status);

    exit;
}


/**
 * Retrieves the default administrator account.
 *
 * This is mainly used during the initial setup process to check whether
 * the admin password has already been configured.
 */
function get_admin_user(): ?array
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
			preferred_language
		FROM voclab_users
		WHERE username = ?
		LIMIT 1
	");

	$stmt->execute(['admin']);
	$user = $stmt->fetch();

	if (!$user) {
		return null;
	}

	return $user;
}


/**
 * Checks whether the default administrator account still has no password.
 */
function admin_password_is_pending(): bool
{
	$admin = get_admin_user();

	if (!$admin) {
		return false;
	}

	return $admin['password_hash'] === '';
}


/**
 * Starts the PHP session only if it has not already been started.
 */
function start_session_if_needed(): void
{
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
}


/**
 * Finds a user account by username or email address.
 */
function get_user_by_login(string $login): ?array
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
			preferred_language
		FROM voclab_users
		WHERE username = ?
		OR email = ?
		LIMIT 1
	");

	$stmt->execute([$login, $login]);
	$user = $stmt->fetch();

	if (!$user) {
		return null;
	}

	return $user;
}


/**
 * Stores the authenticated user data in the session.
 *
 * The session identifier is regenerated to reduce the risk of session
 * fixation after a successful login.
 */
function login_user(array $user): void
{
	start_session_if_needed();

	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT session_version
		FROM voclab_users
		WHERE id = ?
		LIMIT 1
	");

	$stmt->execute([$user['id']]);
	$session_version = $stmt->fetchColumn();

	if ($session_version === false) {
		throw new RuntimeException('User account not found.');
	}

	session_regenerate_id(true);

	$_SESSION['user_id'] = $user['id'];
	$_SESSION['username'] = $user['username'];
	$_SESSION['full_name'] = $user['full_name'];
	$_SESSION['role'] = $user['role'];
	$_SESSION['preferred_language'] = $user['preferred_language'] ?? 'es';
	$_SESSION['session_version'] = (int) $session_version;
}


/**
 * Clears the current session and removes the session cookie.
 */
function logout_user(): void
{
	start_session_if_needed();

	$_SESSION = [];

	if (ini_get('session.use_cookies')) {
		$params = session_get_cookie_params();

		setcookie(
			session_name(),
			'',
			time() - 42000,
			$params['path'],
			$params['domain'],
			$params['secure'],
			$params['httponly']
		);
	}

	session_destroy();
}


/**
 * Returns the currently authenticated user from the session.
 */
function current_user(): ?array
{
	start_session_if_needed();

	if (empty($_SESSION['user_id'])) {
		return null;
	}

	$pdo = get_pdo();

	$stmt = $pdo->prepare("
		SELECT session_version
		FROM voclab_users
		WHERE id = ?
		LIMIT 1
	");

	$stmt->execute([$_SESSION['user_id']]);
	$session_version = $stmt->fetchColumn();

	if (
		$session_version === false ||
		!isset($_SESSION['session_version']) ||
		(int) $_SESSION['session_version'] !== (int) $session_version
	) {
		logout_user();
		return null;
	}

	return [
		'id' => $_SESSION['user_id'],
		'username' => $_SESSION['username'],
		'full_name' => $_SESSION['full_name'],
		'role' => $_SESSION['role'],
		'preferred_language' => $_SESSION['preferred_language'] ?? 'es'
	];
}



/**
 * Stores the current navigation URL in the session
 * so it can be recovered after authentication.
 *
 * POST requests are not stored or replayed.
 */
function remember_login_return_url(): void
{
	start_session_if_needed();

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {

		unset($_SESSION['return_url']);

		return;
	}

	$return_url = safe_return_url(
		$_SERVER['REQUEST_URI'] ?? ''
	);

	$_SESSION['return_url'] = $return_url;
}


/**
 * Retrieves and removes the navigation URL stored
 * before authentication.
 */
function consume_login_return_url(): string
{
	start_session_if_needed();

	$return_url = safe_return_url(
		$_SESSION['return_url'] ?? ''
	);

	unset($_SESSION['return_url']);

	return $return_url;
}


/**
 * Requires an authenticated user to access the current page.
 *
 * Unauthenticated users are redirected to the login page
 * after storing the requested navigation URL.
 */
function require_login(): void
{
    if (current_user() === null) {

        remember_login_return_url();

        redirect(authentication_url('login'));
    }
}



/**
 * Requires the current user to have administrator privileges.
 */
function require_admin(): void
{
	require_login();

	$user = current_user();

	if ($user === null || $user['role'] !== 'admin') {

		http_response_code(403);

		if (function_exists('t')) {

			die(t('permission_denied'));
		}

		die('Permission denied.');
	}
}


/**
 * Returns the current CSRF token, creating it if necessary.
 */
function csrf_token(): string
{
	start_session_if_needed();

	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}

	return $_SESSION['csrf_token'];
}


/**
 * Returns a hidden form input containing the current CSRF token.
 */
function csrf_field(): string
{
	return '<input type="hidden" name="csrf_token" value="' .
		htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') .
		'">';
}


/**
 * Validates the submitted CSRF token for POST requests.
 *
 * The request is rejected with HTTP 403 if the token is missing or invalid.
 */
function verify_csrf_token(): void
{
	start_session_if_needed();

	$posted_token = $_POST['csrf_token'] ?? '';
	$session_token = $_SESSION['csrf_token'] ?? '';

	if (
		$posted_token === '' ||
		$session_token === '' ||
		!hash_equals($session_token, $posted_token)
	) {
		http_response_code(403);
		die('Invalid CSRF token');
	}
}


