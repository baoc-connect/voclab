<?php

/**
 * Shared layout and interface rendering helpers.
 *
 * This file provides reusable functions for common UI elements, including
 * the authenticated user area, translated labels for roles and vocabulary
 * statuses, and the loading of vendor CSS and JavaScript dependencies.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/language_selector.php';
require_once __DIR__ . '/urls.php';

/**
 * Returns the translated label for a user role.
 */
function get_translated_role_label(string $role): string
{
	if ($role === 'admin') {
		return t('role_admin');
	}

	if ($role === 'user') {
		return t('role_user');
	}

	return $role;
}


/**
 * Renders the user area of the application header.
 *
 * For anonymous users, it shows a login shortcut and the language selector.
 * For authenticated users, it shows their display name, role, logout shortcut
 * and the language selector.
 */
function render_header_user_area(): void
{
    $user = current_user();

    // Render the compact header controls for anonymous visitors.
    if ($user === null) {

        ?>

        <div class="app-header-user-area">

            <div class="app-header-user-row justify-content-end">

                <a
                    href="<?= authentication_url_html('login') ?>"
                    class="app-logout-button"
                    title="<?= e('login') ?>"
                    aria-label="<?= e('login') ?>"
                >
                    <i class="bi bi-box-arrow-in-left" aria-hidden="true"></i>
                </a>

            </div>

            <div class="app-header-language">

                <?php render_language_selector(); ?>

            </div>

        </div>

        <?php

        return;
    }

    // Prefer the full name when available, otherwise fall back to the username.
    $user_name = trim($user['full_name'] ?? '');

    if ($user_name === '') {

        $user_name = $user['username'] ?? '';
    }

    $role_label = get_translated_role_label($user['role'] ?? '');

    ?>

    <div class="app-header-user-area">

        <div class="app-header-user-row">

            <div class="app-user-info">

                <a
                    href="<?= app_url_html('account/profile') ?>"
                    class="app-user-name app-profile-link"
                    title="<?= e('my_profile') ?>"
                >
                    <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
                </a>
                <span class="app-user-role">
                    (<?= htmlspecialchars($role_label) ?>)
                </span>

            </div>

            <a
                href="<?= authentication_url_html('logout') ?>"
                class="app-logout-button"
                title="<?= e('logout') ?>"
                aria-label="<?= e('logout') ?>"
            >
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            </a>

        </div>

        <div class="app-header-language">

            <?php render_language_selector(); ?>

        </div>

    </div>

    <?php
}


/**
 * Returns the translated label for a vocabulary validation status.
 */
function get_translated_vocabulary_status_label(string $status): string
{
	if ($status === 'valid') {
		return t('status_valid');
	}

	if ($status === 'pending') {
		return t('status_pending');
	}

	if ($status === 'invalid') {
		return t('status_invalid');
	}

	return $status;
}


/**
 * Renders the CSS dependencies required by the application layout.
 *
 * Bootstrap and Bootstrap Icons are loaded from CDN with local fallbacks.
 * Tabulator styles are included only on pages that require the table editor.
 *
 * Local resources are resolved against the application installation path.
 */
function render_vendor_styles(bool $include_tabulator = false): void
{
	?>
	<link
		rel="stylesheet"
		href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
		data-local-fallback="<?= app_url_html('assets/vendor/bootstrap/css/bootstrap.min.css') ?>"
		onerror="this.onerror=null;this.href=this.dataset.localFallback;"
	>

	<link
		rel="stylesheet"
		href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
		data-local-fallback="<?= app_url_html('assets/vendor/bootstrap-icons/css/bootstrap-icons.min.css') ?>"
		onerror="this.onerror=null;this.href=this.dataset.localFallback;"
	>

	<?php if ($include_tabulator): ?>

		<link
			rel="stylesheet"
			href="https://unpkg.com/tabulator-tables@6.3.1/dist/css/tabulator_bootstrap5.min.css"
			data-local-fallback="<?= app_url_html('assets/vendor/tabulator/css/tabulator_bootstrap5.min.css') ?>"
			onerror="this.onerror=null;this.href=this.dataset.localFallback;"
		>

	<?php endif; ?>

	<link
		rel="stylesheet"
		href="<?= app_url_html(
			'assets/css/style.css',
			['v' => filemtime(__DIR__ . '/../assets/css/style.css')]
		) ?>"
	>
	<?php
}


/**
 * Renders the JavaScript dependencies required by the current page.
 *
 * Optional libraries are loaded only when needed. CDN versions are attempted
 * first, with local fallback files used when the CDN is unavailable.
 *
 * Local resources are resolved against the application installation path.
 */
function render_vendor_scripts(
	bool $include_tabulator = false,
	bool $include_graph = false
): void
{
	?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

	<script>
		if (typeof bootstrap === 'undefined') {

			document.write(
				'<script src="' +
				<?= json_encode(
					app_url_html('assets/vendor/bootstrap/js/bootstrap.bundle.min.js'),
					JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
				) ?> +
				'"><\/script>'
			);
		}
	</script>
	<?php

	// Load Tabulator only for pages that use the vocabulary table editor.
	if ($include_tabulator) {

		?>
		<script src="https://unpkg.com/tabulator-tables@6.3.1/dist/js/tabulator.min.js"></script>

		<script>
			if (typeof Tabulator === 'undefined') {

				document.write(
					'<script src="' +
					<?= json_encode(
						app_url_html('assets/vendor/tabulator/js/tabulator.min.js'),
						JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
					) ?> +
					'"><\/script>'
				);
			}
		</script>
		<?php
	}

	// Load D3 only for pages that render the vocabulary graph.
	if ($include_graph) {

		?>
		<script src="https://cdn.jsdelivr.net/npm/d3@7/dist/d3.min.js"></script>

		<script>
			if (typeof d3 === 'undefined') {

				document.write(
					'<script src="' +
					<?= json_encode(
						app_url_html('assets/vendor/d3/d3.min.js'),
						JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
					) ?> +
					'"><\/script>'
				);
			}
		</script>
		<?php
	}
}


/**
 * Renders the application logo linked to the installation root.
 */
function render_app_logo(): void
{
	?>
	<h1 class="app-logo">
		<a href="<?= app_url_html() ?>">
			<span class="visually-hidden"><?= e('app_name') ?></span>
		</a>
	</h1>
	<?php
}