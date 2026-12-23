<?php

/**
 * Database connection and schema initialization utilities.
 *
 * This file centralizes the creation of the PDO connection, checks whether
 * the required VocLab tables exist, initializes the database schema when
 * needed, and renders a localized database error page if the connection or
 * initialization process fails.
 */


/**
 * Returns a shared PDO connection for the current request.
 *
 * The connection is created only once and reused through a static variable.
 * After connecting, the function verifies that the VocLab schema is available
 * and creates it from sql/schema.sql if needed.
 */
function get_pdo(): PDO
{
	static $pdo = null;

	if ($pdo instanceof PDO) {
		return $pdo;
	}

	$config = require __DIR__ . '/../config/config.php';

	$dsn = sprintf(
		'mysql:host=%s;dbname=%s;charset=%s',
		$config['db_host'],
		$config['db_name'],
		$config['db_charset']
	);

	try {
		$pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		]);

		ensure_voclab_schema($pdo);
	} catch (Throwable $e) {
		error_log('VocLab database error: ' . $e->getMessage());
		show_database_error($e);
	}

	return $pdo;
}


/**
 * Lists the minimum set of tables required to consider the VocLab schema ready.
 */
function voclab_required_tables(): array
{
	return [
		'voclab_users',
		'voclab_vocabularies',
		'voclab_vocabulary_users',
		'voclab_password_resets'
	];
}


/**
 * Checks whether a given table exists in the current database.
 */
function voclab_table_exists(PDO $pdo, string $table): bool
{
	$stmt = $pdo->prepare("
		SELECT COUNT(*)
		FROM information_schema.tables
		WHERE table_schema = DATABASE()
		AND table_name = ?
	");

	$stmt->execute([$table]);

	return (int) $stmt->fetchColumn() > 0;
}


/**
 * Checks whether all required VocLab tables exist.
 */
function voclab_schema_exists(PDO $pdo): bool
{
	foreach (voclab_required_tables() as $table) {
		if (!voclab_table_exists($pdo, $table)) {
			return false;
		}
	}

	return true;
}


/**
 * Creates the database schema from sql/schema.sql when required tables are missing.
 */
function ensure_voclab_schema(PDO $pdo): void
{
	if (voclab_schema_exists($pdo)) {
		return;
	}

	$schema_file = __DIR__ . '/../sql/schema.sql';

	if (!is_readable($schema_file)) {
		throw new RuntimeException('The sql/schema.sql file was not found or is not readable.');
	}

	$sql = file_get_contents($schema_file);

	if ($sql === false || trim($sql) === '') {
		throw new RuntimeException('The sql/schema.sql file is empty or could not be read.');
	}

	$pdo->exec($sql);
}


/**
 * Detects the preferred base language from the browser Accept-Language header.
 *
 * This function is used before the regular i18n layer is fully available,
 * mainly to localize database error messages.
 */
function detect_browser_base_language(): string
{
	if (empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
		return 'en';
	}

	$accepted_languages = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);

	foreach ($accepted_languages as $accepted_language) {
		$language = strtolower(trim(explode(';', $accepted_language)[0]));
		$base_language = substr($language, 0, 2);

		if ($base_language !== '') {
			return $base_language;
		}
	}

	return 'en';
}


/**
 * Selects the best available language for database error messages.
 */
function get_database_error_language(): string
{
	$language = detect_browser_base_language();
	$file = __DIR__ . '/../lang/' . $language . '.php';

	if (is_readable($file)) {
		return $language;
	}

	return 'en';
}


/**
 * Loads database error translations, falling back to English when needed.
 */
function load_database_error_translations(string $language): array
{
	$lang_dir = __DIR__ . '/../lang';

	$default_file = $lang_dir . '/en.php';
	$selected_file = $lang_dir . '/' . $language . '.php';

	$default_translations = [];
	$selected_translations = [];

	if (is_readable($default_file)) {
		$loaded_default = require $default_file;

		if (is_array($loaded_default)) {
			$default_translations = $loaded_default;
		}
	}

	if (is_readable($selected_file)) {
		$loaded_selected = require $selected_file;

		if (is_array($loaded_selected)) {
			$selected_translations = $loaded_selected;
		}
	}

	return array_merge($default_translations, $selected_translations);
}


/**
 * Renders a localized database error page and stops execution.
 *
 * Technical details are only displayed when APP_DEBUG is explicitly enabled.
 */
function show_database_error(Throwable $e): void
{

    // Return JSON instead of an HTML page for API requests.
    if (
        defined('VOCLAB_API_REQUEST')
        && VOCLAB_API_REQUEST === true
        && function_exists('voclab_api_json')
    ) {
        voclab_api_json(
            ['message' => 'The database is currently unavailable.'],
            500
        );
    }

	http_response_code(500);

	require_once __DIR__ . '/layout.php';

	$language = get_database_error_language();
	$translations = load_database_error_translations($language);

	$text = function (string $key) use ($translations): string {
		return $translations[$key] ?? $key;
	};

	// Show low-level technical details only in explicit debug mode.
	$show_details = defined('APP_DEBUG') && APP_DEBUG === true;

	?>
	<!doctype html>
	<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">

		<title><?= htmlspecialchars($text('database_error_title'), ENT_QUOTES, 'UTF-8') ?> - VocLab</title>

		<?php render_vendor_styles(false); ?>
	</head>

	<body class="bg-light">
		<div class="container-fluid py-3">
			<main class="row justify-content-center">
				<div class="col-12 col-lg-8 col-xl-7">
					<div class="card shadow-sm border-0 mt-5">
						<div class="card-body p-4 p-md-5">
							<h1 class="h4 mb-3">
								<?= htmlspecialchars($text('database_error_title'), ENT_QUOTES, 'UTF-8') ?>
							</h1>

							<p class="text-muted mb-4">
								<?= htmlspecialchars($text('database_error_intro'), ENT_QUOTES, 'UTF-8') ?>
							</p>

							<div class="alert alert-warning mb-4">
								<?= htmlspecialchars($text('database_error_check_config'), ENT_QUOTES, 'UTF-8') ?>
							</div>

							<ul class="mb-4">
								<li><?= htmlspecialchars($text('database_error_database_exists'), ENT_QUOTES, 'UTF-8') ?></li>
								<li><?= htmlspecialchars($text('database_error_user_permissions'), ENT_QUOTES, 'UTF-8') ?></li>
								<li><?= htmlspecialchars($text('database_error_schema_exists'), ENT_QUOTES, 'UTF-8') ?></li>
							</ul>

							<?php if ($show_details): ?>
								<div class="border rounded bg-light p-3">
									<p class="fw-semibold mb-2">
										<?= htmlspecialchars($text('database_error_technical_detail'), ENT_QUOTES, 'UTF-8') ?>
									</p>

									<pre class="mb-0 small text-muted"><?= htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') ?></pre>
								</div>
							<?php endif; ?>

							<div class="mt-4">
								<a href="<?= app_url_html() ?>" class="btn btn-primary">
									<?= htmlspecialchars($text('database_error_retry'), ENT_QUOTES, 'UTF-8') ?>
								</a>
							</div>
						</div>
					</div>
				</div>
			</main>
		</div>

		<?php render_vendor_scripts(false, false); ?>
	</body>
	</html>
	<?php

	exit;
}