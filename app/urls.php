<?php

/**
 * Application URL generation utilities.
 *
 * Provides centralized URL generation for vocabulary browsing,
 * vocabulary management, exports, user administration and
 * authentication.
 */


/**
 * Returns the URL path of the application installation.
 *
 * Examples:
 *
 * /
 * /voclab/
 * /~username/voclab/
 */
function app_base_path(): string
{
	static $base_path = null;

	if ($base_path !== null) {

		return $base_path;
	}

	$script_name = $_SERVER['SCRIPT_NAME'] ?? '/index.php';

	$directory = str_replace(
		'\\',
		'/',
		dirname($script_name)
	);

	$directory = trim($directory, '/');

	$base_path = $directory === ''
		? '/'
		: '/' . $directory . '/';

	return $base_path;
}


/**
 * Builds an application-relative URL.
 */
function app_url(
	string $path = '',
	array $query = []
): string
{
	$url = app_base_path() . ltrim($path, '/');

	if (!empty($query)) {

		$url .= '?' . http_build_query(
			$query,
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}

	return $url;
}


/**
 * Returns an HTML-escaped application URL.
 */
function app_url_html(
	string $path = '',
	array $query = []
): string
{
	return htmlspecialchars(
		app_url($path, $query),
		ENT_QUOTES,
		'UTF-8'
	);
}


/**
 * Encodes a resource code as a safe URL path segment.
 *
 * Ordinary codes remain readable. Codes containing special
 * characters are encoded using URL-safe Base64.
 */
function encode_resource_code(string $code): string
{
	if ($code === '') {

		throw new InvalidArgumentException(
			'Empty resource code.'
		);
	}

	if (
		preg_match('/\A[A-Za-z0-9._-]+\z/', $code) === 1
		&& $code !== '.'
		&& $code !== '..'
	) {

		return $code;
	}

	return '~' . rtrim(
		strtr(base64_encode($code), '+/', '-_'),
		'='
	);
}


/**
 * Returns the public vocabulary catalogue URL.
 */
function vocabulary_catalogue_url(): string
{
	return app_url('voc/');
}


/**
 * Returns the browsing URL of a vocabulary.
 */
function vocabulary_url(string $alias): string
{
	return app_url(
		'voc/' . rawurlencode($alias)
	);
}


/**
 * Returns the browsing URL of a vocabulary resource.
 *
 * The URL is independent of the resource type.
 */
function vocabulary_resource_url(
	string $alias,
	string $code
): string
{
	return app_url(
		'voc/'
		. rawurlencode($alias)
		. '/'
		. encode_resource_code($code)
	);
}


/**
 * Returns the vocabulary creation URL.
 */
function vocabulary_new_url(): string
{
	return app_url('admin/voc/new');
}


/**
 * Returns the vocabulary editing URL.
 */
function vocabulary_edit_url(string $alias): string
{
	return app_url(
		'admin/voc/'
		. rawurlencode($alias)
		. '/edit'
	);
}


/**
 * Returns the vocabulary deletion endpoint URL.
 */
function vocabulary_delete_url(string $alias): string
{
	return app_url(
		'admin/voc/'
		. rawurlencode($alias)
		. '/delete'
	);
}


/**
 * Returns the vocabulary permissions management URL.
 */
function vocabulary_permissions_url(
	string $alias,
	array $query = []
): string
{
	return app_url(
		'admin/voc/'
		. rawurlencode($alias)
		. '/permissions',
		$query
	);
}


/**
 * Returns the vocabulary export URL.
 */
function vocabulary_export_url(
	string $alias,
	string $format
): string
{
	return app_url(
		'export/'
		. rawurlencode($alias)
		. '/'
		. rawurlencode($format)
	);
}


/**
 * Returns the user administration URL.
 */
function users_url(): string
{
	return app_url('admin/users');
}


/**
 * Returns the user creation URL.
 */
function user_new_url(): string
{
	return app_url('admin/users/new');
}


/**
 * Returns the user editing URL.
 */
function user_edit_url(int $user_id): string
{
	return app_url(
		'admin/users/' . $user_id . '/edit'
	);
}


/**
 * Returns the user deletion endpoint URL.
 */
function user_delete_url(int $user_id): string
{
	return app_url(
		'admin/users/' . $user_id . '/delete'
	);
}


/**
 * Returns the initial administrator setup URL.
 */
function setup_admin_url(): string
{
	return app_url('admin/setup');
}


/**
 * Returns the login URL.
 */
function login_url(): string
{
	return app_url('login');
}


/**
 * Returns the logout endpoint URL.
 */
function logout_url(): string
{
	return app_url('logout');
}


/**
 * Returns the password recovery request URL.
 */
function forgot_password_url(): string
{
	return app_url('forgot-password');
}


/**
 * Returns the password reset URL.
 */
function reset_password_url(string $token = ''): string
{
	$query = $token === ''
		? []
		: ['token' => $token];

	return app_url('reset-password', $query);
}


/**
 * Returns the interface language change endpoint URL.
 */
function language_url(): string
{
	return app_url('language');
}



/**
 * Checks whether a URL points to the current application installation.
 *
 * Only root-relative URLs are accepted. External URLs, ambiguous
 * paths and directory traversal segments are rejected.
 */
function is_local_app_url(string $url): bool
{
	if (
		$url === ''
		|| !str_starts_with($url, '/')
		|| str_starts_with($url, '//')
		|| preg_match('/[\x00-\x20\x7F]/', $url) === 1
		|| str_contains($url, '\\')
	) {

		return false;
	}

	$path = explode('?', $url, 2)[0];

	if (!str_starts_with($path, app_base_path())) {

		return false;
	}

	$decoded_path = rawurldecode($path);

	if (
		str_contains($decoded_path, '\\')
		|| str_contains($decoded_path, '//')
		|| preg_match('/[\x00-\x1F\x7F]/', $decoded_path) === 1
		|| preg_match('#(?:^|/)\.{1,2}(?:/|$)#', $decoded_path) === 1
		|| str_contains($decoded_path, '%')
		|| str_contains($decoded_path, '#')
		|| str_contains($decoded_path, '?')
	) {

		return false;
	}

	return true;
}


/**
 * Returns a validated local navigation URL.
 *
 * Invalid destinations and non-navigation endpoints
 * fall back to the application home page.
 */
function safe_return_url(mixed $url): string
{
    $fallback = app_url();

    if (!is_string($url) || !is_local_app_url($url)) {

        return $fallback;
    }

    $path = explode('?', $url, 2)[0];

    $route = trim(
        substr($path, strlen(app_base_path())),
        '/'
    );

    // Allow navigation pages, but not destructive endpoints.
    $patterns = [
        '#\A(?:api/docs|api_docs\.php)\z#',

        '#\A(?:account/profile|profile\.php)\z#',

        '#\A\z#',

        '#\A(?:index|view_vocabulary|new_vocabulary|edit_vocabulary|vocabulary_permissions|manage_users|edit_user|setup_admin|login|forgot_password|reset_password)\.php\z#',

        '#\Avoc(?:/[A-Za-z0-9_-]{1,64}(?:/[A-Za-z0-9._~-]+)?)?\z#',

        '#\Aadmin/voc(?:/new)?\z#',

        '#\Aadmin/voc/[A-Za-z0-9_-]{1,64}/(?:edit|permissions)\z#',

        '#\Aadmin/users(?:/new|/[0-9]+/edit)?\z#',

        '#\Aadmin/setup\z#',

        '#\A(?:login|forgot-password|reset-password)\z#'
    ];

    foreach ($patterns as $pattern) {

        if (preg_match($pattern, $route) === 1) {

            return $url;
        }
    }

    return $fallback;
}


/**
 * Returns the active vocabulary browsing URL.
 *
 * Legacy URLs are supported when the alias is unavailable.
 */
function vocabulary_browse_url(
    int $id,
    ?string $alias = null
): string
{
    if ($alias !== null && $alias !== '') {

        return vocabulary_url($alias);
    }

    return app_url(
        'view_vocabulary.php',
        ['id' => $id]
    );
}


/**
 * Returns an HTML-escaped vocabulary browsing URL.
 */
function vocabulary_browse_url_html(
	int $id,
	?string $alias = null
): string
{
	return htmlspecialchars(
		vocabulary_browse_url($id, $alias),
		ENT_QUOTES,
		'UTF-8'
	);
}


/**
 * Returns the vocabulary management dashboard URL.
 */
function vocabulary_dashboard_url(): string
{
    return app_url('admin/voc');
}


/**
 * Returns the active URL for a vocabulary management operation.
 *
 * Legacy URLs are supported when the alias is unavailable.
 */
function vocabulary_management_url(
    string $action,
    ?int $id = null,
    ?string $alias = null,
    array $query = []
): string
{
    // Preserve legacy URLs when the vocabulary alias is unavailable.
    if (
        in_array($action, ['edit', 'permissions', 'delete'], true)
        && ($alias === null || $alias === '')
    ) {

        return match ($action) {

            'edit' => app_url(
                'edit_vocabulary.php',
                ['id' => $id] + $query
            ),

            'permissions' => app_url(
                'vocabulary_permissions.php',
                ['id' => $id] + $query
            ),

            'delete' => app_url('delete_vocabulary.php')
        };
    }

    $url = match ($action) {

        'dashboard' => vocabulary_dashboard_url(),

        'new' => vocabulary_new_url(),

        'edit' => vocabulary_edit_url($alias),

        'permissions' => vocabulary_permissions_url($alias),

        'delete' => vocabulary_delete_url($alias),

        default => throw new InvalidArgumentException(
            'Invalid vocabulary management action.'
        )
    };

    // Preserve optional query parameters for navigation pages.
    if ($action !== 'delete' && !empty($query)) {

        $url .= '?' . http_build_query(
            $query,
            '',
            '&',
            PHP_QUERY_RFC3986
        );
    }

    return $url;
}


/**
 * Returns an HTML-escaped vocabulary management URL.
 */
function vocabulary_management_url_html(
    string $action,
    ?int $id = null,
    ?string $alias = null,
    array $query = []
): string
{
    return htmlspecialchars(
        vocabulary_management_url(
            $action,
            $id,
            $alias,
            $query
        ),
        ENT_QUOTES,
        'UTF-8'
    );
}


/**
 * Returns the active vocabulary download URL.
 */
function vocabulary_download_url(
    int $id,
    string $alias,
    string $format
): string
{
    return vocabulary_export_url($alias, $format);
}


/**
 * Returns an HTML-escaped vocabulary download URL.
 */
function vocabulary_download_url_html(
    int $id,
    string $alias,
    string $format
): string
{
    return htmlspecialchars(
        vocabulary_download_url($id, $alias, $format),
        ENT_QUOTES,
        'UTF-8'
    );
}


/**
 * Returns the active URL for a user management operation.
 */
function user_management_url(
    string $action,
    ?int $id = null
): string
{
    if (
        in_array($action, ['edit', 'delete'], true)
        && ($id === null || $id <= 0)
    ) {

        throw new InvalidArgumentException(
            'Invalid user identifier.'
        );
    }

    return match ($action) {

        'dashboard' => users_url(),

        'new' => user_new_url(),

        'edit' => user_edit_url($id),

        'delete' => user_delete_url($id),

        default => throw new InvalidArgumentException(
            'Invalid user management action.'
        )
    };
}


/**
 * Returns an HTML-escaped user management URL.
 */
function user_management_url_html(
    string $action,
    ?int $id = null
): string
{
    return htmlspecialchars(
        user_management_url($action, $id),
        ENT_QUOTES,
        'UTF-8'
    );
}


/**
 * Returns the active path for an authentication operation.
 */
function authentication_path(string $action): string
{
    return match ($action) {

        'login' => 'login',

        'logout' => 'logout',

        'forgot_password' => 'forgot-password',

        'reset_password' => 'reset-password',

        'setup_admin' => 'admin/setup',

        'language' => 'language',

        default => throw new InvalidArgumentException(
            'Invalid authentication action.'
        )
    };
}


/**
 * Returns the active URL for an authentication operation.
 */
function authentication_url(
    string $action,
    array $query = []
): string
{
    return app_url(
        authentication_path($action),
        $query
    );
}


/**
 * Returns an HTML-escaped authentication URL.
 */
function authentication_url_html(
    string $action,
    array $query = []
): string
{
    return htmlspecialchars(
        authentication_url($action, $query),
        ENT_QUOTES,
        'UTF-8'
    );
}